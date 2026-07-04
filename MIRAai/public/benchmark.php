<?php

declare(strict_types=1);

/**
 * Benchmark — compara múltiplos modelos LLM na mesma pergunta e regista tempos.
 * Acede via: /benchmark.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Lang.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/OpenAIClient.php';
require_once __DIR__ . '/../src/ManualSearch.php';
require_once __DIR__ . '/../src/BenchmarkLogger.php';
require_once __DIR__ . '/../src/Markdown.php';
Lang::init();

define('LOG_PATH', __DIR__ . '/../storage/benchmark_log.csv');

// Perguntas de teste predefinidas (para facilitar testes repetíveis)
$presetQuestions = [
    'What is MIRACaster used for?',
    'How do I add a new mountpoint in MIRACaster?',
    'What is MIRAConverter used for?',
    'How do I request a new user account?',
    'What parameters are needed for a customized download?',
    'What is the GNSS data flow in MIRAnet?',
    'What does the Advanced Tools section contain?',
    'How do I log in to the registered user interface?',
];

// Modelos OpenAI disponíveis para testar
$allModels = [
    'gpt-4o-mini'   => 'GPT-4o Mini',
    'gpt-4o'        => 'GPT-4o',
    'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
    'gpt-4-turbo'   => 'GPT-4 Turbo',
];

$logger = new BenchmarkLogger(LOG_PATH);

// ─── Ações POST ──────────────────────────────────────────────────────────────

$action  = $_POST['action'] ?? '';
$results = [];
$errors  = [];

// Limpar log
if ($action === 'clear_log') {
    $logger->clear();
    header('Location: benchmark.php');
    exit;
}

// Download CSV
if (isset($_GET['download']) && file_exists(LOG_PATH)) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="benchmark_' . date('Ymd_His') . '.csv"');
    readfile(LOG_PATH);
    exit;
}

// Correr benchmark
if ($action === 'run') {
    $question       = trim((string) ($_POST['question'] ?? ''));
    $section        = trim((string) ($_POST['section']  ?? ''));
    $selectedModels = (array) ($_POST['models'] ?? []);
    $responseLang   = trim((string)($_POST['response_lang'] ?? Lang::current()));

    if ($question === '') {
        $errors[] = Lang::t('bench_err_empty_q');
    } elseif (empty($selectedModels)) {
        $errors[] = Lang::t('bench_err_no_models');
    } else {
        // ── 1. Carregar manual COMPLETO (full-context, igual ao assistente) ──
        $allChunks   = [];
        $searchMode  = 'full-context';
        $retrievalMs = 0.0;

        try {
            $db     = new Database();
            $pdo    = $db->getConnection();

            $t0 = microtime(true);
            $stmt = $pdo->query('SELECT section_name, subsection_name, content FROM manual_sections ORDER BY id ASC');
            $allChunks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $retrievalMs = round((microtime(true) - $t0) * 1000, 1);

        } catch (Throwable $e) {
            $errors[] = Lang::t('bench_err_retrieval') . $e->getMessage();
        }

        // ── 2. Geração por modelo ──
        if (empty($errors)) {
            foreach ($selectedModels as $modelKey) {
                $modelKey = (string) $modelKey;
                if (!isset($allModels[$modelKey])) {
                    continue;
                }

                $entry = [
                    'model'        => $modelKey,
                    'question'     => $question,
                    'section'      => $section,
                    'search_mode'  => $searchMode,
                    'retrieval_ms' => $retrievalMs,
                    'chunks'       => $allChunks,
                ];

                try {
                    $openaiGen = new OpenAIClient();
                    $r = $openaiGen->generateAnswerTimed($question, $section, $allChunks, $modelKey, $responseLang);

                    $entry['answer']            = $r['answer'];
                    $entry['generation_ms']     = $r['generation_ms'];
                    $entry['prompt_tokens']     = $r['prompt_tokens'];
                    $entry['completion_tokens'] = $r['completion_tokens'];
                    $entry['total_tokens']      = $r['total_tokens'];
                } catch (Throwable $e) {
                    $entry['answer']            = 'Exceção: ' . $e->getMessage();
                    $entry['generation_ms']     = 0.0;
                    $entry['prompt_tokens']     = 0;
                    $entry['completion_tokens'] = 0;
                    $entry['total_tokens']      = 0;
                }

                $entry['total_ms'] = round($retrievalMs + $entry['generation_ms'], 1);
                $entry['entry_id'] = $logger->append($entry);
                $results[]         = $entry;
            }
        }
    }
}

$logEntries = $logger->readAll();
$hasLog     = $logEntries !== [];

?>
<!DOCTYPE html>
<html lang="<?= Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Lang::t('bench_title') ?> — MIRAai</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* ── Benchmark extras ── */
        .bench-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        @media(max-width:640px){ .bench-grid{ grid-template-columns:1fr; } }

        .model-list { display: flex; flex-direction: column; gap: 0.6rem; }
        .model-check { display: flex; align-items: center; gap: 0.6rem; cursor: pointer; font-size: 0.9rem; }
        .model-check input[type=checkbox] { width: 1rem; height: 1rem; accent-color: var(--accent); cursor: pointer; }
        .model-check .model-label { color: var(--text); }
        .model-check .model-sub   { color: var(--text-muted); font-size: 0.78rem; }

        .preset-list { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
        .preset-btn  { background: var(--surface); border: 1px solid var(--border); color: var(--text-muted);
                       font: inherit; font-size: 0.8rem; padding: 0.3rem 0.7rem; border-radius: 20px;
                       cursor: pointer; transition: border-color 0.15s, color 0.15s; }
        .preset-btn:hover { border-color: var(--accent); color: var(--accent); }

        /* Resultados desta execução */
        .run-results { display: flex; flex-direction: column; gap: 1rem; }
        .result-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 1.25rem; }
        .result-header { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem; }
        .model-name  { font-weight: 700; font-size: 0.95rem; }
        .time-pill   { background: rgba(61,214,195,0.15); color: var(--accent); font-size: 0.8rem;
                       padding: 0.2rem 0.6rem; border-radius: 20px; font-weight: 600; }
        .time-pill--slow { background: rgba(240,113,120,0.15); color: var(--danger); }
        .tokens-info { color: var(--text-muted); font-size: 0.78rem; }
        .retrieval-badge { background: rgba(100,120,200,0.15); color: #8eb4f8; font-size: 0.78rem;
                           padding: 0.2rem 0.55rem; border-radius: 20px; }
        .answer-text { font-size: 0.88rem; line-height: 1.6; color: var(--text); word-break: break-word; }
        .answer-text p { margin: 0.4rem 0; }
        .answer-text ul, .answer-text ol { margin: 0.4rem 0 0.4rem 1.25rem; padding: 0; }
        .answer-text li { margin-bottom: 0.2rem; }
        .answer-text h1,.answer-text h2,.answer-text h3 { margin: 0.6rem 0 0.3rem; font-size: 0.95rem; }
        .answer-text code { background: var(--surface); padding: 0.1em 0.35em; border-radius: 4px; font-size: 0.85em; }
        .answer-text pre { background: var(--surface); padding: 0.75rem; border-radius: 6px; overflow-x: auto; margin: 0.5rem 0; }
        .answer-text pre code { background: none; padding: 0; }
        .answer-text blockquote { border-left: 3px solid var(--accent); margin: 0.5rem 0; padding-left: 0.75rem; color: var(--text-muted); }
        .no-api-warning { background: rgba(240,113,120,0.1); border: 1px solid rgba(240,113,120,0.3);
                          color: var(--danger); padding: 0.75rem 1rem; border-radius: var(--radius-sm);
                          font-size: 0.85rem; margin-bottom: 1rem; }

        /* Tabela de log */
        .log-table-wrap { overflow-x: auto; margin-top: 0; }
        table.log-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .log-table th { text-align: left; padding: 0.5rem 0.75rem; color: var(--text-muted);
                        border-bottom: 1px solid var(--border); white-space: nowrap; }
        .log-table td { padding: 0.45rem 0.75rem; border-bottom: 1px solid var(--border);
                        vertical-align: top; word-break: break-word; max-width: 260px; }
        .log-table tr:last-child td { border-bottom: none; }
        .log-table tr:hover td { background: rgba(255,255,255,0.03); }
        .ms-cell  { color: var(--accent); font-weight: 600; white-space: nowrap; }
        .model-cell { color: var(--text); font-weight: 600; white-space: nowrap; }
        .mode-sem { color: var(--accent);   font-size: 0.78rem; }
        .mode-lex { color: #8eb4f8;          font-size: 0.78rem; }
        .empty-log { color: var(--text-muted); font-size: 0.9rem; padding: 1rem 0; }

        .section-title { font-size: 1rem; font-weight: 700; margin: 0 0 1rem; }
        .divider { border: none; border-top: 1px solid var(--border); margin: 2rem 0; }
        .btn-row { display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; }
        .spinner { display:none; }
        form.running .spinner { display: inline-block; }
        form.running .btn-run-text { display: none; }
        @keyframes spin { to{ transform:rotate(360deg); } }
        .spin-icon { display:inline-block; animation: spin 0.8s linear infinite; }

        /* ── Rating buttons ── */
        .rating-row { display:flex; align-items:center; gap:0.5rem; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border); }
        .rating-label { font-size:0.8rem; color:var(--text-muted); }
        .btn-rate { background:var(--surface); border:1px solid var(--border); border-radius:20px;
                    padding:0.25rem 0.75rem; font-size:0.85rem; cursor:pointer; transition:all 0.15s; }
        .btn-rate:hover { border-color:var(--accent); }
        .btn-rate.active-up   { background:rgba(61,214,195,0.2); border-color:var(--accent); color:var(--accent); font-weight:700; }
        .btn-rate.active-down { background:rgba(240,113,120,0.2); border-color:var(--danger);  color:var(--danger);  font-weight:700; }
        .rating-saved { font-size:0.78rem; color:var(--text-muted); display:none; }

        /* ── Quality stats ── */
        .quality-grid { display:flex; flex-wrap:wrap; gap:1rem; margin-top:0.5rem; }
        .quality-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-sm);
                        padding:0.75rem 1.25rem; min-width:160px; }
        .quality-model { font-weight:700; font-size:0.88rem; margin-bottom:0.4rem; }
        .quality-bar-wrap { background:rgba(255,255,255,0.08); border-radius:20px; height:8px; overflow:hidden; margin:0.4rem 0; }
        .quality-bar { height:8px; border-radius:20px; background:var(--accent); transition:width 0.4s; }
        .quality-counts { font-size:0.78rem; color:var(--text-muted); }
        .quality-pct { font-size:1.1rem; font-weight:700; color:var(--accent); }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/topnav.php'; ?>

    <main class="main-wrap">
        <div class="hero" style="margin-bottom:1.5rem;">
            <h1><?= Lang::t('bench_title') ?></h1>
            <p><?= Lang::t('bench_subtitle') ?></p>
        </div>

        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $err): ?>
                <div class="no-api-warning"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === ''): ?>
            <div class="no-api-warning">
                <?= Lang::t('bench_no_api') ?>
            </div>
        <?php endif; ?>

        <!-- ── Formulário ── -->
        <div class="card" style="margin-bottom:1.5rem;">
            <form method="post" id="benchForm" onsubmit="this.classList.add('running')">
                <input type="hidden" name="action" value="run">

                <div class="bench-grid">
                    <!-- Coluna esquerda: pergunta -->
                    <div>
                        <p class="section-title"><?= Lang::t('bench_question_sec') ?></p>
                        <div class="form-group" style="margin-bottom:0.75rem;">
                            <label for="bench_question"><?= Lang::t('bench_question_label') ?></label>
                            <textarea name="question" id="bench_question" rows="3"
                                placeholder="<?= htmlspecialchars(Lang::t('bench_question_ph'), ENT_QUOTES, 'UTF-8') ?>"
                                required><?= htmlspecialchars((string)($_POST['question'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="form-group" style="margin-bottom:0.75rem;">
                            <label for="bench_section">
                                <?= Lang::t('bench_section_label') ?>
                                <span style="font-weight:400;color:var(--text-muted)"><?= Lang::t('bench_section_opt') ?></span>
                            </label>
                            <input type="text" name="section" id="bench_section" class="mock-input"
                                style="background:var(--surface);color:var(--text);border:1px solid var(--border);border-radius:var(--radius-sm);padding:0.6rem 0.9rem;font:inherit;width:100%;"
                                placeholder="<?= htmlspecialchars(Lang::t('bench_section_ph'), ENT_QUOTES, 'UTF-8') ?>"
                                value="<?= htmlspecialchars((string)($_POST['section'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div>
                            <label style="margin-bottom:0.4rem;"><?= Lang::t('bench_presets_label') ?></label>
                            <div class="preset-list">
                                <?php foreach ($presetQuestions as $pq): ?>
                                    <button type="button" class="preset-btn"
                                        onclick="document.getElementById('bench_question').value=<?= json_encode($pq, JSON_HEX_TAG | JSON_HEX_APOS) ?>">
                                        <?= htmlspecialchars($pq, ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Coluna direita: modelos + língua -->
                    <div>
                        <p class="section-title"><?= Lang::t('bench_models_sec') ?></p>
                        <div class="model-list">
                            <?php foreach ($allModels as $key => $label):
                                $checked = in_array($key, (array)($_POST['models'] ?? ['gpt-4o-mini']), true);
                            ?>
                                <label class="model-check">
                                    <input type="checkbox" name="models[]" value="<?= htmlspecialchars($key) ?>"
                                        <?= $checked ? 'checked' : '' ?>>
                                    <span>
                                        <span class="model-label"><?= htmlspecialchars($label) ?></span>
                                        <span class="model-sub"><?= Lang::t('bench_requires_api') ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <!-- Seletor de língua de resposta -->
                        <?php
                        $benchLangs = [
                            'en' => '🇬🇧 English',
                            'pt' => '🇵🇹 Português',
                            'es' => '🇪🇸 Español',
                            'fr' => '🇫🇷 Français',
                            'de' => '🇩🇪 Deutsch',
                            'zh' => '🇨🇳 中文',
                        ];
                        $curBenchLang = trim((string)($_POST['response_lang'] ?? Lang::current()));
                        ?>
                        <div style="margin-top:1.25rem;position:relative;" id="bench-lang-wrap">
                            <p class="section-title" style="margin-bottom:0.5rem;">Língua de resposta</p>
                            <button type="button" id="benchLangBtn"
                                    onclick="toggleBenchLang()"
                                    style="display:inline-flex;align-items:center;justify-content:space-between;
                                           gap:0.5rem;padding:0.4rem 0.85rem;border-radius:20px;font-size:0.85rem;
                                           font-weight:600;cursor:pointer;background:transparent;
                                           color:var(--text);border:1.5px solid var(--border);min-width:160px;
                                           transition:border-color 0.15s;">
                                <span id="bench-lang-label"><?= htmlspecialchars($benchLangs[$curBenchLang] ?? '🇬🇧 English') ?></span>
                                <span>▾</span>
                            </button>
                            <input type="hidden" name="response_lang" id="bench-lang-value" value="<?= htmlspecialchars($curBenchLang) ?>">
                            <div id="benchLangMenu"
                                 style="display:none;position:absolute;top:calc(100% + 4px);left:0;z-index:100;
                                        background:var(--bg-elevated);border:1px solid var(--border);
                                        border-radius:var(--radius-sm);padding:0.4rem 0;min-width:170px;
                                        box-shadow:0 8px 24px rgba(0,0,0,0.45);">
                                <?php foreach ($benchLangs as $lc => $ll): ?>
                                    <div onclick="selectBenchLang('<?= $lc ?>','<?= htmlspecialchars($ll, ENT_QUOTES) ?>')"
                                         style="display:flex;align-items:center;gap:0.55rem;padding:0.45rem 1rem;
                                                font-size:0.85rem;cursor:pointer;transition:background 0.1s;
                                                <?= $lc === $curBenchLang ? 'color:var(--accent);font-weight:700;' : 'color:var(--text-muted);' ?>"
                                         onmouseover="this.style.background='rgba(255,255,255,0.06)'"
                                         onmouseout="this.style.background=''">
                                        <?= $ll ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top:1.25rem;">
                    <button type="submit" class="btn btn--primary">
                        <span class="btn-run-text"><?= Lang::t('bench_run_btn') ?></span>
                        <span class="spinner"><span class="spin-icon">⟳</span> <?= Lang::t('bench_processing') ?></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Resultados desta execução ── -->
        <?php if (!empty($results)): ?>
            <div class="card" style="margin-bottom:1.5rem;">
                <p class="section-title">
                    <?= Lang::t('bench_results_title') ?> — "<?= htmlspecialchars($results[0]['question'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                </p>

                <?php
                    $genTimes = array_filter(array_column($results, 'generation_ms'), fn($v) => $v > 0);
                    $minGen   = $genTimes ? min($genTimes) : 0;
                ?>

                <div class="run-results">
                    <?php foreach ($results as $r):
                        $genMs   = (float) ($r['generation_ms'] ?? 0);
                        $totalMs = (float) ($r['total_ms']      ?? 0);
                        $isSlow  = $genMs > 0 && $genMs > ($minGen * 3) && $genMs > 3000;
                        $tokens  = (int) ($r['total_tokens'] ?? 0);
                    ?>
                        <div class="result-card">
                            <div class="result-header">
                                <span class="model-name"><?= htmlspecialchars($allModels[$r['model']] ?? $r['model']) ?></span>

                                <span class="retrieval-badge">
                                    <?= Lang::t('bench_retrieval') ?> <?= number_format((float)($r['retrieval_ms'] ?? 0), 0) ?> ms
                                </span>

                                <span class="time-pill <?= $isSlow ? 'time-pill--slow' : '' ?>">
                                    <?= Lang::t('bench_generation') ?> <?= $genMs > 0 ? number_format($genMs, 0) . ' ms' : Lang::t('bench_nd') ?>
                                </span>

                                <span class="time-pill">
                                    <?= Lang::t('bench_total') ?> <?= number_format($totalMs, 0) ?> ms
                                </span>

                                <?php if ($tokens > 0): ?>
                                    <span class="tokens-info">
                                        <?= Lang::t('bench_tokens') ?> <?= number_format($tokens) ?>
                                        (↑<?= $r['prompt_tokens'] ?> ↓<?= $r['completion_tokens'] ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="answer-text"><?= Markdown::render((string)($r['answer'] ?? '')) ?></div>

                            <!-- Botões de rating -->
                            <?php $entryId = htmlspecialchars($r['entry_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            <?php if ($entryId !== ''): ?>
                            <div class="rating-row" id="rating-<?= $entryId ?>">
                                <span class="rating-label"><?= Lang::t('bench_rating_label') ?></span>
                                <button class="btn-rate" onclick="rateAnswer('<?= $entryId ?>', 'up', this)">👍</button>
                                <button class="btn-rate" onclick="rateAnswer('<?= $entryId ?>', 'down', this)">👎</button>
                                <span class="rating-saved" id="saved-<?= $entryId ?>"><?= Lang::t('bench_rating_saved') ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p style="margin-top:1rem;font-size:0.82rem;color:var(--text-muted);">
                    <?= Lang::t('bench_search_mode') ?>
                    <strong style="color:var(--text)"><?= htmlspecialchars($results[0]['search_mode'] ?? '') ?></strong>
                    · <?= count($results[0]['chunks'] ?? []) ?> <?= Lang::t('bench_chunks_used') ?>
                </p>

                <!-- Debug: primeiros chunks -->
                <?php $debugChunks = $results[0]['chunks'] ?? []; if (!empty($debugChunks)): ?>
                <details style="margin-top:0.75rem;">
                    <summary style="cursor:pointer;font-size:0.82rem;color:var(--text-muted);user-select:none;">
                        <?= Lang::t('bench_debug_chunks') ?>
                    </summary>
                    <div style="margin-top:0.75rem;display:flex;flex-direction:column;gap:0.5rem;">
                        <?php foreach (array_slice($debugChunks, 0, 5) as $i => $ch): ?>
                            <div style="background:var(--surface);border:1px solid var(--border);border-radius:6px;padding:0.75rem;font-size:0.8rem;">
                                <div style="display:flex;gap:0.5rem;align-items:center;margin-bottom:0.4rem;flex-wrap:wrap;">
                                    <strong style="color:var(--accent);">#<?= $i+1 ?></strong>
                                    <span style="color:var(--text);"><?= htmlspecialchars((string)($ch['section_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span style="color:var(--text-muted);">›</span>
                                    <span style="color:var(--text);"><?= htmlspecialchars((string)($ch['subsection_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div style="color:var(--text-muted);line-height:1.5;">
                                    <?= htmlspecialchars(mb_substr((string)($ch['content'] ?? ''), 0, 200, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>…
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($debugChunks) > 5): ?>
                            <p style="color:var(--text-muted);font-size:0.8rem;">… +<?= count($debugChunks) - 5 ?> more chunks (full manual)</p>
                        <?php endif; ?>
                    </div>
                </details>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <hr class="divider">

        <!-- ── Painel de Qualidade ── -->
        <?php $qualityStats = $logger->qualityStats(); if (!empty($qualityStats)): ?>
        <div class="card" style="margin-bottom:1.5rem;">
            <p class="section-title"><?= Lang::t('bench_quality_title') ?></p>
            <div class="quality-grid">
                <?php foreach ($qualityStats as $model => $s): ?>
                <div class="quality-card">
                    <div class="quality-model"><?= htmlspecialchars($allModels[$model] ?? $model) ?></div>
                    <div class="quality-pct"><?= $s['total'] > 0 ? $s['pct'] . '%' : '—' ?></div>
                    <div class="quality-bar-wrap">
                        <div class="quality-bar" style="width:<?= $s['pct'] ?>%"></div>
                    </div>
                    <div class="quality-counts">
                        👍 <?= $s['up'] ?> &nbsp; 👎 <?= $s['down'] ?> &nbsp; <?= Lang::t('bench_quality_rated') ?>: <?= $s['total'] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ── Log histórico ── -->
        <div class="card">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem;">
                <p class="section-title" style="margin:0;"><?= Lang::t('bench_history_title') ?></p>
                <div class="btn-row">
                    <?php if ($hasLog): ?>
                        <a href="benchmark.php?download=1" class="btn btn--ghost" style="font-size:0.85rem;">
                            <?= Lang::t('bench_download_csv') ?>
                        </a>
                        <form method="post" style="margin:0;"
                              onsubmit="return confirm(<?= json_encode(Lang::t('bench_clear_confirm'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>)">
                            <input type="hidden" name="action" value="clear_log">
                            <button type="submit" class="btn btn--ghost" style="font-size:0.85rem;color:var(--danger);">
                                <?= Lang::t('bench_clear_log') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$hasLog): ?>
                <p class="empty-log"><?= Lang::t('bench_no_results') ?></p>
            <?php else: ?>
                <div class="log-table-wrap">
                    <table class="log-table">
                        <thead>
                            <tr>
                                <th><?= Lang::t('bench_th_datetime') ?></th>
                                <th><?= Lang::t('bench_th_model') ?></th>
                                <th><?= Lang::t('bench_th_search') ?></th>
                                <th><?= Lang::t('bench_th_retrieval') ?></th>
                                <th><?= Lang::t('bench_th_generation') ?></th>
                                <th><?= Lang::t('bench_th_total') ?></th>
                                <th><?= Lang::t('bench_th_tokens') ?></th>
                                <th><?= Lang::t('bench_th_question') ?></th>
                                <th><?= Lang::t('bench_th_answer') ?></th>
                                <th><?= Lang::t('bench_th_rating') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logEntries as $row): ?>
                                <tr>
                                    <td style="white-space:nowrap;color:var(--text-muted);">
                                        <?= htmlspecialchars($row['timestamp'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="model-cell"><?= htmlspecialchars($row['model'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php $sm = $row['search_mode'] ?? ''; ?>
                                        <span class="<?= $sm === 'semantic' ? 'mode-sem' : 'mode-lex' ?>">
                                            <?= htmlspecialchars($sm, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="ms-cell"><?= htmlspecialchars($row['retrieval_ms'] ?? '0', ENT_QUOTES, 'UTF-8') ?> ms</td>
                                    <td class="ms-cell"><?= htmlspecialchars($row['generation_ms'] ?? '0', ENT_QUOTES, 'UTF-8') ?> ms</td>
                                    <td class="ms-cell"><?= htmlspecialchars($row['total_ms'] ?? '0', ENT_QUOTES, 'UTF-8') ?> ms</td>
                                    <td style="color:var(--text-muted);"><?= htmlspecialchars($row['total_tokens'] ?? '0', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($row['question'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td style="color:var(--text-muted);font-size:0.78rem;">
                                        <?= htmlspecialchars($row['answer_preview'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td style="text-align:center;font-size:1rem;">
                                        <?php
                                            $rating = $row['rating'] ?? '';
                                            if ($rating === 'up')        echo '👍';
                                            elseif ($rating === 'down')  echo '👎';
                                            else echo '<span style="color:var(--text-muted)">—</span>';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="color:var(--text-muted);font-size:0.8rem;margin-top:0.75rem;">
                    <?= count($logEntries) ?> <?= Lang::t('bench_n_results') ?> ·
                    <?= Lang::t('bench_logfile') ?> <code style="background:var(--surface);padding:0.1em 0.35em;border-radius:4px;">storage/benchmark_log.csv</code>
                </p>
            <?php endif; ?>
        </div>

        <p style="margin-top:1.5rem;">
            <a href="index.php" class="btn btn--ghost"><?= Lang::t('bench_back') ?></a>
        </p>
    </main>

    <footer class="site-footer">
        <?= Lang::t('footer_text') ?> · <a href="check.php"><?= Lang::t('footer_status') ?></a>
    </footer>

    <script>
    function toggleBenchLang() {
        const menu = document.getElementById('benchLangMenu');
        const btn  = document.getElementById('benchLangBtn');
        const open = menu.style.display === 'none';
        menu.style.display = open ? 'block' : 'none';
        btn.style.borderColor = open ? 'var(--accent)' : 'var(--border)';
    }
    function selectBenchLang(code, label) {
        document.getElementById('bench-lang-label').textContent = label;
        document.getElementById('bench-lang-value').value = code;
        document.getElementById('benchLangMenu').style.display = 'none';
        document.getElementById('benchLangBtn').style.borderColor = 'var(--border)';
    }
    document.addEventListener('click', function(e) {
        const wrap = document.getElementById('bench-lang-wrap');
        if (wrap && !wrap.contains(e.target)) {
            document.getElementById('benchLangMenu').style.display = 'none';
            document.getElementById('benchLangBtn').style.borderColor = 'var(--border)';
        }
    });

    function rateAnswer(entryId, rating, btn) {
        var row = document.getElementById('rating-' + entryId);
        var btns = row.querySelectorAll('.btn-rate');
        var saved = document.getElementById('saved-' + entryId);

        btns.forEach(function(b) { b.classList.remove('active-up', 'active-down'); });
        btn.classList.add(rating === 'up' ? 'active-up' : 'active-down');

        var fd = new FormData();
        fd.append('entry_id', entryId);
        fd.append('rating', rating);

        fetch('rate.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    saved.style.display = 'inline';
                    setTimeout(function() { saved.style.display = 'none'; }, 2000);
                }
            })
            .catch(function() {});
    }
    </script>
</body>
</html>
