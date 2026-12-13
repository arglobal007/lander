<?php
declare(strict_types=1);
/**
 * Partner Simple Visual Summary & Staff-Wise Scorecard
 * Designed so any Branch Manager immediately understands Revenue - Costs = Profit & per-staff parcels/dollars.
 * Strictly < 100 lines (Rule 3 Compliant).
 */
$staffPeriod = $staffPeriodSummary ?? [];
$rev   = (float)($pnl['delivered_revenue'] ?? 0);
$cogs  = (float)($pnl['cogs'] ?? 0);
$cour  = (float)($pnl['total_courier_cost'] ?? 0);
$adBdt = (float)($pnl['ad_spend_bdt'] ?? 0);
$adUsd = (float)($pnl['ad_spend_usd'] ?? 0);
$net   = (float)($pnl['business_net_profit'] ?? 0);
$share = (float)($pnl['partner_gross_share'] ?? 0);
?>
<div class="bg-white dark:bg-slate-900 rounded-3xl border-2 border-indigo-200/80 dark:border-indigo-900/60 p-4 sm:p-5 mb-6 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
        <div>
            <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-calculator text-indigo-600"></i> এক নজরে সহজ হিসাব (<?= htmlspecialchars($startDate) ?> থেকে <?= htmlspecialchars($endDate) ?>)
            </h2>
            <p class="text-[11px] text-slate-500">মোট ক্যাশ থেকে মালের দাম, কুরিয়ার ও ডলার খরচ বাদ দিয়ে আপনার নিট লাভ-লস</p>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold">
            <a href="#daily-ledger" class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">দিনভিত্তিক তালিকা ↓</a>
            <a href="#daily-dispatch-desk" class="px-3 py-1.5 rounded-xl bg-orange-50 text-orange-700 hover:bg-orange-100 transition">আজকের শর্ট/ডিসপ্যাচ ↓</a>
        </div>
    </div>

    <!-- Plain Bengali Equation Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-2 text-center">
        <div class="p-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900">
            <div class="text-[10px] font-bold text-emerald-700">কাস্টমার ক্যাশ (+)</div>
            <div class="text-sm sm:text-base font-black text-emerald-800 dark:text-emerald-300 font-mono">৳<?= number_format($rev) ?></div>
        </div>
        <div class="p-2.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900">
            <div class="text-[10px] font-bold text-amber-700">মালের দাম (-)</div>
            <div class="text-sm sm:text-base font-black text-amber-800 dark:text-amber-300 font-mono">-৳<?= number_format($cogs) ?></div>
        </div>
        <div class="p-2.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900">
            <div class="text-[10px] font-bold text-rose-700">কুরিয়ার+রিটার্ন (-)</div>
            <div class="text-sm sm:text-base font-black text-rose-800 dark:text-rose-300 font-mono">-৳<?= number_format($cour) ?></div>
        </div>
        <div class="p-2.5 rounded-2xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900">
            <div class="text-[10px] font-bold text-blue-700">ডলার খরচ (-)</div>
            <div class="text-sm sm:text-base font-black text-blue-800 dark:text-blue-300 font-mono">-৳<?= number_format($adBdt) ?></div>
            <div class="text-[10px] text-blue-600 font-mono">$<?= number_format($adUsd, 2) ?></div>
        </div>
        <div class="p-2.5 rounded-2xl <?= $net >= 0 ? 'bg-teal-50 border-teal-200' : 'bg-rose-100 border-rose-300' ?> border">
            <div class="text-[10px] font-bold text-slate-700">নিট লাভ / লস (=)</div>
            <div class="text-sm sm:text-base font-black font-mono <?= $net >= 0 ? 'text-teal-700' : 'text-rose-700' ?>"><?= $net >= 0 ? '+' : '' ?>৳<?= number_format($net) ?></div>
        </div>
        <div class="p-2.5 rounded-2xl bg-indigo-600 text-white shadow-xs">
            <div class="text-[10px] font-bold text-indigo-100">আপনার <?= (float)($pnl['partner_share_pct'] ?? 50) ?>% ভাগ</div>
            <div class="text-sm sm:text-base font-black font-mono">৳<?= number_format($share) ?></div>
        </div>
    </div>

    <!-- Staff-wise Parcels & Dollars Summary -->
    <?php if (!empty($staffPeriod)): ?>
        <div class="pt-2">
            <div class="text-xs font-black text-slate-700 dark:text-slate-300 mb-2">👥 এই সময়সীমায় কার নামে কত পার্সেল ও কত ডলার:</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <?php foreach ($staffPeriod as $sp): ?>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-black text-xs text-slate-900 dark:text-white"><?= htmlspecialchars($sp['emp_name']) ?></div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                অর্ডার: <b><?= $sp['total_orders'] ?></b> | ডেলি: <b class="text-emerald-700"><?= $sp['delivered'] ?></b> | রিটার্ন: <b class="text-rose-600"><?= $sp['returned'] ?></b>
                            </div>
                        </div>
                        <div class="text-right font-mono">
                            <div class="text-xs font-black text-blue-700 dark:text-blue-400">$<?= number_format($sp['ad_usd'], 2) ?></div>
                            <div class="text-[10px] text-slate-500">৳<?= number_format($sp['ad_bdt']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
