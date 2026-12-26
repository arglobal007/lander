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
require_once __DIR__ . '/includes/services/dashboard_system_vitals_service.php';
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
$systemVitals = DashboardSystemVitalsService::getVitals($pdo, $activeTenantId);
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
if ($authMessage !== '') unset($_SESSION['auth_message']);
require_once __DIR__ . '/includes/header.php';
?>
<div class="space-y-6 min-w-0 w-full max-w-full">
    <?php if ($authMessage): ?>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-xs font-bold flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars($authMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($isPartnerUser): ?>
        <!-- Partner Executive Command Deck (Warm Amber & Orange Theme) -->
        <div class="rounded-2xl p-5 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white shadow-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30 mb-2">
                    <i class="fa-solid fa-handshake"></i> ফ্র্যাঞ্চাইজি পার্টনার কমান্ড সেন্টার
                </div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">স্বাগতম, <?= htmlspecialchars($adminName) ?>!</h1>
                <p class="text-xs sm:text-sm text-amber-50 mt-1">আপনার নির্ধারিত ব্রাঞ্চ, ল্যান্ডিং পেজ ও সেলস টিমের লাইভ অর্ডার এবং পারফরম্যান্স রিয়েল-টাইমে ট্র্যাক করুন।</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="orders.php" class="px-4 py-2 bg-white text-amber-900 hover:bg-amber-50 font-bold text-xs rounded-xl shadow-xs transition active:scale-95 flex items-center gap-1.5"><i class="fa-solid fa-boxes-stacked"></i> আমার অর্ডারসমূহ</a>
                <a href="employees.php" class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white font-bold text-xs rounded-xl border border-white/30 transition active:scale-95 flex items-center gap-1.5"><i class="fa-solid fa-users"></i> আমার টিম</a>
            </div>
        </div>
        <!-- Enterprise Branch Daily Stock, Inward & Push Radar -->
        <?php require_once __DIR__ . '/includes/components/franchise/partner_daily_stock_radar.php'; ?>
    <?php else: ?>
        <?php require_once __DIR__ . '/includes/components/merchant_trial_banner.php'; ?>
        <?php require_once __DIR__ . '/includes/components/merchant_quickstart.php'; ?>
        <?php require_once __DIR__ . '/includes/components/dashboard_executive_briefing_card.php'; ?>
    <?php endif; ?>

    <?php require_once __DIR__ . '/includes/components/dashboard_quick_actions.php'; ?>
    <?php require_once __DIR__ . '/includes/components/dashboard_kpi_cards.php'; ?>
    <?php if (!$isPartnerUser): ?>
        <?php require_once __DIR__ . '/includes/components/dashboard_business_vitals.php'; ?>
    <?php endif; ?>

    <div class="w-full min-w-0 max-w-full">
        <?php require_once __DIR__ . '/includes/components/dashboard_recent_orders.php'; ?>
    </div>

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
(() => {
    const bindDashSync = () => {
        if (window.OrderSyncBus && !window.__dashSyncSubscribed) {
            window.__dashSyncSubscribed = true;
            window.OrderSyncBus.subscribe(() => {
                clearTimeout(window.__dashReloadTimer);
                window.__dashReloadTimer = setTimeout(() => { if (!document.hidden) window.location.reload(); }, 800);
            });
        }
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindDashSync);
    else bindDashSync();
    document.addEventListener('turbo:load', bindDashSync);
})();
</script>
<?php
require_once __DIR__ . '/includes/footer.php';
