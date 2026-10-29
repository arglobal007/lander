<?php
declare(strict_types=1);

/**
 * Instant Order Quick Search Bar Component
 * Gives employees immediate search capability directly from Dashboard without going inside.
 * FAANG Modular Architecture (< 50 lines).
 */
?>
<form action="orders.php" method="GET" class="mb-4">
    <div class="relative flex items-center shadow-xs">
        <span class="pointer-events-none absolute left-3.5 sm:left-4 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-sm">
            <i class="fa-solid fa-magnifying-glass"></i>
        </span>
        <label for="dashQuickSearch" class="sr-only">অর্ডার খুঁজুন</label>
        <input 
            type="search" 
            id="dashQuickSearch"
            name="search" 
            autocomplete="off" 
            placeholder="দ্রুত অর্ডার খুঁজুন (#আইডি, কাস্টমার নাম, ফোন নম্বর)..." 
            class="w-full pl-10 sm:pl-11 pr-24 sm:pr-28 py-2.5 sm:py-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs sm:text-sm font-semibold text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500 transition shadow-2xs"
        >
        <button 
            type="submit" 
            class="absolute right-1.5 sm:right-2 top-1/2 -translate-y-1/2 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-95 text-white text-xs font-black shadow-xs transition flex items-center gap-1.5 cursor-pointer"
        >
            <i class="fa-solid fa-arrow-right text-[11px]"></i>
            <span>খুঁজুন</span>
        </button>
    </div>
</form>
