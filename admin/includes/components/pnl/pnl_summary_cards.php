<?php
declare(strict_types=1);

/**
 * Enterprise Realized P&L Summary Cards Component Partial
 * FAANG Dual-View: 2-column mobile financial cards + 5-column desktop row.
 * Strictly < 80 lines (FAANG Modular Rule 3).
 *
 * @var array $summary
 * @version 3.549.0
 */
?>
<?php $cogsEstimated = !empty($summary['cogs_is_estimated']); $cogsZero = !empty($summary['cogs_is_zero']); ?>
<?php if ($cogsZero || $cogsEstimated): ?>
  <div class="mb-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-900">
    ⚠️ সতর্কতা: <?= $cogsZero ? 'পণ্য কেনা খরচ (COGS) ৳0 দেখাচ্ছে' : 'কিছু ডেলিভার্ড পণ্যের ক্রয়মূল্য বসানো নেই, তাই COGS-এর একাংশ আনুমানিক (বিক্রয়মূল্যের ৫০% ধরে)' ?> —
    এই অবস্থায় নিচের <strong>নিট লাভের সংখ্যাটা সঠিক নয়, আনুমানিক</strong>।
    <?php if (!empty($summary['cogs_missing_cost_items'])): ?><?= (int)$summary['cogs_missing_cost_items'] ?>টি ডেলিভার্ড আইটেমের ক্রয়মূল্য নেই। <?php endif; ?>
    প্রতিটা পণ্যের আসল ক্রয়মূল্য বসান <a href="inventory.php" class="underline text-amber-950">ইনভেন্টরি পেজে (ক্রয়মূল্য ঘর)</a> — তাহলেই লাভের হিসাব বিশ্বাসযোগ্য হবে।
  </div>
<?php endif; ?>
<!-- Key P&L Summary Cards -->
<div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-5 gap-3 md:gap-4">
  <!-- Card 1: Realized Delivered Revenue -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-blue-500 min-w-0">
    <div class="flex items-center justify-between gap-1">
      <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">আদায়কৃত বিক্রয়</p>
      <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-full bg-orange-50 text-orange-700 border border-orange-200 shrink-0">Delivered</span>
    </div>
    <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1 whitespace-nowrap">৳ <?= number_format($summary['delivered_revenue'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-500 mt-0.5">
      <?= (int)($summary['delivered_count'] ?? 0) ?> টি ডেলিভার্ড | <span class="text-amber-600 font-semibold">⏳ <?= (int)($summary['pending_count'] ?? 0) ?> টি ইন-ট্রানজিট</span>
    </p>
  </div>

  <!-- Card 2: Delivered COGS -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-amber-500 min-w-0">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">পণ্য কেনা খরচ (COGS)</p>
    <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1 whitespace-nowrap">৳ <?= number_format($summary['cogs'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] <?= $cogsEstimated ? 'text-amber-600 font-bold' : 'text-slate-400' ?> mt-0.5"><?= $cogsZero ? '⚠️ ক্রয়মূল্য বসানো নেই — COGS ৳0' : ($cogsEstimated ? '⚠️ আনুমানিক (ক্রয়মূল্য বাকি আছে)' : 'কেবল ডেলিভার্ড পণ্যের আসল ক্রয়মূল্য') ?></p>
  </div>

  <!-- Card 3: Logistics & Return Penalty -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-purple-500 min-w-0">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">কুরিয়ার ও রিটার্ন ক্ষতি</p>
    <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1 whitespace-nowrap">৳ <?= number_format($summary['total_courier_cost'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-rose-500 font-medium mt-0.5">রিটার্ন ক্ষতি: <span class="whitespace-nowrap font-bold">৳ <?= number_format($summary['return_cost'] ?? 0) ?></span></p>
  </div>

  <!-- Card 4: Scoped Ad Spend -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-rose-500 min-w-0">
    <div class="flex items-center justify-between gap-1">
      <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">বিজ্ঞাপন (Ad Spend)</p>
      <?php if (($summary['ad_spend'] ?? 0) <= 0): ?>
        <span class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-md whitespace-nowrap bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">ফ্রি অর্গানিক ৳0</span>
      <?php endif; ?>
    </div>
    <h3 class="text-base sm:text-lg font-black text-rose-600 mt-1 whitespace-nowrap">৳ <?= number_format($summary['ad_spend'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5">$<?= number_format($summary['ad_spend_usd'] ?? 0, 2) ?> USD | ROAS: <?= htmlspecialchars((string)($summary['roas'] ?? '0')) ?>x</p>
  </div>

  <!-- Card 5: Realized Net Profit (Full width on 2-col mobile, 1-col on lg) -->
  <div class="col-span-2 md:col-span-2 2xl:col-span-1 bg-gradient-to-br from-white via-white to-amber-50/40 p-3.5 md:p-4 rounded-2xl shadow-sm border border-amber-200/80 border-l-4 <?= ($summary['net_profit'] ?? 0) >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' ?> min-w-0">
    <div class="flex items-center justify-between gap-1">
      <p class="text-[11px] md:text-xs font-bold text-slate-600 uppercase tracking-wider"><?= $cogsEstimated ? 'আনুমানিক লাভ (Net Profit — COGS অসম্পূর্ণ)' : 'আসল লাভ (Net Profit)' ?></p>
      <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full shrink-0 <?= ($summary['net_profit'] ?? 0) >= 0 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-rose-100 text-rose-800 border border-rose-200' ?>">
        মার্জিন: <?= htmlspecialchars((string)($summary['net_margin_pct'] ?? '0')) ?>%
      </span>
    </div>
    <h3 class="text-lg sm:text-xl font-black <?= ($summary['net_profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' ?> mt-1 whitespace-nowrap">
      ৳ <?= number_format($summary['net_profit'] ?? 0, 2) ?>
    </h3>
    <p class="text-[10px] md:text-[11px] <?= $cogsEstimated ? 'text-amber-600 font-bold' : 'text-slate-500' ?> mt-0.5"><?= $cogsEstimated ? '⚠️ COGS অসম্পূর্ণ বলে এই লাভ আনুমানিক — ক্রয়মূল্য বসালে ঠিক হবে' : 'সব খরচ বাদে হাতে থাকা চূড়ান্ত লাভ' ?></p>
  </div>
</div>
