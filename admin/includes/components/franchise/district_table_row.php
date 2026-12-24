<?php
declare(strict_types=1);

/**
 * Single District Branch Table Row Component for Owner Panopticon
 * Strictly < 120 lines (Rule 3 Compliant).
 */

$d = $d ?? [];
$isFrozen = !empty($d['is_frozen']);
$hasPartner = !empty($d['partner_id']);
$risk = (string)($d['risk_level'] ?? 'normal');
$delRate = (float)($d['delivery_rate_pct'] ?? 0.0);
$retRate = (float)($d['return_rate_pct'] ?? 0.0);
?>
<tr class="hover:bg-slate-50/70 transition <?= $isFrozen ? 'bg-rose-50/40 opacity-75' : '' ?>">
    <td class="py-2.5 px-1.5">
        <div class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full shrink-0 <?= $isFrozen ? 'bg-rose-500' : ($hasPartner ? 'bg-emerald-500' : 'bg-slate-300') ?>" title="<?= $isFrozen ? 'স্থগিত/ফ্রিজ' : ($hasPartner ? 'সক্রিয় পার্টনার' : 'খালি') ?>"></span>
            <div>
                <span class="font-extrabold text-slate-900 block text-[11px]"><?= htmlspecialchars((string)$d['district_name']) ?></span>
                <?php if (!empty($d['branch_name']) && trim((string)$d['branch_name']) !== trim((string)$d['district_name'])): ?>
                    <span class="text-[10px] font-bold text-indigo-700 block truncate max-w-[150px]" title="<?= htmlspecialchars((string)$d['branch_name']) ?>"><?= htmlspecialchars((string)$d['branch_name']) ?></span>
                <?php endif; ?>
                <div class="flex items-center gap-1 flex-wrap">
                    <span class="text-[9.5px] text-slate-400 font-bold"><?= htmlspecialchars((string)$d['division']) ?></span>
                    <?php if (!empty($d['pathao_store_id'])): ?>
                        <span class="px-1 py-0.2 rounded text-[8.5px] font-black bg-amber-50 text-amber-800 border border-amber-200 font-mono">#<?= (int)$d['pathao_store_id'] ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </td>

    <td class="py-2.5 px-1.5">
        <?php if ($hasPartner): ?>
            <span class="font-bold text-slate-800 block text-[11px] truncate max-w-[90px]"><?= htmlspecialchars((string)$d['partner_name']) ?></span>
            <span class="text-[9.5px] text-slate-500 font-mono"><?= htmlspecialchars((string)($d['partner_phone'] ?: $d['partner_email'])) ?></span>
        <?php else: ?>
            <span class="px-1.5 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-500 italic">বাকি</span>
        <?php endif; ?>
    </td>

    <td class="py-2.5 px-1 font-mono text-center whitespace-nowrap">
        <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold <?= (int)$d['active_sub_staff_count'] > 0 ? 'bg-indigo-50 text-indigo-700' : 'text-slate-400' ?>">
            <?= (int)$d['active_sub_staff_count'] ?> জন
        </span>
    </td>

    <td class="py-2.5 px-1.5 font-mono text-[11px] whitespace-nowrap">
        <span class="text-emerald-700 font-bold"><?= (int)$d['delivered_orders'] ?> ডেলি.</span>
        <span class="text-slate-300 mx-0.5">/</span>
        <span class="text-rose-600"><?= (int)$d['returned_orders'] ?> রিট.</span>
    </td>

    <td class="py-2.5 px-1.5 whitespace-nowrap">
        <?php if ($delRate >= 80.0): ?>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">⭐ <?= $delRate ?>%</span>
        <?php elseif ($delRate >= 65.0): ?>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"><?= $delRate ?>%</span>
        <?php elseif ($delRate > 0): ?>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 animate-pulse">⚠️ <?= $delRate ?>%</span>
        <?php else: ?>
            <span class="text-[10px] text-slate-400 font-mono">0.0%</span>
        <?php endif; ?>
    </td>

    <td class="py-2.5 px-1.5 font-mono font-bold text-slate-900 text-[11px] whitespace-nowrap">
        ৳<?= number_format((float)$d['delivered_revenue']) ?>
    </td>

    <td class="py-2.5 px-1.5 font-mono text-[11px] whitespace-nowrap">
        <span class="text-rose-600 font-semibold">৳<?= number_format((float)$d['total_logged_expenses']) ?></span>
    </td>

    <td class="py-2.5 px-1.5 text-right">
        <div class="flex flex-wrap items-center justify-end gap-1 max-w-[130px] ml-auto">
            <button type="button" onclick="openQuickQuotaModal(<?= (int)$d['branch_id'] ?>)" class="p-1 px-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/60 rounded-lg text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer" title="মাল পাঠান / স্টক কোটা বরাদ্দ">
                <i class="fa-solid fa-boxes-packing text-[10px] text-amber-600"></i> মাল
            </button>

            <?php if ($hasPartner): ?>
                <?php $adModalBranchTitle = trim((string)$d['district_name']) . (!empty($d['branch_name']) && $d['branch_name'] !== $d['district_name'] ? ' — ' . trim((string)$d['branch_name']) : ''); ?>
                <button type="button" onclick="openDistrictAdModal(<?= (int)$d['branch_id'] ?>, <?= (int)$d['partner_id'] ?>, '<?= htmlspecialchars(addslashes($adModalBranchTitle)) ?>', '<?= htmlspecialchars(addslashes((string)$d['partner_name'])) ?>')" class="p-1 px-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/60 rounded-lg text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer" title="ডলার খরচ / ফেসবুক অ্যাড স্পেন্ড">
                    <i class="fa-solid fa-dollar-sign text-[10px] text-emerald-600"></i> ডলার
                </button>

                <a href="switch_employee.php?id=<?= (int)$d['partner_id'] ?>" target="_blank" class="p-1 px-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-[10.5px] font-bold transition flex items-center gap-1" title="গড-মোড: পার্টনারের প্যানেল লাইভ দেখুন">
                    <i class="fa-solid fa-eye text-[10px]"></i>
                </a>
            <?php endif; ?>

            <button type="button" onclick="openAssignModal(<?= (int)$d['branch_id'] ?>, '<?= htmlspecialchars(addslashes((string)$d['district_name'])) ?>', <?= (int)($d['partner_id'] ?? 0) ?>, <?= (int)($d['pathao_store_id'] ?? 0) ?>, <?= (float)($d['profit_share_pct'] ?? 50) ?>)" class="p-1 px-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer" title="পার্টনার বা স্টোর কনফিগার">
                <i class="fa-solid fa-gear text-[10px]"></i>
            </button>

            <form method="POST" onsubmit="return confirm('<?= $isFrozen ? "আপনি কি এই ব্রাঞ্চ আনফ্রিজ করতে চান?" : "সতর্কতা: এই ব্রাঞ্চ ফ্রিজ করলে পার্টনার ও সকল স্টাফের লগইন তাৎক্ষণিক বন্ধ হয়ে যাবে। নিশ্চিত?" ?>');" class="inline">
                <?= function_exists('baby_katha_csrf_field') ? baby_katha_csrf_field() : '' ?>
                <input type="hidden" name="action" value="toggle_freeze">
                <input type="hidden" name="branch_id" value="<?= (int)$d['branch_id'] ?>">
                <input type="hidden" name="freeze_state" value="<?= $isFrozen ? '0' : '1' ?>">
                <button type="submit" class="p-1.5 px-2 rounded-lg text-xs font-bold transition cursor-pointer <?= $isFrozen ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-rose-50 hover:bg-rose-100 text-rose-700' ?>" title="<?= $isFrozen ? 'আনফ্রিজ করুন' : 'ইমার্জেন্সি ফ্রিজ' ?>">
                    <i class="fa-solid <?= $isFrozen ? 'fa-lock-open' : 'fa-snowflake' ?>"></i>
                </button>
            </form>
        </div>
    </td>
</tr>
