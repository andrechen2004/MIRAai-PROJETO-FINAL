<?php

declare(strict_types=1);

/**
 * search.php — versão "clássica" de pergunta única (POST tradicional, sem streaming).
 *
 * Ao contrário do index.php + stream.php (chat com SSE), aqui é um formulário
 * normal: submete, o PHP espera a resposta completa da OpenAI e só depois
 * renderiza a página. Fica como alternativa mais simples e serve de página de
 * resultado com o botão de feedback (👍/👎) que grava em feedback.php.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Lang.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/OpenAIClient.php';
require_once __DIR__ . '/../src/ManualSearch.php';
require_once __DIR__ . '/../src/Markdown.php';
Lang::init();

$question     = trim((string) ($_POST['question']      ?? ''));
$section      = trim((string) ($_POST['section']       ?? ''));
$llmModel     = trim((string) ($_POST['llm_model']     ?? 'gpt-4o-mini'));
$responseLang = trim((string) ($_POST['response_lang'] ?? 'auto'));
if (mb_strlen($section, 'UTF-8') > 120) {
    $section = mb_substr($section, 0, 120, 'UTF-8');
}
// Validar língua
$validLangs = ['auto','pt','en','es','fr','de','zh'];
if (!in_array($responseLang, $validLangs, true)) {
    $responseLang = 'auto';
}

$aiAnswer  = '';
$pageError = null;

try {
    $db     = new Database();
    $pdo    = $db->getConnection();
    $openai = new OpenAIClient();

    // Carregar o manual COMPLETO — igual a colar o manual no ChatGPT
    $stmt    = $pdo->query('SELECT section_name, subsection_name, content FROM manual_sections ORDER BY id ASC');
    $allChunks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($allChunks)) {
        $aiAnswer = 'O manual ainda não foi importado. Vai a import.php e importa o ficheiro DOCX.';
    } elseif ($question !== '') {
        $r        = $openai->generateAnswerTimed($question, $section, $allChunks, $llmModel, $responseLang);
        $aiAnswer = $r['answer'];
    }

} catch (Throwable $e) {
    $pageError = $e->getMessage();
    $aiAnswer  = 'Não foi possível concluir o pedido. Vê a mensagem de erro abaixo.';
}

if ($pageError === null && trim($aiAnswer) === '') {
    $aiAnswer = 'Sem resposta. Verifica se o servidor está a correr.';
}

?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resposta — MIRAai.net</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .feedback-row { display:flex; align-items:center; gap:0.5rem; margin-top:1rem; padding-top:0.75rem; border-top:1px solid var(--border); }
        .feedback-label { font-size:0.85rem; color:var(--text-muted); }
        .btn-feedback { background:var(--surface); border:1px solid var(--border); border-radius:20px;
                        padding:0.3rem 0.9rem; font-size:0.9rem; cursor:pointer; transition:all 0.15s; }
        .btn-feedback:hover { border-color:var(--accent); }
        .btn-feedback.active-up   { background:rgba(61,214,195,0.2); border-color:var(--accent); font-weight:700; }
        .btn-feedback.active-down { background:rgba(240,113,120,0.2); border-color:var(--danger);  font-weight:700; }
        .feedback-saved { font-size:0.8rem; color:var(--accent); margin-left:0.25rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/topnav.php'; ?>

    <main class="main-wrap">
        <?php if ($pageError !== null): ?>
            <div class="card page-error" role="alert">
                <h2 class="page-error__title"><?= Lang::t('error_server') ?></h2>
                <p class="page-error__text"><?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="page-error__hint"><?= Lang::t('error_hint') ?></p>
            </div>
        <?php endif; ?>

        <div class="result-stack">
            <?php if ($section !== ''): ?>
                <div class="context-badge">
                    <?= Lang::t('context_label') ?> <?= htmlspecialchars($section, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="question-block card card--compact">
                <div class="label"><?= Lang::t('your_question') ?></div>
                <div class="text"><?= htmlspecialchars($question !== '' ? $question : '—') ?></div>
            </div>

            <div class="card answer-card">
                <h2><?= Lang::t('answer_title') ?> <span style="font-size:0.75rem;font-weight:400;color:var(--text-muted);margin-left:0.5rem;"><?= htmlspecialchars($llmModel, ENT_QUOTES, 'UTF-8') ?></span></h2>
                <div class="answer-body"><?= Markdown::render($aiAnswer) ?></div>

                <div class="feedback-row" id="feedback-row">
                    <span class="feedback-label"><?= Lang::t('feedback_label') ?></span>
                    <button class="btn-feedback" onclick="sendFeedback('up', this)"><?= Lang::t('feedback_yes') ?></button>
                    <button class="btn-feedback" onclick="sendFeedback('down', this)"><?= Lang::t('feedback_no') ?></button>
                    <span class="feedback-saved" id="feedback-saved"></span>
                </div>
            </div>

            <div class="back-row">
                <a href="<?= $section !== '' ? 'index.php?section=' . urlencode($section) : 'index.php' ?>"
                   class="btn btn--ghost"><?= Lang::t('back_btn') ?></a>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <?= Lang::t('footer_text') ?> · <a href="check.php"><?= Lang::t('footer_status') ?></a>
    </footer>
    <?php
        $pageContext = $section;
        include __DIR__ . '/includes/chat-launcher.php';
    ?>
    <script>
    var _feedbackData = {
        question: <?= json_encode($question, JSON_UNESCAPED_UNICODE) ?>,
        model:    <?= json_encode($llmModel, JSON_UNESCAPED_UNICODE) ?>,
        answer:   <?= json_encode(mb_substr($aiAnswer, 0, 300, 'UTF-8'), JSON_UNESCAPED_UNICODE) ?>
    };
    var _fbSavedYes = <?= json_encode(Lang::t('feedback_saved_yes'), JSON_UNESCAPED_UNICODE) ?>;
    var _fbSavedNo  = <?= json_encode(Lang::t('feedback_saved_no'),  JSON_UNESCAPED_UNICODE) ?>;

    function sendFeedback(rating, btn) {
        document.querySelectorAll('.btn-feedback').forEach(function(b) {
            b.classList.remove('active-up', 'active-down');
            b.disabled = true;
        });
        btn.classList.add(rating === 'up' ? 'active-up' : 'active-down');
        document.getElementById('feedback-saved').textContent = rating === 'up' ? _fbSavedYes : _fbSavedNo;

        var fd = new FormData();
        fd.append('rating',   rating);
        fd.append('question', _feedbackData.question);
        fd.append('model',    _feedbackData.model);
        fd.append('answer',   _feedbackData.answer);
        fetch('feedback.php', { method: 'POST', body: fd }).catch(function(){});
    }
    </script>
</body>
</html>
