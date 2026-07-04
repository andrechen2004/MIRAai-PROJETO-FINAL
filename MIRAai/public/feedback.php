<?php

declare(strict_types=1);

/**
 * Endpoint AJAX para guardar feedback do assistente.
 * POST: rating (up|down), question, model, answer
 */

header('Content-Type: application/json; charset=utf-8');

$rating   = trim((string) ($_POST['rating']   ?? ''));
$question = trim((string) ($_POST['question'] ?? ''));
$model    = trim((string) ($_POST['model']    ?? ''));
$answer   = trim((string) ($_POST['answer']   ?? ''));

if (!in_array($rating, ['up', 'down'], true) || $question === '') {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$logPath    = __DIR__ . '/../storage/feedback_log.csv';
$needsHeader = !file_exists($logPath) || filesize($logPath) === 0;

$fp = fopen($logPath, 'a');
if ($fp === false) {
    http_response_code(500);
    echo json_encode(['ok' => false]);
    exit;
}

if ($needsHeader) {
    fputcsv($fp, ['timestamp', 'model', 'rating', 'question', 'answer_preview']);
}

$preview = str_replace(["\r\n", "\r", "\n"], ' ', $answer);

fputcsv($fp, [
    date('Y-m-d H:i:s'),
    $model,
    $rating,
    $question,
    mb_substr($preview, 0, 200, 'UTF-8'),
]);

fclose($fp);

echo json_encode(['ok' => true]);
