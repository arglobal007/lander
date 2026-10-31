<?php
declare(strict_types=1);

/**
 * Orders Hub - Mobile KPI Accordion Toggle Component
 * Strictly < 40 lines (Rule 3 compliant).
 */
?>
<!-- Mobile Smart Accordion Toggle for KPI Cards -->
<div class="md:hidden mb-4">
    <button type="button" 
            onclick="const s = document.getElementById('adminKpiGrid'); s.classList.toggle('hidden'); this.querySelector('.admin-kpi-chev').classList.toggle('rotate-180');" 
            class="w-full py-2.5 px-3.5 bg-white border border-slate-200/90 rounded-2xl shadow-xs flex items-center justify-between text-xs font-bold text-slate-800 active:scale-[0.99] transition cursor-pointer">
        <span class="flex items-center gap-1.5 min-w-0">
            <span class="w-6 h-6 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs shrink-0">
                <i class="fa-solid fa-chart-pie"></i>
            </span>
            <span class="font-extrabold text-slate-900 truncate">অর্ডার স্ট্যাটাস মেট্রিক্স</span>
            <span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full font-black shrink-0">
                <?= number_format((float)$liveKpis['all_orders']) ?> মোট
            </span>
            <span class="text-[10px] bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full font-black shrink-0">
                <?= number_format((float)($liveKpis['new'] ?? $liveKpis['pending'])) ?> নিউ অর্ডার
            </span>
            <span class="text-[10px] bg-orange-100 text-orange-800 px-2 py-0.5 rounded-full font-black shrink-0">
                <?= number_format((float)($liveKpis['on_hold'] ?? 0)) ?> হোল্ড
            </span>
        </span>
        <i class="fa-solid fa-chevron-down admin-kpi-chev transition-transform duration-200 text-slate-400 shrink-0 ml-1"></i>
    </button>
</div>
