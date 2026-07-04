<?php
/**
 * Botão flutuante (assistente) → página principal do chat.
 *
 * Sensibilidade ao contexto: cada página do back-office pode definir
 *   $pageContext = 'Station > Equipment Information';
 * antes de incluir este ficheiro. O contexto é propagado via query string
 * para o assistente, sem o utilizador ter de o escolher.
 */

$contextLabel = isset($pageContext) && is_string($pageContext) ? trim($pageContext) : '';

$launcherHref = 'index.php#assistente';
if ($contextLabel !== '') {
    $launcherHref = 'index.php?section=' . rawurlencode($contextLabel) . '#assistente';
}
?>
<a href="<?= htmlspecialchars($launcherHref, ENT_QUOTES, 'UTF-8') ?>"
   class="chat-launcher"
   data-section="<?= htmlspecialchars($contextLabel, ENT_QUOTES, 'UTF-8') ?>"
   aria-label="Abrir assistente MIRAai<?= $contextLabel !== '' ? ' (contexto: ' . htmlspecialchars($contextLabel, ENT_QUOTES, 'UTF-8') . ')' : '' ?>"
   title="Assistente — nova pergunta<?= $contextLabel !== '' ? ' (contexto: ' . htmlspecialchars($contextLabel, ENT_QUOTES, 'UTF-8') . ')' : '' ?>">
    <span class="chat-launcher__pulse" aria-hidden="true"></span>
    <span class="chat-launcher__icon" aria-hidden="true">
        <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" width="32" height="32">
            <ellipse cx="24" cy="26" rx="16" ry="14" fill="#0f1419" stroke="currentColor" stroke-width="2"/>
            <circle cx="18" cy="24" r="3" fill="currentColor"/>
            <circle cx="30" cy="24" r="3" fill="currentColor"/>
            <path d="M18 32c2 2 4 3 6 3s4-1 6-3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <line x1="24" y1="8" x2="24" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <circle cx="24" cy="6" r="2" fill="currentColor"/>
            <rect x="10" y="18" width="4" height="10" rx="2" fill="#0f1419" stroke="currentColor" stroke-width="1.5"/>
            <rect x="34" y="18" width="4" height="10" rx="2" fill="#0f1419" stroke="currentColor" stroke-width="1.5"/>
        </svg>
    </span>
</a>
<script>
(function () {
    if (location.hash === '#assistente') {
        var q = document.getElementById('question');
        if (q) {
            q.focus({ preventScroll: false });
        }
    }
})();
</script>
