<?php
declare(strict_types=1);

/**
 * Sector 2: Courier & Dispatch Hub Status & Date Quick Filter Toolbar
 * Modular sub-component extracted respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>

<!-- Status & Date Quick Filter Toolbar -->
<div class="flex flex-col gap-2.5 pt-1">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5" id="hub-status-pills">
            <button type="button" onclick="CourierHub.setStatusFilter('confirmed')" data-status="confirmed" class="hub-status-pill px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-xl text-xs font-black transition bg-emerald-600 text-white shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check"></i> সব প্রস্তুত <span id="hub-pill-ready-count" class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-black text-[10px]"><?= $hubReadyCount ?></span>
            </button>
            <button type="button" onclick="CourierHub.setStatusFilter('new')" data-status="new" class="hub-status-pill px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5">
                <i class="fa-solid fa-clock text-amber-500"></i> নিউ অর্ডার <span id="hub-pill-new-count" class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-black text-[10px]"><?= $hubSummary['new_count'] ?? 0 ?></span>
            </button>
            <button type="button" onclick="CourierHub.setStatusFilter('all')" data-status="all" class="hub-status-pill px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5">
                <i class="fa-solid fa-list-check text-slate-500"></i> সকল অর্ডার
            </button>
        </div>

        <!-- Compact Date Pills & 1-Click RTO Saver -->
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" onclick="CourierHub.setDateFilter('today')" data-date="today" class="hub-date-pill px-2.5 py-1 rounded-lg text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1">
                <i class="fa-solid fa-calendar-day text-orange-500"></i> আজ (Today)
            </button>
            <button type="button" onclick="CourierHub.setDateFilter('yesterday')" data-date="yesterday" class="hub-date-pill px-2.5 py-1 rounded-lg text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1">
                <i class="fa-solid fa-calendar-minus text-amber-500"></i> গতকাল
            </button>
            <button type="button" onclick="CourierHub.setDateFilter('7days')" data-date="7days" class="hub-date-pill px-2.5 py-1 rounded-lg text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1">
                <i class="fa-solid fa-calendar-week text-indigo-500"></i> ৭ দিন
            </button>
            <button type="button" onclick="CourierHub.toggleCustomDate()" data-date="custom" class="hub-date-pill px-2.5 py-1 rounded-lg text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1" title="তারিখ থেকে তারিখ বা নির্দিষ্ট ১ দিনের তারিখ">
                <i class="fa-regular fa-calendar-days text-purple-600"></i> 📅 তারিখ ফিল্টার
            </button>
            <button type="button" onclick="CourierHub.toggleRtoRiskFilter()" id="hub-rto-risk-btn" class="px-2.5 py-1 rounded-lg text-xs font-black transition bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 shadow-2xs flex items-center gap-1" title="যেসব পার্সেল ২ দিনের বেশি ট্রানজিটে বা ডেলিভারি ফেইল্ড রয়েছে">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i> 🚨 RTO ঝুঁকি
            </button>
            <button type="button" onclick="CourierHub.toggleOnHoldFilter()" id="hub-on-hold-btn" class="px-2.5 py-1 rounded-lg text-xs font-black transition bg-amber-50 text-amber-900 hover:bg-amber-100 border border-amber-300 shadow-2xs flex items-center gap-1" title="অন-হোল্ড পার্সেল ফিল্টার">
                <i class="fa-solid fa-hand text-amber-600"></i> ⚠️ অন-হোল্ড
            </button>
        </div>
    </div>

    <!-- Expandable Micro Custom Date Bar -->
    <div id="hub-custom-date-bar" class="hidden items-center gap-2 p-2 rounded-xl bg-purple-50/70 border border-purple-200 text-xs flex-wrap">
        <span class="font-bold text-purple-900 flex items-center gap-1"><i class="fa-solid fa-calendar-days text-purple-600"></i> কাস্টম তারিখ:</span>
        <div class="flex items-center gap-1">
            <span class="text-slate-600 font-semibold">শুরু:</span>
            <input type="date" id="hub-start-date" class="px-2 py-0.5 rounded-lg border border-purple-200 bg-white text-xs text-slate-800 font-bold focus:ring-1 focus:ring-purple-400">
        </div>
        <div class="flex items-center gap-1">
            <span class="text-slate-600 font-semibold">শেষ:</span>
            <input type="date" id="hub-end-date" class="px-2 py-0.5 rounded-lg border border-purple-200 bg-white text-xs text-slate-800 font-bold focus:ring-1 focus:ring-purple-400">
        </div>
        <button type="button" onclick="CourierHub.applyCustomDate()" class="px-3 py-0.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold transition active:scale-95 shadow-2xs">প্রয়োগ</button>
        <span class="text-[11px] text-purple-700/80 font-medium ml-1">💡 ফিক্সড ১ দিনের জন্য শুধু শুরুর তারিখ দিন, রেঞ্জের জন্য দুটোই দিন</span>
    </div>
</div>
