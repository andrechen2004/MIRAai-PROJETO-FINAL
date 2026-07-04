<?php

declare(strict_types=1);

/**
 * Pesquisa no manual: palavras-chave (OR) com boost por secção atual + fallback.
 *
 * O argumento $section permite ao assistente focar a pesquisa na área onde o
 * utilizador se encontra no back-office (ex.: "Station > Equipment Information").
 * Aceita igualdade exata ao section_name, igualdade ao subsection_name, ou um
 * formato "Secção > Subsecção".
 */
class ManualSearch
{
    private const STOP_WORDS = [
        'the', 'a', 'an', 'is', 'are', 'was', 'were', 'be', 'been', 'being',
        'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could',
        'should', 'may', 'might', 'must', 'can', 'to', 'of', 'in', 'for', 'on',
        'with', 'at', 'by', 'from', 'as', 'into', 'through', 'during', 'before',
        'after', 'above', 'below', 'between', 'under', 'when', 'where', 'why',
        'how', 'all', 'each', 'every', 'both', 'few', 'more', 'most', 'other',
        'some', 'such', 'no', 'nor', 'not', 'only', 'own', 'same', 'so', 'than',
        'too', 'very', 'just', 'and', 'but', 'if', 'or', 'because', 'until',
        'while', 'about', 'against', 'again', 'further', 'then', 'once', 'here',
        'there', 'this', 'that', 'these', 'those', 'what', 'which', 'who', 'whom',
        'como', 'o', 'a', 'os', 'as', 'um', 'uma', 'uns', 'umas', 'de', 'do', 'da',
        'dos', 'das', 'no', 'na', 'nos', 'nas', 'em', 'por', 'para', 'com', 'sem',
        'que', 'e', 'ou', 'se', 'mais', 'menos', 'muito', 'pouco', 'qual', 'quais',
        'quando', 'onde', 'porque', 'este', 'esta', 'estes', 'estas', 'esse', 'essa',
        'isso', 'aquilo', 'meu', 'minha', 'teu', 'sua', 'seu', 'aos', 'pelo', 'pela',
        'pelos', 'pelas', 'já', 'só', 'cada', 'algo', 'alguém', 'nada', 'ninguém',
        'x',
    ];

    public static function keywordsFromQuestion(string $question): array
    {
        $q = mb_strtolower(trim($question), 'UTF-8');
        $q = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $q);
        $words = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($words as $w) {
            if (mb_strlen($w, 'UTF-8') < 2) {
                continue;
            }
            if (in_array($w, self::STOP_WORDS, true)) {
                continue;
            }
            $out[] = $w;
        }

        return array_values(array_unique($out, SORT_STRING));
    }

