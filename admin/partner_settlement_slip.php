<?php
declare(strict_types=1);

/**
 * Official Printable Partner Settlement Statement / VIP Executive Report
 * Misty Rani Shop / KhajuraBazar Branded White + Orange VIP Voucher.
 * Strictly < 260 lines (Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/partner_settlement_service.php';
require_once __DIR__ . '/../includes/services/partner_daily_ledger_service.php';

$currentAdmin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$isAdmin = !empty($currentAdmin) || (function_exists('baby_katha_is_admin') && baby_katha_is_admin());
$currentEmp = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;

$settlementId = (int)($_GET['id'] ?? 0);
$pdo = baby_katha_db();
$slip = PartnerSettlementService::getSettlementById($pdo, $settlementId);

if (!$slip) {
    die('সেটেলমেন্ট স্টেটমেন্ট পাওয়া যায়নি।');
}
if (!$isAdmin && (!$currentEmp || (int)$currentEmp['id'] !== (int)$slip['employee_id'])) {
    die('অননুমোদিত অ্যাক্সেস। কেবল অ্যাডমিন অথবা সংশ্লিষ্ট পার্টনার এই স্টেটমেন্ট দেখতে পারবেন।');
}

$mStart = $slip['settlement_month'] . '-01';
$mEnd = date('Y-m-t', strtotime($mStart));
$monthLabel = date('F Y', strtotime($mStart));
$dailySummary = PartnerDailyLedgerService::getDailyBreakdown($pdo, (int)$slip['employee_id'], $mStart, $mEnd);
$dailyRows = array_reverse($dailySummary['days'] ?? []);

$branchName = 'মেইন হাব';
try {
    $bStmt = $pdo->prepare("SELECT COALESCE(b.branch_name, 'মেইন হাব') FROM employees e LEFT JOIN business_branches b ON b.id = e.branch_id WHERE e.id = ? LIMIT 1");
    $bStmt->execute([(int)$slip['employee_id']]);
    $branchName = (string)($bStmt->fetchColumn() ?: 'মেইন হাব');
} catch (Throwable) {}

$totalExp = (float)$slip['cogs_amount'] + (float)$slip['courier_delivery_cost'] + (float)$slip['courier_return_cost'] + (float)$slip['ad_spend_bdt'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Misty Rani Shop VIP Settlement - <?= htmlspecialchars($slip['employee_name']) ?> (<?= htmlspecialchars($slip['settlement_month']) ?>)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .vip-sheet { box-shadow: none !important; border: 1px solid #fed7aa !important; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-orange-50/70 via-white to-amber-50/50 min-h-screen p-3 sm:p-8 flex justify-center">
    <div class="max-w-4xl w-full space-y-4">
        <div class="flex items-center justify-between no-print">
            <a href="javascript:history.back()" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-2xs transition">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> ফিরে যান
            </a>
            <button onclick="window.print()" class="px-5 py-2.5 bg-gradient-to-r from-orange-600 to-amber-500 hover:from-orange-700 hover:to-amber-600 text-white rounded-xl text-xs font-black transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-print"></i> VIP স্টেটমেন্ট প্রিন্ট / PDF সংরক্ষণ
            </button>
        </div>

        <div class="vip-sheet bg-white rounded-3xl shadow-xl border border-orange-200/80 overflow-hidden">
            <!-- Branded Orange VIP Header -->
            <div class="bg-gradient-to-r from-orange-600 via-orange-500 to-amber-500 text-white p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-white text-orange-600 flex items-center justify-center font-black text-xl shadow-md shrink-0">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-widest text-orange-100">Official Franchise &amp; Partner Statement</div>
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight">Misty Rani Shop (মিষ্টি রানী শপ)</h1>
                        <p class="text-xs text-orange-50 font-semibold">মাসিক ১ তারিখ কাটঅফ • ৫০/৫০ নিট প্রফিট সেটেলমেন্ট রিপোর্ট</p>
                    </div>
                </div>
                <div class="text-left sm:text-right bg-white/15 backdrop-blur-xs rounded-2xl px-4 py-2.5 border border-white/25">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-orange-100 block">ভাউচার নং #ST-<?= (int)$slip['id'] ?></span>
                    <span class="text-lg font-black block"><?= htmlspecialchars($monthLabel) ?></span>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $slip['status'] === 'paid' ? 'bg-emerald-500 text-white' : 'bg-white text-orange-700' ?>">
                        <?= $slip['status'] === 'paid' ? '✔ পরিশোধিত (PAID)' : '⏳ অনুমোদিত হিসাব (CALCULATED)' ?>
                    </span>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <!-- Partner & Cut-off Meta -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-orange-50/50 border border-orange-200/70 rounded-2xl p-4 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">পার্টনার ও ব্রাঞ্চ</span>
                        <span class="text-sm font-black text-slate-900 block"><?= htmlspecialchars($slip['employee_name']) ?></span>
                        <span class="text-[11px] font-bold text-orange-700"><?= htmlspecialchars($branchName) ?> • <?= htmlspecialchars($slip['employee_phone'] ?: 'N/A') ?></span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">হিসাবের সময়সীমা (১ তারিখ কাটঅফ)</span>
                        <span class="font-bold text-slate-800 block"><?= date('d M Y', strtotime($mStart)) ?> — <?= date('d M Y', strtotime($mEnd)) ?></span>
                        <span class="text-[11px] text-slate-500">পে-আউট তারিখ: পরবর্তী মাসের ১০ তারিখ</span>
                    </div>
                    <div class="sm:text-right">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">প্রফিট শেয়ার চুক্তি</span>
                        <span class="text-sm font-black text-orange-600"><?= (float)$slip['partner_share_pct'] ?>% পার্টনার / <?= 100 - (float)$slip['partner_share_pct'] ?>% কোম্পানি</span>
                        <span class="text-[11px] text-slate-500 block">জেনারেট: <?= date('d M Y, h:i A') ?></span>
                    </div>
                </div>

                <!-- 4 Executive KPI Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                        <span class="text-[10px] font-bold text-emerald-700 uppercase block">ডেলিভার্ড ক্যাশ</span>
                        <span class="text-lg font-black font-mono text-emerald-900">৳<?= number_format((float)$slip['delivered_revenue']) ?></span>
                        <span class="text-[10px] text-emerald-700 block"><?= (int)$slip['delivered_orders_count'] ?>টি পার্সেল</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-200">
                        <span class="text-[10px] font-bold text-rose-700 uppercase block">মোট খরচ ও অ্যাড</span>
                        <span class="text-lg font-black font-mono text-rose-900">৳<?= number_format($totalExp) ?></span>
                        <span class="text-[10px] text-rose-700 block">COGS + কুরিয়ার + $<?= number_format((float)$slip['ad_spend_usd'], 2) ?></span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                        <span class="text-[10px] font-bold text-slate-500 uppercase block">ব্যবসার নিট লাভ</span>
                        <span class="text-lg font-black font-mono <?= (float)$slip['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">৳<?= number_format((float)$slip['net_profit']) ?></span>
                        <span class="text-[10px] text-slate-500 block">সকল খরচ সমন্বয়ের পর</span>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-gradient-to-br from-orange-600 to-amber-500 text-white shadow-sm">
                        <span class="text-[10px] font-bold text-orange-100 uppercase block">চূড়ান্ত প্রদেয় টাকা</span>
                        <span class="text-lg font-black font-mono">৳<?= number_format((float)$slip['partner_net_payable']) ?></span>
                        <span class="text-[10px] text-orange-50 block">বেতন ও শেয়ার নিষ্পত্তি</span>
                    </div>
                </div>

                <!-- Itemized Financial Breakdown -->
                <div class="overflow-hidden rounded-2xl border border-slate-200">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-900 text-white uppercase text-[10px] tracking-wider">
                            <tr>
                                <th class="py-3 px-4">হিসাবের খাত / বিবরণ</th>
                                <th class="py-3 px-4 text-center">পরিমাণ / নোট</th>
                                <th class="py-3 px-4 text-right font-mono">টাকা (BDT)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono">
                            <tr class="bg-emerald-50/40">
                                <td class="py-3 px-4 font-sans font-bold text-slate-900">(+) সফল ডেলিভারি ক্যাশ কালেকশন (Realized COD)</td>
                                <td class="py-3 px-4 text-center font-sans text-slate-600"><?= (int)$slip['delivered_orders_count'] ?>টি পার্সেল</td>
                                <td class="py-3 px-4 text-right font-bold text-emerald-700">৳<?= number_format((float)$slip['delivered_revenue'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-slate-700">(-) পণ্যের পাইকারি কেনা খরচ (COGS)</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400">ডেলিভার্ড পণ্যের কস্ট</td>
                                <td class="py-2.5 px-4 text-right text-rose-600">-৳<?= number_format((float)$slip['cogs_amount'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-slate-700">(-) সফল পার্সেলের কুরিয়ার চার্জ</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400">ডেলিভারি ফি</td>
                                <td class="py-2.5 px-4 text-right text-rose-600">-৳<?= number_format((float)$slip['courier_delivery_cost'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-slate-700">(-) কাস্টমার রিটার্ন পার্সেল ক্ষতি (RTO Loss)</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400"><?= (int)$slip['returned_orders_count'] ?>টি রিটার্ন</td>
                                <td class="py-2.5 px-4 text-right text-rose-600">-৳<?= number_format((float)$slip['courier_return_cost'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-slate-700">(-) ফেসবুক বিজ্ঞাপন বিনিয়োগ (Ad Spend)</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400">$<?= number_format((float)$slip['ad_spend_usd'], 2) ?> USD</td>
                                <td class="py-2.5 px-4 text-right text-blue-600">-৳<?= number_format((float)$slip['ad_spend_bdt'], 2) ?></td>
                            </tr>
                            <tr class="bg-slate-100 font-sans font-extrabold">
                                <td class="py-3 px-4 text-slate-900">(=) মোট ব্যবসার নিট মুনাফা (Net Profit)</td>
                                <td class="py-3 px-4 text-center text-slate-500">সকল খরচ বাদে</td>
                                <td class="py-3 px-4 text-right font-mono <?= (float)$slip['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">৳<?= number_format((float)$slip['net_profit'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-orange-700 font-bold">(★) পার্টনারের <?= (float)$slip['partner_share_pct'] ?>% গ্রস শেয়ার</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400">মুনাফার অংশ</td>
                                <td class="py-2.5 px-4 text-right font-bold text-orange-600">৳<?= number_format((float)$slip['partner_gross_share'], 2) ?></td>
                            </tr>
                            <tr>
                                <td class="py-2.5 px-4 font-sans text-slate-700">(-) সাব-কর্মচারীদের মাসিক বেতন ও খরচ কর্তন</td>
                                <td class="py-2.5 px-4 text-center font-sans text-slate-400">টিম পে-রোল</td>
                                <td class="py-2.5 px-4 text-right text-rose-600">-৳<?= number_format((float)$slip['sub_staff_salary_deduction'], 2) ?></td>
                            </tr>
                            <tr class="bg-gradient-to-r from-slate-900 to-slate-800 text-white font-sans">
                                <td class="py-4 px-4 font-black text-sm">চূড়ান্ত প্রদেয় টাকা (Net Payable / Take Home)</td>
                                <td class="py-4 px-4 text-center text-orange-200 text-xs">মাসিক নিষ্পত্তিকৃত অংশ</td>
                                <td class="py-4 px-4 text-right font-mono font-black text-base text-amber-300">৳<?= number_format((float)$slip['partner_net_payable'], 2) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($dailyRows)): ?>
                    <div class="rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="bg-orange-50 px-4 py-2 text-xs font-black text-orange-900 border-b border-orange-200 flex items-center justify-between">
                            <span><i class="fa-solid fa-calendar-check mr-1.5 text-orange-600"></i> দৈনিক পার্সেল ও অ্যাড ভেরিফিকেশন সারসংক্ষেপ (<?= count($dailyRows) ?> দিন)</span>
                        </div>
                        <table class="w-full text-[11px] text-left font-mono">
                            <thead class="bg-slate-50 text-slate-500 font-sans border-b">
                                <tr>
                                    <th class="py-1.5 px-3">তারিখ</th><th class="py-1.5 px-3">পার্সেল (✓/↩)</th>
                                    <th class="py-1.5 px-3">ক্যাশ</th><th class="py-1.5 px-3">অ্যাড ($)</th>
                                    <th class="py-1.5 px-3 text-right">নিট প্রফিট</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($dailyRows as $dr): ?>
                                    <tr>
                                        <td class="py-1.5 px-3 font-sans font-bold text-slate-700"><?= date('d M', strtotime($dr['date'])) ?></td>
                                        <td class="py-1.5 px-3"><?= $dr['total_orders'] ?> (✓<?= $dr['delivered'] ?> / ↩<?= $dr['returned'] ?>)</td>
                                        <td class="py-1.5 px-3 text-emerald-700">৳<?= number_format($dr['delivered_rev']) ?></td>
                                        <td class="py-1.5 px-3 text-blue-700">৳<?= number_format($dr['ad_bdt']) ?> ($<?= number_format($dr['ad_usd'], 2) ?>)</td>
                                        <td class="py-1.5 px-3 text-right font-bold <?= $dr['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">৳<?= number_format($dr['net_profit']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if (!empty($slip['paid_at'])): ?>
                    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3.5 text-xs text-emerald-900 flex items-center justify-between">
                        <div><span class="font-bold">পরিশোধ তথ্য:</span> <?= htmlspecialchars((string)$slip['payment_method']) ?> | Ref: <?= htmlspecialchars((string)$slip['transaction_ref']) ?></div>
                        <div class="text-[11px] text-emerald-700">তারিখ: <?= htmlspecialchars((string)$slip['paid_at']) ?></div>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-8 pt-10 text-center text-xs text-slate-500">
                    <div>
                        <div class="border-t-2 border-slate-300 pt-2 w-48 mx-auto font-bold text-slate-800">ম্যানেজিং পার্টনারের স্বাক্ষর</div>
                        <p class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($slip['employee_name']) ?> • <?= htmlspecialchars($branchName) ?></p>
                    </div>
                    <div>
                        <div class="border-t-2 border-orange-400 pt-2 w-48 mx-auto font-bold text-slate-800">স্বত্বাধিকারী ও অনুমোদন</div>
                        <p class="text-[10px] text-orange-700 font-bold mt-0.5">Misty Rani Shop (মিষ্টি রানী শপ)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
