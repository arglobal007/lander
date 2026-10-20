<?php
declare(strict_types=1);

/**
 * delivery_alerts.php - Delivery-Day Smart Alert & Live RTO WhatsApp Dispatcher Desk
 * Day-of-delivery proactive customer notification and return rejection mitigation hub.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.5.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/delivery_alert_service.php';

$pdo = baby_katha_db();
DeliveryAlertService::ensureSchema($pdo);
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-950 via-sky-950 to-indigo-950 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-sky-400/20 text-sky-300 border border-sky-400/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-ramp-box text-sky-400"></i> DELIVERY-DAY RADAR & RTO SHIELD
                </span>
                <span class="text-xs text-slate-400">• ডেলিভারি দিন অ্যালার্ট ও RTO প্রতিরোধ</span>
            </div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-bell-concierge text-sky-400"></i>
                <span>ডেলিভারি-ডে স্মার্ট অ্যালার্ট ও লাইভ RTO ডিসপ্যাচার</span>
            </h1>
            <p class="text-xs text-slate-300 mt-1">ডেলিভারির দিনে গ্রাহককে ওয়ান-ক্লিক সতর্কবার্তা প্রদান, ক্যাশ প্রস্তুতকরণ ও রিটার্ন (RTO) ক্ষতি প্রতিরোধ।</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="DeliveryAlertsManager.syncOrders()" class="px-4 py-2.5 bg-gradient-to-r from-sky-500 to-indigo-600 hover:from-sky-600 hover:to-indigo-700 text-white font-black rounded-2xl text-xs shadow-lg transition active:scale-95 flex items-center gap-2">
                <i class="fa-solid fa-arrows-rotate"></i> <span>নতুন চালান সিঙ্ক করুন</span>
            </button>
            <button type="button" onclick="DeliveryAlertsManager.refreshAll()" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-rotate text-sky-400"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">অপেক্ষমান ডেলিভারি অ্যালার্ট</span>
            <strong id="kpiPendingAlerts" class="text-2xl font-black text-sky-700">0 টি</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">প্রেরিত হোয়াটসঅ্যাপ অ্যালার্ট</span>
            <strong id="kpiAlertsSent" class="text-2xl font-black text-emerald-800">0 টি</strong>
        </div>
        <div class="p-4 bg-indigo-50/80 rounded-2xl border border-indigo-100 shadow-xs">
            <span class="text-xs font-bold text-indigo-700 uppercase block mb-1">গ্রাহক নিশ্চিত করেছে</span>
            <strong id="kpiConfirmedDeliveries" class="text-2xl font-black text-indigo-800">0 টি</strong>
        </div>
        <div class="p-4 bg-rose-50/80 rounded-2xl border border-rose-100 shadow-xs">
            <span class="text-xs font-bold text-rose-700 uppercase block mb-1">উচ্চ RTO ঝুঁকি / রিজেক্ট</span>
            <strong id="kpiRtoRiskAlerts" class="text-2xl font-black text-rose-800">0 টি</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
            <button onclick="DeliveryAlertsManager.setStatus('all')" data-status="all" class="alert-tab-btn px-3 py-1.5 rounded-xl font-bold bg-slate-900 text-white transition">সবগুলো</button>
            <button onclick="DeliveryAlertsManager.setStatus('pending')" data-status="pending" class="alert-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">⏳ অপেক্ষমান</button>
            <button onclick="DeliveryAlertsManager.setStatus('sent')" data-status="sent" class="alert-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">📨 প্রেরিত</button>
            <button onclick="DeliveryAlertsManager.setStatus('confirmed')" data-status="confirmed" class="alert-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">✅ নিশ্চিতকৃত</button>
            <button onclick="DeliveryAlertsManager.setStatus('rto_risk')" data-status="rto_risk" class="alert-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">🚨 উচ্চ ঝুঁকি</button>
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto">
            <div class="relative flex-1 md:w-72">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="searchAlertsInput" placeholder="অর্ডার, নাম, ফোন বা ট্র্যাকিং..." oninput="DeliveryAlertsManager.onSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <span id="alertsCountBadge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-sky-100 text-sky-800 whitespace-nowrap">0 টি চালান</span>
        </div>
    </div>

    <!-- Delivery Alerts Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-xs uppercase">
                    <tr>
                        <th class="p-4">অর্ডার নং</th>
                        <th class="p-4">গ্রাহকের নাম ও ফোন</th>
                        <th class="p-4">কুরিয়ার ও ট্র্যাকিং</th>
                        <th class="p-4 text-center">প্রদেয় COD বিল</th>
                        <th class="p-4 text-center">অ্যালার্ট স্ট্যাটাস</th>
                        <th class="p-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="alertsTableBody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/delivery_alerts_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/delivery_alerts_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
