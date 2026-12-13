<?php
declare(strict_types=1);

/**
 * Partner Transparent Ad Spend Ledger Card (Mobile Cards + Desktop Table)
 * Strictly < 80 lines (Rule 3 Compliant).
 */
?>
<!-- Transparent Facebook Ad Spend Ledger -->
<div class="bg-white dark:bg-slate-900 border border-orange-200/70 dark:border-slate-800 rounded-2xl p-4 sm:p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-orange-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-brands fa-facebook text-orange-600"></i> বিজ্ঞাপন খরচ খতিয়ান (Transparent Ad Ledger)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">আপনার ক্যাম্পেইনে ঠিক যত ডলার ও টাকা খরচ হয়েছে তার সম্পূর্ণ লগ</p>
        </div>
        <span class="px-3 py-1 rounded-xl text-xs font-black bg-orange-50 dark:bg-orange-950/50 text-orange-700 border border-orange-200 dark:border-orange-800 font-mono">
            মোট: $<?= number_format((float)$pnl['ad_spend_usd'], 2) ?> USD (৳<?= number_format((float)$pnl['ad_spend_bdt']) ?>)
        </span>
    </div>

    <?php if (empty($adLedger)): ?>
        <p class="text-xs text-gray-400 text-center py-6">এই সময়ের মধ্যে কোনো বিজ্ঞাপন খরচ রেকর্ড করা হয়নি।</p>
    <?php else: ?>
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden space-y-2 max-h-96 overflow-y-auto">
            <?php foreach ($adLedger as $ad): if ((float)($ad['amount_usd'] ?? 0) <= 0.001) continue; ?>
                <div class="p-3 rounded-xl border border-orange-100 dark:border-slate-800 bg-orange-50/20 dark:bg-slate-800/40 flex items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars((string)$ad['campaign_name']) ?></div>
                        <div class="text-[10px] text-gray-500 font-mono"><?= htmlspecialchars((string)$ad['spend_date']) ?> • @<?= number_format((float)$ad['exchange_rate'], 0) ?></div>
                    </div>
                    <div class="text-right font-mono shrink-0">
                        <div class="font-black text-orange-600">$<?= number_format((float)$ad['amount_usd'], 2) ?></div>
                        <div class="font-bold text-gray-800 dark:text-gray-200">৳<?= number_format((float)$ad['amount'], 0) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead><tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                    <th class="py-2.5 px-3">তারিখ</th><th class="py-2.5 px-3">ক্যাম্পেইন ও প্ল্যাটফর্ম</th><th class="py-2.5 px-3 font-mono">ডলার ($)</th>
                    <th class="py-2.5 px-3 font-mono">রেট (৳)</th><th class="py-2.5 px-3 font-mono">মোট টাকা (৳)</th><th class="py-2.5 px-3">নোট / বিবরণ</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800 font-mono">
                    <?php foreach ($adLedger as $ad): if ((float)($ad['amount_usd'] ?? 0) <= 0.001) continue; ?>
                        <tr class="hover:bg-orange-50/30 dark:hover:bg-slate-800/40 transition">
                            <td class="py-2.5 px-3 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars((string)$ad['spend_date']) ?></td>
                            <td class="py-2.5 px-3 font-sans"><span class="font-semibold block text-gray-800 dark:text-gray-200"><?= htmlspecialchars((string)$ad['campaign_name']) ?></span><span class="text-[10px] text-orange-600 capitalize"><?= htmlspecialchars((string)$ad['platform']) ?></span></td>
                            <td class="py-2.5 px-3 font-bold text-orange-600">$<?= number_format((float)$ad['amount_usd'], 2) ?></td>
                            <td class="py-2.5 px-3 text-gray-500">৳<?= number_format((float)$ad['exchange_rate'], 2) ?></td>
                            <td class="py-2.5 px-3 font-bold text-gray-900 dark:text-white">৳<?= number_format((float)$ad['amount'], 2) ?></td>
                            <td class="py-2.5 px-3 font-sans text-gray-500 dark:text-gray-400 text-[11px]"><?= htmlspecialchars((string)($ad['notes'] ?: '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
