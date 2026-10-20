<?php
declare(strict_types=1);

/**
 * google_hub_header.php - Top Bar and KPI Tiles for Google Ads Hub
 * Strictly modular (< 100 lines, FAANG Rule 3)
 */
?>
<div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 rounded-2xl p-6 text-white shadow-xl relative overflow-hidden">
    <div class="absolute -right-10 -bottom-10 opacity-10 text-9xl">
        <i class="fa-brands fa-google"></i>
    </div>
    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-blue-500/20 text-blue-300 border border-blue-400/30">
                    <i class="fa-brands fa-google"></i> GOOGLE ADS & BOOST SUITE
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                    <i class="fa-solid fa-circle-check"></i> Conversion Live
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">গুগল অ্যাডস ও মাল্টি-অ্যাকাউন্ট বুস্ট হাব</h1>
            <p class="text-sm text-blue-200/80 max-w-2xl font-anek">
                একটি জিমেইল দিয়ে একাধিক গুগল অ্যাডস অ্যাকাউন্ট পরিচালনা, এক ক্লিকে হাই-কনভার্সন ক্যাম্পেইন লঞ্চ এবং ১০০% পলিসি-সেফ ট্র্যাকিং।
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="https://ads.google.com" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Google Ads কনসোল
            </a>
            <a href="https://payments.google.com" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs font-bold border border-white/20 transition">
                <i class="fa-solid fa-credit-card"></i> বিলিং পোর্টাল
            </a>
        </div>
    </div>

    <!-- FAANG KPIs Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 mt-6 border-t border-white/10 text-xs">
        <div class="bg-white/5 backdrop-blur rounded-xl p-3 border border-white/10">
            <div class="text-blue-300 font-semibold mb-0.5">মোট অ্যাড অ্যাকাউন্ট</div>
            <div class="text-xl font-black text-white"><?php echo (int)($kpis['total_accounts'] ?? 1); ?> টি</div>
            <div class="text-[10px] text-gray-400">MCC সাব-অ্যাকাউন্ট</div>
        </div>
        <div class="bg-white/5 backdrop-blur rounded-xl p-3 border border-white/10">
            <div class="text-emerald-300 font-semibold mb-0.5">সক্রিয় বিজ্ঞাপন অ্যাকাউন্ট</div>
            <div class="text-xl font-black text-emerald-400"><?php echo (int)($kpis['active_accounts'] ?? 1); ?> টি এক্টিভ</div>
            <div class="text-[10px] text-emerald-300/80">লাইভ বুস্টিং রেডি</div>
        </div>
        <div class="bg-white/5 backdrop-blur rounded-xl p-3 border border-white/10">
            <div class="text-amber-300 font-semibold mb-0.5">দৈনিক বাজেট গার্ড</div>
            <div class="text-xl font-black text-amber-300">৳<?php echo number_format((float)($kpis['total_budget'] ?? 500)); ?></div>
            <div class="text-[10px] text-amber-200/80">নিরাপদ দৈনিক খরচ লিমিট</div>
        </div>
        <div class="bg-white/5 backdrop-blur rounded-xl p-3 border border-white/10">
            <div class="text-purple-300 font-semibold mb-0.5">গুগল কনভার্সন ট্যাগ</div>
            <div class="text-base font-black text-purple-300 truncate"><?php echo htmlspecialchars((string)($kpis['default_tag'] ?? 'AW-18180353805')); ?></div>
            <div class="text-[10px] text-purple-200/80">Purchase Event সংযুক্ত</div>
        </div>
    </div>
</div>
