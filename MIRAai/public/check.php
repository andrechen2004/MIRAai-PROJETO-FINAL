<?php

declare(strict_types=1);

/**
 * Diagnóstico rápido do sistema. Abre no browser: /check.php
 */
require_once __DIR__ . '/../config/config.php';

$checks = [];

// PHP
$checks[] = [
    'ok'     => version_compare(PHP_VERSION, '8.0.0', '>='),
    'label'  => 'PHP',
    'detail' => PHP_VERSION,
];

$checks[] = [
    'ok'     => extension_loaded('pdo_mysql'),
    'label'  => 'Extensão PDO MySQL',
    'detail' => extension_loaded('pdo_mysql') ? 'carregada' : 'em falta — ativa em php.ini',
];

$checks[] = [
    'ok'     => extension_loaded('curl'),
    'label'  => 'Extensão cURL',
    'detail' => extension_loaded('curl') ? 'carregada' : 'em falta',
];

$checks[] = [
    'ok'     => extension_loaded('mbstring'),
    'label'  => 'Extensão mbstring',
    'detail' => extension_loaded('mbstring') ? 'carregada' : 'em falta',
];

// MySQL
$dbOk = false;
$dbDetail = '';
try {
    require_once __DIR__ . '/../src/Database.php';
    $db = new Database();
    $n  = (int) $db->getConnection()->query('SELECT COUNT(*) FROM manual_sections')->fetchColumn();
    $dbOk    = true;
    $dbDetail = "Ligado. Manual carregado: {$n} chunk(s).";
} catch (Throwable $e) {
    $dbDetail = $e->getMessage();
}

$checks[] = [
    'ok'     => $dbOk,
    'label'  => 'Base de dados (mirai)',
    'detail' => $dbDetail,
];

// OpenAI API
$openaiOk     = false;
$openaiDetail = '';
$apiKey       = defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '';

if ($apiKey === '') {
    $openaiDetail = 'OPENAI_API_KEY não definida em config.php.';
} elseif (!extension_loaded('curl')) {
    $openaiDetail = 'cURL não disponível.';
} else {
    $ch = curl_init('https://api.openai.com/v1/models');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
    ]);
    $raw  = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200) {
        $openaiOk     = true;
        $model        = defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-4o-mini';
        $openaiDetail = 'API acessível. Modelo configurado: ' . $model;
    } elseif ($code === 401) {
        $openaiDetail = 'Chave inválida ou revogada. Verifica config.php.';
    } elseif ($code === 429) {
        $openaiDetail = 'Limite de pedidos atingido. Aguarda e tenta novamente.';
    } else {
        $j   = json_decode($raw, true);
        $msg = $j['error']['message'] ?? "HTTP {$code}";
        $openaiDetail = 'Erro: ' . $msg;
    }
}

$checks[] = [
    'ok'     => $openaiOk,
    'label'  => 'OpenAI API',
    'detail' => $openaiDetail,
];

$allOk = !in_array(false, array_column($checks, 'ok'), true);

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estado do sistema — MIRAai</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .check-list { list-style: none; padding: 0; margin: 0; }
        .check-list li { display: flex; gap: 0.75rem; align-items: flex-start; padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        .check-list li:last-child { border-bottom: none; }
        .check-ico { flex-shrink: 0; width: 1.5rem; height: 1.5rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; }
        .check-ico--ok  { background: rgba(61,214,195,0.25); color: var(--accent); }
        .check-ico--bad { background: rgba(240,113,120,0.2);  color: var(--danger); }
        .check-body strong { display: block; margin-bottom: 0.25rem; }
        .check-body small  { color: var(--text-muted); font-size: 0.85rem; word-break: break-word; }
        .banner-ok  { background: rgba(61,214,195,0.12); border: 1px solid rgba(61,214,195,0.35); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; }
        .banner-bad { background: rgba(240,113,120,0.1);  border: 1px solid rgba(240,113,120,0.35); padding: 1rem; border-radius: var(--radius-sm); margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="site-header__inner">
            <div class="brand">
                <div>
                    <a href="index.php" class="brand__name">MIRAai</a><span class="brand__domain">.net</span>
                    <div class="brand__tagline">Estado do sistema</div>
                </div>
            </div>
        </div>
    </header>

    <main class="main-wrap">
        <div class="hero" style="margin-bottom:1.5rem;">
            <h1>Verificação do sistema</h1>
            <p>Tudo a verde? O assistente está pronto a usar.</p>
        </div>

        <?php if ($allOk): ?>
            <div class="banner-ok">✓ Sistema operacional — MySQL e OpenAI API estão acessíveis.</div>
        <?php else: ?>
            <div class="banner-bad">⚠ Corrige os itens em vermelho e recarrega esta página (F5).</div>
        <?php endif; ?>

        <div class="card">
            <ul class="check-list">
                <?php foreach ($checks as $c): ?>
                    <li>
                        <span class="check-ico <?= $c['ok'] ? 'check-ico--ok' : 'check-ico--bad' ?>"><?= $c['ok'] ? '✓' : '!' ?></span>
                        <div class="check-body">
                            <strong><?= htmlspecialchars($c['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($c['detail'], ENT_QUOTES, 'UTF-8') ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <p style="margin-top:1.5rem;"><a href="index.php" class="btn btn--primary">Ir para o assistente</a></p>
    </main>

    <footer class="site-footer">MIRAai.net</footer>
</body>
</html>
