<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Branch Command Center & P&L Analytics Desk
 * Side-by-side branch comparison (Jashore vs Dhaka), financial P&L, and anti-fraud radar.
 * Strictly < 190 lines (FAANG Rule 3 Compliant).
 * @version 3.528.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/branch_service.php';
require_once __DIR__ . '/../includes/services/branch_analytics_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

BranchService::ensureSchema($pdo);

$syncMsg = '';
if (!empty($_GET['sync_pathao'])) {
    $syncRes = BranchService::syncPathaoStores($pdo, $tenantId);
    $syncMsg = $syncRes['message'] ?? '';
}

$dhakaNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
$datePreset = trim((string)($_GET['preset'] ?? 'all'));
$startDate = '';
$endDate = '';

switch ($datePreset) {
    case 'today':
        $startDate = $dhakaNow->format('Y-m-d');
        $endDate = $startDate;
        break;
    case '7days':
        $startDate = $dhakaNow->modify('-6 days')->format('Y-m-d');
        $endDate = $dhakaNow->format('Y-m-d');
        break;
    case 'this_month':
        $startDate = $dhakaNow->format('Y-m-01');
        $endDate = $dhakaNow->format('Y-m-t');
        break;
    case 'custom':
        $startDate = trim((string)($_GET['start_date'] ?? ''));
        $endDate = trim((string)($_GET['end_date'] ?? ''));
        if ($startDate === '' && $endDate === '') $datePreset = 'all';
        elseif ($startDate !== '' && $endDate === '') $endDate = $startDate;
        elseif ($endDate !== '' && $startDate === '') $startDate = $endDate;
        break;
    default:
        $datePreset = 'all';
        $startDate = trim((string)($_GET['start_date'] ?? ''));
        $endDate = trim((string)($_GET['end_date'] ?? ''));
        break;
}

$branchComparisons = BranchAnalyticsService::getSideBySideComparison($pdo, $startDate, $endDate, $tenantId);
$clearanceRadar = BranchAnalyticsService::getDailyClearanceRadar($pdo, $tenantId);
$fraudAlerts = BranchAnalyticsService::getAntiFraudAlerts($pdo, $tenantId);

