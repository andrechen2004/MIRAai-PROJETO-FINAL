<?php

declare(strict_types=1);

/**
 * Regista resultados de benchmark num ficheiro CSV.
 *
 * Colunas:
 *   timestamp, model, question, section, search_mode,
 *   retrieval_ms, generation_ms, total_ms,
 *   prompt_tokens, completion_tokens, total_tokens,
 *   answer_preview (primeiros 200 caracteres)
 */
class BenchmarkLogger
{
    private string $filePath;

    private const COLUMNS = [
        'entry_id',
        'timestamp',
        'model',
        'question',
        'section',
        'search_mode',
        'retrieval_ms',
        'generation_ms',
        'total_ms',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'answer_preview',
        'rating',
    ];

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    /**
     * Acrescenta uma linha ao CSV.
     *
     * @param array{
     *   model: string,
     *   question: string,
     *   section?: string,
     *   search_mode?: string,
     *   retrieval_ms?: float,
     *   generation_ms?: float,
     *   prompt_tokens?: int,
     *   completion_tokens?: int,
     *   total_tokens?: int,
     *   answer: string,
     * } $entry
     */
    /**
     * Acrescenta uma linha ao CSV e devolve o entry_id gerado.
     */
    public function append(array $entry): string
    {
        $needsHeader = !file_exists($this->filePath) || filesize($this->filePath) === 0;

        $fp = fopen($this->filePath, 'a');
        if ($fp === false) {
            return '';
        }

        if ($needsHeader) {
            fputcsv($fp, self::COLUMNS);
        }

        $retrieval  = (float) ($entry['retrieval_ms']  ?? 0);
        $generation = (float) ($entry['generation_ms'] ?? 0);
        $total      = round($retrieval + $generation, 1);

        $answer = (string) ($entry['answer'] ?? '');
        $preview = mb_strlen($answer, 'UTF-8') > 200
            ? mb_substr($answer, 0, 200, 'UTF-8') . '…'
            : $answer;
        $preview = str_replace(["\r\n", "\r", "\n"], ' ', $preview);

        $entryId = uniqid((string) microtime(true), true);

        fputcsv($fp, [
            $entryId,
            date('Y-m-d H:i:s'),
            $entry['model']              ?? '',
            $entry['question']           ?? '',
            $entry['section']            ?? '',
            $entry['search_mode']        ?? '',
            $retrieval,
            $generation,
            $total,
            $entry['prompt_tokens']      ?? 0,
            $entry['completion_tokens']  ?? 0,
            $entry['total_tokens']       ?? 0,
            $preview,
            '',  // rating vazio por defeito
        ]);

        fclose($fp);
        return $entryId;
    }

    /**
     * Atualiza o rating de uma entrada pelo entry_id.
     * Rating: 'up' (👍) ou 'down' (👎)
     */
    public function updateRating(string $entryId, string $rating): bool
    {
        if (!file_exists($this->filePath)) {
            return false;
        }

        $rows = [];
        $fp = fopen($this->filePath, 'r');
        if ($fp === false) return false;

        $header = null;
        while (($row = fgetcsv($fp)) !== false) {
            if ($header === null) {
                $header = $row;
                $rows[] = $row;
                continue;
            }
            if (count($row) === count($header)) {
                $mapped = array_combine($header, $row);
                if (($mapped['entry_id'] ?? '') === $entryId) {
                    $mapped['rating'] = $rating;
                    $row = array_values($mapped);
                }
            }
            $rows[] = $row;
        }
        fclose($fp);

        $fp = fopen($this->filePath, 'w');
        if ($fp === false) return false;
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);
        return true;
    }

    /**
     * Devolve estatísticas de qualidade por modelo.
     * @return array<string, array{up: int, down: int, total: int, pct: float}>
     */
    public function qualityStats(): array
    {
        $rows  = $this->readAll();
        $stats = [];
        foreach ($rows as $row) {
            $model  = $row['model']  ?? '';
            $rating = $row['rating'] ?? '';
            if ($model === '') continue;
            if (!isset($stats[$model])) {
                $stats[$model] = ['up' => 0, 'down' => 0, 'total' => 0];
            }
            if ($rating === 'up')   { $stats[$model]['up']++;   $stats[$model]['total']++; }
            if ($rating === 'down') { $stats[$model]['down']++; $stats[$model]['total']++; }
        }
        foreach ($stats as $m => &$s) {
            $s['pct'] = $s['total'] > 0 ? round($s['up'] / $s['total'] * 100, 1) : 0.0;
        }
        return $stats;
    }

    /**
     * Lê todas as linhas do CSV (excluindo cabeçalho).
     *
     * @return array<int, array<string, string>>
     */
    public function readAll(): array
    {
        if (!file_exists($this->filePath) || filesize($this->filePath) === 0) {
            return [];
        }

        $fp = fopen($this->filePath, 'r');
        if ($fp === false) {
            return [];
        }

        $rows = [];
        $header = null;
        while (($row = fgetcsv($fp)) !== false) {
            if ($header === null) {
                $header = $row;
                continue;
            }
            if (count($row) === count($header)) {
                $rows[] = array_combine($header, $row);
            }
        }
        fclose($fp);

        return array_reverse($rows); // mais recentes primeiro
    }

    /**
     * Devolve o caminho do ficheiro CSV.
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * Limpa todos os resultados (apaga o ficheiro).
     */
    public function clear(): void
    {
        if (file_exists($this->filePath)) {
            unlink($this->filePath);
        }
    }
}
