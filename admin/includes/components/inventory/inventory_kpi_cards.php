<?php
declare(strict_types=1);

/**
 * Component: Inventory Radar KPI Cards
 * Modular component extracted from admin/inventory.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

if (!isset($kpis) || !is_array($kpis)) {
    return;
}
?>
<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-indigo-500">
        <p class="text-[11px] font-bold text-slate-400 uppercase">মোট প্রোডাক্ট / পিস</p>
        <h3 class="text-lg sm:text-xl font-black text-slate-900 mt-1"><?= $kpis['total_skus'] ?> টি SKU</h3>
        <p class="text-[11px] text-slate-500 mt-0.5"><?= number_format($kpis['total_pieces']) ?> পিস মালামাল</p>
    </div>

    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-rose-500">
        <p class="text-[11px] font-bold text-slate-400 uppercase">স্টক আউট (Out of Stock)</p>
        <h3 class="text-lg sm:text-xl font-black text-rose-600 mt-1"><?= $kpis['out_of_stock'] ?> টি পণ্য</h3>
        <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">তাৎক্ষণিক রিফিল প্রয়োজন</p>
    </div>

    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-amber-500">
        <p class="text-[11px] font-bold text-slate-400 uppercase">সীমিত স্টক (Low Stock)</p>
        <h3 class="text-lg sm:text-xl font-black text-amber-600 mt-1"><?= $kpis['low_stock'] ?> টি পণ্য</h3>
        <p class="text-[11px] text-amber-600 mt-0.5">সীমার নিচে নেমেছে</p>
    </div>

    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500">
        <p class="text-[11px] font-bold text-slate-400 uppercase">স্টকের ক্রয়মূল্য (Cost)</p>
        <h3 class="text-lg sm:text-xl font-black text-slate-800 mt-1">৳ <?= number_format($kpis['cost_valuation']) ?></h3>
        <p class="text-[11px] text-slate-400 mt-0.5">গোডাউনে ইনভেস্টমেন্ট</p>
    </div>

    <div class="col-span-2 sm:col-span-1 bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500">
        <p class="text-[11px] font-bold text-slate-400 uppercase">সম্ভাব্য বিক্রয়মূল্য (Retail)</p>
        <h3 class="text-lg sm:text-xl font-black text-emerald-600 mt-1">৳ <?= number_format($kpis['retail_valuation']) ?></h3>
        <p class="text-[11px] text-slate-400 mt-0.5">সম্ভাব্য লাভ: ৳ <?= number_format($kpis['potential_profit']) ?></p>
    </div>
</div>
