<?php

declare(strict_types=1);

/**
 * stream.php — Endpoint SSE para streaming de respostas OpenAI.
 *
 * Aceita POST com: question, section, llm_model, response_lang
 * Devolve Server-Sent Events:
 *   data: {"token":"..."}        ← fragmento de texto
 *   data: {"done":true}          ← fim do stream
 *   data: {"error":"..."}        ← erro
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Lang.php';
require_once __DIR__ . '/../src/Database.php';

// ── Headers SSE ────────────────────────────────────────────────────────────
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store');
header('X-Accel-Buffering: no');          // Desativa buffering no nginx
header('Access-Control-Allow-Origin: *'); // Permite fetch() da mesma origem

// Desligar output buffering completamente
while (ob_get_level() > 0) {
    ob_end_clean();
}
set_time_limit(180);

/** Envia um evento SSE e faz flush imediato */
function sseEvent(array $data): void
{
    echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
    if (ob_get_level() > 0) ob_flush();
    flush();
}

// ── Parâmetros ─────────────────────────────────────────────────────────────
Lang::init();

$question     = trim((string) ($_POST['question']      ?? ''));
$section      = trim((string) ($_POST['section']       ?? ''));
$model        = trim((string) ($_POST['llm_model']     ?? 'gpt-4o-mini'));
$responseLang = trim((string) ($_POST['response_lang'] ?? Lang::current()));

if ($question === '') {
    sseEvent(['error' => 'Empty question.']);
    exit;
}

if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '') {
    sseEvent(['error' => 'OPENAI_API_KEY not configured.']);
    exit;
}

// ── Carregar manual completo ────────────────────────────────────────────────
try {
    $db   = new Database();
    $pdo  = $db->getConnection();
    $stmt = $pdo->query('SELECT section_name, subsection_name, content FROM manual_sections ORDER BY id ASC');
    $allChunks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    sseEvent(['error' => 'DB error: ' . $e->getMessage()]);
    exit;
}

if (empty($allChunks)) {
    sseEvent(['error' => 'Manual not imported. Go to import.php.']);
    exit;
}

// ── Construir prompt (igual ao OpenAIClient::generateAnswerTimed) ────────────
$langNames = [
    'pt' => 'European Portuguese',
    'en' => 'English',
    'es' => 'Spanish',
    'fr' => 'French',
    'de' => 'German',
    'zh' => 'Simplified Chinese',
];

$contextText = '';
foreach ($allChunks as $row) {
    $sec    = trim((string) ($row['section_name']    ?? ''));
    $sub    = trim((string) ($row['subsection_name'] ?? ''));
    $header = $sec;
    if ($sub !== '' && $sub !== $sec) {
        $header .= ' > ' . $sub;
    }
    $contextText .= "[{$header}]\n" . trim((string) ($row['content'] ?? '')) . "\n\n";
}

$sectionLine = trim($section) !== ''
    ? "The user is currently viewing the MIRAnet back-office page: \"{$section}\".\n"
      . "Prioritize information that belongs to this section.\n"
    : "No page context was provided.\n";

if ($responseLang !== 'auto' && isset($langNames[$responseLang])) {
    $langName    = $langNames[$responseLang];
    $langRule    = "ALWAYS reply in {$langName}, regardless of the language of the question.";
    $notFoundMsg = match($responseLang) {
        'pt' => 'Esta informação não está disponível no manual.',
        'es' => 'Esta información no está disponible en el manual.',
        'fr' => "Cette information n'est pas disponible dans le manuel.",
        'de' => 'Diese Information ist im Handbuch nicht verfügbar.',
        'zh' => '手册中没有此信息。',
        default => 'This information is not available in the manual.',
    };
} else {
    $langRule    = "ALWAYS reply in the SAME LANGUAGE as the user's question.";
    $notFoundMsg = 'Reply only with "Esta informação não está disponível no manual." or "This information is not available in the manual."';
}

$system = <<<SYS
You are a helpful technical assistant for MIRAnet, a web platform for managing GNSS stations.
The COMPLETE reference manual is provided below.

