<?php
declare(strict_types=1);

/**
 * eval_run.php — Processa UMA pergunta do ground truth e devolve JSON.
 * Chamado via AJAX pelo eval.php para evitar timeouts do browser.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/OpenAIClient.php';

header('Content-Type: application/json; charset=utf-8');
set_time_limit(60);

// ── Parâmetros ────────────────────────────────────────────────────────────────
$questionId = (int)   ($_POST['question_id'] ?? 0);
$model      = trim((string)($_POST['model']       ?? 'gpt-4o-mini'));
$lang       = trim((string)($_POST['lang']        ?? 'en'));

// Validar língua
$validLangs = ['en','pt','es','fr','de','zh'];
if (!in_array($lang, $validLangs, true)) $lang = 'en';

// ── Carregar ground truth ─────────────────────────────────────────────────────
$gtPath      = __DIR__ . '/../data/ground_truth.json';
$groundTruth = file_exists($gtPath)
    ? (json_decode(file_get_contents($gtPath), true) ?? [])
    : [];

$item = null;
foreach ($groundTruth as $q) {
    if ((int)$q['id'] === $questionId) { $item = $q; break; }
}

if (!$item) {
    echo json_encode(['error' => "Pergunta #{$questionId} não encontrada."]);
    exit;
}

// ── Verificar API key ─────────────────────────────────────────────────────────
if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '') {
    echo json_encode(['error' => 'OPENAI_API_KEY não configurada.']);
    exit;
}

// ── Carregar manual ────────────────────────────────────────────────────────────
try {
    $db   = new Database();
    $pdo  = $db->getConnection();
    $stmt = $pdo->query('SELECT section_name, subsection_name, content FROM manual_sections ORDER BY id ASC');
    $allChunks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    echo json_encode(['error' => 'DB: ' . $e->getMessage()]);
    exit;
}

if (empty($allChunks)) {
    echo json_encode(['error' => 'Manual não importado.']);
    exit;
}

// ── Gerar resposta ─────────────────────────────────────────────────────────────
$question = (string)($item['question'] ?? '');
$section  = (string)($item['section']  ?? '');
$keywords = (array) ($item['expected_keywords'] ?? []);

try {
    $openai = new OpenAIClient();
    $r      = $openai->generateAnswerTimed($question, $section, $allChunks, $model, $lang);
    $answer = $r['answer'];
    $genMs  = $r['generation_ms'];

    // Score: % de keywords encontradas
    // Estratégia: verificar no original E na tradução inglesa, ficar com o melhor resultado.
    // Muitos termos técnicos (NTRIP, caster, stream) aparecem igual em qualquer língua,
    // e a tradução ajuda a encontrar palavras genéricas como "data" → "dados".
    $textsToCheck = [mb_strtolower($answer, 'UTF-8')];
    if ($lang !== 'en' && !empty($keywords)) {
        $translated = $openai->translateToEnglish($answer);
        if ($translated !== '' && $translated !== $answer) {
            $textsToCheck[] = mb_strtolower($translated, 'UTF-8');
        }
    }

    $matched = [];
    foreach ($keywords as $kw) {
        $kwLower = mb_strtolower($kw, 'UTF-8');
        foreach ($textsToCheck as $text) {
            if (mb_strpos($text, $kwLower) !== false) {
                $matched[] = $kw;
                break; // já encontrou esta keyword, passar para a próxima
            }
        }
    }
    $score = count($keywords) > 0
        ? round(count($matched) / count($keywords) * 100, 1)
        : 0.0;
    $pass = $score >= 60.0;

    echo json_encode([
        'id'             => (int)$item['id'],
        'question'       => $question,
        'section'        => $section,
        'keywords'       => $keywords,
        'matched'        => $matched,
        'model'          => $model,
        'lang'           => $lang,
        'answer'         => $answer,
        'generation_ms'  => $genMs,
        'score'          => $score,
        'pass'           => $pass,
        'notes'          => (string)($item['notes'] ?? ''),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {
    echo json_encode([
        'id'       => (int)$item['id'],
        'question' => $question,
        'lang'     => $lang,
        'model'    => $model,
        'error'    => $e->getMessage(),
        'pass'     => false,
        'score'    => 0.0,
        'answer'   => 'Erro: ' . $e->getMessage(),
        'generation_ms' => 0,
        'keywords' => $keywords,
        'matched'  => [],
        'notes'    => '',
    ], JSON_UNESCAPED_UNICODE);
}
