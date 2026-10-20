<?php
declare(strict_types=1);

/**
 * Admin Dashboard Quick Stats Component
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 100 lines (FAANG Modular Rule 3)
 */
?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-5 flex flex-col justify-between">
    <div>
        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-sm font-bold shadow-xs">
                <i class="fa-solid fa-chart-pie"></i>
            </span>
            <div>
                <h3 class="font-extrabold text-sm text-slate-800">সারসংক্ষেপ (Quick Stats)</h3>
                <p class="text-[11px] text-slate-400">গুরুত্বপূর্ণ সেলস ইনসাইটস</p>
            </div>
        </div>

        <div class="divide-y divide-slate-100 pt-1">
            <?php foreach ($overviewMetrics as $metric): ?>
                <div class="py-2.5 flex items-center justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-700"><?= htmlspecialchars((string)$metric['label']) ?></h4>
                        <p class="text-[10px] text-slate-400"><?= htmlspecialchars((string)$metric['tooltip']) ?></p>
                    </div>
                    <span class="text-xs font-black text-slate-900 font-mono bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/60"><?= htmlspecialchars((string)$metric['value']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="pt-4 border-t border-slate-100">
        <div class="bg-gradient-to-r from-orange-50 to-amber-50 rounded-xl p-3 border border-orange-200/60 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></div>
                <span class="text-xs font-bold text-slate-800">সিস্টেম স্ট্যাটাস</span>
            </div>
            <span class="text-[11px] font-black text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full">
                সচল (Operational)
            </span>
        </div>
    </div>
</div>
