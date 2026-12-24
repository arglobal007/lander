<?php
declare(strict_types=1);

/**
 * Mobile/Tablet District Branch Card Component for Owner Panopticon
 * Mirrors Desktop district_table_row.php metrics & actions cleanly.
 * Strictly < 80 lines (Rule 3 Compliant).
 */

$d = $d ?? [];
$branchId = (int)($d['branch_id'] ?? 0);
$isFrozen = !empty($d['is_frozen']);
$hasPartner = !empty($d['partner_id']);
$delRate = (float)($d['delivery_rate_pct'] ?? 0.0);
$distName = trim((string)($d['district_name'] ?? ''));
$branchName = trim((string)($d['branch_name'] ?? ''));
$showSubBranch = ($branchName !== '' && $branchName !== $distName);
?>
<div class="bg-white p-3.5 rounded-2xl border <?= $isFrozen ? 'border-rose-300 bg-rose-50/40' : 'border-orange-200/80' ?> shadow-sm space-y-2.5 text-xs flex flex-col justify-between">
    <div class="space-y-2">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="w-2 h-2 rounded-full shrink-0 <?= $isFrozen ? 'bg-rose-500' : ($hasPartner ? 'bg-emerald-500' : 'bg-slate-300') ?>"></span>
                    <span class="font-black text-slate-900 text-sm"><?= htmlspecialchars($distName ?: $branchName) ?></span>
                    <?php if (!empty($d['pathao_store_id'])): ?>
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-50 text-amber-800 border border-amber-200 font-mono">#<?= (int)$d['pathao_store_id'] ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($showSubBranch): ?>
                    <div class="text-[11px] font-bold text-indigo-700 truncate mt-0.5"><?= htmlspecialchars($branchName) ?></div>
                <?php endif; ?>
                <div class="text-[11px] text-slate-500 mt-0.5">
                    <?= htmlspecialchars((string)($d['division'] ?? '')) ?> • পার্টনার:
                    <span class="font-bold <?= $hasPartner ? 'text-orange-700' : 'text-slate-400 italic' ?>"><?= htmlspecialchars((string)($d['partner_name'] ?: 'বাকি')) ?></span>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1 shrink-0">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200"><?= (int)($d['active_sub_staff_count'] ?? 0) ?> স্টাফ</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $delRate >= 80 ? 'bg-emerald-100 text-emerald-800' : ($delRate >= 65 ? 'bg-amber-100 text-amber-800' : ($delRate > 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-400')) ?>"><?= $delRate ?>%</span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-orange-100 font-mono text-[11px]">
            <div><span class="text-[10px] font-sans text-slate-400 block">ডেলি/রিটার্ন</span><span class="font-bold text-emerald-700">✓<?= (int)($d['delivered_orders'] ?? 0) ?></span> / <span class="text-rose-600">↩<?= (int)($d['returned_orders'] ?? 0) ?></span></div>
            <div class="text-center"><span class="text-[10px] font-sans text-slate-400 block">কালেকশন</span><span class="font-bold text-slate-900">৳<?= number_format((float)($d['delivered_revenue'] ?? 0)) ?></span></div>
            <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">ব্যয়</span><span class="font-bold text-rose-600">৳<?= number_format((float)($d['total_logged_expenses'] ?? 0)) ?></span></div>
        </div>
    </div>

    <?php if ($branchId > 0): ?>
    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
        <button type="button" onclick="openQuickQuotaModal(<?= $branchId ?>)" class="flex-1 px-2 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-[11px] cursor-pointer whitespace-nowrap"><i class="fa-solid fa-boxes-packing mr-1"></i>মাল</button>
        <?php if ($hasPartner): ?>
            <?php $adModalTitle = $distName . ($showSubBranch ? ' — ' . $branchName : ''); ?>
            <button type="button" onclick="openDistrictAdModal(<?= $branchId ?>, <?= (int)$d['partner_id'] ?>, '<?= htmlspecialchars(addslashes($adModalTitle)) ?>', '<?= htmlspecialchars(addslashes((string)$d['partner_name'])) ?>')" class="flex-1 px-2 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[11px] cursor-pointer whitespace-nowrap"><i class="fa-solid fa-dollar-sign mr-0.5"></i>ডলার</button>
            <a href="switch_employee.php?id=<?= (int)$d['partner_id'] ?>" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px]" title="পার্টনার প্যানেল"><i class="fa-solid fa-eye"></i></a>
        <?php endif; ?>
        <button type="button" onclick="openAssignModal(<?= $branchId ?>, '<?= htmlspecialchars(addslashes($distName)) ?>', <?= (int)($d['partner_id'] ?? 0) ?>, <?= (int)($d['pathao_store_id'] ?? 0) ?>, <?= (float)($d['profit_share_pct'] ?? 50) ?>)" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] cursor-pointer" title="কনফিগার"><i class="fa-solid fa-gear"></i></button>
    </div>
    <?php endif; ?>
</div>
