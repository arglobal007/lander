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
$adminUser = baby_katha_current_admin() ?? [];
$adminName = trim((string)($adminUser['name'] ?? 'Admin'));
$isPartnerUser = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');

// Fetch aggregated dashboard metrics via service layers (Partner Scoped)
$dashboardData = AdminDashboardService::getDashboardData($pdo, $activeTenantId, $adminUser);
$cardMetrics = $dashboardData['cardMetrics'];
$overviewMetrics = $dashboardData['overviewMetrics'];
$recentOrders = $dashboardData['recentOrders'];

$partnerScope = null;
if ($isPartnerUser) {
    require_once __DIR__ . '/includes/services/orders/order_filter_helper.php';
    $partnerScope = lander_orders_scope($pdo, $adminUser);
}
$hubSummary = CourierDispatchService::getHubSummary($pdo, $activeTenantId, $partnerScope);

$authMessage = $_SESSION['auth_message'] ?? '';
if ($authMessage !== '') {
    unset($_SESSION['auth_message']);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">

    <?php if ($authMessage): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($authMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($isPartnerUser): ?>
        <!-- Partner Executive Command Deck -->
        <div class="rounded-2xl p-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white shadow-lg border border-indigo-800/40 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-400/30 mb-2">
                    <i class="fa-solid fa-handshake"></i> ফ্র্যাঞ্চাইজি পার্টনার কমান্ড সেন্টার
                </div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                    স্বাগতম, <?= htmlspecialchars($adminName) ?>!
                </h1>
                <p class="text-xs sm:text-sm text-indigo-200/80 mt-1">
                    আপনার নির্ধারিত ব্রাঞ্চ, ল্যান্ডিং পেজ ও সেলস টিমের লাইভ অর্ডার এবং পারফরম্যান্স রিয়েল-টাইমে ট্র্যাক করুন।
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="orders.php" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs rounded-xl shadow-md transition active:scale-95 flex items-center gap-1.5">
                    <i class="fa-solid fa-boxes-stacked"></i> আমার অর্ডারসমূহ
                </a>
                <a href="employees.php" class="px-4 py-2 bg-white/10 hover:bg-white/20 text-white font-bold text-xs rounded-xl border border-white/20 transition active:scale-95 flex items-center gap-1.5">
                    <i class="fa-solid fa-users"></i> আমার টিম
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Sub-Tenant Merchant Quickstart Launchpad -->
        <?php require_once __DIR__ . '/includes/components/merchant_quickstart.php'; ?>

        <!-- AI Morning Executive Briefing Card (Phase 189) -->
        <?php require_once __DIR__ . '/includes/components/dashboard_executive_briefing_card.php'; ?>
    <?php endif; ?>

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
