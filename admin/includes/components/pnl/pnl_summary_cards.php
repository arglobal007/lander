<?php
declare(strict_types=1);

/**
 * Enterprise P&L Summary Cards Component Partial
 * FAANG Dual-View: 2-column mobile financial cards + 5-column desktop row.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 *
 * @var array $summary
 * @version 3.527.0
 */
?>
<!-- Key P&L Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 md:gap-4">
  <!-- Card 1: Revenue -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-blue-500">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">মোট বিক্রয় (Revenue)</p>
    <h3 class="text-base sm:text-lg md:text-xl font-black text-slate-900 mt-1">৳ <?= number_format($summary['revenue'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5"><?= (int)($summary['total_orders'] ?? 0) ?> টি সক্রিয় অর্ডার</p>
  </div>

  <!-- Card 2: COGS -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-amber-500">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">পণ্য কেনা খরচ (COGS)</p>
    <h3 class="text-base sm:text-lg md:text-xl font-black text-slate-900 mt-1">৳ <?= number_format($summary['cogs'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5">বিক্রিত পণ্যের আসল ক্রয়মূল্য</p>
  </div>

  <!-- Card 3: Logistics & Returns -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-purple-500">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">কুরিয়ার ও রিটার্ন খরচ</p>
    <h3 class="text-base sm:text-lg md:text-xl font-black text-slate-900 mt-1">৳ <?= number_format(($summary['courier_cost'] ?? 0) + ($summary['return_cost'] ?? 0), 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5">রিটার্ন ক্ষতি: ৳ <?= number_format($summary['return_cost'] ?? 0, 2) ?></p>
  </div>

  <!-- Card 4: Ad Spend -->
  <div class="bg-white p-3.5 md:p-4 rounded-2xl shadow-sm border border-stone-200 border-l-4 border-l-rose-500">
    <p class="text-[11px] md:text-xs font-bold text-slate-500 uppercase tracking-wider">বিজ্ঞাপন (Ad Spend)</p>
    <h3 class="text-base sm:text-lg md:text-xl font-black text-rose-600 mt-1">৳ <?= number_format($summary['ad_spend'] ?? 0, 2) ?></h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5">ROAS: <?= htmlspecialchars((string)($summary['roas'] ?? '0')) ?>x</p>
  </div>

  <!-- Card 5: Net Profit (Spans full width on 2-col mobile, 1-col on lg) -->
  <div class="col-span-2 lg:col-span-1 bg-gradient-to-br from-white via-white to-amber-50/40 p-3.5 md:p-4 rounded-2xl shadow-sm border border-amber-200/80 border-l-4 border-l-emerald-500">
    <div class="flex items-center justify-between">
      <p class="text-[11px] md:text-xs font-bold text-slate-600 uppercase tracking-wider">আসল লাভ (Net Profit)</p>
      <span class="px-2 py-0.5 text-[10px] font-extrabold rounded-full <?= ($summary['net_margin_pct'] ?? 0) >= 15 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-stone-100 text-slate-700' ?>">
        মার্জিন: <?= htmlspecialchars((string)($summary['net_margin_pct'] ?? '0')) ?>%
      </span>
    </div>
    <h3 class="text-xl md:text-2xl font-black <?= ($summary['net_profit'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-600' ?> mt-1">
      ৳ <?= number_format($summary['net_profit'] ?? 0, 2) ?>
    </h3>
    <p class="text-[10px] md:text-[11px] text-slate-400 mt-0.5">সব খরচ বাদ দিয়ে চূড়ান্ত লাভ</p>
  </div>
</div>