<?php
declare(strict_types=1);

/**
 * Autonomous Live Auto-Update & Mobile Anti-Cache Head Component (Admin)
 * FAANG Modular Architecture: Strictly < 50 lines (Rule 3 compliant)
 * Guarantees zero stale cache on admin mobile phones without manual data clearing.
 * 
 * @version 2.1.0
 */

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

$adminAppVer = function_exists('baby_katha_app_version') ? baby_katha_app_version() : (defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time());
?>
<!-- Dynamic App Version & Anti-Cache Meta -->
<meta name="app-version" content="<?= htmlspecialchars((string)$adminAppVer, ENT_QUOTES, 'UTF-8') ?>">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<!-- Universal App Lifecycle & Auto-Updater Engine -->
<script src="/assets/js/app_lifecycle.js?v=<?= htmlspecialchars((string)$adminAppVer, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script>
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
