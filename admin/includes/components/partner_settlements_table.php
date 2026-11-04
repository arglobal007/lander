<?php
declare(strict_types=1);

/**
 * Super-Admin Partner Settlement History Table Component
 * Displays audited monthly settlements with status and print slip link.
 * Strictly < 80 lines (Rule 3 Compliant).
 */
?>
<div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs">
    <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
        <div>
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i> মাসিক সেটেলমেন্ট ও পে-আউট হিস্ট্রি
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">লক করা অফিসিয়াল মাসিক ভাউচার ও পরিশোধিত লভ্যাংশের তালিকা</p>
        </div>
    </div>

    <?php if (empty($settlements)): ?>
        <p class="text-xs text-slate-400 text-center py-6">এখনো কোনো মাসিক সেটেলমেন্ট স্টেটমেন্ট লক করা হয়নি।</p>
    <?php else: ?>
        <div class="overflow-x-auto">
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
