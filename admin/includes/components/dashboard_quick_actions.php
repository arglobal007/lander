<?php
declare(strict_types=1);

/**
 * Component: Executive Quick Action Launchpad
 * High-speed 1-click operational shortcuts for Admin Dashboard.
 * FAANG Modular Architecture: Strictly < 90 lines (Rule 3).
 *
 * @version 1.0.0
 */
?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-3 sm:p-4 mb-6">
    <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-slate-100">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-bolt-lightning"></i>
            </span>
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-800">কমান্ড লঞ্চপ্যাড (Quick Actions)</h3>
        </div>
        <span class="text-[10px] text-slate-400 font-bold hidden sm:inline">হাই-স্পিড শর্টকাট হাব</span>
    </div>

    <!-- 4 High-Frequency Action Buttons -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
        <!-- Action 1: AI Parcel Entry -->
        <a href="courier_entry.php" 
           class="group flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl bg-gradient-to-r from-amber-50 to-orange-50 hover:from-amber-100 hover:to-orange-100 border border-orange-200/70 transition shadow-2xs hover:shadow-xs">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-amber-500 to-orange-500 text-white flex items-center justify-center text-xs font-black shadow-xs shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-black text-slate-800 group-hover:text-orange-600 truncate">AI পার্সেল এন্ট্রি</div>
                <div class="text-[10px] text-slate-400 truncate">অটো বুকিং ডেক</div>
            </div>
        </a>

        <!-- Action 2: Courier Hub & Dispatch -->
        <a href="courier_hub.php" 
           class="group flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/70 hover:border-blue-200 transition shadow-2xs hover:shadow-xs">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-black text-slate-800 group-hover:text-blue-600 truncate">কুরিয়ার হাব</div>
                <div class="text-[10px] text-slate-400 truncate">ডেসপ্যাচ ও ট্র্যাকিং</div>
            </div>
        </a>

        <!-- Action 3: Bulk Print Stickers -->
        <a href="print_stickers.php" 
           class="group flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/70 hover:border-emerald-200 transition shadow-2xs hover:shadow-xs">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-print"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-black text-slate-800 group-hover:text-emerald-600 truncate">স্টিকার প্রিন্ট</div>
                <div class="text-[10px] text-slate-400 truncate">মেমো ও লেবেল</div>
            </div>
        </a>

        <!-- Action 4: Fraud & RTO Radar -->
        <a href="rto_radar.php" 
           class="group flex items-center gap-2.5 p-2 sm:p-2.5 rounded-xl bg-slate-50 hover:bg-purple-50 border border-slate-200/70 hover:border-purple-200 transition shadow-2xs hover:shadow-xs">
            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xs font-bold shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="min-w-0">
                <div class="text-xs font-black text-slate-800 group-hover:text-purple-600 truncate">ফ্রড ও RTO রাডার</div>
                <div class="text-[10px] text-slate-400 truncate">রিস্ক প্রিভেনশন</div>
            </div>
        </a>
    </div>
</div>
