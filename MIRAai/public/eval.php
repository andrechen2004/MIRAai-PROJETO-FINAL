<?php
declare(strict_types=1);

/**
 * eval.php — Avaliação automática com ground truth (AJAX, uma pergunta por request).
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Lang.php';
Lang::init();

$GROUND_TRUTH_PATH = __DIR__ . '/../data/ground_truth.json';

$groundTruth = [];
if (file_exists($GROUND_TRUTH_PATH)) {
    $groundTruth = json_decode(file_get_contents($GROUND_TRUTH_PATH), true) ?? [];
}

$allLangs = [
    'en' => '🇬🇧 English',
    'pt' => '🇵🇹 Português',
    'es' => '🇪🇸 Español',
    'fr' => '🇫🇷 Français',
    'de' => '🇩🇪 Deutsch',
    'zh' => '🇨🇳 中文',
];
$langFlags    = ['en'=>'🇬🇧','pt'=>'🇵🇹','es'=>'🇪🇸','fr'=>'🇫🇷','de'=>'🇩🇪','zh'=>'🇨🇳'];
$defaultLangs = ['en'];
$rawLangs     = (array)($_POST['langs'] ?? $defaultLangs);
$selectedLangs = array_values(array_filter($rawLangs, fn($l) => isset($allLangs[$l])));
if (empty($selectedLangs)) $selectedLangs = $defaultLangs;

$selectedIds = array_map('intval', (array)($_POST['ids'] ?? array_column($groundTruth, 'id')));
$model       = trim((string)($_POST['model'] ?? 'gpt-4o-mini'));

$models = [
    'gpt-4o-mini'   => 'GPT-4o Mini',
    'gpt-4o'        => 'GPT-4o',
    'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
];
?>
<!DOCTYPE html>
<html lang="<?= Lang::current() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Avaliação Automática — MIRAai</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .eval-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem; }
        .eval-header h1 { font-size:1.4rem; font-weight:700; margin:0; }

        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:1rem; margin-bottom:1.5rem; }
        .stat-card { background:var(--bg-elevated); border:1px solid var(--border); border-radius:var(--radius-sm); padding:1rem 1.25rem; text-align:center; }
        .stat-value { font-size:1.8rem; font-weight:700; line-height:1; }
        .stat-value--pass  { color:var(--accent); }
        .stat-value--fail  { color:var(--danger); }
        .stat-value--score { color:#8eb4f8; }
        .stat-label { font-size:0.78rem; color:var(--text-muted); margin-top:0.3rem; }

        .accuracy-bar-wrap { background:rgba(255,255,255,0.06); border-radius:20px; height:10px; overflow:hidden; margin:0.5rem 0 0.25rem; }
        .accuracy-bar { height:10px; border-radius:20px; background:var(--accent); transition:width 0.4s ease; }

        .config-card { background:var(--bg-elevated); border:1px solid var(--border); border-radius:var(--radius); padding:1.25rem 1.5rem; margin-bottom:1.5rem; }
        .config-row  { display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end; }
        .config-field { display:flex; flex-direction:column; gap:0.4rem; }
        .config-field label { font-size:0.82rem; color:var(--text-muted); font-weight:600; }
        .config-field select { width:auto; min-width:160px; padding:0.5rem 0.8rem; }

        /* Language dropdown */
        #lang-dropdown label:has(input:checked) { color:var(--accent); }

        /* Per-language stats */
        .lang-stats-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:0.75rem; margin-bottom:1.5rem; }
        .lang-stat-card { background:var(--bg-elevated); border:1px solid var(--border); border-radius:var(--radius-sm); padding:0.75rem 1rem; }
        .lang-stat-bar-wrap { background:rgba(255,255,255,0.06); border-radius:20px; height:6px; margin:0.4rem 0; }
        .lang-stat-bar { height:6px; border-radius:20px; background:var(--accent); transition:width 0.4s; }
        .lang-stat-nums { font-size:0.78rem; color:var(--text-muted); }

        .eval-table-wrap { overflow-x:auto; }
        table.eval-table { width:100%; border-collapse:collapse; font-size:0.85rem; }
        .eval-table th { text-align:left; padding:0.5rem 0.75rem; color:var(--text-muted); border-bottom:1px solid var(--border); white-space:nowrap; }
        .eval-table td { padding:0.6rem 0.75rem; border-bottom:1px solid var(--border); vertical-align:top; }
        .eval-table tr:last-child td { border-bottom:none; }
        .eval-table tr:hover td { background:rgba(255,255,255,0.02); }

        .pass-badge { display:inline-flex; align-items:center; gap:0.3rem; font-weight:700; font-size:0.82rem; }
        .pass-badge--pass { color:var(--accent); }
        .pass-badge--fail { color:var(--danger); }

        .score-pill { display:inline-block; padding:0.15rem 0.55rem; border-radius:20px; font-size:0.8rem; font-weight:700; }
        .score-pill--high { background:rgba(61,214,195,0.15); color:var(--accent); }
        .score-pill--mid  { background:rgba(255,200,80,0.15);  color:#ffc850; }
        .score-pill--low  { background:rgba(240,113,120,0.15); color:var(--danger); }

        .kw-list  { display:flex; flex-wrap:wrap; gap:0.3rem; }
        .kw-tag   { font-size:0.75rem; padding:0.1rem 0.45rem; border-radius:20px; }
        .kw-tag--found   { background:rgba(61,214,195,0.15); color:var(--accent); }
        .kw-tag--missing { background:rgba(240,113,120,0.12); color:var(--danger); text-decoration:line-through; }

        .progress-wrap { margin:1rem 0; }
        .progress-bar-outer { background:rgba(255,255,255,0.06); border-radius:20px; height:8px; overflow:hidden; }
        .progress-bar-inner { height:8px; border-radius:20px; background:var(--accent); transition:width 0.3s; width:0%; }
        .progress-label { font-size:0.8rem; color:var(--text-muted); margin-top:0.3rem; }

        .btn-row { display:flex; gap:0.75rem; flex-wrap:wrap; align-items:center; }
        .section-title { font-size:1rem; font-weight:700; margin:0 0 1rem; }

        .row-loading td { opacity:0.5; }
        @keyframes pulse { 0%,100%{opacity:.4} 50%{opacity:1} }
        .row-loading td:first-child::after { content:'⟳'; display:inline-block; animation:pulse 1s infinite; margin-left:4px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/includes/topnav.php'; ?>

    <main class="main-wrap">

        <div class="eval-header">
            <div>
                <h1>📊 Avaliação Automática (Ground Truth)</h1>
                <p style="margin:0.25rem 0 0;color:var(--text-muted);font-size:0.9rem;">
                    <?= count($groundTruth) ?> perguntas · Passa se ≥ 60% das keywords estiverem na resposta
                </p>
            </div>
            <div class="btn-row" id="export-row" style="display:none;">
                <button type="button" class="btn btn--ghost" style="font-size:0.85rem;"
                        onclick="downloadEvalCSV()">⬇ Export CSV</button>
            </div>
        </div>

        <?php if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === ''): ?>
            <div class="no-api-warning">⚠ <strong>OPENAI_API_KEY</strong> não está definida em <code>config.php</code>.</div>
        <?php endif; ?>

        <!-- ── Configuração ── -->
        <div class="config-card">
            <div class="config-row">
                <!-- Modelo -->
                <div class="config-field">
                    <label for="eval-model">Modelo</label>
                    <select id="eval-model">
                        <?php foreach ($models as $k => $v): ?>
                            <option value="<?= $k ?>" <?= $model === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Línguas -->
                <div class="config-field" style="position:relative;">
                    <label>Línguas de resposta</label>
                    <button type="button" class="btn btn--ghost" id="lang-toggle-btn"
                            onclick="toggleLangDropdown()" style="font-size:0.85rem;min-width:160px;text-align:left;display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                        <span id="lang-btn-label"><?= implode('  ', array_map(fn($l) => ($langFlags[$l] ?? '') . ' ' . strtoupper($l), $selectedLangs)) ?></span>
                        <span>▾</span>
                    </button>
                    <div id="lang-dropdown" style="display:none;position:absolute;top:calc(100% + 4px);left:0;z-index:100;
                         background:var(--bg-elevated);border:1px solid var(--border);border-radius:var(--radius-sm);
                         padding:0.5rem 0;min-width:180px;box-shadow:0 8px 24px rgba(0,0,0,0.4);">
                        <div id="lang-list">
                        <?php foreach ($allLangs as $lCode => $lLabel): ?>
                            <label style="display:flex;align-items:center;gap:0.6rem;padding:0.45rem 1rem;
                                          cursor:pointer;font-size:0.85rem;transition:background 0.1s;"
                                   onmouseover="this.style.background='rgba(255,255,255,0.05)'"
                                   onmouseout="this.style.background=''">
                                <input type="checkbox" name="langs[]" value="<?= $lCode ?>"
                                       <?= in_array($lCode, $selectedLangs) ? 'checked' : '' ?>
                                       style="accent-color:var(--accent);width:15px;height:15px;"
                                       onchange="updateLangLabel()">
                                <?= $lLabel ?>
                            </label>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Perguntas -->
                <div class="config-field">
                    <label>Perguntas</label>
                    <div style="display:flex;gap:0.5rem;">
                        <button type="button" class="btn btn--ghost" style="font-size:0.82rem;"
                            onclick="selectAll(true)">Todas (<?= count($groundTruth) ?>)</button>
                        <button type="button" class="btn btn--ghost" style="font-size:0.82rem;"
                            onclick="selectAll(false)">Nenhuma</button>
                    </div>
                </div>

                <div style="margin-left:auto;display:flex;align-items:flex-end;">
                    <button type="button" class="btn btn--primary" id="btn-run" onclick="startEval()">
                        <span id="btn-run-text">▶ Correr Avaliação</span>
                        <span id="btn-run-spinner" style="display:none">⟳ A correr…</span>
                    </button>
                </div>
            </div>

            <!-- Lista de perguntas -->
            <div style="margin-top:1rem;display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:0.4rem;" id="question-list">
                <?php foreach ($groundTruth as $item): ?>
                    <label style="display:flex;align-items:flex-start;gap:0.5rem;cursor:pointer;font-size:0.82rem;color:var(--text-muted);padding:0.3rem 0;">
                        <input type="checkbox" class="q-cb" value="<?= (int)$item['id'] ?>"
                               <?= in_array((int)$item['id'], $selectedIds, true) ? 'checked' : '' ?>
                               style="margin-top:2px;accent-color:var(--accent);">
                        <span><strong style="color:var(--text)">#<?= $item['id'] ?></strong> <?= htmlspecialchars($item['question']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <!-- Barra de progresso -->
            <div class="progress-wrap" id="progress-wrap" style="display:none;">
                <div class="progress-bar-outer">
                    <div class="progress-bar-inner" id="progress-bar"></div>
                </div>
                <p class="progress-label" id="progress-label">A preparar…</p>
            </div>
        </div>

        <!-- ── Stats (atualizadas em tempo real) ── -->
        <div id="stats-section" style="display:none;">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value stat-value--pass" id="stat-pass">0</div>
                    <div class="stat-label">✅ Passou</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value stat-value--fail" id="stat-fail">0</div>
                    <div class="stat-label">❌ Falhou</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value stat-value--score" id="stat-acc">0%</div>
                    <div class="stat-label">Acurácia</div>
                    <div class="accuracy-bar-wrap">
                        <div class="accuracy-bar" id="stat-acc-bar" style="width:0%"></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color:var(--text)" id="stat-avg-score">0%</div>
                    <div class="stat-label">Score médio</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color:#8eb4f8" id="stat-gen-ms">— ms</div>
                    <div class="stat-label">Geração média</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color:var(--text-muted)" id="stat-total">0</div>
                    <div class="stat-label">Total testadas</div>
                </div>
            </div>

            <!-- Stats por língua -->
            <div class="lang-stats-grid" id="lang-stats-grid"></div>
        </div>

        <!-- ── Tabela de resultados ── -->
        <div id="results-section" style="display:none;">
            <div class="card">
                <p class="section-title" id="results-title">Resultados</p>
                <div class="eval-table-wrap">
                    <table class="eval-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Língua</th>
                                <th>Pergunta</th>
                                <th>Resultado</th>
                                <th>Score</th>
                                <th>Keywords</th>
                                <th>Tempo</th>
                                <th>Resposta</th>
                            </tr>
                        </thead>
                        <tbody id="results-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── Exportar no final ── -->
        <div id="export-bottom" style="display:none;margin-top:1.5rem;">
            <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:var(--radius);padding:1.25rem 1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                <div>
                    <div style="font-weight:700;font-size:1rem;">✅ Avaliação concluída</div>
                    <div style="font-size:0.85rem;color:var(--text-muted);margin-top:0.25rem;" id="export-summary-text"></div>
                </div>
                <button type="button" class="btn btn--primary" onclick="downloadEvalCSV()" style="font-size:0.95rem;padding:0.65rem 1.5rem;">
                    ⬇ Exportar CSV para relatório
                </button>
            </div>
        </div>

        <p style="margin-top:1.5rem;">
            <a href="index.php" class="btn btn--ghost">← Voltar ao assistente</a>
            <a href="benchmark.php" class="btn btn--ghost" style="margin-left:0.5rem;">⚡ Benchmark</a>
        </p>

    </main>

    <footer class="site-footer">MIRAai.net — avaliação automática · <a href="check.php">Estado do sistema</a></footer>

    <script>
    // ── Dados do ground truth (para JS) ──────────────────────────────────────
    const GROUND_TRUTH = <?= json_encode(
        array_map(fn($q) => [
            'id'       => (int)$q['id'],
            'question' => $q['question'],
            'keywords' => $q['expected_keywords'] ?? [],
        ], $groundTruth),
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
    ) ?>;

    const LANG_LABELS = <?= json_encode($allLangs, JSON_UNESCAPED_UNICODE) ?>;
    const LANG_FLAGS  = <?= json_encode($langFlags, JSON_UNESCAPED_UNICODE) ?>;

    let evalResults = [];

    // ── Língua dropdown ───────────────────────────────────────────────────────
    function toggleLangDropdown() {
        const dd = document.getElementById('lang-dropdown');
        dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
    }
    document.addEventListener('click', e => {
        const wrap = document.getElementById('lang-toggle-btn')?.closest('.config-field');
        if (wrap && !wrap.contains(e.target))
            document.getElementById('lang-dropdown').style.display = 'none';
    });
    function updateLangLabel() {
        const checked = [...document.querySelectorAll('#lang-list input:checked')];
        const btn = document.getElementById('lang-btn-label');
        btn.textContent = checked.length === 0
            ? 'Nenhuma'
            : checked.map(c => (LANG_FLAGS[c.value] || '') + ' ' + c.value.toUpperCase()).join('  ');
    }

    // ── Seleção de perguntas ──────────────────────────────────────────────────
    function selectAll(val) {
        document.querySelectorAll('.q-cb').forEach(cb => cb.checked = val);
    }

    // ── Correr avaliação (AJAX) ───────────────────────────────────────────────
    async function startEval() {
        const langs    = [...document.querySelectorAll('#lang-list input:checked')].map(c => c.value);
        const ids      = [...document.querySelectorAll('.q-cb:checked')].map(c => parseInt(c.value));
        const model    = document.getElementById('eval-model').value;

        if (langs.length === 0) { alert('Seleciona pelo menos uma língua.'); return; }
        if (ids.length   === 0) { alert('Seleciona pelo menos uma pergunta.'); return; }

        const total = langs.length * ids.length;
        evalResults = [];

        // UI: iniciar
        document.getElementById('btn-run').disabled = true;
        document.getElementById('btn-run-text').style.display = 'none';
        document.getElementById('btn-run-spinner').style.display = 'inline';
        document.getElementById('progress-wrap').style.display = 'block';
        document.getElementById('stats-section').style.display = 'block';
        document.getElementById('results-section').style.display = 'block';
        document.getElementById('export-row').style.display = 'none';
        document.getElementById('results-title').textContent =
            'Resultados — ' + document.getElementById('eval-model').selectedOptions[0].text;
        document.getElementById('results-tbody').innerHTML = '';
        updateStats();

        let done = 0;

        for (const lang of langs) {
            for (const id of ids) {
                updateProgress(done, total, lang, id);
                const result = await runOne(id, lang, model);
                evalResults.push(result);
                done++;
                appendRow(result);
                updateStats();
                updateProgress(done, total, lang, id);
            }
        }

        // UI: terminar
        document.getElementById('btn-run').disabled = false;
        document.getElementById('btn-run-text').style.display = 'inline';
        document.getElementById('btn-run-spinner').style.display = 'none';
        document.getElementById('progress-bar').style.width = '100%';
        document.getElementById('progress-label').textContent = `✅ Concluído — ${done} combinações testadas.`;
        document.getElementById('export-row').style.display = 'flex';

        // Mostrar bloco de exportar no fundo
        const r2 = evalResults;
        const pass2 = r2.filter(x => x.pass).length;
        const acc2  = r2.length > 0 ? (pass2 / r2.length * 100).toFixed(1) : 0;
        const avgMs2 = r2.length > 0 ? Math.round(r2.reduce((s,x)=>s+(parseFloat(x.generation_ms)||0),0)/r2.length) : 0;
        document.getElementById('export-summary-text').textContent =
            `${r2.length} respostas · ${pass2} passou · Acurácia ${acc2}% · Tempo médio ${avgMs2} ms`;
        document.getElementById('export-bottom').style.display = 'block';
        document.getElementById('export-bottom').scrollIntoView({ behavior: 'smooth' });
    }

    async function runOne(questionId, lang, model) {
        const fd = new FormData();
        fd.append('question_id', questionId);
        fd.append('lang', lang);
        fd.append('model', model);
        try {
            const resp = await fetch('eval_run.php', { method: 'POST', body: fd });
            const data = await resp.json();
            return data;
        } catch (e) {
            const q = GROUND_TRUTH.find(q => q.id === questionId);
            return {
                id: questionId, lang, model,
                question: q?.question || '?',
                keywords: q?.keywords || [],
                matched: [], score: 0, pass: false,
                answer: 'Erro de rede: ' + e.message,
                generation_ms: 0, notes: '', error: e.message
            };
        }
    }

    // ── Progresso ─────────────────────────────────────────────────────────────
    function updateProgress(done, total, lang, id) {
        const pct = total > 0 ? Math.round(done / total * 100) : 0;
        document.getElementById('progress-bar').style.width = pct + '%';
        const q = GROUND_TRUTH.find(q => q.id === id);
        document.getElementById('progress-label').textContent =
            `${done}/${total} — ${LANG_FLAGS[lang] || ''} ${(LANG_LABELS[lang] || lang)} · #${id} ${q?.question?.substring(0,50) || ''}…`;
    }

    // ── Stats ─────────────────────────────────────────────────────────────────
    function updateStats() {
        const r = evalResults;
        const total = r.length;
        const pass  = r.filter(x => x.pass).length;
        const fail  = total - pass;
        const acc   = total > 0 ? (pass / total * 100).toFixed(1) : 0;
        const avgScore = total > 0
            ? (r.reduce((s, x) => s + (parseFloat(x.score) || 0), 0) / total).toFixed(1)
            : 0;
        const avgMs = total > 0
            ? Math.round(r.reduce((s, x) => s + (parseFloat(x.generation_ms) || 0), 0) / total)
            : 0;

        document.getElementById('stat-pass').textContent = pass;
        document.getElementById('stat-fail').textContent = fail;
        document.getElementById('stat-acc').textContent  = acc + '%';
        document.getElementById('stat-acc-bar').style.width = acc + '%';
        document.getElementById('stat-avg-score').textContent = avgScore + '%';
        document.getElementById('stat-gen-ms').textContent = avgMs > 0 ? avgMs + ' ms' : '— ms';
        document.getElementById('stat-total').textContent = total;

        // Por língua
        const byLang = {};
        r.forEach(x => {
            const l = x.lang || 'en';
            if (!byLang[l]) byLang[l] = { pass: 0, total: 0, scoreSum: 0 };
            byLang[l].total++;
            byLang[l].scoreSum += parseFloat(x.score) || 0;
            if (x.pass) byLang[l].pass++;
        });
        const grid = document.getElementById('lang-stats-grid');
        grid.innerHTML = '';
        if (Object.keys(byLang).length > 1) {
            Object.entries(byLang).forEach(([lc, ls]) => {
                const lAcc  = ls.total > 0 ? (ls.pass / ls.total * 100).toFixed(1) : 0;
                const lAvg  = ls.total > 0 ? (ls.scoreSum / ls.total).toFixed(1) : 0;
                grid.innerHTML += `
                <div class="lang-stat-card">
                    <div style="font-weight:700;font-size:0.9rem;">${LANG_LABELS[lc] || lc}</div>
                    <div class="lang-stat-bar-wrap">
                        <div class="lang-stat-bar" style="width:${lAcc}%"></div>
                    </div>
                    <div class="lang-stat-nums">
                        ✅ ${ls.pass}/${ls.total} &nbsp;·&nbsp;
                        Acurácia <strong>${lAcc}%</strong> &nbsp;·&nbsp;
                        Score médio <strong>${lAvg}%</strong>
                    </div>
                </div>`;
            });
        }
    }

    // ── Adicionar linha à tabela ──────────────────────────────────────────────
    function appendRow(r) {
        const sc   = parseFloat(r.score) || 0;
        const cls  = sc >= 80 ? 'high' : sc >= 60 ? 'mid' : 'low';
        const pass = r.pass;
        const kws  = (r.keywords || []).map(kw => {
            const found = (r.matched || []).some(m => m.toLowerCase() === kw.toLowerCase());
            return `<span class="kw-tag kw-tag--${found ? 'found' : 'missing'}">${escHtml(kw)}</span>`;
        }).join('');
        const answerPreview = (r.answer || '').substring(0, 400);
        const tbody = document.getElementById('results-tbody');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="color:var(--text-muted);white-space:nowrap;">${r.id}</td>
            <td style="white-space:nowrap;font-size:0.82rem;">${escHtml(LANG_LABELS[r.lang] || r.lang)}</td>
            <td style="max-width:200px;">${escHtml(r.question || '')}</td>
            <td><span class="pass-badge pass-badge--${pass ? 'pass' : 'fail'}">${pass ? '✅ Passou' : '❌ Falhou'}</span></td>
            <td><span class="score-pill score-pill--${cls}">${sc}%</span></td>
            <td><div class="kw-list">${kws}</div></td>
            <td style="white-space:nowrap;color:var(--accent)">${Math.round(r.generation_ms || 0)} ms</td>
            <td><details><summary style="cursor:pointer;color:var(--text-muted);font-size:0.8rem;">Ver resposta</summary>
                <div style="margin-top:0.5rem;font-size:0.82rem;line-height:1.5;max-width:400px;white-space:pre-wrap;">${escHtml(answerPreview)}</div>
            </details></td>`;
        tbody.appendChild(tr);
        tr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Export CSV ────────────────────────────────────────────────────────────
    function downloadEvalCSV() {
        if (!evalResults.length) { alert('Sem resultados.'); return; }
        const esc = v => '"' + String(v).replace(/"/g, '""') + '"';
        const rows = [['id','language','question','model','pass','score_pct','gen_ms','answer_preview'].join(',')];
        evalResults.forEach(r => {
            rows.push([
                r.id, esc(r.lang || 'en'), esc(r.question), esc(r.model),
                r.pass ? '1' : '0',
                parseFloat(r.score || 0).toFixed(2),
                Math.round(r.generation_ms || 0),
                esc((r.answer || '').substring(0, 300))
            ].join(','));
        });
        const csv  = '﻿' + rows.join('\r\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url  = URL.createObjectURL(blob);
        const a    = document.createElement('a');
        a.href = url;
        a.download = 'eval_' + new Date().toISOString().slice(0,19).replace(/[T:]/g,'-') + '.csv';
        document.body.appendChild(a); a.click();
        document.body.removeChild(a); URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>
