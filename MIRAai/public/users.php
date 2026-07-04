<?php
/** Página mock — Users. */
$pageContext = 'Users';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users — MIRAnet (mock)</title>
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
            <h1>Users</h1>
            <p class="page-head__sub">Gestão de utilizadores e permissões.</p>
        </div>

        <div class="card">
            <table class="mock-table">
                <thead>
                    <tr><th>Username</th><th>Role</th><th>Last login</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <tr><td>cbarrico</td><td>Admin</td><td>2026-05-02 09:14</td><td>Active</td></tr>
                    <tr><td>rfernandes</td><td>Operator</td><td>2026-05-02 08:55</td><td>Active</td></tr>
                    <tr><td>visitor</td><td>Read-only</td><td>2026-04-29 17:21</td><td>Disabled</td></tr>
                </tbody>
            </table>
            <p class="mock-hint">Página de demonstração. Pergunta ao assistente, por exemplo: <em>"Que permissões tem um Operator?"</em></p>
        </div>
    </main>

    <footer class="site-footer">MIRAai.net — assistente alimentado pelo manual oficial · <a href="check.php">Estado do sistema</a></footer>
    <?php include __DIR__ . '/includes/chat-launcher.php'; ?>
</body>
</html>
