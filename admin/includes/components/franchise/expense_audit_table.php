<?php
/**
 * Suspicious Expense Audit Desk & Anti-Fraud Radar Table
 *
 * @var array $expenseAudit
 */
?>
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-6">
    <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
        <i class="fa-solid fa-receipt text-rose-600"></i> ব্যয় অডিট ও ফ্রড অ্যালার্ট ডেস্ক (Expense Anti-Fraud Radar)
    </h3>
    <?php if (empty($expenseAudit)): ?>
        <div class="p-8 text-center text-slate-400 text-xs font-semibold bg-slate-50 rounded-2xl border border-slate-100">
            <i class="fa-solid fa-circle-check text-emerald-500 text-xl mb-2 block"></i>
            এই মাসে কোনো সন্দেহজনক বা অডিটযোগ্য ব্যয় পাওয়া যায়নি।
        </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] tracking-wider">
                    <th class="py-2.5 px-3">তারিখ</th>
                    <th class="py-2.5 px-3">জেলা ও পার্টনার</th>
                    <th class="py-2.5 px-3">ক্যাটাগরি</th>
                    <th class="py-2.5 px-3 font-mono">পরিমাণ</th>
                    <th class="py-2.5 px-3">বিবরণ / নোট</th>
                    <th class="py-2.5 px-3">অডিট স্ট্যাটাস</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($expenseAudit as $ex): ?>
                    <tr class="hover:bg-slate-50 transition <?= !empty($ex['is_suspicious']) ? 'bg-rose-50/50' : '' ?>">
                        <td class="py-3 px-3 font-mono font-bold text-slate-800"><?= htmlspecialchars((string)$ex['expense_date']) ?></td>
                        <td class="py-3 px-3">
                            <span class="font-bold text-slate-900 block"><?= htmlspecialchars((string)$ex['district_name']) ?></span>
                            <span class="text-[10px] text-slate-500"><?= htmlspecialchars((string)$ex['partner_name']) ?></span>
                        </td>
                        <td class="py-3 px-3 font-semibold uppercase text-[10px]"><?= htmlspecialchars((string)$ex['category']) ?></td>
                        <td class="py-3 px-3 font-mono font-black text-slate-900">৳<?= number_format((float)$ex['amount']) ?></td>
                        <td class="py-3 px-3 text-slate-600"><?= htmlspecialchars((string)($ex['notes'] ?: '-')) ?></td>
                        <td class="py-3 px-3">
                            <?php if (!empty($ex['is_suspicious'])): ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-800 animate-pulse">
                                    ⚠️ <?= htmlspecialchars((string)$ex['suspicious_reason']) ?>
                                </span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">স্বাভাবিক</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
