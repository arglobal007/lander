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
$initialPulse = CeoCockpitService::getExecutivePulse($pdo ?? baby_katha_db());
$initScore = (int)($initialPulse['health_score'] ?? 0);
$initTier  = (string)($initialPulse['health_tier'] ?? 'সিস্টেম সক্রিয়');
$initRev   = '৳' . number_format((float)($initialPulse['total_revenue'] ?? 0), 2);
$initOrd   = number_format((int)($initialPulse['total_orders'] ?? 0)) . ' টি সর্বমোট অর্ডার';
$initDel   = number_format((float)($initialPulse['delivery_rate'] ?? 0), 1) . '%';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 shadow-xs border border-orange-200/90 relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-crown text-orange-500"></i> AI CEO MASTER EXECUTIVE COCKPIT
                </span>
                <span class="text-xs text-slate-400 font-medium">• পূর্ণাঙ্গ ১৫-সেক্টর ইন্টেলিজেন্স হেড</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-chess-king text-orange-500"></i>
                <span>মাস্টার এআই সিইও ওভারভিউ ও এক্সিকিউটিভ ককপিট</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">পুরো ই-কমার্স ব্যবসার ৩৬০° লাইভ পালস, বিজনেস হেলথ স্কোর ও স্বয়ংক্রিয় এআই স্ট্র্যাটেজিক ডিরেক্টিভ।</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" onclick="CeoCockpitManager.refreshAll()" class="min-h-[40px] px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black rounded-2xl text-xs shadow-sm transition active:scale-95 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-arrows-rotate"></i> <span>লাইভ পালস রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- Health Score & Core Pulse Card -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Business Health Score Gauge (White + Orange) -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border-2 border-orange-200 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold text-orange-700 uppercase block mb-1">বিজনেস হেলথ স্কোর</span>
                <div class="flex items-baseline gap-2">
                    <strong id="gaugeScore" class="text-3xl sm:text-4xl font-black text-orange-600"><?= $initScore ?></strong>
                    <span class="text-xs text-slate-400 font-bold">/ ১০০</span>
                </div>
                <span id="gaugeTier" class="mt-2 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-orange-50 text-orange-700 border border-orange-200">
                    <?= htmlspecialchars($initTier) ?>
                </span>
            </div>
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-orange-50 border-4 border-orange-200 flex items-center justify-center text-orange-600 text-2xl shrink-0">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
        </div>

        <!-- Revenue & Orders -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold text-slate-500 uppercase block mb-1">নেট বিক্রয় (বাতিল বাদে)</span>
                <strong id="kpiRevenue" class="text-lg sm:text-xl xl:text-2xl font-black text-slate-900 block whitespace-nowrap"><?= htmlspecialchars($initRev) ?></strong>
                <span id="kpiOrders" class="text-xs text-indigo-600 font-bold mt-1 block"><?= htmlspecialchars($initOrd) ?></span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-chart-line"></i>
            </div>
        </div>

        <!-- Delivery & Logistics -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold text-slate-500 uppercase block mb-1">কুরিয়ার ডেলিভারি সাকসেস</span>
                <strong id="kpiDeliveryRate" class="text-xl sm:text-2xl font-black text-emerald-600 block"><?= htmlspecialchars($initDel) ?></strong>
                <span class="text-xs text-slate-500 font-bold mt-1 block">ডেলিভার্ড বনাম রিটার্ন অনুপাত</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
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
            <span id="sectorsActiveBadge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">১৫/১৫ সচল</span>
        </div>
        <div id="sectorsMatrixGrid" class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-5 gap-3">
            <!-- Rendered by manager -->
        </div>
    </div>
</div>

<script src="../assets/js/ceo_cockpit_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/ceo_cockpit_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
