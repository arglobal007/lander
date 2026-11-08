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
        $rate = (float)($_POST['exchange_rate'] ?? 124.0);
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

$range = (string)($_GET['range'] ?? 'this_month');
$startDate = date('Y-m-01');
$endDate   = date('Y-m-d');
if ($range === 'today') { $startDate = date('Y-m-d'); $endDate = $startDate; }
elseif ($range === 'yesterday') { $startDate = date('Y-m-d', strtotime('-1 day')); $endDate = $startDate; }
elseif ($range === 'last_7_days') { $startDate = date('Y-m-d', strtotime('-7 days')); }

$staffList = $pdo->query("SELECT id, name, email, phone, is_partner, profit_share_pct FROM employees WHERE is_active = 1 AND (is_partner = 1 OR id IN (19, 20, 21, 28, 32, 53, 74)) ORDER BY is_partner DESC, name ASC")->fetchAll(PDO::FETCH_ASSOC);

$partnerMetrics = [];
$totalCash = 0.0; $totalAd = 0.0; $totalNet = 0.0; $totalShare = 0.0;
foreach ($staffList as $stf) {
    $m = PartnerProfitService::calculatePartnerPnL($pdo, (int)$stf['id'], $startDate, $endDate);
    $partnerMetrics[] = $m;
    $totalCash += (float)$m['delivered_revenue'];
    $totalAd += (float)$m['ad_spend_bdt'];
    $totalNet += (float)$m['business_net_profit'];
    $totalShare += (float)$m['partner_gross_share'];
}

