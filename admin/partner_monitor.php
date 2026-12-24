<?php
declare(strict_types=1);

/**
 * Super-Admin Partner Portfolio & 50/50 Settlement Command Hub
 * Strictly < 290 lines (Rule 3 Compliant).
 *
 * @version 1.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/partner_profit_service.php';
require_once __DIR__ . '/../includes/services/partner_settlement_service.php';

baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
$adminUser = baby_katha_current_admin() ?? [];
if (!empty($adminUser['is_partner']) || ($adminUser['role'] ?? '') === 'partner_admin') {
    header('Location: ../employee/partner_pnl.php');
    exit;
}
baby_katha_require_owner();

$pdo = baby_katha_db();
PartnerProfitService::ensureSchema($pdo);
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $pId = (int)($_POST['partner_id'] ?? 0);
    $pTenantId = 1;
    if ($pId > 0) {
        $tStmt = $pdo->prepare("SELECT tenant_id FROM employees WHERE id = ?");
        $tStmt->execute([$pId]);
        $pTenantId = (int)($tStmt->fetchColumn() ?: 1);
    }

    if ($action === 'add_ad_spend') {
        $spendDate = trim((string)($_POST['spend_date'] ?? date('Y-m-d')));
        $usd = (float)($_POST['amount_usd'] ?? 0.0);
        $rate = (float)($_POST['exchange_rate'] ?? (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0));
        $bdt = (float)($_POST['amount_bdt'] ?? 0.0);
        $camp = trim((string)($_POST['campaign_name'] ?? 'Facebook Conversion'));
        $notes = trim((string)($_POST['notes'] ?? 'Daily Partner Ad Allocation'));
        $receipt = trim((string)($_POST['receipt_url'] ?? ''));

        if ($bdt <= 0.0 && $usd > 0.0) $bdt = round($usd * $rate, 2);

        if ($pId > 0 && $bdt > 0.0) {
            $st = $pdo->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, employee_id, notes, receipt_url, created_by) VALUES (?, ?, ?, 'facebook', ?, ?, ?, ?, ?, ?, 'SuperAdmin')");
            $st->execute([$pTenantId, $spendDate, $camp, $bdt, $usd, $rate, $pId, $notes, $receipt]);
            $flash = "পার্টনারের জন্য \${$usd} (৳{$bdt}) বিজ্ঞাপন খরচ সফলভাবে যুক্ত হয়েছে!";
        }
    } elseif ($action === 'lock_settlement') {
        $m = trim((string)($_POST['settlement_month'] ?? date('Y-m')));
        if ($pId > 0 && $m !== '') {
            $res = PartnerSettlementService::lockMonthlySettlement($pdo, $pId, $m, $pTenantId, 'SuperAdmin');
            $flash = $res['message'] ?? 'সেটেলমেন্ট স্টেটমেন্ট লক হয়েছে!';
        }
    } elseif ($action === 'lock_all_settlements') {
        $m = trim((string)($_POST['settlement_month'] ?? date('Y-m', strtotime('first day of last month'))));
        $currTidLock = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $pListStmt = $pdo->prepare("SELECT id, tenant_id FROM employees WHERE tenant_id = ? AND is_active = 1 AND is_partner = 1");
        $pListStmt->execute([$currTidLock]);
        $lockedCnt = 0;
        foreach ($pListStmt->fetchAll(PDO::FETCH_ASSOC) as $pr) {
            $r = PartnerSettlementService::lockMonthlySettlement($pdo, (int)$pr['id'], $m, (int)($pr['tenant_id'] ?: 1), 'SuperAdmin');
            if (!empty($r['success'])) $lockedCnt++;
        }
        $flash = "মাস {$m}-এর জন্য মোট {$lockedCnt} জন পার্টনারের সেটেলমেন্ট স্টেটমেন্ট লক হয়েছে!";
    } elseif ($action === 'mark_paid') {
        $sId = (int)($_POST['settlement_id'] ?? 0);
        $amt = (float)($_POST['paid_amount'] ?? 0.0);
        $meth = trim((string)($_POST['payment_method'] ?? 'Bank Transfer'));
        $tx = trim((string)($_POST['transaction_ref'] ?? ''));
        if ($sId > 0 && $amt > 0) {
            $res = PartnerSettlementService::markSettlementPaid($pdo, $sId, $amt, $meth, $tx, '', 'SuperAdmin');
            $flash = $res['message'] ?? 'পরিশোধ রেকর্ড হয়েছে!';
        }
    } elseif ($action === 'update_deal') {
        require_once __DIR__ . '/../includes/services/partner_deal_service.php';
        $pct = (float)($_POST['profit_share_pct'] ?? 50.0);
        $eff = trim((string)($_POST['effective_from'] ?? date('Y-m-d')));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($pId > 0 && $pct > 0) {
            $res = PartnerDealService::recordNewDeal($pdo, $pId, $pct, $eff, $notes, 'SuperAdmin', $pTenantId);
            $flash = $res['message'] ?? 'চুক্তি সফলভাবে আপডেট হয়েছে!';
        }
    }
}

$dhakaNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
$range = (string)($_GET['range'] ?? (!empty($_GET['month']) ? 'month' : 'this_month'));
$monthParam = trim((string)($_GET['month'] ?? ''));
$startDate = $dhakaNow->format('Y-m-01');
$endDate   = $dhakaNow->format('Y-m-d');
if ($range === 'all_time') {
    $startDate = '2026-11-01';
} elseif ($range === 'last_month') {
    $firstLast = $dhakaNow->modify('first day of last month');
    $startDate = $firstLast->format('Y-m-01');
    $endDate   = $firstLast->format('Y-m-t');
} elseif ($range === 'month' && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    $startDate = $monthParam . '-01';
    $endDate   = (new DateTimeImmutable($startDate, new DateTimeZone('Asia/Dhaka')))->format('Y-m-t');
} elseif ($range === 'today') { $startDate = $endDate; }
elseif ($range === 'yesterday') { $startDate = $dhakaNow->modify('-1 day')->format('Y-m-d'); $endDate = $startDate; }
elseif ($range === 'last_7_days') { $startDate = $dhakaNow->modify('-6 days')->format('Y-m-d'); }
elseif ($range === 'custom' && !empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $startDate = trim((string)$_GET['start_date']);
    $endDate   = trim((string)$_GET['end_date']);
}
$settlementMonth = date('Y-m', strtotime($startDate));

$currTid = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$stfStmt = $pdo->prepare("SELECT e.id, e.name, e.email, e.phone, e.is_partner, e.profit_share_pct, COALESCE(b.branch_name, '') AS branch_name FROM employees e LEFT JOIN business_branches b ON b.id = e.branch_id WHERE e.tenant_id = ? AND e.is_active = 1 AND e.is_partner = 1 ORDER BY e.name ASC");
$stfStmt->execute([$currTid]);
$staffList = $stfStmt->fetchAll(PDO::FETCH_ASSOC);

$partnerMetrics = [];
$totalCash = 0.0; $totalAd = 0.0; $totalNet = 0.0; $totalShare = 0.0; $totalPayable = 0.0;
foreach ($staffList as $stf) {
    $m = PartnerProfitService::calculatePartnerPnL($pdo, (int)$stf['id'], $startDate, $endDate, $currTid);
    $m['branch_name'] = $stf['branch_name'] ?? '';
    $partnerMetrics[] = $m;
    $totalCash += round((float)$m['delivered_revenue']);
    $totalAd += round((float)$m['ad_spend_bdt']);
    $totalNet += round((float)$m['business_net_profit']);
    $totalShare += round((float)$m['partner_gross_share']);
    $totalPayable += round((float)$m['partner_net_payable']);
}

require_once __DIR__ . '/../includes/services/partner_daily_ledger_service.php';
$dailyPartnerId = (int)($_GET['daily_partner_id'] ?? ($staffList[0]['id'] ?? 0));
$dailyPartnerName = '';
foreach ($staffList as $stf) { if ((int)$stf['id'] === $dailyPartnerId) { $dailyPartnerName = (string)$stf['name']; break; } }
$dailyBreakdown = $dailyPartnerId > 0 ? PartnerDailyLedgerService::getDailyBreakdown($pdo, $dailyPartnerId, $startDate, $endDate) : ['days' => [], 'share_pct' => 50.0, 'totals' => []];
$dailySectionTitle = ($dailyPartnerName !== '' ? "{$dailyPartnerName}-এর " : '') . 'প্রতিদিনের পার্সেল লাইফসাইকেল ও প্রফিট খতিয়ান';

$settlements = PartnerSettlementService::getSettlements($pdo, null, 15);
$pageTitle = 'পার্টনারশিপ পোর্টফোলিও ও ৫০/৫০ প্রফিট হাব | সুপার-এডমিন';
require_once __DIR__ . '/includes/header.php';
?>
    <div class="space-y-5">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 bg-orange-50 border border-orange-200 rounded-full text-orange-700 text-[11px] font-extrabold mb-1.5">
                    <i class="fa-solid fa-crown text-orange-500"></i> সুপার-এডমিন পার্টনারশিপ কন্ট্রোল সেন্টার
                </div>
                <h1 class="text-xl md:text-2xl font-black text-slate-900">৫০/৫০ পার্টনারশিপ পোর্টফোলিও ওভারভিউ</h1>
                <p class="text-xs text-slate-500 mt-0.5">রিয়েল-টাইম কুরিয়ার ক্যাশ, প্রোডাক্ট কস্ট, অ্যাড ইনভেস্টমেন্ট ও নিট প্রফিট শেয়ারিং</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="branch_audit.php" class="px-3.5 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-magnifying-glass-dollar"></i> ব্রাঞ্চ ডলার ও শর্ট অডিট
                </a>
                <a href="district_franchise_hub.php" class="px-3.5 py-2 bg-orange-50/70 hover:bg-orange-100 text-orange-800 border border-orange-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-map-location-dot text-orange-600"></i> ৬৪ জেলা হাব
                </a>
                <a href="pnl.php" class="px-3.5 py-2 bg-white hover:bg-orange-50 text-slate-700 border border-orange-200 rounded-xl text-xs font-bold transition whitespace-nowrap">জেনারেল P&L</a>
                <a href="orders.php" class="px-3.5 py-2 bg-white hover:bg-orange-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition whitespace-nowrap">অল অর্ডার</a>
            </div>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="bg-emerald-600 text-white p-3.5 px-5 rounded-2xl text-xs font-bold shadow-md flex items-center justify-between">
                <span><i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($flash) ?></span>
                <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Monthly Cutoff & Filter Toolbar -->
        <?php require __DIR__ . '/includes/components/partner_monitor_toolbar.php'; ?>

        <!-- Portfolio High Level KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-orange-200/70 border-l-4 border-l-emerald-500 shadow-sm min-w-0">
                <span class="text-xs font-bold text-slate-500 block mb-1">মোট সংগৃহীত কুরিয়ার ক্যাশ</span>
                <span class="text-lg sm:text-2xl font-black text-slate-900 font-mono whitespace-nowrap">৳<?= number_format($totalCash) ?></span>
                <p class="text-[11px] text-emerald-600 font-bold mt-1">রিয়েলাইজড ডেলিভার্ড ক্যাশ</p>
            </div>
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-orange-200/70 border-l-4 border-l-orange-500 shadow-sm min-w-0">
                <span class="text-xs font-bold text-slate-500 block mb-1">মোট ফেসবুক বিজ্ঞাপন ইনভেস্টমেন্ট</span>
                <span class="text-lg sm:text-2xl font-black text-orange-600 font-mono whitespace-nowrap">৳<?= number_format($totalAd) ?></span>
                <p class="text-[11px] text-orange-700/80 font-bold mt-1">সব পার্টনারের সম্মিলিত অ্যাড</p>
            </div>
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-orange-200/70 border-l-4 <?= $totalNet >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' ?> shadow-sm min-w-0">
                <span class="text-xs font-bold text-slate-500 block mb-1">মোট বিজনেসের নিট প্রফিট</span>
                <span class="text-lg sm:text-2xl font-black <?= $totalNet >= 0 ? 'text-emerald-600' : 'text-rose-600' ?> font-mono whitespace-nowrap">৳<?= number_format($totalNet) ?></span>
                <p class="text-[11px] text-slate-400 font-medium mt-1">সব খরচ বাদে আসল লাভ</p>
            </div>
            <div class="bg-gradient-to-br from-orange-50/80 to-amber-50/70 text-orange-950 p-4 sm:p-5 rounded-2xl shadow-sm border border-orange-200 border-l-4 border-l-amber-500 min-w-0">
                <span class="text-xs font-bold text-orange-800 block mb-1">পার্টনারদের নিট প্রাপ্য (বেতন ও খরচ বাদে)</span>
                <span class="text-lg sm:text-2xl font-black text-orange-600 font-mono whitespace-nowrap">৳<?= number_format($totalPayable) ?></span>
                <p class="text-[11px] text-orange-700/90 font-bold mt-1">মোট ৫০% শেয়ার: ৳<?= number_format($totalShare) ?></p>
            </div>
        </div>

        <!-- Partners Table / Mobile Cards -->
        <?php require __DIR__ . '/includes/components/partner_monitor_table.php'; ?>

        <!-- 30-Day Daily Breakdown Table -->
        <?php require __DIR__ . '/../includes/components/partner_daily_breakdown_table.php'; ?>

        <!-- Settlements History Table Component -->
        <?php require __DIR__ . '/includes/components/partner_settlements_table.php'; ?>
    </div>

    <!-- Modals: Ad Spend, Payout, and Time-Stamped Deal -->
    <?php require __DIR__ . '/includes/components/partner_monitor_modals.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
