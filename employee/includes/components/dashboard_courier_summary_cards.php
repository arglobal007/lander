<?php
declare(strict_types=1);

/**
 * Secondary Courier Performance Summary Cards Component
 * High-level courier in-transit, delivered success rate, and return risk overview.
 * Strictly < 80 lines (FAANG Modular Rule 3).
 *
 * @var array $metrics
 */
?>
<!-- 2. Secondary Courier Performance Summary (High-Level Overview on Dashboard) -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
    <!-- Courier In-Transit -->
    <a href="courier.php" class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 border border-cyan-100 dark:border-slate-800 shadow-xs hover:shadow-md transition flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-cyan-50 dark:bg-cyan-950/60 text-cyan-600 dark:text-cyan-400 flex items-center justify-center text-base">
                <i class="fas fa-truck-moving"></i>
            </span>
            <div>
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">কুরিয়ারে পথে আছে</span>
                <h4 class="text-lg font-black text-cyan-700 dark:text-cyan-400 leading-tight">
                    <?= number_format((int)($metrics['in_transit_orders'] ?? 0)) ?>
                </h4>
            </div>
        </div>
        <div class="text-right">
            <span class="text-[10px] text-gray-400 font-semibold block">চলতি COD</span>
            <span class="text-xs font-black text-cyan-600 dark:text-cyan-300 font-mono">৳<?= number_format((float)($metrics['in_transit_cod'] ?? 0)) ?></span>
        </div>
    </a>

    <!-- Delivered & Success Rate -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 border border-emerald-100 dark:border-slate-800 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base">
                <i class="fas fa-circle-check"></i>
            </span>
            <div>
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">সফল ডেলিভারি</span>
                <h4 class="text-lg font-black text-emerald-600 dark:text-emerald-400 leading-tight">
                    <?= number_format((int)($metrics['delivered_orders'] ?? 0)) ?>
                </h4>
            </div>
        </div>
        <div class="text-right">
            <span class="text-xs font-black text-emerald-600 dark:text-emerald-400"><?= $metrics['delivery_rate'] ?>%</span>
            <span class="text-[10px] text-gray-400 block font-mono">৳<?= number_format((float)($metrics['delivered_cod'] ?? 0)) ?></span>
        </div>
    </div>

    <!-- Return Risk & Returned -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 border border-rose-100 dark:border-slate-800 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center text-base">
                <i class="fas fa-triangle-exclamation"></i>
            </span>
            <div>
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">রিটার্ন ঝুঁকি ও ফেরত</span>
                <h4 class="text-lg font-black text-rose-600 dark:text-rose-400 leading-tight">
                    <?= number_format((int)($metrics['returned_orders'] ?? 0)) ?> <span class="text-xs font-normal text-gray-400">ফেরত</span>
                </h4>
            </div>
        </div>
        <div class="text-right">
            <span class="text-xs font-black text-amber-600 dark:text-amber-400"><?= number_format((int)($metrics['at_risk_orders'] ?? 0)) ?></span>
            <span class="text-[10px] text-gray-400 block">২য়-৩য় চেষ্টা</span>
        </div>
    </div>
</div>
