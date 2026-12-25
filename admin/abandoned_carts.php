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
require_once __DIR__ . '/includes/components/abandoned_carts_ssr.php';

$pdo = baby_katha_db();
AbandonedCartService::ensureSchema($pdo);
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$initMetrics = AbandonedCartService::getMetrics($pdo, $activeTenantId);
$initEmpStats = AbandonedCartTaskHelper::getEmployeeTaskStats($pdo, $activeTenantId);
$initCarts = AbandonedCartTaskHelper::enrichCartsForUi(
    AbandonedCartService::getAbandonedCarts($pdo, 'abandoned', '', 100, $activeTenantId, ['date_range' => 'all', 'assign_filter' => 'all'])
);
?>

<div class="max-w-7xl mx-auto space-y-6 pb-24 lg:pb-6">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="relative overflow-hidden bg-white rounded-3xl p-4 sm:p-6 border border-orange-200/90 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-cart-arrow-down text-orange-500"></i> ABANDONED CART RADAR
                </span>
                <span class="text-xs text-slate-500">• অসম্পূর্ণ চেকআউট ও রিকভারি কমান্ড ডেস্ক</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping text-orange-500"></i>
                <span>কার্ট রিকভারি ও ড্রপ-অফ লিড ডেস্ক</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">যেসব গ্রাহক চেকআউট শুরু করে অর্ডার প্লেস না করে চলে গেছেন, তাদের ১-ট্যাপে হোয়াটসঅ্যাপ অফার পাঠিয়ে পুনরায় সেলসে রূপান্তর করুন।</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" onclick="AbandonedCartsManager.syncGhosts()" class="min-h-[38px] px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-2xl text-xs transition active:scale-95 flex items-center gap-1.5 cursor-pointer shadow-xs" title="আগে থেকেই অর্ডার করা কাস্টমারদের অটো-ক্লিয়ার করুন">
                <i class="fa-solid fa-broom"></i> <span>অটো-ক্লিয়ার (Sync)</span>
            </button>
            <button type="button" onclick="AbandonedCartsManager.init()" class="min-h-[38px] px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black rounded-2xl text-xs shadow-sm transition active:scale-95 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-arrows-rotate"></i> <span>রিফ্রেশ করুন</span>
            </button>
            <a href="../marketing/abandoned.php" target="_blank" class="min-h-[38px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-bullhorn text-orange-500"></i> <span>মার্কেটিং ভিউ</span>
            </a>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards (Pre-rendered SSR, 0ms load) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">আসল ড্রপ-অফ লিড</span>
            <strong id="kpiTotalAbandoned" class="text-2xl font-black text-amber-600"><?= (int)($initMetrics['total_abandoned'] ?? 0) ?> টি</strong>
            <span class="text-[11px] text-slate-400 font-semibold block mt-1">গত ২৪ ঘ: <b id="kpiAbandoned24h" class="text-slate-700"><?= (int)($initMetrics['abandoned_24h'] ?? 0) ?></b> • আন-অ্যাসাইন্ড: <b id="kpiUnassigned" class="text-rose-600"><?= (int)($initMetrics['unassigned_abandoned'] ?? 0) ?></b></span>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">সম্ভাব্য রিকভারেবল ভ্যালু</span>
            <strong id="kpiRecoverableVal" class="text-2xl font-black text-amber-800">৳<?= number_format((float)($initMetrics['recoverable_value'] ?? 0)) ?></strong>
            <span class="text-[11px] text-amber-700/80 font-semibold block mt-1">কর্মীদের টাস্ক বাকি: <b id="kpiAssignedPending"><?= (int)($initMetrics['assigned_pending'] ?? 0) ?> টি</b></span>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">টিম দ্বারা রিকভার্ড</span>
            <strong id="kpiTotalRecovered" class="text-2xl font-black text-emerald-800"><?= (int)($initMetrics['team_recovered'] ?? ($initMetrics['total_recovered'] ?? 0)) ?> টি</strong>
            <span class="text-[11px] text-emerald-700/80 font-semibold block mt-1">অটো অর্ডার হয়েছে: <b id="kpiAutoResolved"><?= (int)($initMetrics['auto_resolved'] ?? 0) ?> টি</b></span>
        </div>
        <div class="p-4 bg-teal-50/80 rounded-2xl border border-teal-100 shadow-xs">
            <span class="text-xs font-bold text-teal-700 uppercase block mb-1">টিম রিকভারি রেট</span>
            <strong id="kpiRecoveryRate" class="text-2xl font-black text-teal-800"><?= (float)($initMetrics['recovery_rate'] ?? 0) ?>%</strong>
            <span class="text-[11px] text-teal-700/80 font-semibold block mt-1">টিম রিকভার্ড ভ্যালু ট্র্যাকিং</span>
        </div>
    </div>

    <!-- Employee Recovery Performance & Task Load Chips -->
    <div id="empStatsWrapper" class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold text-slate-700 flex items-center gap-1.5">
                <i class="fa-solid fa-users-gear text-orange-500"></i> এমপ্লয়িদের রিকভারি টাস্ক ও পারফরম্যান্স
            </span>
            <span class="text-[11px] text-slate-400">যেকোনো কর্মীর চিপে ক্লিক করে তার টাস্ক ফিল্টার করুন</span>
        </div>
        <div id="empStatsStrip" class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            <?= abandoned_ssr_emp_chips($initEmpStats) ?>
        </div>
    </div>

    <!-- Smart Filter, Date, Bulk Select & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <button onclick="AbandonedCartsManager.setFilter('abandoned')" data-filter="abandoned" class="filter-tab-btn min-h-[36px] whitespace-nowrap shrink-0 px-2.5 py-1.5 rounded-xl font-bold bg-orange-600 text-white transition cursor-pointer">⏳ ড্রপ-অফ</button>
                <button onclick="AbandonedCartsManager.setFilter('contacted')" data-filter="contacted" class="filter-tab-btn min-h-[36px] whitespace-nowrap shrink-0 px-2.5 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">💬 যোগাযোগকৃত</button>
                <button onclick="AbandonedCartsManager.setFilter('recovered')" data-filter="recovered" class="filter-tab-btn min-h-[36px] whitespace-nowrap shrink-0 px-2.5 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">✓ রিকভার্ড</button>
                <button onclick="AbandonedCartsManager.setFilter('dismissed')" data-filter="dismissed" class="filter-tab-btn min-h-[36px] whitespace-nowrap shrink-0 px-2.5 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">✕ বাতিল</button>
                <button onclick="AbandonedCartsManager.setFilter('all')" data-filter="all" class="filter-tab-btn min-h-[36px] whitespace-nowrap shrink-0 px-2.5 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer">সবগুলো</button>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <select id="cartDateRangeSelect" onchange="AbandonedCartsManager.setDateRange(this.value)" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:outline-none">
                    <option value="24h">গত ২৪ ঘণ্টা</option>
                    <option value="3d">গত ৩ দিন</option>
                    <option value="7d">গত ৭ দিন</option>
                    <option value="all" selected>সব সময়</option>
                </select>
                <select id="cartAssignFilterSelect" onchange="AbandonedCartsManager.setAssignFilter(this.value)" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:outline-none">
                    <option value="all">সব অ্যাসাইনমেন্ট</option>
                    <option value="unassigned">আন-অ্যাসাইন্ড (টাস্ক বাকি)</option>
                    <option value="assigned">অ্যাসাইন্ড করা</option>
                </select>
                <select id="cartLimitSelect" onchange="AbandonedCartsManager.setLimit(this.value)" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-700 focus:outline-none">
                    <option value="50">৫০ টি</option>
                    <option value="100" selected>১০০ টি</option>
                    <option value="200">২০০ টি</option>
                    <option value="500">৫০০ টি</option>
                </select>
                <div class="relative w-full sm:w-56" role="search">
                    <label for="cartSearchInput" class="sr-only">নাম, ফোন বা পণ্য দিয়ে খুঁজুন</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="cartSearchInput" name="cart_search" autocomplete="off" aria-label="নাম, ফোন বা পণ্য দিয়ে খুঁজুন" placeholder="নাম, ফোন বা পণ্য..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 font-medium">
                </div>
            </div>
        </div>
        <!-- 1-Click Quick Bulk Selection Strip -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-bold text-slate-500 mr-1"><i class="fa-solid fa-check-double text-orange-500 mr-1"></i>দ্রুত মার্ক:</span>
                <button type="button" onclick="AbandonedCartsManager.selectFirstN(50)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-900 font-bold transition cursor-pointer">প্রথম ৫০</button>
                <button type="button" onclick="AbandonedCartsManager.selectFirstN(100)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-900 font-bold transition cursor-pointer">প্রথম ১০০</button>
                <button type="button" onclick="AbandonedCartsManager.selectFirstN(200)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-900 font-bold transition cursor-pointer">প্রথম ২০০</button>
                <button type="button" onclick="AbandonedCartsManager.selectFirstN(-1)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 font-extrabold transition cursor-pointer">লোডকৃত সব</button>
                <button type="button" onclick="AbandonedCartsManager.clearSelection()" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-500 border border-slate-200 font-bold transition cursor-pointer">ক্লিয়ার</button>
            </div>
            <span id="loadedCountLabel" class="text-slate-400 font-semibold">দেখাচ্ছে: <?= count($initCarts) ?> টি</span>
        </div>
    </div>

    <!-- Dual-View: Native Mobile & Tablet Cards (< lg) + Desktop Table (>= lg) -->
    <div id="cartsCardsContainer" class="block lg:hidden space-y-3">
        <?= abandoned_ssr_mobile_cards($initCarts) ?>
    </div>

    <div class="hidden lg:block bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="px-2 py-2.5 w-8 text-center"><input type="checkbox" id="selectAllCartsChk" onchange="AbandonedCartsManager.toggleSelectAll(this.checked)" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer"></th>
                        <th class="px-2 py-2.5">কাস্টমার</th>
                        <th class="px-2 py-2.5">পণ্য ও ঠিকানা</th>
                        <th class="px-2 py-2.5">অ্যাসাইনমেন্ট</th>
                        <th class="px-2 py-2.5 text-right">ভ্যালু</th>
                        <th class="px-2 py-2.5">সময়</th>
                        <th class="px-2 py-2.5 text-center">স্ট্যাটাস</th>
                        <th class="px-2 py-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="cartsTableBody" class="divide-y divide-slate-100">
                    <?= abandoned_ssr_table_rows($initCarts) ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Sticky Bottom Floating Bulk Task Assignment Bar -->
