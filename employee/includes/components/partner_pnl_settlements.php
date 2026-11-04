<?php
declare(strict_types=1);

/**
 * Employee Partner Monthly Settlements Component
 * Lists locked monthly statements with link to official printable voucher.
 * Strictly < 80 lines (Rule 3 Compliant).
 */
?>
<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i> অফিসিয়াল মাসিক সেটেলমেন্ট স্টেটমেন্ট (Official Vouchers)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">মাস শেষে ক্লোজ করা চূড়ান্ত হিসাব ও প্রিন্ট-যোগ্য ভাউচার</p>
        </div>
    </div>

    <?php if (empty($settlements)): ?>
        <p class="text-xs text-gray-400 text-center py-4">এখনো কোনো মাসের স্টেটমেন্ট লক করা হয়নি। চলতি মাস শেষ হলে অ্যাডমিন স্টেটমেন্ট লক করবেন।</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider font-sans">
                        <th class="py-2.5 px-3">হিসাব মাস</th>
                        <th class="py-2.5 px-3">ডেলিভার্ড ক্যাশ</th>
                        <th class="py-2.5 px-3">ব্যবসার নিট লাভ</th>
                        <th class="py-2.5 px-3">আপনার ৫০% অংশ</th>
                        <th class="py-2.5 px-3">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 text-right font-sans">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    <?php foreach ($settlements as $s): ?>
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars((string)$s['settlement_month']) ?></td>
                            <td class="py-3 px-3 text-emerald-600 font-bold">৳<?= number_format((float)$s['delivered_revenue']) ?></td>
                            <td class="py-3 px-3 font-bold <?= (float)$s['net_profit'] >= 0 ? 'text-emerald-500' : 'text-rose-500' ?>">৳<?= number_format((float)$s['net_profit']) ?></td>
                            <td class="py-3 px-3 font-black text-amber-500">৳<?= number_format((float)$s['partner_net_payable']) ?></td>
                            <td class="py-3 px-3 font-sans">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase <?= $s['status'] === 'paid' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300' ?>">
                                    <?= $s['status'] === 'paid' ? '✔ পরিশোধিত (Paid)' : '⏳ হিসাব সম্পন্ন' ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-sans">
                                <a href="../admin/partner_settlement_slip.php?id=<?= (int)$s['id'] ?>" target="_blank" class="px-3 py-1.5 bg-slate-900 dark:bg-slate-800 text-white hover:bg-slate-800 rounded-xl font-bold text-xs inline-flex items-center gap-1.5 transition shadow-xs">
                                    <i class="fa-solid fa-print"></i> ভাউচার স্লিপ
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
