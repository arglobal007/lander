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
$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);
$csrfToken = lander_orders_csrf_token();

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($activeTenantId > 1 && !empty($_GET['repair_demo'])) {
    require_once __DIR__ . '/../includes/services/tenant_demo_seeder.php';
    TenantDemoSeeder::repairTenantOrders($pdo, $activeTenantId);
}

require_once __DIR__ . '/includes/services/orders/order_hub_bootstrap_helper.php';
OrderHubBootstrapHelper::ensurePerformanceIndexes($pdo);

require_once __DIR__ . '/includes/services/orders/order_employee_breakdown_service.php';
$empRange = (string)($_GET['range'] ?? ($_GET['emp_range'] ?? 'today'));
$empStart = !empty($_GET['start_date']) ? (string)$_GET['start_date'] : (!empty($_GET['emp_start']) ? (string)$_GET['emp_start'] : null);
$empEnd = !empty($_GET['end_date']) ? (string)$_GET['end_date'] : (!empty($_GET['emp_end']) ? (string)$_GET['emp_end'] : null);

$liveKpis = OrderHubBootstrapHelper::getLiveKpis($pdo, $activeTenantId, $empStart, $empEnd);
$employeeBreakdown = OrderEmployeeBreakdownService::getEmployeeBreakdown($pdo, $activeTenantId, $empRange, $empStart, $empEnd);

// --- 2. Filters, Orders, & Options Parsing ---
$filters = lander_orders_parse_filters($_GET ?? [], $scope);
$ordersResult = lander_orders_fetch_orders($pdo, $filters, $scope);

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
$bootstrap = OrderHubBootstrapHelper::buildBootstrap($filters, $ordersResult, $liveKpis, $scope, $options, $csrfToken, $enabledCouriers);
$bootstrapJson = json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

require_once __DIR__ . '/includes/header.php';
?>

<div
    id="orderHub"
    data-bootstrap="<?php echo htmlspecialchars($bootstrapJson, ENT_QUOTES, 'UTF-8'); ?>"
    data-status-map="<?php echo htmlspecialchars(json_encode($options['statuses'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>"
    data-api="orders_api.php"
>
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Order Management</h1>
            <p class="text-xs sm:text-sm text-slate-500">Overview of all orders, courier dispatch & fulfillment</p>
        </div>
        <div class="w-full md:w-auto flex flex-col sm:flex-row sm:items-center gap-2.5">
            <?php $adminDisplayName = trim((string)($currentAdmin['name'] ?? '')) ?: (!empty($currentAdmin['admin_name']) ? (string)$currentAdmin['admin_name'] : 'Admin'); ?>
            <div class="flex items-center justify-between sm:justify-start gap-2">
                <div class="bg-white px-3 py-1.5 rounded-xl shadow-xs text-xs text-gray-600 border border-slate-200 flex items-center gap-2">
                    <span class="font-bold text-slate-900 truncate max-w-[140px]"><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="text-[10px] bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-black uppercase"><?php echo htmlspecialchars($scope['role'] !== '' ? $scope['role'] : 'admin', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="bg-white px-3 py-1.5 rounded-xl shadow-xs text-xs font-bold text-slate-600 border border-slate-200 hidden lg:flex items-center gap-1.5">
                    <i class="far fa-calendar-alt text-orange-600"></i>
                    <span><?php echo date('D, M j, Y'); ?></span>
                </div>
            </div>
            
            <!-- Action Toolbar (Grid on Mobile, Flex on Desktop) -->
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                <a href="courier_hub.php" class="bg-orange-600 hover:bg-orange-700 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs transition text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 active:scale-98">
                    <i class="fa-solid fa-truck-fast"></i> <span data-i18n="btn_courier_hub"><?= lander_t('btn_courier_hub', 'Courier Hub', 'কুরিয়ার হাব') ?></span>
                </a>
                <button type="button" onclick="openManualOrderModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs transition text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 active:scale-98">
                    <i class="fa-solid fa-plus-circle"></i> <span data-i18n="btn_new_order"><?= lander_t('btn_new_order', '+ New Order', '+ নতুন অর্ডার') ?></span>
                </button>
                <a href="bulk_orders.php?tab=bulk" class="bg-rose-600 hover:bg-rose-700 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs transition text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 active:scale-98">
                    <i class="fa-solid fa-bolt"></i> <span data-i18n="btn_bulk_entry"><?= lander_t('btn_bulk_entry', 'Mega Paste', 'মেগা পেস্ট') ?></span>
                </a>
                <button type="button" class="bg-slate-800 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs hover:bg-slate-700 transition text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 active:scale-98" data-modal-toggle="fraudCheckModal">
                    <i class="fa-solid fa-shield-halved"></i> <span>Fraud Check</span>
                </button>
                <button type="button" class="col-span-2 sm:col-span-1 bg-emerald-600 hover:bg-emerald-700 text-white px-3 sm:px-4 py-2 rounded-xl shadow-xs transition text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 active:scale-98" data-modal-toggle="exportOrdersModal">
                    <i class="fa-solid fa-file-arrow-down"></i> <span>Export Orders</span>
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
<script src="assets/js/admin_manual_order.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/duplicate_history_modal.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>