/**
     * Compara o nome de secção/subsecção da BD com o que vem da página, de forma tolerante.
     * Bate se uma é igual à outra OU se uma contém a outra (ignorando maiúsculas).
     * Ex.: "Station" bate com "Station Section"; "Quality Control" bate com "Quality Control Section".
     */
    private static function sectionMatches(string $dbValue, string $contextValue): bool
    {
        $a = mb_strtolower(trim($dbValue), 'UTF-8');
        $b = mb_strtolower(trim($contextValue), 'UTF-8');
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        return str_contains($a, $b) || str_contains($b, $a);
    }

    /**
     * Decompõe a string de contexto da página em (sectionName, subsectionName).
     *   "Station"                          → ["Station", null]
     *   "Station > Equipment Information"  → ["Station", "Equipment Information"]
     *
     * @return array{0: ?string, 1: ?string}
     */
    private static function splitContext(string $section): array
    {
        $section = trim($section);
        if ($section === '') {
            return [null, null];
        }

        $parts = array_map('trim', explode('>', $section));
        $main = $parts[0] !== '' ? $parts[0] : null;
        $sub  = (count($parts) > 1 && $parts[1] !== '') ? $parts[1] : null;

        return [$main, $sub];
    }

    /**
     * @return array{0: array, 1: bool} [rows, usedFallback]
     */
    public static function search(PDO $pdo, string $question, int $limit = 5, string $section = ''): array
    {
        $question = trim($question);
        if ($question === '') {
            return [[], false];
        }

        $limit = max(1, min(20, $limit));
        [$mainSection, $subSection] = self::splitContext($section);

        $keywords = self::keywordsFromQuestion($question);

        // 1) Pesquisa por palavras-chave com ranking por número de keywords que batem
        if ($keywords !== []) {
            $conds = [];
            $scoreCases = [];
            $params = [];
            foreach ($keywords as $i => $kw) {
                $param = 'k' . $i;
                $params[$param] = '%' . $kw . '%';
                $conds[]      = "(content LIKE :{$param} OR subsection_name LIKE :{$param})";
                $scoreCases[] = "(CASE WHEN content LIKE :{$param} OR subsection_name LIKE :{$param} THEN 1 ELSE 0 END)";
            }

            $scoreExpr = count($scoreCases) > 0
                ? '(' . implode(' + ', $scoreCases) . ')'
                : '0';

            $orderClauses = [];
            if ($subSection !== null) {
                $params['ctx_sub'] = $subSection;
                $orderClauses[] = '(subsection_name = :ctx_sub) DESC';
            }
            if ($mainSection !== null) {
                $params['ctx_main'] = $mainSection;
                $orderClauses[] = '(section_name = :ctx_main) DESC';
            }
            $orderClauses[] = $scoreExpr . ' DESC';
            $orderClauses[] = 'id ASC';
            $orderBy = ' ORDER BY ' . implode(', ', $orderClauses);

            $sql = '
                SELECT section_name, subsection_name, content
                FROM manual_sections
                WHERE (' . implode(' OR ', $conds) . ')'
                . $orderBy
                . ' LIMIT ' . $limit;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows !== []) {
                return [$rows, false];
            }
        }

        // 2) Sem match: se houver contexto, mostra excertos DESSA secção
        if ($mainSection !== null) {
            $sql = '
                SELECT section_name, subsection_name, content
                FROM manual_sections
                WHERE section_name = :ctx_main';
            $params = ['ctx_main' => $mainSection];

            if ($subSection !== null) {
                $sql .= ' ORDER BY (subsection_name = :ctx_sub) DESC, id ASC';
                $params['ctx_sub'] = $subSection;
            } else {
                $sql .= ' ORDER BY id ASC';
            }
            $sql .= ' LIMIT ' . $limit;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows !== []) {
                return [$rows, true];
            }
        }

        // 3) Sem match e sem contexto → vazio (o LLM responderá "não consta no manual")
        return [[], true];
    }

    /**
     * Pesquisa semântica via embeddings.
     *
     * Calcula a similaridade do cosseno entre o embedding da pergunta e o de cada
     * linha da tabela. Aplica boost por contexto (secção atual) somando um prémio
     * pequeno à similaridade. Devolve top-K rows.
     *
     * Devolve null se não houver embedding da pergunta (Ollama caído / modelo
     * inexistente) — o chamador deve então recorrer ao fallback lexical search().
     *
     * @return array<int, array{section_name:string, subsection_name:?string, content:string, score:float}>|null
     */
    public static function semanticSearch(
        PDO $pdo,
        OllamaClient $ollama,
        string $question,
        int $limit = 5,
        string $section = ''
    ): ?array {
        $question = trim($question);
        if ($question === '') {
            return [];
        }

        $queryVec = $ollama->embed($question);
        if ($queryVec === null || $queryVec === []) {
            return null; // sinaliza fallback
        }

        [$mainSection, $subSection] = self::splitContext($section);

        $stmt = $pdo->query('SELECT id, section_name, subsection_name, content, embedding FROM manual_sections');
        $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $scored = [];
        foreach ($rows as $row) {
            $emb = $row['embedding'] ?? null;
            if (!is_string($emb) || $emb === '') {
                continue;
            }
            $vec = json_decode($emb, true);
            if (!is_array($vec) || $vec === []) {
                continue;
            }

            $sim = OllamaClient::cosineSimilarity($queryVec, $vec);

            // boost de contexto (prémio aditivo). Match flexível: a secção da página
            // ("Station") deve bater com o que está na BD ("Station Section") sem
            // exigir igualdade exata.
            $rowSec = (string) ($row['section_name'] ?? '');
            $rowSub = (string) ($row['subsection_name'] ?? '');
            if ($mainSection !== null && self::sectionMatches($rowSec, $mainSection)) {
                $sim += 0.08;
            }
            if ($subSection !== null && self::sectionMatches($rowSub, $subSection)) {
                $sim += 0.05;
            }

            $scored[] = [
                'section_name'    => (string) ($row['section_name'] ?? ''),
                'subsection_name' => (string) ($row['subsection_name'] ?? ''),
                'content'         => (string) ($row['content'] ?? ''),
                'score'           => $sim,
            ];
        }

        if ($scored === []) {
            return [];
        }

        usort($scored, static fn ($a, $b) => $b['score'] <=> $a['score']);

        $limit = max(1, min(20, $limit));
        return array_slice($scored, 0, $limit);
    }
}
