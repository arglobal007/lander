<?php
declare(strict_types=1);

/**
 * delivery_alerts.php - Delivery-Day Smart Alert & Live RTO WhatsApp Dispatcher Desk
 * Day-of-delivery proactive customer notification and return rejection mitigation hub.
 * Strictly < 130 lines (FAANG Modular Rule 3).
 *
 * @version 3.531.0
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/delivery_alert_service.php';

$pdo = baby_katha_db();
DeliveryAlertService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-24 lg:pb-6 space-y-6">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="relative overflow-hidden bg-white p-5 md:p-6 rounded-2xl border border-orange-200/90 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-1 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-50 text-orange-700 border border-orange-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?= htmlspecialchars($projectName) ?>
                </span>
                <span class="text-xs text-slate-400 font-medium">| Delivery-Day Radar</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-bell-concierge text-orange-500"></i>
                <span>ডেলিভারি-ডে স্মার্ট অ্যালার্ট ও লাইভ RTO ডিসপ্যাচার</span>
            </h1>
            <p class="text-xs md:text-sm text-slate-500 mt-0.5">ডেলিভারির দিনে গ্রাহককে ওয়ান-ক্লিক সতর্কবার্তা প্রদান, ক্যাশ প্রস্তুতকরণ ও রিটার্ন (RTO) ক্ষতি প্রতিরোধ।</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
            <button type="button" onclick="DeliveryAlertsManager.syncOrders()" class="px-4 py-2.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold rounded-xl text-xs shadow-sm transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-arrows-rotate"></i> <span>নতুন চালান সিঙ্ক করুন</span>
            </button>
            <button type="button" onclick="DeliveryAlertsManager.refreshAll()" class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-rotate text-orange-500"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-amber-500 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">অপেক্ষমান অ্যালার্ট</span>
            <strong id="kpiPendingAlerts" class="text-lg sm:text-2xl font-black text-amber-700 whitespace-nowrap">0 টি</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-emerald-500 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">প্রেরিত অ্যালার্ট</span>
            <strong id="kpiAlertsSent" class="text-lg sm:text-2xl font-black text-emerald-800 whitespace-nowrap">0 টি</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-blue-500 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">গ্রাহক নিশ্চিত করেছে</span>
            <strong id="kpiConfirmedDeliveries" class="text-lg sm:text-2xl font-black text-blue-800 whitespace-nowrap">0 টি</strong>
        </div>
        <div class="p-3.5 sm:p-4 bg-white rounded-2xl border border-stone-200 shadow-sm border-l-4 border-l-rose-500 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">উচ্চ RTO ঝুঁকি / রিজেক্ট</span>
            <strong id="kpiRtoRiskAlerts" class="text-lg sm:text-2xl font-black text-rose-800 whitespace-nowrap">0 টি</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-stone-200 p-3.5 sm:p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <button onclick="DeliveryAlertsManager.setStatus('all')" data-status="all" class="alert-tab-btn px-3 py-1.5 rounded-lg font-bold bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs transition whitespace-nowrap">সবগুলো</button>
            <button onclick="DeliveryAlertsManager.setStatus('pending')" data-status="pending" class="alert-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap">⏳ অপেক্ষমান</button>
            <button onclick="DeliveryAlertsManager.setStatus('sent')" data-status="sent" class="alert-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap">📨 প্রেরিত</button>
            <button onclick="DeliveryAlertsManager.setStatus('confirmed')" data-status="confirmed" class="alert-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap">✅ নিশ্চিতকৃত</button>
            <button onclick="DeliveryAlertsManager.setStatus('rto_risk')" data-status="rto_risk" class="alert-tab-btn px-3 py-1.5 rounded-lg font-bold bg-stone-100 text-slate-700 hover:bg-stone-200 transition whitespace-nowrap">🚨 উচ্চ ঝুঁকি</button>
        </div>
        <div class="flex items-center gap-2 w-full lg:w-auto" role="search">
            <div class="relative flex-1 lg:w-64 min-w-0">
                <label for="searchAlertsInput" class="sr-only">অর্ডার, নাম, ফোন বা ট্র্যাকিং দিয়ে খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-stone-400 text-xs"></i>
                <input type="text" id="searchAlertsInput" name="search_alerts" autocomplete="off" aria-label="অর্ডার, নাম, ফোন বা ট্র্যাকিং দিয়ে খুঁজুন" placeholder="অর্ডার, নাম, ফোন বা ট্র্যাকিং..." oninput="DeliveryAlertsManager.onSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 bg-stone-50 border border-stone-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-amber-200 focus:border-amber-500">
            </div>
            <span id="alertsCountBadge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 whitespace-nowrap shrink-0">0 টি চালান</span>
        </div>
    </div>

    <!-- Delivery Alerts Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <!-- Mobile & Tablet Dual-View Cards (lg:hidden) -->
        <div id="alertsMobileCards" class="grid grid-cols-1 md:grid-cols-2 lg:hidden p-4 gap-3">
            <div class="col-span-full p-8 text-center text-slate-400 text-xs">লোড হচ্ছে...</div>
        </div>

        <!-- Desktop View (hidden lg:block) -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-stone-50 border-b border-stone-200 text-slate-600 font-bold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5 whitespace-nowrap">অর্ডার নং</th>
                        <th class="p-3.5">গ্রাহকের নাম ও ফোন</th>
                        <th class="p-3.5 whitespace-nowrap">কুরিয়ার ও ট্র্যাকিং</th>
                        <th class="p-3.5 text-center whitespace-nowrap">প্রদেয় COD বিল</th>
                        <th class="p-3.5 text-center whitespace-nowrap">অ্যালার্ট স্ট্যাটাস</th>
                        <th class="p-3.5 text-right whitespace-nowrap">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="alertsTableBody" class="divide-y divide-stone-100 text-xs">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/delivery_alerts_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/delivery_alerts_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>