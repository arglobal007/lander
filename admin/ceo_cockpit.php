<?php
declare(strict_types=1);

/**
 * ceo_cockpit.php - Master Unified AI CEO Overview & Executive Cockpit Desk
 * 360° Panoramic Command Center synthesizing all 15 operational sectors into a single view.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/ceo_cockpit_service.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-950 via-amber-950 to-slate-900 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border border-amber-500/20">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-400/20 text-amber-300 border border-amber-400/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-crown text-amber-400"></i> AI CEO MASTER EXECUTIVE COCKPIT
                </span>
                <span class="text-xs text-slate-400">• পূর্ণাঙ্গ ১৫-সেক্টর ইন্টেলিজেন্স হেড</span>
            </div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-chess-king text-amber-400"></i>
                <span>মাস্টার এআই সিইও ওভারভিউ ও এক্সিকিউটিভ ককপিট</span>
            </h1>
            <p class="text-xs text-slate-300 mt-1">পুরো ই-কমার্স সাম্রাজ্যের ৩৬০° লাইভ পালস, বিজনেস হেলথ স্কোর ও স্বয়ংক্রিয় এআই স্ট্র্যাটেজিক ডিরেক্টিভ।</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="CeoCockpitManager.refreshAll()" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black rounded-2xl text-xs shadow-lg transition active:scale-95 flex items-center gap-2">
                <i class="fa-solid fa-arrows-rotate"></i> <span>লাইভ পালস রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- Health Score & Core Pulse Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Business Health Score Gauge -->
        <div class="bg-gradient-to-br from-slate-900 to-indigo-950 rounded-2xl p-6 text-white border border-indigo-500/20 shadow-md flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-indigo-300 uppercase block mb-1">বিজনেস হেলথ স্কোর</span>
                <div class="flex items-baseline gap-2">
                    <strong id="gaugeScore" class="text-4xl font-black text-amber-400">0</strong>
                    <span class="text-xs text-slate-400 font-bold">/ ১০০</span>
                </div>
                <span id="gaugeTier" class="mt-2 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                    লোড হচ্ছে...
                </span>
            </div>
            <div class="w-16 h-16 rounded-full bg-amber-500/10 border-4 border-amber-400/40 flex items-center justify-center text-amber-400 text-2xl shadow-inner">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
        </div>

        <!-- Revenue & Orders -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট বিক্রয় ও রাজস্ব</span>
                <strong id="kpiRevenue" class="text-2xl font-black text-slate-900 block">৳0</strong>
                <span id="kpiOrders" class="text-xs text-indigo-600 font-bold mt-1 block">০ টি অর্ডার</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-chart-line"></i>
            </div>
        </div>

        <!-- Delivery & Logistics -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-500 uppercase block mb-1">কুরিয়ার ডেলিভারি রেট</span>
                <strong id="kpiDeliveryRate" class="text-2xl font-black text-emerald-600 block">0.0%</strong>
                <span class="text-xs text-slate-500 font-bold mt-1 block">সফল ডেলিভারি অনুপাত</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
        </div>
    </div>

    <!-- AI CEO Autonomous Strategic Directives -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-robot text-amber-500"></i>
                <span>এআই সিইও স্বয়ংক্রিয় স্ট্র্যাটেজিক ডিরেক্টিভ ও রিকমেন্ডেশন</span>
            </h3>
            <span class="text-xs text-slate-400 font-bold">অটোমেটিক বটলেনেক আইডেন্টিফায়ার</span>
        </div>
        <div id="directivesContainer" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="p-4 rounded-xl bg-slate-50 text-slate-400 text-xs text-center">ডিরেক্টিভ এনালাইসিস চলছে...</div>
        </div>
    </div>

    <!-- 15-Sector Master Operational Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-cubes text-indigo-600"></i>
                <span>১৫-সেক্টর মাস্টার অপারেশনাল ম্যাট্রিক্স (AiPraktor v2.0.0 Architecture)</span>
            </h3>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">১৫/১৫ এক্টিভ</span>
        </div>
        <div id="sectorsMatrixGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <!-- Rendered by manager -->
        </div>
    </div>
</div>

<script src="../assets/js/ceo_cockpit_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/ceo_cockpit_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