$pageTitle = 'মাল্টি-ব্রাঞ্চ P&L ও অ্যান্টি-ফ্রড রাডার';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 space-y-6 max-w-7xl mx-auto">
    <!-- Header Banner: Orange-White Luxury Theme Header -->
    <div class="bg-white p-5 md:p-6 rounded-2xl border border-orange-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| Multi-Branch Intelligence</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-code-branch text-orange-500"></i>
                <span>মাল্টি-ব্রাঞ্চ লাভ-লস ও অ্যান্টি-ফ্রড কমান্ড সেন্টার</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">সকল ব্রাঞ্চের পৃথক পারফরম্যান্স, লাভ-লস, ডেলিভারি কোয়ালিটি ও লিকেজ ওয়াচডগ।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="courier_hub.php" class="px-3.5 py-2 rounded-xl border border-orange-200 bg-orange-50/60 hover:bg-orange-100 text-orange-800 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-left mr-1 text-orange-600"></i> কুরিয়ার হাব
            </a>
            <a href="branch_analytics.php?sync_pathao=1" class="px-4 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold flex items-center gap-1.5 shadow-xs transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-rotate mr-1"></i> <span>Pathao স্টোর সিঙ্ক</span>
            </a>
        </div>
    </div>

    <?php if ($syncMsg): ?>
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs font-bold flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-base text-emerald-600"></i> <span><?= htmlspecialchars($syncMsg) ?></span>
        </div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="bg-white p-3.5 rounded-2xl border border-stone-200 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs font-bold">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-slate-400 mr-1"><i class="fa-solid fa-filter text-amber-600"></i> ফিল্টার:</span>
            <a href="branch_analytics.php?preset=all" class="px-3 py-1.5 rounded-lg <?= $datePreset === 'all' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">সকল সময়</a>
            <a href="branch_analytics.php?preset=today" class="px-3 py-1.5 rounded-lg <?= $datePreset === 'today' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">আজকে</a>
            <a href="branch_analytics.php?preset=7days" class="px-3 py-1.5 rounded-lg <?= $datePreset === '7days' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">বিগত ৭ দিন</a>
            <a href="branch_analytics.php?preset=this_month" class="px-3 py-1.5 rounded-lg <?= $datePreset === 'this_month' ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200' ?>">এই মাস</a>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-1.5 text-[11px]">
            <input type="hidden" name="preset" value="custom">
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" aria-label="শুরুর তারিখ" class="rounded-lg border border-stone-200 px-2 py-1 font-bold text-slate-700 focus:border-orange-500 focus:outline-none">
            <span class="text-slate-400">–</span>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" aria-label="শেষ তারিখ" class="rounded-lg border border-stone-200 px-2 py-1 font-bold text-slate-700 focus:border-orange-500 focus:outline-none">
            <button type="submit" class="px-2.5 py-1 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold cursor-pointer">দেখুন</button>
        </form>
        <span class="text-slate-500 font-medium text-[11px]">
            রেঞ্জ: <span class="font-bold text-slate-800"><?= $startDate ? "$startDate হতে $endDate" : 'সকল রেকর্ড' ?></span>
        </span>
    </div>

    <!-- Side-by-Side Branch Comparison Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <?php foreach ($branchComparisons as $idx => $bc): 
            $b = $bc['branch'];
            $m = $bc['metrics'];
            $isJashore = stripos($b['branch_code'], 'jashore') !== false;
            $accentColor = $isJashore ? 'border-amber-400/80' : 'border-stone-400/80';
            $badgeColor = $isJashore ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-stone-100 text-stone-800 border border-stone-200';
            $rawCode = (string)($b['branch_code'] ?? '');
            $friendlyCode = str_starts_with($rawCode, 'store_') ? ('PATHAO #' . substr($rawCode, 6)) : strtoupper($rawCode);
        ?>
        <div class="bg-white rounded-2xl border-2 <?= $accentColor ?> shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-4 sm:p-5 border-b border-stone-100 bg-stone-50/50 flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider <?= $badgeColor ?>">
                        <?= htmlspecialchars($friendlyCode) ?>
                    </span>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 mt-1 flex items-center gap-1.5 leading-snug break-words">
                        <i class="fa-solid fa-store text-sm text-amber-600 shrink-0"></i>
                        <?= htmlspecialchars($b['branch_name']) ?>
                    </h2>
                    <p class="text-[11px] text-slate-400 font-medium">Pathao Store ID: <span class="font-bold text-slate-700"><?= $b['pathao_store_id'] ?: 'N/A' ?></span></p>
                </div>
                <div class="text-right shrink-0">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">নিট লাভ (P&L)</span>
                    <div class="text-lg sm:text-2xl font-black whitespace-nowrap <?= ($m['net_profit'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                        ৳<?= number_format((float)($m['net_profit'] ?? 0)) ?>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap <?= ($m['profit_margin'] ?? 0) >= 15 ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-slate-600' ?>">
                        মার্জিন: <?= number_format((float)($m['profit_margin'] ?? 0), 1) ?>%
                    </span>
                </div>
            </div>

            <!-- Financial Breakdown Table -->
            <div class="p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-center">
                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">গ্রস সেলস</span>
                        <span class="text-xs sm:text-sm font-black text-slate-800 whitespace-nowrap">৳<?= number_format((float)($m['gross_revenue'] ?? 0)) ?></span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">COGS</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-700 whitespace-nowrap">৳<?= number_format((float)($m['estimated_cogs'] ?? 0)) ?></span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">ডেলিভারি চার্জ</span>
                        <span class="text-xs sm:text-sm font-bold text-rose-600 whitespace-nowrap">৳<?= number_format((float)($m['delivery_fees'] ?? 0)) ?></span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">রিটার্ন ক্ষতি</span>
                        <span class="text-xs sm:text-sm font-bold text-rose-700 whitespace-nowrap">৳<?= number_format((float)($m['return_loss'] ?? 0)) ?></span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-orange-50/60 border border-orange-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-orange-600 block uppercase">অ্যাড স্পেন্ড</span>
                        <span class="text-xs sm:text-sm font-bold text-orange-700 whitespace-nowrap">৳<?= number_format((float)($m['ad_spend'] ?? 0)) ?></span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-100 min-w-0 overflow-hidden">
                        <span class="text-[10px] font-bold text-slate-400 block uppercase">ব্রাঞ্চ ব্যয়</span>
                        <span class="text-xs sm:text-sm font-bold text-rose-600 whitespace-nowrap">৳<?= number_format((float)($m['branch_expenses'] ?? 0)) ?></span>
                    </div>
                </div>

                <!-- Quality & Success Bars -->
                <div class="space-y-2 pt-2 border-t border-stone-100 text-xs">
                    <div class="flex items-center justify-between font-bold">
                        <span class="text-slate-600"><i class="fa-solid fa-shield-check text-emerald-500 mr-1"></i> ডেলিভারি সাকসেস:</span>
                        <span class="text-emerald-700"><?= $m['success_rate'] ?? 0 ?>% (<?= $m['delivered_count'] ?? 0 ?> টি)</span>
                    </div>
                    <div class="w-full bg-stone-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-emerald-500 h-2 rounded-full" style="width: <?= min(100, max(0, $m['success_rate'] ?? 0)) ?>%"></div>
                    </div>

                    <div class="flex items-center justify-between font-bold pt-1">
                        <span class="text-slate-600"><i class="fa-solid fa-arrow-rotate-left text-rose-500 mr-1"></i> রিটার্ন রেট:</span>
                        <span class="text-rose-600"><?= $m['return_rate'] ?? 0 ?>% (<?= $m['returned_count'] ?? 0 ?> টি)</span>
                    </div>
                    <div class="w-full bg-stone-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-rose-500 h-2 rounded-full" style="width: <?= min(100, max(0, $m['return_rate'] ?? 0)) ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Footer Meta -->
            <div class="px-4 sm:px-5 py-3 bg-stone-50 border-t border-stone-100 text-[11px] text-slate-500 font-semibold flex items-center justify-between">
                <span>ইন-ট্রানজিট: <strong class="text-slate-800">৳<?= number_format((float)($m['in_transit_volume'] ?? 0)) ?></strong> (<?= $m['in_transit_count'] ?? 0 ?> টি)</span>
                <span>মোট অর্ডার: <strong class="text-slate-800"><?= $m['total_orders'] ?? 0 ?></strong></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php require __DIR__ . '/includes/components/branch/branch_clearance_and_fraud_view.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>