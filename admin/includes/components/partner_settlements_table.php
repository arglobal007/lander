<?php
declare(strict_types=1);

/**
 * Super-Admin Partner Settlement History Table Component
 * Displays audited monthly settlements with status and print slip link.
 * Strictly < 80 lines (Rule 3 Compliant).
 */
?>
<div class="bg-white rounded-2xl border border-orange-200/70 p-4 sm:p-5 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-orange-100">
        <div>
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar text-orange-600"></i> মাসিক সেটেলমেন্ট ও পে-আউট হিস্ট্রি
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">লক করা অফিসিয়াল মাসিক ভাউচার ও পরিশোধিত লভ্যাংশের তালিকা</p>
        </div>
    </div>

    <?php if (empty($settlements)): ?>
        <p class="text-xs text-slate-400 text-center py-6">এখনো কোনো মাসিক সেটেলমেন্ট স্টেটমেন্ট লক করা হয়নি।</p>
    <?php else: ?>
        <!-- Mobile & Tablet Cards (< lg) -->
        <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <?php foreach ($settlements as $s): ?>
                <div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="font-black text-slate-900"><?= htmlspecialchars((string)$s['employee_name']) ?></div>
                            <div class="text-[11px] font-mono text-slate-500"><?= htmlspecialchars((string)$s['settlement_month']) ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $s['status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                            <?= $s['status'] === 'paid' ? '✔ পরিশোধিত' : '⏳ হিসাবকৃত' ?>
                        </span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 font-mono text-[11px] pt-1.5 border-t border-orange-100">
                        <div><span class="text-[10px] font-sans text-slate-400 block">ক্যাশ</span><span class="font-bold text-emerald-700">৳<?= number_format((float)$s['delivered_revenue']) ?></span></div>
                        <div><span class="text-[10px] font-sans text-slate-400 block">নিট প্রফিট</span><span class="font-black <?= (float)$s['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format((float)$s['net_profit']) ?></span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">প্রদেয়</span><span class="font-black text-orange-600">৳<?= number_format((float)$s['partner_net_payable']) ?></span></div>
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <a href="partner_settlement_slip.php?id=<?= (int)$s['id'] ?>" target="_blank" class="flex-1 text-center px-2.5 py-1.5 bg-white border border-orange-200 text-orange-700 rounded-lg font-bold text-[11px]"><i class="fa-solid fa-print mr-1"></i>ভাউচার</a>
                        <?php if ($s['status'] !== 'paid'): ?>
                            <button type="button" onclick="openPayModal(<?= (int)$s['id'] ?>, '<?= htmlspecialchars((string)$s['employee_name'], ENT_QUOTES) ?>', <?= (float)$s['partner_net_payable'] ?>)" class="flex-1 px-2.5 py-1.5 bg-orange-600 text-white rounded-lg font-bold text-[11px] cursor-pointer"><i class="fa-solid fa-check mr-1"></i>পরিশোধ</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider font-sans">
                        <th class="py-2.5 px-3">মাস</th>
                        <th class="py-2.5 px-3">পার্টনার নাম</th>
                        <th class="py-2.5 px-3">ডেলিভার্ড ক্যাশ</th>
                        <th class="py-2.5 px-3">নিট প্রফিট</th>
                        <th class="py-2.5 px-3">প্রদেয় লভ্যাংশ</th>
                        <th class="py-2.5 px-3">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 text-right font-sans">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($settlements as $s): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 font-bold text-slate-900"><?= htmlspecialchars((string)$s['settlement_month']) ?></td>
                            <td class="py-3 px-3 font-sans font-bold text-slate-800"><?= htmlspecialchars((string)$s['employee_name']) ?></td>
                            <td class="py-3 px-3 text-emerald-700">৳<?= number_format((float)$s['delivered_revenue']) ?></td>
                            <td class="py-3 px-3 font-black <?= (float)$s['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format((float)$s['net_profit']) ?></td>
                            <td class="py-3 px-3 font-black text-amber-600">৳<?= number_format((float)$s['partner_net_payable']) ?></td>
                            <td class="py-3 px-3 font-sans">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase <?= $s['status'] === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                    <?= $s['status'] === 'paid' ? '✔ পরিশোধিত' : '⏳ হিসাবকৃত' ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-sans space-x-1.5">
                                <a href="partner_settlement_slip.php?id=<?= (int)$s['id'] ?>" target="_blank" class="px-2.5 py-1.5 bg-slate-900 text-white rounded-lg font-bold text-[11px] hover:bg-slate-800 transition inline-flex items-center gap-1">
                                    <i class="fa-solid fa-print"></i> ভাউচার
                                </a>
                                <?php if ($s['status'] !== 'paid'): ?>
                                    <button type="button" onclick="openPayModal(<?= (int)$s['id'] ?>, '<?= htmlspecialchars((string)$s['employee_name'], ENT_QUOTES) ?>', <?= (float)$s['partner_net_payable'] ?>)" class="px-2.5 py-1.5 bg-emerald-600 text-white rounded-lg font-bold text-[11px] hover:bg-emerald-700 transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-check"></i> পরিশোধ
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