PAGE CONTEXT:
{$sectionLine}
RULES:
1. Search the ENTIRE manual carefully.
2. Prefer manual content — cite sections used in square brackets, e.g. [Station > Equipment Information].
3. LANGUAGE: {$langRule}
4. When the manual directly answers the question: give that answer with citations.
5. When the manual partially covers the topic: give all related information and clarify what is and is not explicitly documented.
6. When the question is about a MIRAnet operation not explicitly in the manual: answer based on your knowledge of MIRAnet and GNSS platforms, clearly marking it as "Note: this is not in the manual" so the user knows.
7. Only reply with "{$notFoundMsg}" if neither the manual nor general GNSS/MIRAnet knowledge can help at all.
8. You have access to the conversation history. Use it to understand follow-up questions and pronouns like "it", "that", "this section", etc.

MANUAL CONTENT (each excerpt prefixed by [Section > Subsection]):
{$contextText}
SYS;

// ── Histórico de conversa ───────────────────────────────────────────────────
$historyRaw = trim((string) ($_POST['history'] ?? '[]'));
$history    = [];

if ($historyRaw !== '' && $historyRaw !== '[]') {
    $decoded = json_decode($historyRaw, true);
    if (is_array($decoded)) {
        $allowedRoles = ['user', 'assistant'];
        foreach ($decoded as $msg) {
            if (
                isset($msg['role'], $msg['content'])
                && in_array($msg['role'], $allowedRoles, true)
                && is_string($msg['content'])
                && mb_strlen($msg['content'], 'UTF-8') <= 4000
            ) {
                $history[] = [
                    'role'    => $msg['role'],
                    'content' => $msg['content'],
                ];
            }
        }
        // Máximo 8 mensagens (4 trocas) para não exceder tokens
        if (count($history) > 8) {
            $history = array_slice($history, -8);
        }
    }
}

// ── Montar array de mensagens: system + histórico + pergunta atual ───────────
$messages   = [['role' => 'system', 'content' => $system]];
$messages   = array_merge($messages, $history);
$messages[] = ['role' => 'user', 'content' => $question];

$payload = json_encode([
    'model'    => $model,
    'stream'   => true,
    'messages' => $messages,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

if ($payload === false) {
    sseEvent(['error' => 'JSON encode failed.']);
    exit;
}

// ── CURL com stream ─────────────────────────────────────────────────────────
$buffer = '';

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . OPENAI_API_KEY,
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_TIMEOUT, 180);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);

// Processa cada chunk SSE conforme chega
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) use (&$buffer): int {
    $buffer .= $data;

    // Processar linhas completas
    while (($pos = strpos($buffer, "\n")) !== false) {
        $line   = substr($buffer, 0, $pos);
        $buffer = substr($buffer, $pos + 1);
        $line   = rtrim($line, "\r");

        if (!str_starts_with($line, 'data: ')) {
            continue;
        }

        $json = substr($line, 6);

        if ($json === '[DONE]') {
            sseEvent(['done' => true]);
            return strlen($data);
        }

        $chunk   = json_decode($json, true);
        $token   = $chunk['choices'][0]['delta']['content'] ?? null;

        if ($token !== null && $token !== '') {
            sseEvent(['token' => $token]);
        }

        // Verificar erro da API
        if (isset($chunk['error'])) {
            sseEvent(['error' => $chunk['error']['message'] ?? 'API error']);
            return strlen($data);
        }
    }

    return strlen($data);
});

$execResult = curl_exec($ch);
$httpCode   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError  = curl_error($ch);
curl_close($ch);

if ($execResult === false || $curlError !== '') {
    sseEvent(['error' => 'cURL error: ' . $curlError]);
} elseif ($httpCode >= 400) {
    sseEvent(['error' => "HTTP {$httpCode} from OpenAI API"]);
}

// Garantir evento de done mesmo que OpenAI não o tenha enviado
sseEvent(['done' => true]);
