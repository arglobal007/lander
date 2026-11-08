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
    <div class="bg-gradient-to-br from-indigo-900 to-slate-900 text-white rounded-2xl p-5 shadow-lg border border-indigo-700/40 relative overflow-hidden">
        <div class="absolute -right-4 -bottom-4 text-indigo-500/10 text-8xl font-black pointer-events-none">$</div>
        <div class="flex items-center justify-between text-indigo-300 text-xs font-semibold mb-2">
            <span><i class="fa-brands fa-meta text-indigo-400 mr-1.5"></i> মোট অ্যাড স্পেন্ড (নভেম্বর)</span>
            <span class="bg-indigo-500/20 text-indigo-300 px-2 py-0.5 rounded-full text-[11px] font-mono">$১ = ১৩২ ৳</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono">
            $<?php echo number_format($m['total_ad_usd'] ?? 0, 2); ?>
        </div>
        <div class="text-sm font-bold text-emerald-400">
            ৳ <?php echo number_format($m['total_ad_bdt'] ?? 0, 2); ?> BDT
        </div>
        <div class="text-[11px] text-slate-400 mt-2 flex items-center justify-between border-t border-indigo-800/60 pt-2">
            <span>ডায়াপার: $<?php echo number_format($m['diaper_ad_usd'] ?? 0, 2); ?></span>
            <span>পাইলস কেয়ার: $<?php echo number_format($m['piles_ad_usd'] ?? 0, 2); ?></span>
        </div>
    </div>

    <!-- Card 2: Green Life Piles Care Hub (Steadfast) -->
    <div class="bg-gradient-to-br from-emerald-900 to-teal-950 text-white rounded-2xl p-5 shadow-lg border border-emerald-700/40 relative overflow-hidden">
        <div class="absolute -right-4 -bottom-4 text-emerald-500/10 text-8xl font-black pointer-events-none">🌿</div>
        <div class="flex items-center justify-between text-emerald-300 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-leaf text-emerald-400 mr-1.5"></i> বাঘারপাড়া হাব (Steadfast)</span>
            <span class="bg-emerald-500/20 text-emerald-300 px-2 py-0.5 rounded-full text-[11px]">পাইলস কেয়ার</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono">
            <?php echo (int)($sf['total_parcels'] ?? 0); ?> <span class="text-lg font-normal text-emerald-200">টি পার্সেল</span>
        </div>
        <div class="text-sm font-bold text-emerald-300">
            ৳ <?php echo number_format($sf['total_cod'] ?? 0, 0); ?> COD
        </div>
        <div class="text-[11px] text-emerald-200/70 mt-2 flex items-center justify-between border-t border-emerald-800/60 pt-2">
            <span>অ্যাড: ৳<?php echo number_format($m['piles_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-bold text-emerald-400">ROAS: <?php echo number_format($m['piles_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>

    <!-- Card 3: Ayan Baby Diaper Hub (Pathao) -->
    <div class="bg-gradient-to-br from-orange-900 to-amber-950 text-white rounded-2xl p-5 shadow-lg border border-orange-700/40 relative overflow-hidden">
        <div class="absolute -right-4 -bottom-4 text-orange-500/10 text-8xl font-black pointer-events-none">🚚</div>
        <div class="flex items-center justify-between text-orange-300 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-truck-fast text-orange-400 mr-1.5"></i> ঢাকা হাব (Pathao)</span>
            <span class="bg-orange-500/20 text-orange-300 px-2 py-0.5 rounded-full text-[11px]">বেবি ডায়াপার</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono">
            <?php echo (int)($pt['dispatched_orders'] ?? 0); ?> <span class="text-lg font-normal text-orange-200">টি পার্সেল</span>
        </div>
        <div class="text-sm font-bold text-amber-300">
            ৳ <?php echo number_format($pt['dispatched_cod'] ?? 0, 0); ?> COD
        </div>
        <div class="text-[11px] text-orange-200/70 mt-2 flex items-center justify-between border-t border-orange-800/60 pt-2">
            <span>অ্যাড: ৳<?php echo number_format($m['diaper_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-bold text-amber-400">ROAS: <?php echo number_format($m['diaper_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>

    <!-- Card 4: Total Revenue & Combined ROAS -->
    <div class="bg-gradient-to-br from-purple-900 to-slate-900 text-white rounded-2xl p-5 shadow-lg border border-purple-700/40 relative overflow-hidden">
        <div class="absolute -right-4 -bottom-4 text-purple-500/10 text-8xl font-black pointer-events-none">📈</div>
        <div class="flex items-center justify-between text-purple-300 text-xs font-semibold mb-2">
            <span><i class="fa-solid fa-chart-line text-purple-400 mr-1.5"></i> মোট কালেকশন ও ROAS</span>
            <span class="bg-purple-500/20 text-purple-300 px-2 py-0.5 rounded-full text-[11px]">উভয় হাব</span>
        </div>
        <div class="text-3xl font-black tracking-tight mb-1 font-mono text-emerald-400">
            ৳ <?php echo number_format($m['grand_total_cod'] ?? 0, 0); ?>
        </div>
        <div class="text-sm font-bold text-purple-300">
            মোট পার্সেল: <?php echo (int)(($sf['total_parcels'] ?? 0) + ($pt['dispatched_orders'] ?? 0)); ?> টি
        </div>
        <div class="text-[11px] text-purple-200/70 mt-2 flex items-center justify-between border-t border-purple-800/60 pt-2">
            <span>নেট বিজ্ঞাপন: ৳<?php echo number_format($m['total_ad_bdt'] ?? 0, 0); ?></span>
            <span class="font-black text-emerald-400">কম্বাইন্ড ROAS: <?php echo number_format($m['grand_roas'] ?? 0, 2); ?>x</span>
        </div>
    </div>
</div>
