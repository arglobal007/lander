<?php
declare(strict_types=1);

/**
 * Marketing Dashboard 6 Core KPI Metric Cards Component
 * Extracted from dashboard_view.php (Rule 3 Modularization: < 70 lines).
 */
?>
<!-- 6 Core KPI Metric Cards -->
<div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-6 gap-3.5">
    <!-- Ad Spend -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>📢 মোট অ্যাড খরচ</span>
            <i class="fa-solid fa-bullhorn text-orange-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-white mt-1 whitespace-nowrap">৳<?php echo number_format($kpi['total_spend'], 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-1">ক্যাম্পেইন ও বুস্টিং</div>
    </div>

    <!-- Gross Revenue -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>💰 গ্রস বিক্রয় ভ্যালু</span>
            <i class="fa-solid fa-sack-dollar text-emerald-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-emerald-400 mt-1 whitespace-nowrap">৳<?php echo number_format($kpi['gross_revenue'], 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-1"><?php echo $kpi['total_orders']; ?> টি সফল অর্ডার</div>
    </div>

    <!-- ROAS -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>⚡ রিয়েল ROAS</span>
            <i class="fa-solid fa-bolt text-indigo-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-indigo-400 mt-1 whitespace-nowrap"><?php echo $kpi['roas']; ?>x</div>
        <div class="text-[10px] text-slate-500 mt-1">৳১ খরচে বিক্রয় রিটার্ন</div>
    </div>

    <!-- CPA -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>🎯 CPA (অর্ডার খরচ)</span>
            <i class="fa-solid fa-crosshairs text-amber-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-amber-400 mt-1 whitespace-nowrap">৳<?php echo number_format($kpi['cpa'], 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-1">Cost Per Acquisition</div>
    </div>

    <!-- AOV -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>🛒 AOV (গড় বাস্কেট)</span>
            <i class="fa-solid fa-cart-shopping text-cyan-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-cyan-400 mt-1 whitespace-nowrap">৳<?php echo number_format($kpi['aov'], 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-1">Average Order Value</div>
    </div>

    <!-- Delivered Rev -->
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl relative overflow-hidden group min-w-0">
        <div class="text-[11px] font-bold text-slate-400 flex items-center justify-between gap-1">
            <span>💎 ক্যাশ ডেলিভারি</span>
            <i class="fa-solid fa-box-check text-teal-400 shrink-0"></i>
        </div>
        <div class="text-lg sm:text-xl font-black text-teal-400 mt-1 whitespace-nowrap">৳<?php echo number_format($kpi['delivered_rev'], 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-1"><?php echo $kpi['delivered_orders']; ?> টি ডেলিভারড</div>
    </div>
</div>
