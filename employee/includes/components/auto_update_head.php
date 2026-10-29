<?php
declare(strict_types=1);

/**
 * Autonomous Live Auto-Update & Mobile Anti-Cache Head Component
 * FAANG Modular Architecture: Strictly < 50 lines
 * Guarantees zero stale cache on employee mobile phones without manual clearing.
 * 
 * @version 2.0.0
 */

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

$activeAppVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time();
?>
<!-- Dynamic App Version & Anti-Cache Meta -->
<meta name="app-version" content="<?= htmlspecialchars((string)$activeAppVer) ?>">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<!-- Universal App Lifecycle & Auto-Updater Engine -->
<script src="/assets/js/app_lifecycle.js?v=<?= htmlspecialchars((string)$activeAppVer) ?>" defer></script>
<script>
// Bridge employee freshness checks to central lifecycle engine
window.checkAppFreshness = function(force) {
    if (typeof window.checkKbAppFreshness === 'function') {
        window.checkKbAppFreshness(force);
    }
};
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.checkKbAppFreshness === 'function') {
        window.checkKbAppFreshness(true);
    }
});
</script>

