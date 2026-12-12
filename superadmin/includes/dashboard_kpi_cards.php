<?php
declare(strict_types=1);

/**
 * Component: Superadmin Dashboard 4 Global SaaS KPIs
 * Extracted from superadmin/index.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- 4 Global SaaS KPIs -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট স্টোর (Tenants)</p>
        <h3 class="text-2xl font-black text-white mt-1"><?= number_format($kpis['total_tenants']) ?> টি</h3>
        <p class="text-[11px] text-amber-400 mt-0.5 font-semibold"><?= $kpis['active_tenants'] ?> টি সক্রিয় স্টোর</p>
    </div>
    <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">কাস্টম ডোমেইন সক্রিয়</p>
        <h3 class="text-2xl font-black text-blue-400 mt-1"><?= number_format($kpis['custom_domains']) ?> টি</h3>
        <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">পার্সোনাল ডোমেইন কানেক্টেড</p>
    </div>
    <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-purple-500 shadow-lg">
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">প্ল্যাটফর্ম মোট অর্ডার</p>
        <h3 class="text-2xl font-black text-purple-400 mt-1"><?= number_format($kpis['total_orders']) ?> টি</h3>
        <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">সকল স্টোরের সমন্বিত অর্ডার</p>
    </div>
    <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">প্ল্যাটফর্ম জিএমভি (GMV)</p>
        <h3 class="text-xl sm:text-2xl font-black text-emerald-400 mt-1 whitespace-nowrap">৳ <?= number_format($kpis['total_revenue']) ?></h3>
        <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">সর্বমোট গ্রস ট্রানজেকশন</p>
    </div>
</div>
