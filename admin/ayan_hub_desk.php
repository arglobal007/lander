<?php
declare(strict_types=1);

/**
 * Controller: Ayan Shop & Green Life Dual-Hub Operations Desk
 * Dhaka Hub (Pathao Baby Diapers) + Jashore Bagherpara Hub (Steadfast Piles Care)
 * Strictly under 100 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ayan_hub_desk_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 6;
if ($tenantId !== 6 && isset($_GET['tenant_id'])) {
    $tenantId = (int)$_GET['tenant_id'];
} elseif ($tenantId !== 6) {
    $tenantId = 6;
}

$search = trim((string)($_GET['q'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$activeTab = trim((string)($_GET['tab'] ?? 'steadfast'));

// Fetch metrics, parcels, orders and daily ledger
$metrics = AyanHubDeskService::getMetrics($pdo, $tenantId);
$sfParcels = AyanHubDeskService::getSteadfastParcels($pdo, $tenantId, $search, $status);
$ptOrders = AyanHubDeskService::getPathaoOrders($pdo, $tenantId);
$ledger = AyanHubDeskService::getDailyLedger($pdo, $tenantId);

$pageTitle = 'আয়ান ডুয়েল-হাব ও অ্যাড স্পেন্ড ডেস্ক';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Top Action / Title Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-500/10 text-emerald-700 border border-emerald-500/20">
                    <i class="fa-solid fa-code-compare text-emerald-600"></i> DUAL-HUB OPERATIONS
                </span>
                <span class="text-xs text-slate-500">ঢাকা হাব (পাঠাও) + বাঘারপাড়া হাব (স্টেডফাস্ট)</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mt-1 flex items-center gap-2">
                <span>আয়ান শপ ও গ্রিন লাইফ অপারেশনাল ড্যাশবোর্ড</span>
            </h1>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 bg-slate-100 rounded-xl text-xs font-bold text-slate-700 border border-slate-200 flex items-center gap-1.5">
                <i class="fa-solid fa-dollar-sign text-emerald-600"></i> রেট: ৳১৩৫ / $১
            </span>
            <a href="courier_entry.php" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>নতুন পার্সেল এন্ট্রি</span>
            </a>
        </div>
    </div>

    <!-- 4 High-Impact KPI Cards -->
    <?php require_once __DIR__ . '/includes/components/ayan_hub_metrics_cards.php'; ?>

    <!-- 3-Segment Tab Views: Steadfast, Pathao & Daily Ledger -->
    <?php require_once __DIR__ . '/includes/components/ayan_hub_tabs_view.php'; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
