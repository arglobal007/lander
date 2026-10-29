<?php
declare(strict_types=1);

/**
 * abandoned_carts.php - Abandoned Cart Drop-off & Real-time Recovery Desk
 * Re-engage checkout abandonments with 1-click WhatsApp and convert lost revenue.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/abandoned_cart_service.php';

$pdo = baby_katha_db();
AbandonedCartService::ensureSchema($pdo);
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-amber-950 via-slate-900 to-orange-950 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-400/20 text-amber-300 border border-amber-400/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-cart-arrow-down text-amber-400"></i> ABANDONED CART RADAR
                </span>
                <span class="text-xs text-slate-400">• অসম্পূর্ণ চেকআউট ও রিকভারি কমান্ড ডেস্ক</span>
            </div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping text-amber-400"></i>
                <span>কার্ট রিকভারি ও ড্রপ-অফ লিড ডেস্ক</span>
            </h1>
            <p class="text-xs text-slate-300 mt-1">যেসব গ্রাহক চেকআউট শুরু করে অর্ডার প্লেস না করে চলে গেছেন, তাদের ১-ট্যাপে হোয়াটসঅ্যাপ অফার পাঠিয়ে পুনরায় সেলসে রূপান্তর করুন।</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="AbandonedCartsManager.init()" class="px-4 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black rounded-2xl text-xs shadow-lg transition active:scale-95 flex items-center gap-2">
                <i class="fa-solid fa-arrows-rotate"></i> <span>রিফ্রেশ করুন</span>
            </button>
            <a href="../marketing/abandoned.php" target="_blank" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-bullhorn text-amber-400"></i> <span>মার্কেটিং ভিউ</span>
            </a>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট ড্রপ-অফ কার্ট</span>
            <strong id="kpiTotalAbandoned" class="text-2xl font-black text-amber-600">0 টি</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">সম্ভাব্য রিকভারেবল ভ্যালু</span>
            <strong id="kpiRecoverableVal" class="text-2xl font-black text-amber-800">৳0</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">সফলভাবে রিকভার্ড</span>
            <strong id="kpiTotalRecovered" class="text-2xl font-black text-emerald-800">0 টি</strong>
        </div>
        <div class="p-4 bg-teal-50/80 rounded-2xl border border-teal-100 shadow-xs">
            <span class="text-xs font-bold text-teal-700 uppercase block mb-1">রিকভারি কনভার্সন রেট</span>
            <strong id="kpiRecoveryRate" class="text-2xl font-black text-teal-800">0%</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
            <button onclick="AbandonedCartsManager.setFilter('all')" data-filter="all" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-slate-900 text-white transition">সবগুলো</button>
            <button onclick="AbandonedCartsManager.setFilter('abandoned')" data-filter="abandoned" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">⏳ ড্রপ-অফ</button>
            <button onclick="AbandonedCartsManager.setFilter('contacted')" data-filter="contacted" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">💬 যোগাযোগকৃত</button>
            <button onclick="AbandonedCartsManager.setFilter('recovered')" data-filter="recovered" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">✓ রিকভার্ড</button>
        </div>
        <div class="relative w-full md:w-72" role="search">
            <label for="cartSearchInput" class="sr-only">নাম, ফোন বা পণ্য দিয়ে খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
            <input type="text" id="cartSearchInput" name="cart_search" autocomplete="off" aria-label="নাম, ফোন বা পণ্য দিয়ে খুঁজুন" placeholder="নাম, ফোন বা পণ্য দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 font-medium">
        </div>
    </div>

    <!-- Dual-View: Native Mobile Cards (< md) + Desktop Table (>= md) -->
    <!-- 1. Mobile App-Style Cards Container (< md) -->
    <div id="cartsCardsContainer" class="block md:hidden space-y-3">
        <div class="p-8 text-center text-slate-400 text-xs bg-white rounded-2xl border border-slate-200 shadow-2xs">কার্ট তালিকা লোড হচ্ছে...</div>
    </div>

    <!-- 2. Desktop High-Density Table (>= md) -->
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5">কাস্টমার</th>
                        <th class="p-3.5">পণ্য ও ঠিকানা</th>
                        <th class="p-3.5 text-right">কার্ট ভ্যালু</th>
                        <th class="p-3.5">ড্রপ-অফ সময়</th>
                        <th class="p-3.5 text-center">স্ট্যাটাস</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="cartsTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">কার্ট তালিকা লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: WhatsApp Pitch Preview -->
<div id="modalPitch" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-600"></i> WhatsApp রিকভারি মেসেজ প্রিভিউ
            </h4>
            <button type="button" onclick="document.getElementById('modalPitch').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-3 bg-amber-50 rounded-2xl text-xs">
            <div class="text-slate-500">প্রাপক: <strong id="pitchModalCustomer" class="text-slate-900"></strong></div>
        </div>
        <div>
            <label for="pitchModalText" class="block font-bold text-slate-700 text-xs mb-1">মেসেজ কন্টেন্ট:</label>
            <textarea id="pitchModalText" name="pitch_modal_text" autocomplete="off" aria-label="মেসেজ কন্টেন্ট" rows="6" class="w-full p-3 rounded-2xl border border-slate-200 bg-slate-50 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
        </div>
        <div class="flex items-center gap-2 pt-2">
            <button type="button" onclick="AbandonedCartsManager.copyPitchText()" class="flex-1 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-copy"></i> <span>কপি করুন</span>
            </button>
            <a id="pitchModalWaBtn" href="#" target="_blank" class="flex-1 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-brands fa-whatsapp"></i> <span>সরাসরি পাঠান</span>
            </a>
        </div>
    </div>
</div>

<script src="../assets/js/abandoned_carts_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/abandoned_carts_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
