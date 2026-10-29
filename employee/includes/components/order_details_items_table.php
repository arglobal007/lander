<?php
declare(strict_types=1);

/**
 * Employee Order Details - Items Table Component
 * Displays ordered product lines, quantities, unit prices, and line totals.
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 *
 * @version 2.0.0
 */
?>
<!-- Ordered Items Card -->
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between bg-gray-50/70 dark:bg-slate-850/70">
        <h3 class="text-xs font-black text-gray-700 dark:text-slate-300 uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-box text-orange-600"></i> অর্ডারকৃত পণ্যসামগ্রী (Order Items)
        </h3>
        <span class="text-[11px] font-black text-gray-600 dark:text-slate-300 bg-gray-200 dark:bg-slate-700 px-2 py-0.5 rounded-full font-mono"><?= count($items) ?> আইটেম</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-slate-800 text-gray-500 dark:text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-gray-200 dark:border-slate-700">
                <tr>
                    <th class="px-5 py-3">পণ্য</th>
                    <th class="px-5 py-3 text-center">পরিমাণ</th>
                    <th class="px-5 py-3 text-right">একক মূল্য</th>
                    <th class="px-5 py-3 text-right">মোট টাকা</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-slate-800 font-medium">
                <?php if (empty($items)): ?>
                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-slate-500">কোনো পণ্যের বিবরণ পাওয়া যায়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-slate-800/50 transition">
                            <td class="px-5 py-3.5 font-bold text-gray-800 dark:text-slate-200"><?= htmlspecialchars((string)$item['product_name']) ?></td>
                            <td class="px-5 py-3.5 text-center"><span class="inline-block px-2.5 py-0.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-700 rounded-md font-mono font-bold text-xs"><?= (int)$item['quantity'] ?></span></td>
                            <td class="px-5 py-3.5 text-right font-mono text-gray-600 dark:text-slate-400"><?= htmlspecialchars((string)$item['formatted_price']) ?></td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-gray-900 dark:text-slate-100"><?= htmlspecialchars((string)$item['formatted_line_total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
