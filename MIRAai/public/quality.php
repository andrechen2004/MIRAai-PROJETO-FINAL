<?php
/** Página mock — Quality Control. */
$pageContext = 'Quality Control';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quality Control — MIRAnet (mock)</title>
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
            <h1>Quality Control</h1>
            <p class="page-head__sub">Indicadores de qualidade dos dados GNSS recebidos.</p>
        </div>

        <div class="card">
            <table class="mock-table">
                <thead>
                    <tr><th>Station</th><th>Date</th><th>Completeness</th><th>Multipath</th><th>Cycle slips</th></tr>
                </thead>
                <tbody>
                    <tr><td>UBI-COVI-01</td><td>2026-05-02</td><td>99.4%</td><td>0.21 m</td><td>3</td></tr>
                    <tr><td>UBI-COVI-02</td><td>2026-05-02</td><td>97.8%</td><td>0.34 m</td><td>11</td></tr>
                    <tr><td>SEGAL-LIS-04</td><td>2026-05-02</td><td>100%</td><td>0.18 m</td><td>0</td></tr>
                </tbody>
            </table>
            <p class="mock-hint">Página de demonstração. Pergunta ao assistente, por exemplo: <em>"O que significa multipath neste contexto?"</em></p>
        </div>
    </main>

    <footer class="site-footer">MIRAai.net — assistente alimentado pelo manual oficial · <a href="check.php">Estado do sistema</a></footer>
    <?php include __DIR__ . '/includes/chat-launcher.php'; ?>
</body>
</html>
