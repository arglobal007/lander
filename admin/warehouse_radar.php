<?php
declare(strict_types=1);

/**
 * warehouse_radar.php - Multi-Warehouse Inventory & Predictive Stock Alert Radar Desk
 * Location-based stock management, inter-depot transfers, and supplier reorder intelligence.
 * Strictly < 130 lines (FAANG Modular Rule 3).
 *
 * @version 3.531.0
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/warehouse_inventory_service.php';

$pdo = baby_katha_db();
WarehouseInventoryService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 space-y-6 max-w-7xl mx-auto">
    <!-- Header Banner -->
    <div class="bg-white p-5 md:p-6 rounded-2xl border border-orange-200 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4 text-slate-900">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-500 font-medium">| Warehouse Stock Radar</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-orange-500"></i>
                <span>মাল্টি-ওয়্যারহাউস ইনভেন্টরি ও স্টক রাডার</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">গোডাউনভিত্তিক স্টক ডিস্ট্রিবিউশন, আন্তঃশাখা ট্রান্সফার এবং বিক্রির গতি অনুযায়ী আগাম রিঅর্ডার পূর্বাভাস।</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <button type="button" onclick="WarehouseRadarManager.openWarehouseModal()" class="px-4 py-2.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold rounded-xl text-xs shadow-md transition active:scale-95 flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0">
                <i class="fa-solid fa-plus-circle"></i> <span>+ নতুন গোডাউন হাব</span>
            </button>
            <button type="button" onclick="WarehouseRadarManager.openTransfersDrawer()" class="px-3.5 py-2.5 bg-orange-50 hover:bg-orange-100 border border-orange-200 text-orange-800 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0">
                <i class="fa-solid fa-truck-ramp-box text-orange-600"></i> <span>ট্রান্সফার লেজার</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-blue-500 min-w-0 overflow-hidden">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">ওয়্যারহাউস ও ডিপো হাব</span>
            <strong id="kpiTotalWarehouses" class="block text-base sm:text-lg font-black text-slate-900 truncate tabular-nums">0 টি হাব</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-rose-500 min-w-0 overflow-hidden">
            <span class="text-[10px] sm:text-[11px] font-bold text-rose-700 uppercase tracking-wider block mb-1">সংকটজনক লো-স্টক SKU</span>
            <strong id="kpiCriticalSkus" class="block text-base sm:text-lg font-black text-rose-800 truncate tabular-nums">0 টি SKU</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-amber-500 min-w-0 overflow-hidden">
            <span class="text-[10px] sm:text-[11px] font-bold text-amber-700 uppercase tracking-wider block mb-1">ট্রানজিট ট্রান্সফার</span>
            <strong id="kpiInTransitCount" class="block text-base sm:text-lg font-black text-amber-800 truncate tabular-nums">0 টি চালান</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-emerald-500 min-w-0 overflow-hidden">
            <span class="text-[10px] sm:text-[11px] font-bold text-emerald-700 uppercase tracking-wider block mb-1">গোডাউন ইনভেস্টমেন্ট</span>
            <strong id="kpiStockValuation" class="block text-sm sm:text-base xl:text-lg font-black text-emerald-800 truncate tabular-nums">৳0</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-stone-200 p-3.5 sm:p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 pb-1 lg:pb-0 text-xs">
            <button onclick="WarehouseRadarManager.setTier('all')" data-tier="all" class="filter-tab-btn px-3 py-1.5 rounded-lg font-bold bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs transition whitespace-nowrap shrink-0 cursor-pointer">সবগুলো</button>
            <button onclick="WarehouseRadarManager.setTier('critical')" data-tier="critical" class="filter-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap shrink-0 cursor-pointer">🚨 সংকটজনক (< ৩ দিন)</button>
            <button onclick="WarehouseRadarManager.setTier('warning')" data-tier="warning" class="filter-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap shrink-0 cursor-pointer">⚠️ সীমিত (< ৭ দিন)</button>
            <button onclick="WarehouseRadarManager.setTier('healthy')" data-tier="healthy" class="filter-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap shrink-0 cursor-pointer">✓ পর্যাপ্ত স্টক</button>
        </div>
        <div class="relative w-full lg:w-64 shrink-0" role="search">
            <label for="radarSearchInput" class="sr-only">প্রোডাক্ট বা SKU খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-stone-400 text-xs" aria-hidden="true"></i>
            <input type="text" id="radarSearchInput" name="radar_search" autocomplete="off" aria-label="প্রোডাক্ট বা SKU খুঁজুন" placeholder="প্রোডাক্ট বা SKU খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-stone-300 bg-stone-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-200 focus:border-amber-500 font-medium">
        </div>
    </div>

    <!-- Predictive Stock Radar Table & Mobile Cards -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
        <div id="radarMobileCards" class="block lg:hidden p-4 space-y-3">
            <div class="p-8 text-center text-slate-400 text-xs font-bold">স্টক রাডার স্ক্যান হচ্ছে...</div>
        </div>

        <!-- Desktop View (hidden lg:block) -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-stone-50 border-b border-stone-200 text-slate-600 font-bold text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5">পণ্য ও SKU</th>
                        <th class="p-3.5">গোডাউন ডিস্ট্রিবিউশন</th>
                        <th class="p-3.5 text-center">স্টক ও বিক্রির গতি</th>
                        <th class="p-3.5 text-center">রানওয়ের পূর্বাভাস</th>
                        <th class="p-3.5 text-right">ক্রয় / বিক্রয়মূল্য</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="radarTableBody" class="divide-y divide-stone-100">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">স্টক রাডার স্ক্যান হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/components/warehouse/warehouse_radar_modals.php'; ?>

<script src="../assets/js/warehouse_radar_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/warehouse_radar_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>