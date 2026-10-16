<?php
declare(strict_types=1);

/**
 * warehouse_radar.php - Multi-Warehouse Inventory & Predictive Stock Alert Radar Desk
 * Location-based stock management, inter-depot transfers, and supplier reorder intelligence.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.3.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/warehouse_inventory_service.php';

$pdo = baby_katha_db();
WarehouseInventoryService::ensureSchema($pdo);
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-950 via-indigo-950 to-blue-950 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-indigo-400/20 text-indigo-300 border border-indigo-400/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-warehouse text-indigo-400"></i> MULTI-WAREHOUSE & STOCK RUNWAY
                </span>
                <span class="text-xs text-slate-400">• মাল্টি-ডিপো ইনভেন্টরি ও রানওয়ে রাডার</span>
            </div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-indigo-400"></i>
                <span>মাল্টি-ওয়্যারহাউস ইনভেন্টরি ও স্টক রাডার</span>
            </h1>
            <p class="text-xs text-slate-300 mt-1">গোডাউনভিত্তিক স্টক ডিস্ট্রিবিউশন, আন্তঃশাখা ট্রান্সফার এবং বিক্রির গতি অনুযায়ী আগাম রিঅর্ডার পূর্বাভাস।</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="WarehouseRadarManager.openWarehouseModal()" class="px-4 py-2.5 bg-gradient-to-r from-indigo-500 to-blue-600 hover:from-indigo-600 hover:to-blue-700 text-white font-black rounded-2xl text-xs shadow-lg transition active:scale-95 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> <span>+ নতুন গোডাউন হাব</span>
            </button>
            <button type="button" onclick="WarehouseRadarManager.openTransfersDrawer()" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-truck-ramp-box text-indigo-400"></i> <span>ট্রান্সফার লেজার</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">ওয়্যারহাউস ও ডিপো হাব</span>
            <strong id="kpiTotalWarehouses" class="text-2xl font-black text-indigo-700">0 টি হাব</strong>
        </div>
        <div class="p-4 bg-rose-50/80 rounded-2xl border border-rose-100 shadow-xs">
            <span class="text-xs font-bold text-rose-700 uppercase block mb-1">সংকটজনক লো-স্টক SKU</span>
            <strong id="kpiCriticalSkus" class="text-2xl font-black text-rose-800">0 টি SKU</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">ট্রানজিট ট্রান্সফার</span>
            <strong id="kpiInTransitCount" class="text-2xl font-black text-amber-800">0 টি চালান</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">গোডাউন ইনভেস্টমেন্ট</span>
            <strong id="kpiStockValuation" class="text-2xl font-black text-emerald-800">৳0</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
            <button onclick="WarehouseRadarManager.setTier('all')" data-tier="all" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-slate-900 text-white transition">সবগুলো</button>
            <button onclick="WarehouseRadarManager.setTier('critical')" data-tier="critical" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">🚨 সংকটজনক (< ৩ দিন)</button>
            <button onclick="WarehouseRadarManager.setTier('warning')" data-tier="warning" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">⚠️ সীমিত (< ৭ দিন)</button>
            <button onclick="WarehouseRadarManager.setTier('healthy')" data-tier="healthy" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">✓ পর্যাপ্ত স্টক</button>
        </div>
        <div class="relative w-full md:w-72">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
            <input type="text" id="radarSearchInput" placeholder="প্রোডাক্ট বা SKU খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-medium">
        </div>
    </div>

    <!-- Predictive Stock Radar Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5">পণ্য ও SKU</th>
                        <th class="p-3.5">গোডাউন ডিস্ট্রিবিউশন</th>
                        <th class="p-3.5 text-center">স্টক ও বিক্রির গতি</th>
                        <th class="p-3.5 text-center">রানওয়ের পূর্বাভাস</th>
                        <th class="p-3.5 text-right">ক্রয় / বিক্রয়মূল্য</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="radarTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">স্টক রাডার স্ক্যান হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/components/warehouse/warehouse_radar_modals.php'; ?>

<script src="../assets/js/warehouse_radar_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/warehouse_radar_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
