<?php

declare(strict_types=1);

/**
 * Markdown — conversor leve de Markdown para HTML.
 *
 * Suporta os padrões mais comuns usados por LLMs:
 *   **negrito**, *itálico*, `código inline`, blocos ```código```,
 *   # Cabeçalhos (h1–h3), listas (- / * / 1.), citações (>), separadores (---).
 */
class Markdown
{
    /**
     * Converte Markdown para HTML seguro.
     * O texto de entrada já deve estar decodificado (não escapado em HTML).
     */
    public static function render(string $text): string
    {
        // Normalizar quebras de linha
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));

        // ── 1. Blocos de código (```...```) ─────────────────────────────────
        $text = preg_replace_callback(
            '/```(?:\w+)?\n?(.*?)```/s',
            static fn($m) => '<pre><code>' . htmlspecialchars(trim($m[1]), ENT_QUOTES, 'UTF-8') . '</code></pre>',
            $text
        );

        // ── 2. Dividir em parágrafos/blocos (linha em branco) ───────────────
        $blocks = preg_split('/\n{2,}/', $text);
        $html   = '';

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            // Cabeçalhos
            if (preg_match('/^(#{1,3})\s+(.+)/', $block, $m)) {
                $level = strlen($m[1]);
                $html .= '<h' . $level . '>' . self::inline(trim($m[2])) . '</h' . $level . '>';
                continue;
            }

            // Blocos de código já processados
            if (str_starts_with($block, '<pre>')) {
                $html .= $block;
                continue;
            }

            // Citação (blockquote)
            if (str_starts_with($block, '>')) {
                $inner = preg_replace('/^>\s?/m', '', $block);
                $html .= '<blockquote>' . self::inline($inner) . '</blockquote>';
                continue;
            }

            // Separador horizontal
            if (preg_match('/^[-*_]{3,}$/', $block)) {
                $html .= '<hr>';
                continue;
            }

            // Lista não-ordenada (linhas que começam com -, *, –, •)
            $lines = explode("\n", $block);
            if (preg_match('/^[\-\*–•]\s/', $lines[0])) {
                $html .= '<ul>';
                foreach ($lines as $line) {
                    $item = preg_replace('/^[\-\*–•]\s+/', '', trim($line));
                    if ($item !== '') {
                        $html .= '<li>' . self::inline($item) . '</li>';
                    }
                }
                $html .= '</ul>';
                continue;
            }

            // Lista ordenada (linhas que começam com "1.", "2.", etc.)
            if (preg_match('/^\d+\.\s/', $lines[0])) {
                $html .= '<ol>';
                foreach ($lines as $line) {
                    $item = preg_replace('/^\d+\.\s+/', '', trim($line));
                    if ($item !== '') {
                        $html .= '<li>' . self::inline($item) . '</li>';
                    }
                }
                $html .= '</ol>';
                continue;
            }

            // Parágrafo normal (com quebras de linha internas → <br>)
            $inner = implode('<br>', array_map(
                static fn($l) => self::inline(trim($l)),
                $lines
            ));
            $html .= '<p>' . $inner . '</p>';
        }

        return $html;
    }

    // ── Formatação inline ────────────────────────────────────────────────────

    private static function inline(string $text): string
    {
        // Escapar HTML primeiro (exceto o que já é tag)
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Código inline (`código`)
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

        // Negrito+itálico (***texto***)
        $text = preg_replace('/\*{3}(.+?)\*{3}/', '<strong><em>$1</em></strong>', $text);

        // Negrito (**texto** ou __texto__)
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/__(.+?)__/', '<strong>$1</strong>', $text);

        // Itálico (*texto* ou _texto_)
        $text = preg_replace('/\*([^\*]+?)\*/', '<em>$1</em>', $text);
        $text = preg_replace('/_([^_]+?)_/', '<em>$1</em>', $text);

        // Citações de secção do manual: [Station > Equipment Information]
        $text = preg_replace(
            '/\[([^\[\]]+\s*[&gt;›>]\s*[^\[\]]+)\]/',
            '<span class="manual-ref">[$1]</span>',
            $text
        );

        return $text;
    }
}
