<?php
declare(strict_types=1);

/**
 * Order Management Hub Controller (Admin)
 * FAANG-Grade Modular Controller: Strictly orchestrates bootstrapping,
 * scope calculation, KPI aggregation, and component inclusion.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
try {
    $pdo->exec("SET SESSION group_concat_max_len = 65535");
} catch (Throwable $e) {}

$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);
$csrfToken = lander_orders_csrf_token();

// Release session write-lock early to ensure multi-tab navigation never waits on heavy order queries
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($activeTenantId > 1 && !empty($_GET['repair_demo'])) {
    require_once __DIR__ . '/../includes/services/tenant_demo_seeder.php';
    TenantDemoSeeder::repairTenantOrders($pdo, $activeTenantId);
}

require_once __DIR__ . '/includes/services/orders/order_hub_bootstrap_helper.php';
OrderHubBootstrapHelper::ensurePerformanceIndexes($pdo);

require_once __DIR__ . '/../includes/services/autonomous_sync_worker.php';
AutonomousSyncWorker::sweepIfNeeded($pdo);

require_once __DIR__ . '/includes/services/orders/order_employee_breakdown_service.php';
$empRange = (string)($_GET['range'] ?? ($_GET['emp_range'] ?? 'today'));
$empStart = !empty($_GET['start_date']) ? (string)$_GET['start_date'] : (!empty($_GET['emp_start']) ? (string)$_GET['emp_start'] : null);
$empEnd = !empty($_GET['end_date']) ? (string)$_GET['end_date'] : (!empty($_GET['emp_end']) ? (string)$_GET['emp_end'] : null);

$dhakaTz = new DateTimeZone('Asia/Dhaka');
if ($empRange === 'yesterday' && empty($empStart)) {
    $empStart = (new DateTime('yesterday', $dhakaTz))->format('Y-m-d');
    $empEnd = $empStart;
    $_GET['start_date'] = $empStart;
    $_GET['end_date'] = $empEnd;
} elseif ($empRange === '7days' && empty($empStart)) {
    $empEnd = (new DateTime('now', $dhakaTz))->format('Y-m-d');
    $empStart = (new DateTime('-6 days', $dhakaTz))->format('Y-m-d');
    $_GET['start_date'] = $empStart;
    $_GET['end_date'] = $empEnd;
}

$liveKpis = OrderHubBootstrapHelper::getLiveKpis($pdo, $activeTenantId, $empStart, $empEnd);
$employeeBreakdown = OrderEmployeeBreakdownService::getEmployeeBreakdown($pdo, $activeTenantId, $empRange, $empStart, $empEnd);

// --- 2. Filters, Orders, & Options Parsing ---
$filters = lander_orders_parse_filters($_GET ?? [], $scope);
$ordersResult = lander_orders_fetch_orders($pdo, $filters, $scope);

$crossTenant = null;
if ($ordersResult['total'] === 0 && !empty($filters['search'])) {
    require_once __DIR__ . '/includes/services/orders/order_cross_tenant_finder.php';
    $crossTenant = OrderCrossTenantFinder::find($pdo, (string)$filters['search'], $activeTenantId);
}

$cachedDropdowns = OrderHubBootstrapHelper::getCachedDropdowns($pdo, $scope, $activeTenantId);
$options = [
    'statuses' => lander_orders_status_options(),
    'per_page' => lander_orders_per_page_options(),
    'employees' => $cachedDropdowns['employees'] ?? [],
    'landing_pages' => $cachedDropdowns['landing_pages'] ?? [],
    'fb_pages' => $cachedDropdowns['fb_pages'] ?? [],
    'products' => $cachedDropdowns['products'] ?? [],
];

$enabledCouriers = OrderHubBootstrapHelper::getEnabledCouriers();
$bootstrap = OrderHubBootstrapHelper::buildBootstrap($filters, $ordersResult, $liveKpis, $scope, $options, $csrfToken, $enabledCouriers, $crossTenant);
$bootstrapJson = json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if (!is_string($bootstrapJson)) {
    $bootstrapJson = '{}';
}

require_once __DIR__ . '/includes/header.php';
?>

<div
    id="orderHub"
    data-bootstrap="<?php echo htmlspecialchars($bootstrapJson, ENT_QUOTES, 'UTF-8'); ?>"
    data-status-map="<?php echo htmlspecialchars(json_encode($options['statuses'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>"
    data-api="orders_api.php"
>
    <!-- FAANG-Standard In-DOM JSON Data Island to prevent entity corruption -->
    <script id="orderHubBootstrapData" type="application/json">
        <?php echo $bootstrapJson; ?>
    </script>
    <!-- Page Header (Fashion-Grade Minimalist Command Bar) -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-5 gap-3.5">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">অর্ডার ম্যানেজমেন্ট</h1>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span> লাইভ ডেক
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">সকল অর্ডার প্রসেসিং, কুরিয়ার ডেসপ্যাচ ও ট্র্যাকিং কমান্ড সেন্টার</p>
        </div>

        <div class="w-full md:w-auto flex flex-col sm:flex-row sm:items-center gap-2.5">
            <?php $adminDisplayName = trim((string)($currentAdmin['name'] ?? '')) ?: (!empty($currentAdmin['admin_name']) ? (string)$currentAdmin['admin_name'] : 'Admin'); ?>
            <div class="flex items-center justify-between sm:justify-start gap-2">
                <div class="bg-white px-3 py-1.5 rounded-xl shadow-xs text-xs text-slate-700 border border-slate-200 flex items-center gap-2">
                    <span class="font-black text-slate-900 truncate max-w-[140px]"><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="text-[10px] bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-black uppercase"><?php echo htmlspecialchars($scope['role'] !== '' ? $scope['role'] : 'admin', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="bg-white px-3 py-1.5 rounded-xl shadow-xs text-xs font-bold text-slate-600 border border-slate-200 hidden lg:flex items-center gap-1.5">
                    <i class="far fa-calendar-alt text-orange-600"></i>
                    <span><?php echo date('D, M j, Y'); ?></span>
                </div>
            </div>
            
            <!-- Action Toolbar (Streamlined Unified Palette) -->
            <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto w-full sm:w-auto pb-1 sm:pb-0">
                <button type="button" onclick="openOrderChoiceModal()" class="flex-1 sm:flex-initial bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 hover:from-orange-600 hover:to-amber-600 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs hover:shadow-sm transition text-xs font-black flex items-center justify-center gap-1.5 active:scale-95 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-plus-circle"></i> <span>+ নতুন অর্ডার</span>
                </button>
                <a href="courier_hub.php" class="bg-white hover:bg-slate-50 text-slate-800 border border-slate-200 px-3 py-2 rounded-xl shadow-2xs hover:shadow-xs transition text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 shrink-0">
                    <i class="fa-solid fa-truck-fast text-orange-600"></i> <span>কুরিয়ার হাব</span>
                </a>
                <a href="bulk_orders.php?tab=bulk" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 px-2.5 sm:px-3 py-2 rounded-xl shadow-2xs transition text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 shrink-0" title="মেগা পেস্ট বাল্ক এন্ট্রি">
                    <i class="fa-solid fa-bolt text-amber-500"></i> <span class="hidden sm:inline">মেগা পেস্ট</span>
                </a>
                <button type="button" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 px-2.5 sm:px-3 py-2 rounded-xl shadow-2xs transition text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 shrink-0 cursor-pointer" data-modal-toggle="fraudCheckModal" title="ফ্রড ও আরটিও চেক">
                    <i class="fa-solid fa-shield-halved text-purple-600"></i> <span class="hidden sm:inline">ফ্রড চেক</span>
                </button>
                <button type="button" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 px-2.5 sm:px-3 py-2 rounded-xl shadow-2xs transition text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 shrink-0 cursor-pointer" data-modal-toggle="exportOrdersModal" title="এক্সপোর্ট অর্ডার্স">
                    <i class="fa-solid fa-file-arrow-down text-emerald-600"></i> <span class="hidden sm:inline">এক্সপোর্ট</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Master Unified Date Range Filter Bar (Placed strictly ABOVE KPI cards & tables) -->
    <?php require_once __DIR__ . '/includes/components/orders_master_date_bar.php'; ?>

    <!-- Modular KPI Cards Component -->
    <?php require_once __DIR__ . '/includes/components/orders_kpi_cards.php'; ?>

    <!-- Modular Employee Desk Breakdown Component -->
    <?php if (!empty($scope['is_admin'])): ?>
        <?php require_once __DIR__ . '/includes/components/orders_employee_desk_card.php'; ?>
    <?php endif; ?>

    <!-- Modular Orders Data Section -->
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm min-w-0 overflow-hidden">
        <?php require_once __DIR__ . '/includes/components/order_filters_view.php'; ?>
        <?php require_once __DIR__ . '/includes/components/orders_table_view.php'; ?>
    </section>
</div>

<!-- Modular Modals & Drawers Component -->
<?php require_once __DIR__ . '/includes/components/orders_modals.php'; ?>
<?php require_once __DIR__ . '/includes/components/export_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/order_entry_choice_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/manual_order_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/order_edit_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/duplicate_history_modal.php'; ?>

<!-- Client-Side Controller Scripts -->
<script>
window._adminCsrfToken = '<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>';
</script>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<!-- Orders Hub Modular Suite -->
<script src="../assets/js/modules/universal_clipboard_engine.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_shared_state.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_courier_lifecycle_helper.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_trust_verifier.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_table_renderer.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_mobile_card_events.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_mobile_card_renderer.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_courier_modal.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_courier_tracking_modal.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_drawer_renderer.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_drawer_manager.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_confirm_modal.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_actions_manager.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_assignment_manager.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_modal_manager.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_hub_events.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/orders_hub_main.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/employee_breakdown_filter.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/admin_order_editor_items.js?v=<?= $appVer ?>"></script>
<script src="assets/js/admin_order_editor.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= $appVer ?>"></script>
<script src="assets/js/admin_manual_order.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/admin_manual_order_ai_parser.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/duplicate_history_modal.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>