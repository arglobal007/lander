<?php
declare(strict_types=1);

/**
 * Employee Courier Table Toolbar Component (Status Tabs + Search)
 * Included by courier_table.php
 * 
 * @var string $tab
 * @var array  $summary
 */
$tabInactiveClass = 'bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-slate-800 dark:hover:bg-slate-750 dark:text-slate-300 dark:border dark:border-slate-700/60';
?>
<div class="p-3.5 sm:p-4 border-b border-gray-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
    <!-- Status Tabs (Horizontally scrollable on mobile) -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
        <button type="button" onclick="switchCourierTab('all')" id="tabBtn_all" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'all' ? 'bg-gray-900 text-white shadow-xs dark:bg-slate-700' : $tabInactiveClass ?>">
            <i class="fas fa-globe text-[11px]"></i>
            <span data-i18n="all_parcels">সকল পার্সেল ও অর্ডার</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'all' ? 'bg-white/20 text-white' : 'bg-gray-200 text-gray-800 dark:bg-slate-700 dark:text-slate-200' ?>" id="badge_all_cnt"><?= (int)($summary['all_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('transit')" id="tabBtn_transit" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'transit' ? 'bg-cyan-700 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-truck-fast text-[11px]"></i>
            <span data-i18n="in_transit">ইন-ট্রানজিট</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'transit' ? 'bg-white/20 text-white' : 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300' ?>" id="badge_transit_cnt"><?= (int)($summary['transit_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('ready')" id="tabBtn_ready" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'ready' ? 'bg-purple-700 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-boxes-packing text-[11px] text-amber-300"></i>
            <span>বুকিং বাকি</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'ready' ? 'bg-white/20 text-white' : 'bg-purple-100 text-purple-900 dark:bg-purple-950 dark:text-purple-300' ?>" id="badge_ready_cnt"><?= (int)($summary['ready_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('delivery_day')" id="tabBtn_delivery_day" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'delivery_day' ? 'bg-indigo-600 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-calendar-check text-[11px] text-amber-300"></i>
            <span data-i18n="delivery_day">আজকের ডেলিভারি</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'delivery_day' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-900 dark:bg-indigo-950 dark:text-indigo-300' ?>" id="badge_delivery_day_cnt"><?= (int)($summary['delivery_day_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('attempt_1')" id="tabBtn_attempt_1" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'attempt_1' ? 'bg-blue-600 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-bullseye text-[11px]"></i>
            <span data-i18n="attempt_1">১ম ডেলিভারি চেষ্টা</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'attempt_1' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' ?>" id="badge_attempt_1_cnt"><?= (int)($summary['attempt_1_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('attempt_2')" id="tabBtn_attempt_2" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'attempt_2' ? 'bg-amber-600 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-triangle-exclamation text-[11px]"></i>
            <span data-i18n="attempt_2">২য় ডেলিভারি চেষ্টা</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'attempt_2' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-300' ?>" id="badge_attempt_2_cnt"><?= (int)($summary['attempt_2_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('attempt_3')" id="tabBtn_attempt_3" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'attempt_3' ? 'bg-rose-600 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-bell text-[11px]"></i>
            <span data-i18n="attempt_3">৩য়+ ডেলিভারি চেষ্টা</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'attempt_3' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-900 dark:bg-rose-950 dark:text-rose-300' ?>" id="badge_attempt_3_cnt"><?= (int)($summary['attempt_3_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('delivered')" id="tabBtn_delivered" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'delivered' ? 'bg-emerald-600 text-white shadow-xs' : $tabInactiveClass ?>">
            <i class="fas fa-check-circle text-[11px]"></i>
            <span data-i18n="delivered">ডেলিভার্ড</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'delivered' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' ?>" id="badge_delivered_cnt"><?= (int)($summary['delivered_count'] ?? 0) ?></span>
        </button>
        <button type="button" onclick="switchCourierTab('returned')" id="tabBtn_returned" class="courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 <?= $tab === 'returned' ? 'bg-slate-800 text-white shadow-xs dark:bg-slate-700' : $tabInactiveClass ?>">
            <i class="fas fa-box-archive text-[11px]"></i>
            <span data-i18n="returned">রিটার্ন</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] <?= $tab === 'returned' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200' ?>" id="badge_returned_cnt"><?= (int)($summary['returned_count'] ?? 0) ?></span>
        </button>
    </div>

    <!-- Search Bar -->
    <div class="flex items-center gap-2 max-w-md w-full">
        <div class="relative flex-1">
            <label for="courierSearchInput" class="sr-only">কুরিয়ার পার্সেল খুঁজুন</label>
            <i class="fas fa-search absolute left-3 top-2.5 text-gray-400 dark:text-slate-500 text-xs"></i>
            <input type="text" id="courierSearchInput" name="courier_search" autocomplete="off" aria-label="অর্ডার নং, ফোন বা CID খুঁজুন" onkeydown="if(event.key==='Enter') applyCourierSearch()" placeholder="অর্ডার নং, ফোন বা CID..." data-i18n-placeholder="courier_search_ph" class="w-full pl-8 pr-3 py-1.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 dark:text-slate-100 dark:placeholder-slate-500 rounded-xl text-xs focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-orange-500">
        </div>
        <button type="button" onclick="applyCourierSearch()" class="px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-xs transition shrink-0 cursor-pointer">
            <span data-i18n="search">খুঁজুন</span>
        </button>
        <button type="button" onclick="syncAllCourierParcels()" id="btnCourierSyncAll" class="px-3 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition shrink-0 flex items-center gap-1.5 cursor-pointer" title="সক্রিয় পার্সেলগুলোর লাইভ কুরিয়ার স্ট্যাটাস ও ডেলিভারি স্টেজ অটো-সিঙ্ক করুন">
            <i class="fas fa-bolt text-[11px]" id="syncAllIcon"></i>
            <span>অটো-সিঙ্ক</span>
        </button>
        <button type="button" onclick="reloadCourierList()" class="w-8 h-8 rounded-xl border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-600 dark:text-slate-300 flex items-center justify-center text-xs transition shrink-0 cursor-pointer" title="রিফ্রেশ" data-i18n-title="refresh">
            <i class="fas fa-sync" id="courierRefreshIcon"></i>
        </button>
    </div>
</div>
