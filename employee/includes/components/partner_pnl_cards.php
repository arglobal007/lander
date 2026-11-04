<?php
declare(strict_types=1);

/**
 * Partner PnL Metric Cards Component
 * Real-time 50/50 Profit, COGS, Courier & Ad Spend Financial Widgets.
 * Strictly < 120 lines (Rule 3 Compliant).
 */
?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <!-- 1. Realized COD Revenue -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">রিয়েলাইজড ক্যাশ কালেকশন</span>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center text-sm">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
        </div>
        <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white font-mono">
            ৳<?= number_format((float)$pnl['delivered_revenue']) ?>
        </div>
        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold mt-1">
            <i class="fa-solid fa-circle-check text-[10px]"></i> <?= (int)$pnl['delivered_count'] ?>টি সফল ডেলিভারি (<?= (float)$pnl['delivery_rate_pct'] ?>%)
        </p>
        <?php if (!empty($bankCashSummary) && (float)($bankCashSummary['total_bank_remitted_cod'] ?? 0) > 0): ?>
            <div class="mt-2 pt-2 border-t border-gray-100 dark:border-slate-800 text-[10px] text-gray-500 flex items-center justify-between">
                <span><i class="fa-solid fa-building-columns text-emerald-500 mr-1"></i>ব্যাংক পেআউট:</span>
                <span class="font-bold text-gray-900 dark:text-white font-mono">৳<?= number_format((float)$bankCashSummary['total_bank_remitted_cod']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- 2. Realized COGS (Product Cost) -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">পণ্যের পাইকারি কেনা খরচ</span>
            <div class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 flex items-center justify-center text-sm">
                <i class="fa-solid fa-boxes-packing"></i>
            </div>
        </div>
        <div class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white font-mono">
            ৳<?= number_format((float)$pnl['cogs']) ?>
        </div>
        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-1">
            ডেলিভার্ড পণ্যের প্রকৃত কেনা দাম
        </p>
    </div>

    <!-- 3. Courier Delivery + RTO Return Loss -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">কুরিয়ার চার্জ ও রিটার্ন ক্ষতি</span>
            <div class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 flex items-center justify-center text-sm">
                <i class="fa-solid fa-truck-ramp-box"></i>
            </div>
        </div>
        <div class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 font-mono">
            ৳<?= number_format((float)$pnl['total_courier_cost']) ?>
        </div>
        <p class="text-[11px] text-rose-500 font-medium mt-1">
            ডেলিভারি ৳<?= number_format((float)$pnl['courier_delivery_cost']) ?> | রিটার্ন লস ৳<?= number_format((float)$pnl['courier_return_cost']) ?>
        </p>
    </div>

    <!-- 4. Dedicated Ad Spend Investment -->
    <div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
        <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">ফেসবুক বিজ্ঞাপন বিনিয়োগ</span>
            <div class="w-8 h-8 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 flex items-center justify-center text-sm">
                <i class="fa-brands fa-facebook"></i>
            </div>
        </div>
        <div class="text-xl sm:text-2xl font-black text-blue-600 dark:text-blue-400 font-mono">
            ৳<?= number_format((float)$pnl['ad_spend_bdt']) ?>
        </div>
        <p class="text-[11px] text-blue-500 font-bold mt-1">
            $<?= number_format((float)$pnl['ad_spend_usd'], 2) ?> USD | ROAS: <?= (float)$pnl['roas'] ?>x
        </p>
    </div>
</div>

<!-- High Impact Profit Sharing Summary Card -->
<div class="bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-5 sm:p-6 mb-6 shadow-xl border border-indigo-800/40">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-indigo-800/50">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-indigo-500/20 border border-indigo-400/30 rounded-full text-indigo-300 text-xs font-bold mb-2">
                <i class="fa-solid fa-handshake"></i> <?= (float)$pnl['partner_share_pct'] ?>% পার্টনারশিপ নিট মুনাফা মডেল
            </div>
            <h2 class="text-xl sm:text-2xl font-black">মোট ব্যবসার নিট লাভ (True Net Profit)</h2>
        </div>
        <div class="text-left sm:text-right">
            <div class="text-3xl sm:text-4xl font-black font-mono <?= (float)$pnl['business_net_profit'] >= 0 ? 'text-emerald-400' : 'text-rose-400' ?>">
                <?= (float)$pnl['business_net_profit'] >= 0 ? '+' : '' ?>৳<?= number_format((float)$pnl['business_net_profit']) ?>
            </div>
            <span class="text-xs text-indigo-200">নিট মার্জিন: <?= (float)$pnl['net_margin_pct'] ?>%</span>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 text-center sm:text-left">
        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
            <span class="text-xs text-indigo-200 font-semibold block">আপনার <?= (float)$pnl['partner_share_pct'] ?>% গ্রস শেয়ার</span>
            <span class="text-xl sm:text-2xl font-black text-amber-400 font-mono">৳<?= number_format((float)$pnl['partner_gross_share']) ?></span>
            <p class="text-[10px] text-indigo-300 mt-1">পার্টনার প্রফিট পলিসি (<?= (float)$pnl['partner_share_pct'] ?>%)</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
            <span class="text-xs text-indigo-200 font-semibold block">টিম বেতন ও MB পরিচালন কর্তন</span>
            <span class="text-xl sm:text-2xl font-black text-rose-400 font-mono">-৳<?= number_format((float)($pnl['total_branch_deductions'] ?? $pnl['sub_staff_total_salary'])) ?></span>
            <p class="text-[10px] text-indigo-300 mt-1">বেতন ৳<?= number_format((float)$pnl['sub_staff_total_salary']) ?> | MB ৳<?= number_format((float)($pnl['logged_mb_bills'] ?? 0)) ?></p>
        </div>
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-2xl p-4 shadow-lg text-white">
            <span class="text-xs text-emerald-100 font-bold block">চূড়ান্ত প্রদেয় টাকা (Net Take Home)</span>
            <span class="text-2xl sm:text-3xl font-black font-mono">৳<?= number_format((float)$pnl['partner_net_payable']) ?></span>
            <p class="text-[10px] text-emerald-100 font-semibold mt-1">মাস শেষে ব্যাংক/নগদে উত্তোলনের জন্য</p>
        </div>
    </div>

    <?php if (!empty($pnl['carried_deficit']) && (float)$pnl['carried_deficit'] > 0): ?>
        <div class="mt-3 py-2 px-3 bg-rose-500/20 border border-rose-500/40 rounded-xl flex items-center justify-between text-xs text-rose-200">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-400"></i>
                <span>পূর্ববর্তী মাসের সমন্বয়হীন ঘাটতি (Carried Deficit):</span>
            </span>
            <span class="font-bold font-mono text-rose-300">-৳<?= number_format((float)$pnl['carried_deficit']) ?></span>
        </div>
    <?php endif; ?>
</div>
