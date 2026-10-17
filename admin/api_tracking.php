<?php
/**
 * Lander Project: Tracking Hub (API & Tracking)
 * 
 * Manages Pixel, GTM, CAPI settings, global defaults, and page-specific overrides.
 *
 * @package Khajurabazar
 * @version 3.124.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';

baby_katha_require_admin();

// --- 1. Data Fetching ---
$pdo = baby_katha_db();
$settings = baby_katha_read_tracking_settings(); 
$levels = baby_katha_tracking_levels_meta();
$artifacts = baby_katha_tracking_artifacts_state();
$verification = baby_katha_load_verification_report();
$landingPages = baby_katha_all_landing_pages($pdo, true); 

// Determine current plan slug
$currentPlanTitle = $settings['tracking_plan'] ?? 'Robust';
$currentSlug = 'robust';
foreach ($levels as $level) {
    if ($level['title'] === $currentPlanTitle) {
        $currentSlug = $level['slug'];
        break;
    }
}

// Prepare levels array for JS
$levelsForClient = [];
foreach ($levels as $level) {
    $levelsForClient[$level['slug']] = $level;
}

// Prepare Bootstrap Data for JavaScript
$bootstrap = [
    'settings' => $settings,
    'levels' => $levelsForClient,
    'artifacts' => $artifacts,
    'verification' => $verification,
    'landingPages' => $landingPages,
    'baseUrl' => rtrim(BASE_URL, '/'),
    'endpoints' => [
        'gateway' => rtrim(BASE_URL, '/') . '/ajax/index.php',
        'generate' => rtrim(BASE_URL, '/') . '/generate.php',
    ],
];

$trackingCsrfToken = baby_katha_tracking_csrf_token();
$assetVer = defined('BABY_KATHA_VERSION') ? BABY_KATHA_VERSION : time();

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin_tracking_hub.css?v=<?php echo htmlspecialchars((string)$assetVer); ?>">

<div id="tracking-app" class="max-w-7xl mx-auto p-6">
    <!-- Page Header -->
    <header class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">Tracking Hub</h1>
            <p class="text-slate-500 mt-1">Configure, generate, and verify tracking assets with ease.</p>
        </div>
        <button type="button" id="refresh-snapshot" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50">
            <i class="fas fa-sync"></i>
            <span>Refresh Snapshot</span>
        </button>
    </header>

    <div id="toast-container" class="pointer-events-none fixed top-6 right-6 z-50 space-y-2"></div>
    <div id="tracking-alert" class="hidden rounded-lg px-4 py-3 text-sm font-medium mb-6 border"></div>

    <div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-8">
        <?php require_once __DIR__ . '/includes/components/tracking/tracking_sidebar.php'; ?>
        <?php require_once __DIR__ . '/includes/components/tracking/tracking_credentials_form.php'; ?>
    </div>
</div>

<script>
window.trackingBootstrap = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script src="assets/js/modules/tracking_hub/tracking_ui_helpers.js?v=<?php echo htmlspecialchars((string)$assetVer); ?>"></script>
<script src="assets/js/modules/tracking_hub/tracking_actions.js?v=<?php echo htmlspecialchars((string)$assetVer); ?>"></script>
<script src="assets/js/modules/tracking_hub/tracking_scope_manager.js?v=<?php echo htmlspecialchars((string)$assetVer); ?>"></script>
<script src="assets/js/modules/tracking_hub/tracking_hub_main.js?v=<?php echo htmlspecialchars((string)$assetVer); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
