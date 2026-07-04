<?php

declare(strict_types=1);

/**
 * Endpoint AJAX para guardar ratings de respostas do benchmark.
 * POST: entry_id, rating (up|down)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/BenchmarkLogger.php';

header('Content-Type: application/json; charset=utf-8');

$entryId = trim((string) ($_POST['entry_id'] ?? ''));
$rating  = trim((string) ($_POST['rating']   ?? ''));

if ($entryId === '' || !in_array($rating, ['up', 'down'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Parâmetros inválidos.']);
    exit;
}

$logPath = __DIR__ . '/../storage/benchmark_log.csv';
$logger  = new BenchmarkLogger($logPath);
$ok      = $logger->updateRating($entryId, $rating);

echo json_encode(['ok' => $ok]);
