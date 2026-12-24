<?php
declare(strict_types=1);

/**
 * National Sub-Staff Surveillance Roster Component
 * Strictly < 60 lines (Rule 3 Compliant).
 */

$subStaffList = $subStaffList ?? [];
?>
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6">
    <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
        <i class="fa-solid fa-users-viewfinder text-indigo-600"></i> সারা বাংলাদেশের সকল সাব-স্টাফ রোস্টার (National Staff Ledger)
    </h3>
    <?php if (empty($subStaffList)): ?>
        <div class="p-8 text-center text-slate-400 text-xs font-semibold">বর্তমানে কোনো সাব-স্টাফ যুক্ত নেই।</div>
    <?php else: ?>
    <div class="md:hidden space-y-2.5">
        <?php foreach ($subStaffList as $st): ?>
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-2 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$st['staff_name']) ?></div>
                        <div class="text-[10px] text-slate-500 font-mono truncate"><?= htmlspecialchars((string)$st['staff_email']) ?></div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= !empty($st['is_active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= !empty($st['is_active']) ? 'সক্রিয়' : 'স্থগিত' ?></span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600 pt-1.5 border-t border-slate-200/70">
                    <span><strong class="text-indigo-700"><?= htmlspecialchars((string)$st['district_name']) ?></strong> • <?= htmlspecialchars((string)$st['partner_name']) ?></span>
                    <span class="font-mono font-bold text-slate-900">৳<?= number_format((float)$st['monthly_salary']) ?></span>
                </div>
                <form method="POST" class="pt-1" onsubmit="return confirm('আপনি কি নিশ্চিত <?= htmlspecialchars(addslashes((string)$st['staff_name'])) ?>-এর পাসওয়ার্ড রিসেট করতে চান?');">
                    <?= function_exists('baby_katha_csrf_field') ? baby_katha_csrf_field() : '' ?>
                    <input type="hidden" name="action" value="reset_staff_password">
                    <input type="hidden" name="staff_id" value="<?= (int)$st['staff_id'] ?>">
                    <button type="submit" class="w-full py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-[11px] font-bold transition inline-flex items-center justify-center gap-1"><i class="fa-solid fa-key text-[10px]"></i> পাসওয়ার্ড রিসেট</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider">
                    <th class="py-2.5 px-2">স্টাফের নাম</th>
                    <th class="py-2.5 px-2 hidden xl:table-cell">পদবী</th>
                    <th class="py-2.5 px-2">জেলা ও ব্রাঞ্চ</th>
                    <th class="py-2.5 px-2 hidden sm:table-cell">পার্টনার</th>
                    <th class="py-2.5 px-2 font-mono">বেতন</th>
                    <th class="py-2.5 px-2 font-mono hidden lg:table-cell">MB ভাতা</th>
                    <th class="py-2.5 px-2">স্ট্যাটাস</th>
                    <th class="py-2.5 px-2 text-right">পদক্ষেপ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($subStaffList as $st): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-2.5 px-2">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars((string)$st['staff_name']) ?></span>
                            <span class="text-[10px] text-slate-500 font-mono truncate block max-w-[160px]"><?= htmlspecialchars((string)$st['staff_email']) ?></span>
                        </td>
                        <td class="py-2.5 px-2 font-semibold hidden xl:table-cell"><?= htmlspecialchars((string)$st['role_key']) ?></td>
                        <td class="py-2.5 px-2 font-bold text-indigo-700 whitespace-nowrap"><?= htmlspecialchars((string)$st['district_name']) ?></td>
                        <td class="py-2.5 px-2 font-medium text-slate-700 hidden sm:table-cell"><?= htmlspecialchars((string)$st['partner_name']) ?></td>
                        <td class="py-2.5 px-2 font-mono font-bold text-slate-900 whitespace-nowrap">৳<?= number_format((float)$st['monthly_salary']) ?></td>
                        <td class="py-2.5 px-2 font-mono font-bold text-amber-600 hidden lg:table-cell whitespace-nowrap">৳<?= number_format((float)$st['mb_allowance']) ?></td>
                        <td class="py-2.5 px-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($st['is_active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                <?= !empty($st['is_active']) ? 'সক্রিয়' : 'স্থগিত' ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-2 text-right whitespace-nowrap">
                            <form method="POST" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত <?= htmlspecialchars(addslashes((string)$st['staff_name'])) ?>-এর পাসওয়ার্ড রিসেট করতে চান?');">
                                <?= function_exists('baby_katha_csrf_field') ? baby_katha_csrf_field() : '' ?>
                                <input type="hidden" name="action" value="reset_staff_password">
                                <input type="hidden" name="staff_id" value="<?= (int)$st['staff_id'] ?>">
                                <button type="submit" class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-[11px] font-bold transition inline-flex items-center gap-1 shadow-2xs">
                                    <i class="fa-solid fa-key text-[10px]"></i> রিসেট
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
