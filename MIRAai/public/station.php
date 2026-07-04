<?php
/**
 * Página mock — área Station (back-office).
 * Simula a configuração de uma estação GNSS com 4 subáreas (Basic, Equipment,
 * Communication, Logging). O assistente recebe esta secção via $pageContext.
 */

$tab = $_GET['tab'] ?? 'basic';
$tabs = [
    'basic'         => ['label' => 'Basic Information',     'context' => 'Station > Basic Information'],
    'equipment'     => ['label' => 'Equipment Information', 'context' => 'Station > Equipment Information'],
    'communication' => ['label' => 'Communication Info',    'context' => 'Station > Communication Info'],
    'logging'       => ['label' => 'Logging Information',   'context' => 'Station > Logging Information'],
];
if (!isset($tabs[$tab])) {
    $tab = 'basic';
}

$pageContext = $tabs[$tab]['context'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($tabs[$tab]['label']) ?> — MIRAnet (mock)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/topnav.php'; ?>

    <main class="main-wrap">
        <div class="page-head">
            <span class="breadcrumb">MIRAnet · Back-office</span>
            <h1>Station</h1>
            <p class="page-head__sub">Configuração da estação GNSS — <?= htmlspecialchars($tabs[$tab]['label']) ?>.</p>
        </div>

        <nav class="subtabs" aria-label="Subseções de Station">
            <?php foreach ($tabs as $key => $t): ?>
                <a href="station.php?tab=<?= urlencode($key) ?>"
                   class="subtab <?= $key === $tab ? 'subtab--active' : '' ?>">
                    <?= htmlspecialchars($t['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="card">
            <?php if ($tab === 'basic'): ?>
                <div class="form-group">
                    <label>Station name</label>
                    <input type="text" value="UBI-COVI-01" disabled class="mock-input">
                </div>
                <div class="form-grid">
                    <div class="form-group"><label>Latitude</label><input type="text" value="40.275550" disabled class="mock-input"></div>
                    <div class="form-group"><label>Longitude</label><input type="text" value="-7.504830" disabled class="mock-input"></div>
                </div>
                <div class="form-group">
                    <label>IGS log file (.log)</label>
                    <input type="text" value="ubicovi01_20260101.log" disabled class="mock-input">
                </div>
            <?php elseif ($tab === 'equipment'): ?>
                <div class="form-group">
                    <label>Receiver type</label>
                    <input type="text" value="Septentrio PolaRx5" disabled class="mock-input">
                </div>
                <div class="form-group">
                    <label>Receiver file extension</label>
                    <input type="text" value=".sbf (Septentrio uncompressed)" disabled class="mock-input">
                </div>
                <div class="form-group">
                    <label>Antenna model</label>
                    <input type="text" value="LEIAR25.R4 LEIT" disabled class="mock-input">
                </div>
            <?php elseif ($tab === 'communication'): ?>
                <div class="form-group">
                    <label>Connection type</label>
                    <input type="text" value="TCP/IP" disabled class="mock-input">
                </div>
                <div class="form-group">
                    <label>Port</label>
                    <input type="text" value="28785" disabled class="mock-input">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Hourly observation interval</label>
                    <input type="text" value="1 s" disabled class="mock-input">
                </div>
                <div class="form-group">
                    <label>Daily observation interval</label>
                    <input type="text" value="30 s" disabled class="mock-input">
                </div>
            <?php endif; ?>

            <p class="mock-hint">Página de demonstração. Carrega no botão flutuante para perguntares ao assistente sobre <strong><?= htmlspecialchars($tabs[$tab]['label']) ?></strong>.</p>
        </div>
    </main>

    <footer class="site-footer">MIRAai.net — assistente alimentado pelo manual oficial · <a href="check.php">Estado do sistema</a></footer>
    <?php include __DIR__ . '/includes/chat-launcher.php'; ?>
</body>
</html>
