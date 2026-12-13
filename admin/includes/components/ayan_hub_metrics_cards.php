<?php
declare(strict_types=1);

/**
 * Ayan Hub & Dual-Logistics Metrics Cards Component
 * Strictly under 120 lines (Global Rule 3).
 */
$m = $metrics ?? [];
$sf = $m['steadfast'] ?? [];
$pt = $m['pathao'] ?? [];
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- Card 1: Total Meta Ad Spend -->
    <div class="bg-white text-slate-900 rounded-2xl p-5 shadow-sm border border-indigo-200 relative overflow-hidden">
        <div class="flex items-center justify-between text-indigo-700 text-xs font-semibold mb-2">
            <span><i class="fa-brands fa-meta text-indigo-600 mr-1.5"></i> মোট অ্যাড স্পেন্ড (নভেম্বর)</span>
            <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded-full text-[11px] font-mono">$১ = ১৩৫ ৳</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono text-slate-900">
            $<?php echo number_format($m['total_ad_usd'] ?? 0, 2); ?>
        </div>
        <div class="text-sm font-bold text-emerald-700">
            ৳ <?php echo number_format($m['total_ad_bdt'] ?? 0, 2); ?> BDT
        </div>
        <div class="text-[11px] text-slate-500 mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <span>ডায়াপার: $<?php echo number_format($m['diaper_ad_usd'] ?? 0, 2); ?></span>
            <span>পাইলস কেয়ার: $<?php echo number_format($m['piles_ad_usd'] ?? 0, 2); ?></span>
        </div>
    </div>

    <!-- Card 2: Green Life Piles Care Hub (Steadfast) -->
    <div class="bg-white text-slate-900 rounded-2xl p-5 shadow-sm border border-emerald-200 relative overflow-hidden">
        <div class="flex items-center justify-between text-emerald-700 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-leaf text-emerald-600 mr-1.5"></i> বাঘারপাড়া হাব (Steadfast)</span>
            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full text-[11px]">পাইলস কেয়ার</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono text-slate-900">
            <?php echo (int)($sf['total_parcels'] ?? 0); ?> <span class="text-lg font-normal text-slate-500">টি পার্সেল</span>
        </div>
        <div class="text-sm font-bold text-emerald-700">
            ৳ <?php echo number_format($sf['total_cod'] ?? 0, 0); ?> COD
        </div>
        <div class="text-[11px] text-slate-500 mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <span>অ্যাড: ৳<?php echo number_format($m['piles_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-bold text-emerald-700">ROAS: <?php echo number_format($m['piles_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>

    <!-- Card 3: Ayan Baby Diaper Hub (Pathao) -->
    <div class="bg-white text-slate-900 rounded-2xl p-5 shadow-sm border border-orange-200 relative overflow-hidden">
        <div class="flex items-center justify-between text-orange-700 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-truck-fast text-orange-600 mr-1.5"></i> ঢাকা হাব (Pathao)</span>
            <span class="bg-orange-50 text-orange-700 border border-orange-200 px-2 py-0.5 rounded-full text-[11px]">বেবি ডায়াপার</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono text-slate-900">
            <?php echo (int)($pt['dispatched_orders'] ?? 0); ?> <span class="text-lg font-normal text-slate-500">টি পার্সেল</span>
        </div>
        <div class="text-sm font-bold text-orange-600">
            ৳ <?php echo number_format($pt['dispatched_cod'] ?? 0, 0); ?> COD
        </div>
        <div class="text-[11px] text-slate-500 mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <span>অ্যাড: ৳<?php echo number_format($m['diaper_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-bold text-orange-600">ROAS: <?php echo number_format($m['diaper_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>

    <!-- Card 4: Total Revenue & Combined ROAS -->
    <div class="bg-white text-slate-900 rounded-2xl p-5 shadow-sm border border-purple-200 relative overflow-hidden">
        <div class="flex items-center justify-between text-purple-700 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-chart-line text-purple-600 mr-1.5"></i> মোট কালেকশন ও ROAS</span>
            <span class="bg-purple-50 text-purple-700 border border-purple-200 px-2 py-0.5 rounded-full text-[11px]">উভয় হাব</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono text-emerald-700">
            ৳ <?php echo number_format($m['grand_total_cod'] ?? 0, 0); ?>
        </div>
        <div class="text-sm font-bold text-purple-700">
            মোট পার্সেল: <?php echo (int)(($sf['total_parcels'] ?? 0) + ($pt['dispatched_orders'] ?? 0)); ?> টি
        </div>
        <div class="text-[11px] text-slate-500 mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
            <span>নেট বিজ্ঞাপন: ৳<?php echo number_format($m['total_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-black text-emerald-400">কম্বাইন্ড ROAS: <?php echo number_format($m['grand_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>
</div>
