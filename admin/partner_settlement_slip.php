<?php
declare(strict_types=1);

/**
 * Official Printable Partner Settlement Statement / Voucher
 * FAANG-Grade Corporate PnL Slip with Signature Blocks & Print-ready Styling.
 * Strictly < 220 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/partner_settlement_service.php';

// Auth: either Admin or logged-in Partner viewing their own slip
$isAdmin = function_exists('baby_katha_is_admin') && baby_katha_is_admin();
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

$monthLabel = date('F Y', strtotime($slip['settlement_month'] . '-01'));
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পার্টনারশিপ সেটেলমেন্ট স্টেটমেন্ট - <?= htmlspecialchars($slip['employee_name']) ?> (<?= htmlspecialchars($slip['settlement_month']) ?>)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .print-border { border: 1px solid #e2e8f0 !important; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen p-4 sm:p-8 flex items-center justify-center">
    <div class="max-w-3xl w-full bg-white rounded-3xl p-6 sm:p-10 shadow-xl border border-slate-200 print-border">
        <!-- Top Action Bar -->
        <div class="flex items-center justify-between pb-6 mb-6 border-b border-slate-100 no-print">
            <a href="javascript:history.back()" class="text-xs font-bold text-slate-500 hover:text-slate-800 transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> ফিরে যান
            </a>
            <button onclick="window.print()" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition shadow-md flex items-center gap-2">
                <i class="fa-solid fa-print"></i> স্টেটমেন্ট প্রিন্ট / PDF সংরক্ষণ
            </button>
        </div>

        <!-- Statement Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-200">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-7 h-7 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-black text-sm">KB</span>
                    <h1 class="text-xl font-extrabold text-slate-900">Misty Rani Shop / KhajuraBazar</h1>
                </div>
                <p class="text-xs text-slate-500 font-semibold">৫০/৫০ পার্টনারশিপ নিট প্রফিট সেটেলমেন্ট ভাউচার</p>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">হিসাব মাস</span>
                <span class="text-lg font-black text-indigo-700"><?= htmlspecialchars($monthLabel) ?></span>
                <div class="mt-1">
                    <span class="px-3 py-0.5 rounded-full text-[11px] font-black uppercase <?= $slip['status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                        <?= $slip['status'] === 'paid' ? '✔ পরিশোধিত (Paid)' : '⏳ হিসাব সম্পন্ন (Calculated)' ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Partner & Store Meta Info -->
        <div class="grid grid-cols-2 gap-4 py-5 bg-slate-50/80 rounded-2xl p-4 my-5 border border-slate-100">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">ম্যানেজিং পার্টনার</span>
                <span class="text-sm font-extrabold text-slate-900 block"><?= htmlspecialchars($slip['employee_name']) ?></span>
                <span class="text-xs text-slate-500 font-mono"><?= htmlspecialchars($slip['employee_phone'] ?: 'N/A') ?></span>
            </div>
            <div class="text-right">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">প্রফিট শেয়ার অনুপাত</span>
                <span class="text-sm font-black text-amber-600"><?= (float)$slip['partner_share_pct'] ?>% (পার্টনার) / <?= 100 - (float)$slip['partner_share_pct'] ?>% (ইনভেস্টর)</span>
                <span class="text-[11px] text-slate-400 block mt-0.5">ভাউচার নং: #ST-<?= (int)$slip['id'] ?></span>
            </div>
        </div>

        <!-- Financial Breakdown Table -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 mb-6">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100/80 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-4">হিসাবের খাত / বিবরণ</th>
                        <th class="py-2.5 px-4 text-center">পরিমাণ / নোট</th>
                        <th class="py-2.5 px-4 text-right font-mono">টাকা (BDT)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono">
                    <tr class="bg-emerald-50/30">
                        <td class="py-3 px-4 font-sans font-bold text-slate-800">
                            (+) সফল ডেলিভারি ক্যাশ কালেকশন (Realized COD)
                        </td>
                        <td class="py-3 px-4 text-center font-sans text-slate-500"><?= (int)$slip['delivered_orders_count'] ?>টি পার্সেল</td>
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
                        <td class="py-3 px-4 text-center text-slate-400">সকল খরচ বাদে</td>
                        <td class="py-3 px-4 text-right font-mono <?= (float)$slip['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">
                            ৳<?= number_format((float)$slip['net_profit'], 2) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-4 font-sans text-indigo-700 font-bold">(★) পার্টনারের ৫০% গ্রস শেয়ার (Gross Share)</td>
                        <td class="py-2.5 px-4 text-center font-sans text-slate-400"><?= (float)$slip['partner_share_pct'] ?>% নিট মুনাফা</td>
                        <td class="py-2.5 px-4 text-right font-bold text-amber-600">৳<?= number_format((float)$slip['partner_gross_share'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-4 font-sans text-slate-700">(-) সাব-কর্মচারীদের মাসিক বেতন কর্তন</td>
                        <td class="py-2.5 px-4 text-center font-sans text-slate-400">টিম মেম্বার পে-রোল</td>
                        <td class="py-2.5 px-4 text-right text-rose-600">-৳<?= number_format((float)$slip['sub_staff_salary_deduction'], 2) ?></td>
                    </tr>
                    <tr class="bg-indigo-900 text-white font-sans">
                        <td class="py-4 px-4 font-black text-sm">চূড়ান্ত প্রদেয় টাকা (Net Payable / Take Home)</td>
                        <td class="py-4 px-4 text-center text-indigo-200 text-xs">মাসিক নিষ্পত্তিকৃত অংশ</td>
                        <td class="py-4 px-4 text-right font-mono font-black text-base text-amber-300">
                            ৳<?= number_format((float)$slip['partner_net_payable'], 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if (!empty($slip['paid_at'])): ?>
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3.5 mb-6 text-xs text-emerald-900 flex items-center justify-between">
                <div>
                    <span class="font-bold">পরিশোধ তথ্য:</span> 
                    <?= htmlspecialchars((string)$slip['payment_method']) ?> | Ref: <?= htmlspecialchars((string)$slip['transaction_ref']) ?>
                </div>
                <div class="text-[11px] text-emerald-700">
                    তারিখ: <?= htmlspecialchars((string)$slip['paid_at']) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Corporate Authorization Signatures -->
        <div class="grid grid-cols-2 gap-8 pt-12 text-center text-xs text-slate-500">
            <div>
                <div class="border-t border-slate-300 pt-2 w-48 mx-auto font-bold text-slate-800">
                    ম্যানেজিং পার্টনারের স্বাক্ষর
                </div>
                <p class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($slip['employee_name']) ?></p>
            </div>
            <div>
                <div class="border-t border-slate-300 pt-2 w-48 mx-auto font-bold text-slate-800">
                    ইনভেস্টর ও স্বত্বাধিকারীর স্বাক্ষর
                </div>
                <p class="text-[10px] text-slate-400 mt-0.5">ব্যবস্থাপনা কর্তৃপক্ষ, KhajuraBazar</p>
            </div>
        </div>
    </div>
</body>
</html>
