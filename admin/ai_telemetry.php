<?php
declare(strict_types=1);

/**
 * ai_telemetry.php - Ultra Low-Cost Prompt Caching & AI Spend Telemetry Desk
 * Real-time LLM token analytics, cache hit efficiency audits, and latency monitoring.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.7.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/ai_telemetry_service.php';

$pdo = baby_katha_db();
AiTelemetryService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-white border border-orange-200 rounded-3xl p-6 text-slate-900 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-teal-50 text-teal-700 border border-teal-200 inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-microchip text-teal-600"></i> PROMPT CACHING & TOKEN TELEMETRY
                </span>
                <span class="text-xs text-slate-500">• এআই খরচ সাশ্রয় ও টোকেন অডিট</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-gauge-high text-orange-500"></i>
                <span>এআই স্পেন্ড অপটিমাইজেশন ও প্রম্পট ক্যাশ কন্ট্রোল ডেস্ক</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">প্রম্পট হ্যাশিং ও কনটেক্সট ক্যাশিং প্রযুক্তির মাধ্যমে ৯০% টোকেন খরচ হ্রাস এবং লাইভ লেটেন্সি ট্র্যাকিং।</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button" onclick="AiTelemetryManager.clearCache()" class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-trash-can"></i> <span>ক্যাশ রিসেট</span>
            </button>
            <button type="button" onclick="AiTelemetryManager.refreshAll()" class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white border border-transparent rounded-2xl text-xs font-bold transition flex items-center gap-1.5 shadow-sm whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-rotate"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট প্রসেসকৃত টোকেন</span>
            <strong id="kpiTotalTokens" class="text-2xl font-black text-teal-700">0</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">প্রম্পট ক্যাশ হিট রেট</span>
            <strong id="kpiCacheHitRate" class="text-2xl font-black text-emerald-800">0.0%</strong>
        </div>
        <div class="p-4 bg-sky-50/80 rounded-2xl border border-sky-100 shadow-xs">
            <span class="text-xs font-bold text-sky-700 uppercase block mb-1">সাশ্রয়কৃত এআই বাজেট</span>
            <strong id="kpiSavedAmount" class="text-2xl font-black text-sky-800">৳0.00</strong>
        </div>
        <div class="p-4 bg-purple-50/80 rounded-2xl border border-purple-100 shadow-xs">
            <span class="text-xs font-bold text-purple-700 uppercase block mb-1">গড় রেসপন্স লেটেন্সি</span>
            <strong id="kpiAvgLatency" class="text-2xl font-black text-purple-800">0 ms</strong>
        </div>
    </div>

    <!-- Module Distribution & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-network-wired text-teal-600"></i> মডিউলভিত্তিক এআই ব্যবহার অডিট
            </span>
            <span id="logsCountBadge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-teal-100 text-teal-800">0 টি কল</span>
        </div>
        <div class="relative w-full md:w-72" role="search">
            <label for="searchTelemetryInput" class="sr-only">মডেল বা মডিউল খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs" aria-hidden="true"></i>
            <input type="text" id="searchTelemetryInput" name="telemetry_search" autocomplete="off" aria-label="মডেল বা মডিউল খুঁজুন" placeholder="মডেল বা মডিউল খুঁজুন..." oninput="AiTelemetryManager.onSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">
        </div>
    </div>

    <!-- Live Telemetry Audit Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div id="telemetryMobileCards" class="block lg:hidden p-4 space-y-3">
            <div class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</div>
        </div>
        <div id="aiTelemetryTableWrap" class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-xs uppercase">
                    <tr>
                        <th class="p-4">মডেল ও কলিং মডিউল</th>
                        <th class="p-4 text-center">ইনপুট টোকেন</th>
                        <th class="p-4 text-center">আউটপুট টোকেন</th>
                        <th class="p-4 text-center">ক্যাশড টোকেন</th>
                        <th class="p-4 text-center">লেটেন্সি & ক্যাশ</th>
                        <th class="p-4 text-right">খরচ (USD)</th>
                    </tr>
                </thead>
                <tbody id="telemetryTableBody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/ai_telemetry_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/ai_telemetry_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
