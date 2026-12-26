<?php
declare(strict_types=1);

/**
 * Employee Courier VIP Attempts KPI Summary Cards Component
 * Strictly < 100 lines (FAANG Modular Rule).
 * @var array $summary
 */
?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    <!-- 0. All Parcels & Orders (Primary VIP Overview) -->
    <div onclick="switchCourierTab('all')" class="cursor-pointer bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-4 text-slate-900 dark:text-slate-100 shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between border border-orange-200 dark:border-orange-500/40">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-orange-700 dark:text-orange-400 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="all_parcels">সব পার্সেল</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5 text-slate-900 dark:text-white" id="kpiAllCount"><?= number_format($summary['all_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-slate-600 dark:text-slate-300 mt-0.5 font-medium truncate">৳<span id="kpiAllCod"><?= number_format($summary['all_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-orange-50 dark:bg-orange-950/60 border border-orange-200 dark:border-orange-500/40 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1 text-orange-600 dark:text-orange-400">
            <i class="fas fa-boxes-stacked"></i>
        </div>
    </div>

    <!-- 1. Ready for Booking / Pending Dispatch -->
    <div onclick="switchCourierTab('ready')" class="cursor-pointer bg-gradient-to-br from-violet-600 to-purple-700 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-purple-100 uppercase tracking-tight leading-tight line-clamp-2">বুকিং বাকি (নতুন)</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiReadyCount"><?= number_format($summary['ready_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-purple-200 mt-0.5 font-medium truncate">৳<span id="kpiReadyCod"><?= number_format($summary['ready_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-boxes-packing"></i>
        </div>
    </div>

    <!-- 1. First Attempt -->
    <div onclick="switchCourierTab('attempt_1')" class="cursor-pointer bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-blue-100 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="attempt_1">১ম অ্যাটেমপ্ট</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiAttempt1Count"><?= number_format($summary['attempt_1_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-blue-200 mt-0.5 font-medium truncate">৳<span id="kpiAttempt1Cod"><?= number_format($summary['attempt_1_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-bullseye"></i>
        </div>
    </div>

    <!-- 2. Second Attempt (Urgent) -->
    <div onclick="switchCourierTab('attempt_2')" class="cursor-pointer bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-amber-100 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="attempt_2">২য় অ্যাটেমপ্ট (আর্জেন্ট)</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiAttempt2Count"><?= number_format($summary['attempt_2_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-amber-200 mt-0.5 font-medium truncate">৳<span id="kpiAttempt2Cod"><?= number_format($summary['attempt_2_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-triangle-exclamation"></i>
        </div>
    </div>

    <!-- 3. Third+ Attempt (Critical) -->
    <div onclick="switchCourierTab('attempt_3')" class="cursor-pointer bg-gradient-to-br from-rose-600 to-red-700 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between border border-rose-300/40 animate-pulse">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-rose-100 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="attempt_3">৩য়+ (রিটার্ন রিস্ক)</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiAttempt3Count"><?= number_format($summary['attempt_3_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-rose-200 mt-0.5 font-medium truncate">৳<span id="kpiAttempt3Cod"><?= number_format($summary['attempt_3_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-bell"></i>
        </div>
    </div>

    <!-- 4. In Transit -->
    <div onclick="switchCourierTab('transit')" class="cursor-pointer bg-gradient-to-br from-cyan-600 to-blue-700 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-cyan-100 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="in_transit">ইন-ট্রানজিট</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiTransitCount"><?= number_format($summary['transit_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-cyan-200 mt-0.5 font-medium truncate">৳<span id="kpiTransitCod"><?= number_format($summary['transit_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-truck-fast"></i>
        </div>
    </div>

    <!-- 5. Delivered -->
    <div onclick="switchCourierTab('delivered')" class="cursor-pointer bg-gradient-to-br from-emerald-500 to-teal-600 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-emerald-100 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="delivered">ডেলিভার্ড</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiDeliveredCount"><?= number_format($summary['delivered_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-emerald-200 mt-0.5 font-medium truncate">৳<span id="kpiDeliveredCod"><?= number_format($summary['delivered_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-circle-check"></i>
        </div>
    </div>

    <!-- 6. Returned -->
    <div onclick="switchCourierTab('returned')" class="cursor-pointer bg-gradient-to-br from-slate-600 to-gray-800 rounded-2xl p-3 sm:p-4 text-white shadow-xs hover:shadow-md transition active:scale-98 flex items-center justify-between">
        <div class="min-w-0">
            <p class="text-[10px] sm:text-[11px] font-black text-slate-200 uppercase tracking-tight leading-tight line-clamp-2" data-i18n="returned">রিটার্ন</p>
            <h3 class="text-lg sm:text-xl font-black mt-0.5" id="kpiReturnedCount"><?= number_format($summary['returned_count'] ?? 0) ?></h3>
            <p class="text-[10px] text-slate-300 mt-0.5 font-medium truncate">৳<span id="kpiReturnedCod"><?= number_format($summary['returned_cod'] ?? 0) ?></span></p>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 bg-white/20 rounded-xl flex items-center justify-center text-sm sm:text-base shrink-0 ml-1">
            <i class="fas fa-box-archive"></i>
        </div>
    </div>
</div>
