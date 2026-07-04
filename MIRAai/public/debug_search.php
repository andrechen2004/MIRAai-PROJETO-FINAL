<?php
/**
 * Página de diagnóstico de pesquisa — debug_search.php
 * Abre em: http://localhost:8000/debug_search.php
 * Mostra: tradução → expansão → keywords → chunks encontrados
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/OpenAIClient.php';
require_once __DIR__ . '/../src/ManualSearch.php';

$question = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
$steps = [];

if ($question !== '') {
    $db     = new Database();
    $pdo    = $db->getConnection();
    $openai = new OpenAIClient();

    // Passo 1: Tradução
    $translated = $openai->translateToEnglish($question);
    $steps['1_translated'] = $translated;

    // Passo 2: Expansão
    $expanded = $openai->expandQuery($translated);
    $steps['2_expanded'] = $expanded;

    // Passo 3: Keywords extraídas
    $keywords = ManualSearch::keywordsFromQuestion($expanded);
    $steps['3_keywords'] = $keywords;

    // Passo 4: Chunks encontrados
    [$results, $fallback] = ManualSearch::search($pdo, $expanded, 7);
    $steps['4_chunks'] = $results;
    $steps['4_fallback'] = $fallback;

    // Passo 5: Pesquisa direta por "quarantin" e "quarenten" na BD (diagnóstico)
    $raw = $pdo->query("SELECT id, section_name, subsection_name, LEFT(content,150) AS preview
                        FROM manual_sections
                        WHERE content LIKE '%quarantin%'
                           OR content LIKE '%quarenten%'
                           OR content LIKE '%quarentena%'
                        LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $steps['5_direct_quarantine'] = $raw;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<title>Debug Pesquisa — MIRAai</title>
<style>
body { font-family: monospace; background:#111; color:#eee; padding:20px; }
h2 { color:#3dd6c3; }
h3 { color:#aaa; border-bottom:1px solid #333; padding-bottom:4px; }
pre { background:#1a1a1a; padding:12px; border-radius:6px; white-space:pre-wrap; word-break:break-all; }
.ok  { color:#3dd6c3; }
.bad { color:#f07178; }
.warn{ color:#ffcb6b; }
form input[type=text] { width:60%; padding:8px; font-size:1rem; background:#222; color:#eee; border:1px solid #444; border-radius:4px; }
form button { padding:8px 18px; background:#3dd6c3; color:#111; border:none; border-radius:4px; cursor:pointer; font-weight:bold; }
.chunk { background:#1a1a1a; border:1px solid #333; border-radius:6px; padding:10px; margin-bottom:8px; }
.chunk-head { color:#3dd6c3; font-weight:bold; margin-bottom:4px; }
</style>
</head>
<body>
<h2>🔍 Debug de Pesquisa — MIRAai</h2>

<form method="GET">
  <input type="text" name="q" value="<?= htmlspecialchars($question) ?>"
         placeholder="Ex: Um dos meus ficheiros foi para quarentena, como posso ver?">
  <button type="submit">Testar</button>
</form>

<?php if ($question !== ''): ?>
<hr style="border-color:#333; margin:20px 0">

<h3>1. Tradução para inglês</h3>
<pre><?= htmlspecialchars($steps['1_translated']) ?></pre>

<h3>2. Consulta expandida com sinónimos</h3>
<pre><?= htmlspecialchars($steps['2_expanded']) ?></pre>

<h3>3. Keywords extraídas para pesquisa MySQL</h3>
<pre><?php
$kws = $steps['3_keywords'];
if (empty($kws)) {
    echo '<span class="bad">Nenhuma keyword extraída!</span>';
} else {
    foreach ($kws as $k) echo '"' . htmlspecialchars($k) . '" ';
}
?></pre>

<h3>4. Chunks encontrados (limite 7)</h3>
<?php if (empty($steps['4_chunks'])): ?>
  <p class="bad">❌ Nenhum chunk encontrado!
  <?= $steps['4_fallback'] ? '(usou fallback de secção)' : '' ?></p>
<?php else: ?>
  <p class="ok">✓ <?= count($steps['4_chunks']) ?> chunk(s) encontrado(s)</p>
  <?php foreach ($steps['4_chunks'] as $i => $c): ?>
    <div class="chunk">
      <div class="chunk-head">[<?= htmlspecialchars($c['section_name'] ?? '') ?>
        <?= ($c['subsection_name'] ?? '') ? ' › ' . htmlspecialchars($c['subsection_name']) : '' ?>]
      </div>
      <?= htmlspecialchars(mb_substr($c['content'] ?? '', 0, 300, 'UTF-8')) ?>…
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<h3>5. Pesquisa direta por "quarantine/quarentena" na BD</h3>
<?php if (empty($steps['5_direct_quarantine'])): ?>
  <p class="warn">⚠ A palavra "quarantine" / "quarentena" NÃO existe em nenhum chunk do manual importado.</p>
  <p>Isto significa que essa secção do manual <strong>não foi importada</strong> ou usa terminologia diferente.</p>
<?php else: ?>
  <p class="ok">✓ Encontrado em <?= count($steps['5_direct_quarantine']) ?> chunk(s):</p>
  <?php foreach ($steps['5_direct_quarantine'] as $r): ?>
    <div class="chunk">
      <div class="chunk-head">ID <?= $r['id'] ?> — [<?= htmlspecialchars($r['section_name']) ?>
        <?= $r['subsection_name'] ? ' › ' . htmlspecialchars($r['subsection_name']) : '' ?>]</div>
      <?= htmlspecialchars($r['preview']) ?>…
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php endif; ?>
</body>
</html>
