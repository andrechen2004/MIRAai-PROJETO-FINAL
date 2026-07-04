<?php

declare(strict_types=1);

/**
 * import_manual.php — script de linha de comandos, corre-se uma vez (ou sempre
 * que o manual DOCX mudar) para reconstruir a tabela manual_sections.
 *
 * O que faz: apaga tudo o que estava na tabela, lê o DOCX com o DocxReader
 * (que já devolve os chunks divididos por secção/subsecção), e insere linha a
 * linha. Se a coluna "embedding" existir e o Ollama estiver a correr, gera
 * também o embedding de cada chunk para a pesquisa semântica — caso contrário
 * a importação continua na mesma, só sem embeddings (fica só a pesquisa
 * lexical do ManualSearch).
 *
 * Correr com: php src/import_manual.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/DocxReader.php';
require_once __DIR__ . '/../src/OllamaClient.php';

try {
    $db  = new Database();
    $pdo = $db->getConnection();

    $reader = new DocxReader();

    echo "A ler o manual DOCX...\n";
    $chunks = $reader->extractChunks(MANUAL_PATH);
    echo "Chunks extraídos: " . count($chunks) . "\n";

    // Pré-visualizar a estrutura detetada
    echo "\nEstrutura detetada:\n";
    foreach ($chunks as $c) {
        echo "  [{$c['section_name']}] > [{$c['subsection_name']}]  (" . strlen($c['content']) . " chars)\n";
    }
    echo "\n";

    // Limpar tabela antes de importar
    $pdo->exec("DELETE FROM manual_sections");
    echo "Dados anteriores removidos.\n";

    // Verificar se a coluna embedding existe
    $hasEmbedding = false;
    foreach ($pdo->query('SHOW COLUMNS FROM manual_sections') as $col) {
        if (($col['Field'] ?? '') === 'embedding') {
            $hasEmbedding = true;
            break;
        }
    }

    if (!$hasEmbedding) {
        echo "AVISO: coluna 'embedding' não existe. Corre sql/add_embeddings.sql primeiro.\n";
        echo "A continuar sem embeddings...\n";
    }

    $ollama = new OllamaClient();

    if ($hasEmbedding) {
        echo "A testar modelo de embeddings (" . OLLAMA_EMBED_MODEL . ")... ";
        $testVec = $ollama->embed('test');
        if ($testVec === null || count($testVec) === 0) {
            echo "FALHOU.\n";
            echo "  Corre: ollama pull " . OLLAMA_EMBED_MODEL . "\n";
            echo "  A continuar sem embeddings...\n";
            $hasEmbedding = false;
        } else {
            echo "OK (" . count($testVec) . " dimensões)\n\n";
        }
    }

    $sql = $hasEmbedding
        ? 'INSERT INTO manual_sections (section_name, subsection_name, content, embedding) VALUES (:section_name, :subsection_name, :content, :embedding)'
        : 'INSERT INTO manual_sections (section_name, subsection_name, content) VALUES (:section_name, :subsection_name, :content)';
    $stmt = $pdo->prepare($sql);

    $totalInserted = 0;
    $totalEmbedded = 0;

    foreach ($chunks as $chunk) {
        $section    = $chunk['section_name'];
        $subsection = $chunk['subsection_name'];
        $content    = $chunk['content'];

        $params = [
            'section_name'    => $section,
            'subsection_name' => $subsection,
            'content'         => $content,
        ];

        if ($hasEmbedding) {
            $embText             = "{$section} > {$subsection}: {$content}";
            $vec                 = $ollama->embed($embText);
            $params['embedding'] = ($vec !== null && $vec !== []) ? json_encode($vec) : null;
            if ($params['embedding'] !== null) {
                $totalEmbedded++;
            }
        }

        $stmt->execute($params);
        $totalInserted++;
        $tag = ($hasEmbedding && !empty($params['embedding'])) ? '✓emb' : '    ';
        echo "[{$tag}] [{$section}] > [{$subsection}]\n";
    }

    echo "\n=== Importação concluída ===\n";
    echo "Linhas inseridas : {$totalInserted}\n";
    if ($hasEmbedding) {
        echo "Embeddings gerados: {$totalEmbedded}/{$totalInserted}\n";
    }

} catch (Throwable $e) {
    echo 'ERRO: ' . $e->getMessage() . "\n";
}
