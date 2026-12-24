<?php
declare(strict_types=1);

/**
 * google_hub_header.php - Top Bar and KPI Tiles for Google Ads Hub
 * Strictly modular (< 100 lines, FAANG Rule 3)
 */
?>
<div class="bg-white rounded-2xl p-5 sm:p-6 border border-orange-200/90 shadow-xs relative overflow-hidden">
    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200">
                    <i class="fa-brands fa-google text-orange-500"></i> GOOGLE ADS & BOOST SUITE
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-circle-check"></i> Conversion Live
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">গুগল অ্যাডস ও মাল্টি-অ্যাকাউন্ট বুস্ট হাব</h1>
            <p class="text-xs sm:text-sm text-slate-500 max-w-2xl font-anek">
                একটি জিমেইল দিয়ে একাধিক গুগল অ্যাডস অ্যাকাউন্ট পরিচালনা, এক ক্লিকে হাই-কনভার্সন ক্যাম্পেইন লঞ্চ এবং ১০০% পলিসি-সেফ ট্র্যাকিং।
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="https://ads.google.com" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-sm transition whitespace-nowrap">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Google Ads কনসোল
            </a>
            <a href="https://payments.google.com" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-bold border border-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-credit-card text-orange-500"></i> বিলিং পোর্টাল
            </a>
        </div>
    </div>

    <!-- FAANG KPIs Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 pt-5 mt-5 border-t border-slate-100 text-xs">
        <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/80">
            <div class="text-slate-500 font-bold mb-0.5">মোট অ্যাড অ্যাকাউন্ট</div>
            <div class="text-xl font-black text-slate-900"><?php echo (int)($kpis['total_accounts'] ?? 1); ?> টি</div>
            <div class="text-[10px] text-slate-400">MCC সাব-অ্যাকাউন্ট</div>
        </div>
        <div class="bg-emerald-50/70 rounded-xl p-3 border border-emerald-200/80">
            <div class="text-emerald-700 font-bold mb-0.5">সক্রিয় বিজ্ঞাপন অ্যাকাউন্ট</div>
            <div class="text-xl font-black text-emerald-700"><?php echo (int)($kpis['active_accounts'] ?? 1); ?> টি এক্টিভ</div>
            <div class="text-[10px] text-emerald-600">লাইভ বুস্টিং রেডি</div>
        </div>
        <div class="bg-amber-50/70 rounded-xl p-3 border border-amber-200/80">
            <div class="text-amber-800 font-bold mb-0.5">দৈনিক বাজেট গার্ড</div>
            <div class="text-xl font-black text-amber-700">৳<?php echo number_format((float)($kpis['total_budget'] ?? 500)); ?></div>
            <div class="text-[10px] text-amber-600">নিরাপদ দৈনিক খরচ লিমিট</div>
        </div>
        <div class="bg-orange-50/70 rounded-xl p-3 border border-orange-200/80">
            <div class="text-orange-800 font-bold mb-0.5">গুগল কনভার্সন ট্যাগ</div>
            <div class="text-xs sm:text-sm font-black text-orange-700 break-all"><?php echo htmlspecialchars((string)($kpis['default_tag'] ?? 'AW-18180353805')); ?></div>
            <div class="text-[10px] text-orange-600">Purchase Event সংযুক্ত</div>
        </div>
    </div>
</div>
