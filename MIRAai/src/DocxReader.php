<?php

declare(strict_types=1);

/**
 * DocxReader — extrai texto estruturado de ficheiros DOCX.
 *
 * Usa os estilos de parágrafo do Word (Ttulo1/Ttulo2) para detetar a hierarquia
 * de secções, e parágrafos bold com padrão "Título. Conteúdo..." para detetar
 * sub-subsecções (como "Basic Information.", "Equipment Information.", etc.).
 */
class DocxReader
{
    // Estilos que correspondem a Heading 1 (diferentes versões do Word/idioma)
    private const H1_STYLES = ['Ttulo1', 'Titulo1', 'Heading1', 'Heading 1'];

    // Estilos que correspondem a Heading 2
    private const H2_STYLES = ['Ttulo2', 'Titulo2', 'Heading2', 'Heading 2'];

    // Estilos a ignorar completamente
    private const SKIP_STYLES = ['CaptionFigure', 'Caption', 'TDC1', 'TDC2', 'TDC3', 'SubTitulo'];

    /**
     * Extrai os chunks estruturados do DOCX.
     *
     * @return array<int, array{section_name: string, subsection_name: string, content: string}>
     * @throws Exception
     */
    public function extractChunks(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("Manual file not found: {$filePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Could not open DOCX file: {$filePath}");
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            throw new Exception("Could not read document.xml from DOCX.");
        }

        return $this->parseChunks($xmlContent);
    }

    /**
     * Mantém retrocompatibilidade — devolve texto plano.
     */
    public function extractText(string $filePath): string
    {
        $chunks = $this->extractChunks($filePath);
        $out = '';
        foreach ($chunks as $c) {
            $out .= $c['section_name'] . "\n" . $c['subsection_name'] . "\n" . $c['content'] . "\n\n";
        }
        return $out;
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function parseChunks(string $xml): array
    {
        preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $m);
        $paragraphs = $m[0];

        // Primeiro passo: recolher todos os parágrafos com metadados de secção
        $currentSection = 'General';
        $currentSub     = 'General';
        $allParas       = []; // ['section', 'sub', 'text']

        foreach ($paragraphs as $para) {
            $style = $this->getStyle($para);
            $text  = trim($this->getText($para));

            if ($text === '') continue;
            if (in_array($style, self::SKIP_STYLES, true)) continue;
            if (str_starts_with($text, 'Figure ') || str_starts_with($text, 'Table ')) continue;
            if (str_contains($text, 'PAGEREF') || str_contains($text, 'TOC \\')) continue;

            // Heading 1
            if (in_array($style, self::H1_STYLES, true)) {
                $currentSection = $this->cleanNumbering($text);
                $currentSub     = $currentSection;
                continue;
            }

            // Heading 2
            if (in_array($style, self::H2_STYLES, true)) {
                $cleaned    = $this->cleanNumbering($text);
                $currentSub = mb_strlen($cleaned, 'UTF-8') > 80
                    ? mb_substr($cleaned, 0, 77, 'UTF-8') . '...'
                    : $cleaned;
                continue;
            }

            // Bold "SubTítulo. Conteúdo..."
            if ($this->isBold($para)) {
                if (preg_match('/^([A-Z][A-Za-z\s\(\)\/\-]{2,60})\.\s+(.+)/s', $text, $parts)) {
                    $titleCandidate = trim($parts[1]);
                    if (str_word_count($titleCandidate) <= 6) {
                        $currentSub = $titleCandidate;
                        $restContent = trim($parts[2]);
                        if ($restContent !== '') {
                            $allParas[] = [
                                'section' => $currentSection,
                                'sub'     => $currentSub,
                                'text'    => $restContent,
                            ];
                        }
                        continue;
                    }
                }
            }

            // Parágrafo de conteúdo normal
            $allParas[] = [
                'section' => $currentSection,
                'sub'     => $currentSub,
                'text'    => $text,
            ];
        }

        // Segundo passo: agrupar parágrafos em chunks de ~500 chars com overlap de ~100 chars
        $chunks  = [];
        $maxLen  = 500;
        $overlap = 100;

        // Agrupar parágrafos por secção/subsecção
        $groups = [];
        foreach ($allParas as $p) {
            $key = $p['section'] . '|||' . $p['sub'];
            $groups[$key][] = $p['text'];
        }

        foreach ($groups as $key => $texts) {
            [$secName, $subName] = explode('|||', $key, 2);

            $buffer  = '';
            $partN   = 1;
            $prevBuf = ''; // overlap do chunk anterior

            foreach ($texts as $text) {
                $candidate = $buffer === '' ? $prevBuf . $text : $buffer . "\n" . $text;

                if (mb_strlen($candidate, 'UTF-8') > $maxLen && $buffer !== '') {
                    // Guardar chunk atual
                    $content = trim($buffer);
                    if (mb_strlen($content, 'UTF-8') >= 60) {
                        $label    = $partN === 1 ? $subName : $subName . " (pt.{$partN})";
                        $chunks[] = [
                            'section_name'    => $secName,
                            'subsection_name' => $label,
                            'content'         => $content,
                        ];
                        $partN++;
                    }
                    // Overlap: últimas ~100 chars do buffer como contexto para o próximo chunk
                    $prevBuf = mb_strlen($buffer, 'UTF-8') > $overlap
                        ? mb_substr($buffer, -$overlap, null, 'UTF-8') . "\n"
                        : $buffer . "\n";
                    $buffer  = $text;
                } else {
                    $buffer = $candidate;
                }
            }

            // Flush final
            $content = trim($buffer);
            if (mb_strlen($content, 'UTF-8') >= 60) {
                $label    = $partN === 1 ? $subName : $subName . " (pt.{$partN})";
                $chunks[] = [
                    'section_name'    => $secName,
                    'subsection_name' => $label,
                    'content'         => $content,
                ];
            }
        }

        return $chunks;
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function getStyle(string $para): string
    {
        if (preg_match('/<w:pStyle w:val="([^"]+)"/', $para, $m)) {
            return $m[1];
        }
        return 'Normal';
    }

    private function getText(string $para): string
    {
        $para = preg_replace('/<w:br[^\/]*\/>/i', ' ', $para);
        preg_match_all('/<w:t(?:\s[^>]*)?>([^<]*)<\/w:t>/i', $para, $m);
        $text = implode('', $m[1]);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim((string) $text);
    }

    private function isBold(string $para): bool
    {
        // Verifica se o PRIMEIRO run que contém texto é bold.
        // Isto cobre o padrão "Título bold. Resto do texto não-bold..."
        preg_match_all('/<w:r[ >].*?<\/w:r>/s', $para, $runs);
        foreach ($runs[0] as $run) {
            // Só considerar runs que têm texto visível
            if (!preg_match('/<w:t[^>]*>[^<]+<\/w:t>/i', $run)) {
                continue;
            }
            return (bool) (preg_match('/<w:b\/>/', $run) || preg_match('/<w:b w:val="true"\/>/', $run));
        }
        return false;
    }

    private function cleanNumbering(string $text): string
    {
        return trim((string) preg_replace('/^\d+(\.\d+)*\s+/', '', $text));
    }
}
