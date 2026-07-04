<?php
/** Top-nav partilhado — com seletor de língua no canto superior direito */

// Garantir que Lang está disponível
if (!class_exists('Lang')) {
    require_once __DIR__ . '/../../src/Lang.php';
}
Lang::init();

$current  = basename($_SERVER['PHP_SELF'] ?? '');
$navItems = [
    'index.php'     => Lang::t('nav_assistant'),
    'benchmark.php' => Lang::t('nav_benchmark'),
    'eval.php'      => Lang::t('nav_eval'),
    'check.php'     => Lang::t('nav_status'),
];

// URL base para troca de língua (preserva a página atual)
$currentUrl = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
?>
<header class="site-header">
    <div class="site-header__inner">

        <!-- Brand -->
        <div class="brand">
            <div>
                <a href="index.php" class="brand__name">MIRAai</a><span class="brand__domain">.net</span>
                <div class="brand__tagline">MIRAnet back-office (demo)</div>
            </div>
        </div>

        <!-- Nav links -->
        <nav class="topnav" aria-label="Navegação principal">
            <?php foreach ($navItems as $href => $label): ?>
                <a href="<?= $href ?>"
                   class="topnav__link <?= $current === $href ? 'topnav__link--active' : '' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Seletor de língua — dropdown -->
        <?php
            $curCode = Lang::current();
            $curInfo = Lang::$available[$curCode] ?? ['flag' => '🌐', 'name' => 'EN'];
            $langFullNames = [
                'en' => 'English',
                'pt' => 'Português',
                'es' => 'Español',
                'fr' => 'Français',
                'de' => 'Deutsch',
                'zh' => '中文',
            ];
        ?>
        <div class="lang-switcher" style="position:relative;margin-left:auto;">
            <button type="button" class="lang-switcher__toggle" id="langToggleBtn"
                    onclick="toggleLangMenu()" aria-haspopup="true" aria-expanded="false">
                <?= $curInfo['flag'] ?> <?= htmlspecialchars($langFullNames[$curCode] ?? $curInfo['name']) ?> <span class="lang-arrow">▾</span>
            </button>
            <div class="lang-menu" id="langMenu" role="menu">
                <?php foreach (Lang::$available as $code => $info): ?>
                    <a href="<?= htmlspecialchars($currentUrl) ?>?lang=<?= $code ?>"
                       class="lang-menu__item <?= $curCode === $code ? 'lang-menu__item--active' : '' ?>"
                       role="menuitem">
                        <?= $info['flag'] ?> <?= htmlspecialchars($langFullNames[$code] ?? $info['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

    </div>
</header>

<style>
.site-header__inner {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

/* Toggle button */
.lang-switcher__toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.75rem;
    border-radius: 20px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    background: transparent;
    color: var(--text-muted);
    border: 1.5px solid var(--border);
    transition: all 0.15s;
    white-space: nowrap;
}
.lang-switcher__toggle:hover,
.lang-switcher__toggle.open {
    border-color: var(--accent);
    color: var(--text);
}
.lang-arrow { font-size: 0.7rem; transition: transform 0.15s; }
.lang-switcher__toggle.open .lang-arrow { transform: rotate(180deg); }

/* Dropdown menu */
.lang-menu {
    display: none;
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    z-index: 200;
    background: var(--bg-elevated);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.4rem 0;
    min-width: 160px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.45);
}
.lang-menu.open { display: block; }

.lang-menu__item {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.45rem 1rem;
    font-size: 0.85rem;
    font-weight: 500;
    text-decoration: none;
    color: var(--text-muted);
    transition: background 0.1s, color 0.1s;
    white-space: nowrap;
}
.lang-menu__item:hover {
    background: rgba(255,255,255,0.06);
    color: var(--text);
}
.lang-menu__item--active {
    color: var(--accent);
    font-weight: 700;
}
</style>

<script>
function toggleLangMenu() {
    const btn  = document.getElementById('langToggleBtn');
    const menu = document.getElementById('langMenu');
    const open = menu.classList.toggle('open');
    btn.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open);
}
// Fecha ao clicar fora
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('langToggleBtn')?.closest('.lang-switcher');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('langMenu')?.classList.remove('open');
        document.getElementById('langToggleBtn')?.classList.remove('open');
    }
});
</script>
