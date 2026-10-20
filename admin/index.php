<?php
declare(strict_types=1);

/**
 * Controller: Admin Dashboard Overview & Master Operations Deck
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 90 lines)
 * 
 * @version 3.354.0
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

require_once __DIR__ . '/includes/services/admin_dashboard_service.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/autonomous_sync_worker.php';

$pdo = baby_katha_db();
AutonomousSyncWorker::sweepIfNeeded($pdo);
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

// Fetch aggregated dashboard metrics via service layers
$dashboardData = AdminDashboardService::getDashboardData($pdo, $activeTenantId);
$cardMetrics = $dashboardData['cardMetrics'];
$overviewMetrics = $dashboardData['overviewMetrics'];
$recentOrders = $dashboardData['recentOrders'];
$hubSummary = CourierDispatchService::getHubSummary($pdo, $activeTenantId);

$authMessage = $_SESSION['auth_message'] ?? '';
if ($authMessage !== '') {
    unset($_SESSION['auth_message']);
}

$adminUser = baby_katha_current_admin() ?? [];
$adminName = trim((string)($adminUser['name'] ?? 'Admin'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">

    <?php if ($authMessage): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($authMessage) ?></span>
        </div>
    <?php endif; ?>

    <!-- Sub-Tenant Merchant Quickstart Launchpad -->
    <?php require_once __DIR__ . '/includes/components/merchant_quickstart.php'; ?>

    <!-- AI Morning Executive Briefing Card (Phase 189) -->
    <?php require_once __DIR__ . '/includes/components/dashboard_executive_briefing_card.php'; ?>

    <!-- Executive Quick Action Launchpad -->
    <?php require_once __DIR__ . '/includes/components/dashboard_quick_actions.php'; ?>

    <!-- Modular High-Level KPI Cards -->
    <?php require_once __DIR__ . '/includes/components/dashboard_kpi_cards.php'; ?>

    <!-- Master Executive Operations & Courier Command Deck (Full Width) -->
    <div class="w-full">
        <?php require_once __DIR__ . '/includes/components/dashboard_recent_orders.php'; ?>
    </div>

    <!-- Secondary Grid: Logistics Pulse & Quick Stats -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2">
            <?php require_once __DIR__ . '/includes/components/dashboard_logistics_pulse.php'; ?>
        </div>
        <div class="lg:col-span-1">
            <?php require_once __DIR__ . '/includes/components/dashboard_quick_stats.php'; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.OrderSyncBus) {
        window.OrderSyncBus.subscribe(() => {
            clearTimeout(window.__dashReloadTimer);
            window.__dashReloadTimer = setTimeout(() => {
                if (!document.hidden) {
                    window.location.reload();
                }
            }, 800);
        });
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
