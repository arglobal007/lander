<?php
declare(strict_types=1);

/**
 * google_spend_tab.php - Google Ads Multi-Currency Spend & ROAS Ledger
 * Tracks Google Ads daily budget, USD/BDT sync, conversions, and true ROAS.
 * 
 * Line limit: < 170 lines (Rule 3 compliant)
 */

$spendSummary = GoogleAdsService::getSpendSummary($tenantId);
$recentSpends = GoogleAdsService::getRecentSpendEntries($tenantId, 15);
?>

<div class="space-y-6" x-data="{ 
    spendUsd: '', 
    rate: <?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 2, '.', '') ?>, 
    get spendBdt() { 
        let u = parseFloat(this.spendUsd) || 0; 
        return Math.round(u * this.rate); 
    } 
}">
    <!-- Top KPI Performance Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-amber-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">মোট গুগল অ্যাডস খরচ</p>
            <h3 class="text-2xl font-black text-slate-800 mt-1 font-mono">৳ <?= number_format($spendSummary['spend_bdt']) ?></h3>
            <p class="text-[11px] text-amber-600 mt-0.5 font-bold font-mono">$ <?= number_format($spendSummary['spend_usd'], 2) ?> USD</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">গুগল কনভার্সন রাজস্ব</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1 font-mono">৳ <?= number_format($spendSummary['revenue']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium"><?= $spendSummary['orders'] ?> টি কনভার্সন অর্ডার</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">রিয়েল-টাইম ROAS</p>
            <h3 class="text-2xl font-black text-blue-600 mt-1 font-mono"><?= $spendSummary['roas'] ?>x</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">রিটার্ন অন অ্যাড স্পেন্ড</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-l-4 border-l-purple-500">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">অর্ডার প্রতি খরচ (CPA)</p>
            <h3 class="text-2xl font-black text-purple-600 mt-1 font-mono">৳ <?= number_format($spendSummary['cpa']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-medium">Cost Per Order (GCLID)</p>
        </div>
    </div>

    <!-- 1-Click Spend Logger Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-amber-500"></i> গুগল অ্যাডস ডেইলি স্পেন্ড এন্ট্রি
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5 font-anek">ডলার বা টাকায় খরচ লিখলে স্বয়ংক্রিয়ভাবে কারেন্সি কনভার্ট হয়ে P&L লেজারে সংরক্ষিত হবে।</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap shrink-0">
                রেট: ৳ ১৩৫.০০ / $১
            </span>
        </div>

        <form method="POST" action="google_hub.php?action=save_google_spend" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= baby_katha_csrf_field() ?>
            <div>
                <label for="g_spend_date" class="block font-bold text-slate-700 mb-1">খরচের তারিখ *</label>
                <input type="date" id="g_spend_date" aria-label="খরচের তারিখ" name="spend_date" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono focus:ring-2 focus:ring-amber-500">
            </div>
            <div>
                <label for="g_campaign_name" class="block font-bold text-slate-700 mb-1">ক্যাম্পেইনের নাম *</label>
                <select id="g_campaign_name" aria-label="ক্যাম্পেইনের নাম" name="campaign_name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-amber-500">
                    <option value="বেবি প্যান্ট ডায়াপার - Search Boost">বেবি প্যান্ট ডায়াপার - Search Boost</option>
                    <option value="সরিষার বালিশ - Google Search">সরিষার বালিশ - Google Search</option>
                    <option value="নকশী কাঁথা কম্বো - Search Campaign">নকশী কাঁথা কম্বো - Search Campaign</option>
                    <option value="Google Performance Max (PMax)">Google Performance Max (PMax)</option>
                </select>
            </div>
            <div>
                <label for="g_amount_usd" class="block font-bold text-slate-700 mb-1">খরচ (USD $) *</label>
                <input type="number" id="g_amount_usd" aria-label="খরচ (USD $)" step="0.01" name="amount_usd" x-model="spendUsd" placeholder="যেমন: 5.00" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono font-bold focus:ring-2 focus:ring-amber-500">
            </div>
            <div>
                <label for="g_amount_bdt" class="block font-bold text-slate-700 mb-1">সমপরিমাণ BDT (৳)</label>
                <input type="number" id="g_amount_bdt" aria-label="সমপরিমাণ BDT (৳)" step="0.01" name="amount_bdt" :value="spendBdt" readonly class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono font-black text-amber-700">
                <input type="hidden" name="exchange_rate" value="<?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 2, '.', '') ?>">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black rounded-xl shadow-xs transition active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-save mr-1"></i> খরচ রেকর্ড করুন
                </button>
            </div>
        </form>
    </div>

    <!-- Recent Google Spend Entries Table -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-3">
        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-slate-600"></i> সাম্প্রতিক গুগল স্পেন্ড অডিট হিস্ট্রি
        </h3>
        <div class="overflow-x-auto rounded-xl border border-slate-100 text-xs">
            <table class="w-full text-left">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                    <tr>
                        <th class="py-2.5 px-3">তারিখ</th>
                        <th class="py-2.5 px-3">ক্যাম্পেইন</th>
                        <th class="py-2.5 px-3">ডলার (USD)</th>
                        <th class="py-2.5 px-3">টাকা (BDT)</th>
                        <th class="py-2.5 px-3">এক্সচেঞ্জ রেট</th>
                        <th class="py-2.5 px-3">রেকর্ডকারী</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($recentSpends)): ?>
                        <tr><td colspan="6" class="text-center py-6 text-slate-400">এখনো কোনো গুগল স্পেন্ড রেকর্ড নেই।</td></tr>
                    <?php else: foreach ($recentSpends as $sp): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-2.5 px-3 font-mono text-slate-700"><?= htmlspecialchars((string)$sp['spend_date']) ?></td>
                            <td class="py-2.5 px-3 font-bold text-slate-800"><?= htmlspecialchars((string)$sp['campaign_name']) ?></td>
                            <td class="py-2.5 px-3 font-mono font-bold text-amber-600">$<?= number_format((float)$sp['amount_usd'], 2) ?></td>
                            <td class="py-2.5 px-3 font-mono font-extrabold text-slate-900">৳<?= number_format((float)$sp['amount']) ?></td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">৳<?= number_format((float)$sp['exchange_rate'], 2) ?></td>
                            <td class="py-2.5 px-3 text-slate-600"><?= htmlspecialchars((string)($sp['created_by'] ?? 'Admin')) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
