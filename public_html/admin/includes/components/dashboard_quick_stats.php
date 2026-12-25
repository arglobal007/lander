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

    <?php
        $roots = $systemVitals['roots'] ?? [];
        $healthyCount = (int)($systemVitals['healthy_count'] ?? 0);
        $totalRoots = (int)($systemVitals['total_roots'] ?? 4);
        $allRootsOk = ($totalRoots > 0 && $healthyCount === $totalRoots);
    ?>
    <div class="pt-4 border-t border-slate-100 space-y-2.5">
        <div class="bg-gradient-to-r <?= $allRootsOk ? 'from-emerald-50 to-teal-50 border-emerald-200/70' : 'from-orange-50 to-amber-50 border-orange-200/70' ?> rounded-xl px-2.5 py-2 border flex items-center justify-between gap-1.5">
            <div class="flex items-center gap-1.5 min-w-0">
                <div class="w-2 h-2 rounded-full <?= $allRootsOk ? 'bg-emerald-500' : 'bg-amber-500' ?> animate-pulse shrink-0"></div>
                <span class="text-[11px] font-bold text-slate-800 whitespace-nowrap">সিস্টেম শিকড় স্বাস্থ্য</span>
            </div>
            <span class="text-[10px] font-black <?= $allRootsOk ? 'text-emerald-700 bg-emerald-100/80' : 'text-amber-800 bg-amber-100/90' ?> px-1.5 py-0.5 rounded-full shrink-0 whitespace-nowrap">
                <?= $allRootsOk ? "সব সচল ({$healthyCount}/{$totalRoots})" : "সতর্কতা ({$healthyCount}/{$totalRoots})" ?>
            </span>
        </div>
        <?php if (!empty($roots)): ?>
        <div class="grid grid-cols-2 gap-1.5">
            <?php foreach ($roots as $root): ?>
                <div class="px-2 py-1.5 rounded-lg border <?= !empty($root['ok']) ? 'bg-slate-50 border-slate-200/70' : 'bg-rose-50 border-rose-200' ?>" title="<?= htmlspecialchars((string)($root['detail'] ?? '')) ?>">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[10px] font-black text-slate-700"><?= htmlspecialchars((string)$root['label']) ?></span>
                        <span class="text-[10px] font-bold <?= !empty($root['ok']) ? 'text-emerald-700' : 'text-rose-700' ?>"><?= htmlspecialchars((string)$root['status']) ?></span>
                    </div>
                    <p class="text-[9px] text-slate-500 leading-tight mt-0.5 whitespace-nowrap truncate"><?= htmlspecialchars((string)($root['detail'] ?? '')) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
