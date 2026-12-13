<?php
declare(strict_types=1);

/**
 * Orders Hub - Mobile Employee Workdesk Cards (< 768px)
 * Prevents 493px horizontal table overflow on smartphones with 1-tap filters.
 * Strictly < 80 lines (Rule 3).
 */
?>
<div id="empDeskMobileCards" class="md:hidden divide-y divide-slate-100 bg-white">
    <?php if (empty($empSummary)): ?>
        <div class="p-6 text-center text-xs text-slate-400">কোনো সক্রিয় এমপ্লয়ি রেকর্ড পাওয়া যায়নি।</div>
    <?php else: ?>
        <?php foreach ($empSummary as $emp):
            $eId = (int)$emp['employee_id'];
            $name = (string)($emp['employee_name'] ?? 'Employee');
            $assigned = (int)($emp['period_assigned'] ?? $emp['today_assigned'] ?? 0);
            $confirmed = (int)($emp['period_confirmed'] ?? $emp['today_confirmed'] ?? 0);
            $activeConfirmed = (int)($emp['active_confirmed'] ?? $emp['total_confirmed'] ?? $confirmed);
            $courier = (int)($emp['period_courier'] ?? $emp['today_courier'] ?? 0);
            $totalPending = (int)($emp['total_pending'] ?? $emp['period_pending'] ?? 0);
        ?>
            <div class="p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-xs text-slate-900 truncate"><?= htmlspecialchars($name) ?></span>
                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold shrink-0 cursor-pointer">
                        ডেস্কে ঢুকুন &rarr;
                    </button>
                </div>
                <div class="grid grid-cols-4 gap-1.5 text-center text-[10px]">
                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="min-h-[38px] p-1.5 rounded-lg bg-slate-50 border border-slate-200 flex flex-col items-center justify-center cursor-pointer">
                        <span class="text-slate-500 font-semibold">লিড</span>
                        <strong class="text-slate-900 font-black text-xs"><?= number_format($assigned) ?></strong>
                    </button>
                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'processing', false, '', '')" class="min-h-[38px] p-1.5 rounded-lg bg-emerald-50 border border-emerald-200 flex flex-col items-center justify-center cursor-pointer">
                        <span class="text-emerald-700 font-semibold">কনফার্ম</span>
                        <strong class="text-emerald-800 font-black text-xs"><?= number_format($activeConfirmed) ?></strong>
                    </button>
                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'courier', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="min-h-[38px] p-1.5 rounded-lg bg-sky-50 border border-sky-200 flex flex-col items-center justify-center cursor-pointer">
                        <span class="text-sky-700 font-semibold">কুরিয়ার</span>
                        <strong class="text-sky-800 font-black text-xs"><?= number_format($courier) ?></strong>
                    </button>
                    <button type="button" onclick="filterByEmployeeAndStatus(<?= $eId ?>, 'new', false, '', '')" class="min-h-[38px] p-1.5 rounded-lg bg-amber-50 border border-amber-200 flex flex-col items-center justify-center cursor-pointer">
                        <span class="text-amber-700 font-semibold">নিউ বাকি</span>
                        <strong class="text-amber-900 font-black text-xs"><?= number_format($totalPending) ?></strong>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="p-3 bg-slate-100/90 flex items-center justify-between gap-2">
            <div class="text-xs font-black text-slate-800">সর্বমোট (Total)</div>
            <div class="flex items-center gap-1.5">
                <button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', false, '', '')" class="min-h-[34px] px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-black cursor-pointer">
                    মোট: <?= number_format($totActiveConfirmed ?? 0) ?>
                </button>
                <button type="button" onclick="filterByEmployeeAndStatus(0, 'all', <?= $isTodayParam ?>, <?= $startParam ?>, <?= $endParam ?>)" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-black cursor-pointer">
                    সব অর্ডার
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>