$settlements = PartnerSettlementService::getSettlements($pdo, null, 15);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পার্টনারশিপ পোর্টফোলিও ও ৫০/৫০ প্রফিট হাব | সুপার-এডমিন</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-amber-50 border border-amber-200 rounded-full text-amber-800 text-xs font-bold mb-2">
                    <i class="fa-solid fa-crown text-amber-600"></i> সুপার-এডমিন পার্টনারশিপ কন্ট্রোল সেন্টার
                </div>
                <h1 class="text-2xl font-black text-slate-900">৫০/৫০ পার্টনারশিপ পোর্টফোলিও ওভারভিউ</h1>
                <p class="text-xs text-slate-500 mt-0.5">রিয়েল-টাইম কুরিয়ার ক্যাশ, প্রোডাক্ট কস্ট, অ্যাড ইনভেস্টমেন্ট ও নিট প্রফিট শেয়ারিং</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="district_franchise_hub.php" class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-map-location-dot"></i> ৬৪ জেলা কমান্ড হাব
                </a>
                <a href="pnl.php" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">জেনারেল P&L</a>
                <a href="orders.php" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition shadow-xs">অল অর্ডার</a>
            </div>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="bg-emerald-600 text-white p-3.5 px-5 rounded-2xl text-xs font-bold shadow-md flex items-center justify-between">
                <span><i class="fa-solid fa-circle-check mr-2"></i><?= htmlspecialchars($flash) ?></span>
                <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Portfolio High Level KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 block mb-1">মোট সংগৃহীত কুরিয়ার ক্যাশ</span>
                <span class="text-2xl font-black text-slate-900 font-mono">৳<?= number_format($totalCash) ?></span>
                <p class="text-[11px] text-emerald-600 font-bold mt-1">রিয়েলাইজড ডেলিভার্ড ক্যাশ</p>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 block mb-1">মোট ফেসবুক বিজ্ঞাপন ইনভেস্টমেন্ট</span>
                <span class="text-2xl font-black text-blue-600 font-mono">৳<?= number_format($totalAd) ?></span>
                <p class="text-[11px] text-blue-500 font-bold mt-1">সব পার্টনারের সম্মিলিত অ্যাড</p>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <span class="text-xs font-bold text-slate-400 block mb-1">মোট বিজনেসের নিট প্রফিট</span>
                <span class="text-2xl font-black <?= $totalNet >= 0 ? 'text-emerald-600' : 'text-rose-600' ?> font-mono">৳<?= number_format($totalNet) ?></span>
                <p class="text-[11px] text-slate-400 font-medium mt-1">সব খরচ বাদে আসল লাভ</p>
            </div>
            <div class="bg-slate-900 text-white p-5 rounded-3xl shadow-lg border border-slate-800">
                <span class="text-xs font-bold text-amber-400 block mb-1">পার্টনারদের মোট ৫০% শেয়ার</span>
                <span class="text-2xl font-black text-amber-300 font-mono">৳<?= number_format($totalShare) ?></span>
                <p class="text-[11px] text-slate-300 font-medium mt-1">কর্মচারীদের মোট প্রফিট অংশ</p>
            </div>
        </div>

        <!-- Partners Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs">
            <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-users text-indigo-600"></i> পার্টনারভিত্তিক রিয়েল-টাইম লাভ-ক্ষতি খতিয়ান
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-3">পার্টনার</th>
                            <th class="py-3 px-3">ডেলিভারি</th>
                            <th class="py-3 px-3 font-mono">ক্যাশ কালেকশন</th>
                            <th class="py-3 px-3 font-mono">অ্যাড স্পেন্ড</th>
                            <th class="py-3 px-3 font-mono">নিট প্রফিট</th>
                            <th class="py-3 px-3 font-mono">৫০% শেয়ার</th>
                            <th class="py-3 px-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($partnerMetrics as $pm): $pInfo = $pm['partner']; ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3.5 px-3">
                                    <span class="font-extrabold text-slate-900 block"><?= htmlspecialchars((string)$pInfo['name']) ?></span>
                                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                        <span class="text-[10px] text-slate-400">ID: <?= (int)$pInfo['id'] ?> | <?= !empty($pInfo['is_partner']) ? '⭐ ' . (float)$pm['partner_share_pct'] . '% পার্টনার' : 'স্টাফ' ?></span>
                                        <?php if (!empty($pm['assigned_landing_pages'])): ?>
                                            <span class="text-[9px] bg-indigo-50 text-indigo-700 border border-indigo-200/60 px-1.5 py-0.2 rounded-md font-bold" title="অ্যাসাইন করা ল্যান্ডিং পেজ"><?= count($pm['assigned_landing_pages']) ?>টি সাইট</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 font-bold"><?= (int)$pm['delivered_count'] ?> / <?= (int)$pm['total_orders'] ?> (<?= (float)$pm['delivery_rate_pct'] ?>%)</td>
                                <td class="py-3.5 px-3 font-mono font-bold text-emerald-700">৳<?= number_format((float)$pm['delivered_revenue']) ?></td>
                                <td class="py-3.5 px-3 font-mono text-blue-600 font-bold">৳<?= number_format((float)$pm['ad_spend_bdt']) ?></td>
                                <td class="py-3.5 px-3 font-mono font-black <?= (float)$pm['business_net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format((float)$pm['business_net_profit']) ?></td>
                                <td class="py-3.5 px-3 font-mono font-black text-amber-600">৳<?= number_format((float)$pm['partner_gross_share']) ?></td>
                                <td class="py-3.5 px-3 text-right space-x-1">
                                    <button type="button" onclick="openDealModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>', <?= (float)$pm['partner_share_pct'] ?>)" class="px-2 py-1.5 bg-amber-50 text-amber-800 hover:bg-amber-100 rounded-xl font-bold text-xs" title="প্রফিট চুক্তি পরিবর্তন">
                                        <i class="fa-solid fa-file-signature"></i> ডিল
                                    </button>
                                    <button type="button" onclick="openAdModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>')" class="px-2 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-xl font-bold text-xs" title="অ্যাড যোগ করুন">
                                        <i class="fa-solid fa-plus"></i> অ্যাড
                                    </button>
                                    <form method="POST" onsubmit="return confirm('আপনি কি চলতি মাসের স্টেটমেন্ট লক করতে চান?');" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
                                        <input type="hidden" name="action" value="lock_settlement">
                                        <input type="hidden" name="partner_id" value="<?= (int)$pInfo['id'] ?>">
                                        <input type="hidden" name="settlement_month" value="<?= date('Y-m', strtotime($startDate)) ?>">
                                        <button type="submit" class="px-2 py-1.5 bg-slate-900 text-white hover:bg-slate-800 rounded-xl font-bold text-xs" title="মাসিক স্টেটমেন্ট লক">
                                            <i class="fa-solid fa-lock"></i> ক্লোজ
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Settlements History Table Component -->
        <?php require __DIR__ . '/includes/components/partner_settlements_table.php'; ?>
    </div>

    <!-- Modals: Ad Spend, Payout, and Time-Stamped Deal -->
    <?php require __DIR__ . '/includes/components/partner_monitor_modals.php'; ?>
</body>
</html>