<div id="abandonedBulkBar" class="fixed bottom-20 md:bottom-4 left-1/2 -translate-x-1/2 z-40 w-[95vw] max-w-4xl bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-amber-500/40 px-4 py-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 transition-all duration-200 translate-y-24 opacity-0 pointer-events-none">
    <div class="flex items-center justify-between gap-2 shrink-0">
        <div class="flex items-center gap-2">
            <span id="abandonedSelectedCount" class="px-2.5 py-1 rounded-xl bg-amber-500 text-slate-950 font-black text-xs">0</span>
            <span class="text-xs font-extrabold">টি লিড সিলেক্টেড</span>
        </div>
        <button type="button" onclick="AbandonedCartsManager.clearSelection()" class="sm:hidden text-xs text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <select id="bulkTargetEmpSelect" class="px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-500 min-w-[180px]">
        <option value="">-- কর্মী নির্বাচন করুন --</option>
        <option value="round_robin">⚖️ সক্রিয় সবার মাঝে সমান ভাগ (Auto)</option>
    </select>
    <input type="text" id="bulkTaskNoteInput" placeholder="টাস্ক নোট (যেমন: ১০% ছাড়ে কল দিয়ে কনফার্ম কর)" class="flex-1 px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
    <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="AbandonedCartsManager.assignSelectedTasks()" class="flex-1 sm:flex-none px-4 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-xs shadow-lg cursor-pointer active:scale-95 transition flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-paper-plane"></i> <span>টাস্ক পাঠান</span>
        </button>
        <button type="button" onclick="AbandonedCartsManager.clearSelection()" class="hidden sm:flex w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 items-center justify-center cursor-pointer" title="সিলেকশন বাতিল">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
</div>

<!-- Modal: WhatsApp Pitch Preview -->
<div id="modalPitch" onclick="if(event.target === this) this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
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

<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('modalPitch')?.classList.add('hidden');
});
window.__ABANDONED_BOOT__ = <?= json_encode([
    'metrics'        => $initMetrics,
    'employee_stats' => $initEmpStats,
    'carts'          => $initCarts,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="../assets/js/abandoned_carts_renderer.js?v=<?= filemtime(__DIR__ . '/../assets/js/abandoned_carts_renderer.js') ?: time() ?>"></script>
<script src="../assets/js/abandoned_carts_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/abandoned_carts_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
