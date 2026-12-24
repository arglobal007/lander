<?php
declare(strict_types=1);

/**
 * voice_orders.php - Multimodal Bengali Voice Note & Audio-to-Cart Command Desk
 * Audio review player, Bengali speech transcription audit, and 1-click cart conversion.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.6.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/voice_order_service.php';

$pdo = baby_katha_db();
VoiceOrderService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-white border border-orange-200 rounded-3xl p-6 text-slate-900 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-purple-50 text-purple-700 border border-purple-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-microphone text-purple-600"></i> BENGALI AUDIO-TO-CART ENGINE
                </span>
                <span class="text-xs text-slate-500">• বাংলা ভয়েস অর্ডার ও অডিও ডেস্ক</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-headphones text-orange-500"></i>
                <span>মাল্টিমোডাল ভয়েস অর্ডার ও অডিও রূপান্তর হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">টাইপিং ছাড়া সরাসরি ভয়েস নোটে গ্রাহকের অর্ডার গ্রহণ, অডিও প্লেব্যাক এবং ওয়ান-ক্লিক অর্ডারে রূপান্তর।</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="VoiceOrdersManager.refreshAll()" class="px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-2xl text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-rotate"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট ভয়েস অর্ডার</span>
            <strong id="kpiTotalVoice" class="text-2xl font-black text-purple-700">0 টি</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">অপেক্ষমান অডিও রিভিউ</span>
            <strong id="kpiPendingVoice" class="text-2xl font-black text-amber-800">0 টি</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">অর্ডারে রূপান্তরিত</span>
            <strong id="kpiConvertedVoice" class="text-2xl font-black text-emerald-800">0 টি</strong>
        </div>
        <div class="p-4 bg-indigo-50/80 rounded-2xl border border-indigo-100 shadow-xs">
            <span class="text-xs font-bold text-indigo-700 uppercase block mb-1">ভয়েস কনভার্সন রেট</span>
            <strong id="kpiConversionRate" class="text-2xl font-black text-indigo-800">0.0%</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 pb-1 text-xs">
            <button onclick="VoiceOrdersManager.setStatus('all')" data-status="all" class="voice-tab-btn px-3 py-1.5 rounded-xl font-bold bg-orange-600 text-white transition">সবগুলো</button>
            <button onclick="VoiceOrdersManager.setStatus('pending')" data-status="pending" class="voice-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">⏳ অপেক্ষমান</button>
            <button onclick="VoiceOrdersManager.setStatus('converted')" data-status="converted" class="voice-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">✅ রূপান্তরিত</button>
            <button onclick="VoiceOrdersManager.setStatus('rejected')" data-status="rejected" class="voice-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">❌ বাতিল</button>
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto">
            <div class="relative flex-1 md:w-72" role="search">
                <label for="searchVoiceInput" class="sr-only">নাম, ফোন বা ট্রান্সক্রিপ্ট খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs" aria-hidden="true"></i>
                <input type="text" id="searchVoiceInput" name="voice_search" placeholder="নাম, ফোন বা ট্রান্সক্রিপ্ট খুঁজুন..." oninput="VoiceOrdersManager.onSearch(this.value)" autocomplete="off" aria-label="নাম, ফোন বা ট্রান্সক্রিপ্ট খুঁজুন" class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            <span id="voiceCountBadge" class="px-2.5 py-1 rounded-full text-[10px] font-black bg-purple-100 text-purple-800 whitespace-nowrap">0 টি অডিও</span>
        </div>
    </div>

    <!-- Voice Orders Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div id="voiceMobileCards" class="block lg:hidden p-4 space-y-3">
            <div class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</div>
        </div>
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-xs uppercase">
                    <tr>
                        <th class="p-4">গ্রাহকের নাম ও ফোন</th>
                        <th class="p-4">ভয়েস অডিও রেকর্ড</th>
                        <th class="p-4">ট্রান্সক্রিপ্ট ও বিবরণ</th>
                        <th class="p-4 text-center">স্ট্যাটাস</th>
                        <th class="p-4">তারিখ</th>
                        <th class="p-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="voiceTableBody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/voice_orders_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/voice_orders_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
