<?php
declare(strict_types=1);

/**
 * Executive RTO Return Prevention Radar & High-Risk COD Advance Gateway
 * Real-time Return Risk Scoring, Dispatch Hold Locks & COD Advance Management.
 * 
 * @version 1.2.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/rto_prevention_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
RtoPreventionService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$rtoStoreName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $rtoGs = baby_katha_general_settings($activeTenantId);
    if (!empty($rtoGs['site_name'])) $rtoStoreName = (string)$rtoGs['site_name'];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-5 pb-24 lg:pb-12" x-data="rtoRadarApp()" x-init="init()">
    <!-- 1. Clean White + Orange Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200/90 p-5 sm:p-6 shadow-xs">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-rose-500 to-orange-500 text-white flex items-center justify-center font-black text-xl shadow-sm shrink-0">
                    <i class="fa-solid fa-shield-halved animate-pulse"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">RTO রিটার্ন প্রিভেনশন রাডার</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider whitespace-nowrap"><?= htmlspecialchars($rtoStoreName) ?></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">কুরিয়ার হিস্ট্রি বিশ্লেষণ, উচ্চ ঝুঁকিপূর্ণ ফেক অর্ডার শনাক্তকরণ ও ১০০ টাকা অগ্রিম চার্জ গেটওয়ে</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button @click="triggerBulkScan()" :disabled="scanning" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold transition flex items-center gap-2 shadow-sm active:scale-95 disabled:opacity-50 cursor-pointer">
                    <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': scanning }"></i>
                    <span x-text="scanning ? 'স্ক্যানিং চলছে...' : 'নতুন অর্ডার স্ক্যান'"></span>
                </button>
                <button @click="fetchData()" class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition active:scale-95 cursor-pointer" title="রিফ্রেশ">
                    <i class="fa-solid fa-rotate"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Four Tactile KPI Metric Cards (Mobile Compact 2-Col Grid) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500">
            <p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">মোট স্ক্যানকৃত</p>
            <h3 class="text-lg sm:text-2xl font-black text-slate-900 mt-0.5" x-text="stats.scanned_count + ' টি'">--</h3>
            <p class="text-[10px] sm:text-[11px] text-blue-600 mt-0.5 font-semibold">মোট <span x-text="stats.total_orders">0</span> টি অর্ডারের মধ্যে</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-rose-500">
            <p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">উচ্চ ঝুঁকি / হোল্ড</p>
            <h3 class="text-lg sm:text-2xl font-black text-rose-600 mt-0.5" x-text="stats.hold_advance_count + ' টি'">--</h3>
            <p class="text-[10px] sm:text-[11px] text-rose-500 mt-0.5 font-semibold">অগ্রিম ছাড়া বুকিং লক</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500">
            <p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">সংগৃহীত অগ্রিম</p>
            <h3 class="text-lg sm:text-2xl font-black text-emerald-600 mt-0.5" x-text="'৳' + formatMoney(stats.total_advance_collected)">--</h3>
            <p class="text-[10px] sm:text-[11px] text-emerald-600 mt-0.5 font-semibold">নিশ্চিত পেমেন্ট জমা</p>
        </div>
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-purple-500">
            <p class="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">ক্ষতি রোধ (Prevented)</p>
            <h3 class="text-lg sm:text-2xl font-black text-purple-600 mt-0.5" x-text="'৳' + formatMoney(stats.prevented_loss_est)">--</h3>
            <p class="text-[10px] sm:text-[11px] text-purple-600 mt-0.5 font-semibold">রিটার্ন ও কুরিয়ার ফি সেভিংস</p>
        </div>
    </div>

    <!-- 3. Filter Tabs & Search Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 space-y-4">
        <div class="flex flex-col lg:flex-row justify-between items-stretch lg:items-center gap-3">
            <div class="flex flex-wrap items-center gap-1.5 pb-1 lg:pb-0 text-xs">
                <button @click="setTab('all')" :class="tab === 'all' ? 'bg-orange-600 text-white font-bold' : 'text-slate-600 hover:bg-slate-100 font-medium'" class="px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer">সবগুলো (<span x-text="stats.total_orders">0</span>)</button>
                <button @click="setTab('hold_advance')" :class="tab === 'hold_advance' ? 'bg-rose-600 text-white font-bold' : 'text-rose-600 hover:bg-rose-50 font-medium'" class="px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer">
                    🔴 অগ্রিম প্রয়োজন (<span x-text="stats.hold_advance_count">0</span>)
                </button>
                <button @click="setTab('advance_submitted')" :class="tab === 'advance_submitted' ? 'bg-amber-600 text-white font-bold' : 'text-amber-600 hover:bg-amber-50 font-medium'" class="px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer">
                    ⏳ TrxID সাবমিটেড (<span x-text="stats.advance_submitted_count">0</span>)
                </button>
                <button @click="setTab('moderate_risk')" :class="tab === 'moderate_risk' ? 'bg-amber-500 text-white font-bold' : 'text-amber-700 hover:bg-amber-50 font-medium'" class="px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer">
                    🟡 ফোন কনফার্মেশন (<span x-text="stats.moderate_risk_count">0</span>)
                </button>
                <button @click="setTab('cleared')" :class="tab === 'cleared' ? 'bg-emerald-600 text-white font-bold' : 'text-emerald-700 hover:bg-emerald-50 font-medium'" class="px-3 py-1.5 rounded-xl transition whitespace-nowrap cursor-pointer">
                    🟢 ক্লিয়ারড / সেইফ (<span x-text="stats.cleared_count">0</span>)
                </button>
            </div>
            <div class="relative min-w-[220px] shrink-0" role="search">
                <label for="rtoRadarSearch" class="sr-only">নাম, ফোন বা অর্ডার নং দিয়ে খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="rtoRadarSearch" name="rto_search" autocomplete="off" aria-label="নাম, ফোন বা অর্ডার নং দিয়ে খুঁজুন" x-model="searchQuery" @input.debounce.300ms="fetchOrders()" placeholder="নাম, ফোন বা অর্ডার নং..." class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-orange-500 outline-none">
            </div>
        </div>

        <!-- 4. Dual-View Orders: Mobile & Tablet Cards Container (lg:hidden) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:hidden gap-3">
            <template x-if="loading">
                <div class="col-span-full p-8 text-center text-slate-400 bg-slate-50 rounded-2xl"><i class="fa-solid fa-spinner fa-spin text-xl mr-2"></i> লোডিং হচ্ছে...</div>
            </template>
            <template x-if="!loading && orders.length === 0">
                <div class="col-span-full p-8 text-center text-slate-400 bg-slate-50 rounded-2xl">কোনো অর্ডার পাওয়া যায়নি</div>
            </template>
            <template x-for="order in orders" :key="'m-' + order.id">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-black text-sm text-slate-900">#<span x-text="order.order_number || order.id"></span></span>
                            <span class="text-[10px] text-slate-400 font-mono" x-text="order.order_date ? order.order_date.split(' ')[0] : ''"></span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-emerald-50 text-emerald-800 border border-emerald-200">
                            ৳<span x-text="formatMoney(order.total_amount)"></span> COD
                        </span>
                    </div>

                    <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-100 flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-xs text-slate-900 truncate" x-text="order.customer_name"></p>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="order.shipping_address"></p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a :href="'tel:' + (order.customer_phone_clean || order.customer_phone)" class="w-8 h-8 rounded-full bg-blue-50 text-blue-700 border border-blue-200 flex items-center justify-center text-xs active:scale-95 transition" title="সরাসরি কল">
                                <i class="fa-solid fa-phone"></i>
                            </a>
                            <a :href="order.wa_link" target="_blank" class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center text-sm active:scale-95 transition" title="হোয়াটসঅ্যাপে ১০০৳ অগ্রিম চার্জ দাবি করুন">
                                <i class="fa-brands fa-whatsapp text-emerald-600"></i>
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100 text-xs">
                        <div>
                            <div class="flex items-center justify-between text-[10px] font-bold mb-1">
                                <span class="text-slate-500">RTO রিস্ক:</span>
                                <span :class="getScoreTextColor(order.rto_risk_score)" x-text="(order.rto_risk_score || 0) + '/100'"></span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="h-full rounded-full transition-all" :style="'width: ' + (order.rto_risk_score || 0) + '%;'" :class="getScoreColor(order.rto_risk_score)"></div>
                            </div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold text-slate-500 mb-1">কুরিয়ার ট্রাস্ট:</div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="getTrustBadgeClass(order.trust_badge)">
                                <i class="fa-solid fa-shield-halved mr-1"></i>
                                <span x-text="(order.courier_rate || 'New') + ' (' + (order.courier_delivered || 0) + '/' + (order.courier_total || 0) + ')'"></span>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="getHoldBadgeClass(order.rto_hold_status)">
                                <span x-text="getHoldLabel(order.rto_hold_status, order.rto_advance_paid)"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button @click="openAdvanceModal(order)" class="px-2.5 py-1.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white rounded-xl text-xs font-bold shadow-xs active:scale-95 transition flex items-center gap-1">
                                <i class="fa-solid fa-credit-card"></i> ৳ এন্ট্রি
                            </button>
                            <template x-if="order.rto_hold_status === 'hold_advance' || order.rto_hold_status === 'hold_phone_confirm'">
                                <button @click="clearHold(order)" class="px-2 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition" title="হোল্ড ক্লিয়ার">
                                    <i class="fa-solid fa-unlock"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- 5. Dual-View Orders: Desktop Table (hidden lg:block) -->
        <div class="hidden lg:block overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-2.5 py-2.5 whitespace-nowrap">অর্ডার</th>
                        <th class="px-2.5 py-2.5">গ্রাহক ও ঠিকানা</th>
                        <th class="px-2.5 py-2.5 whitespace-nowrap">কুরিয়ার ট্রাস্ট</th>
                        <th class="px-2.5 py-2.5 whitespace-nowrap">RTO রিস্ক</th>
                        <th class="px-2.5 py-2.5 whitespace-nowrap">হোল্ড স্ট্যাটাস</th>
                        <th class="px-2.5 py-2.5 text-center whitespace-nowrap">অ্যাকশন হাব</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading">
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin text-xl mr-2"></i> লোডিং হচ্ছে...</td></tr>
                    </template>
                    <template x-if="!loading && orders.length === 0">
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">কোনো অর্ডার পাওয়া যায়নি</td></tr>
                    </template>
                    <template x-for="order in orders" :key="'d-' + order.id">
                        <tr class="hover:bg-orange-50/40 transition-colors">
                            <td class="px-2.5 py-2.5 align-top font-medium whitespace-nowrap">
                                <span class="font-bold text-slate-900 block font-mono">#<span x-text="order.order_number || order.id"></span></span>
                                <span class="text-[10px] text-slate-400" x-text="order.order_date"></span>
                                <span class="block mt-0.5 font-bold text-slate-700">৳<span x-text="formatMoney(order.total_amount)"></span></span>
                            </td>
                            <td class="px-2.5 py-2.5 align-top max-w-[220px]">
                                <p class="font-bold text-slate-900 truncate" x-text="order.customer_name"></p>
                                <p class="font-mono text-slate-600 text-[11px]" x-text="order.customer_phone"></p>
                                <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="order.shipping_address" :title="order.shipping_address"></p>
                            </td>
                            <td class="px-2.5 py-2.5 align-top whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap" :class="getTrustBadgeClass(order.trust_badge)">
                                    <i class="fa-solid fa-shield-halved mr-1"></i>
                                    <span x-text="(order.courier_rate || 'New') + ' (' + (order.courier_delivered || 0) + '/' + (order.courier_total || 0) + ')'"></span>
                                </span>
                            </td>
                            <td class="px-2.5 py-2.5 align-top whitespace-nowrap">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <div class="w-14 bg-slate-100 rounded-full h-2 overflow-hidden">
                                            <div class="h-full rounded-full transition-all" :style="'width: ' + (order.rto_risk_score || 0) + '%;'" :class="getScoreColor(order.rto_risk_score)"></div>
                                        </div>
                                        <span class="font-black text-xs" :class="getScoreTextColor(order.rto_risk_score)" x-text="(order.rto_risk_score || 0) + '/100'"></span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 max-w-[140px] truncate" x-text="order.rto_hold_reason || 'স্বাভাবিক'"></p>
                                </div>
                            </td>
                            <td class="px-2.5 py-2.5 align-top whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap" :class="getHoldBadgeClass(order.rto_hold_status)">
                                    <span x-text="getHoldLabel(order.rto_hold_status, order.rto_advance_paid)"></span>
                                </span>
                                <template x-if="order.rto_advance_trxid">
                                    <p class="text-[10px] font-mono text-emerald-700 mt-0.5 font-bold">Trx: <span x-text="order.rto_advance_trxid"></span></p>
                                </template>
                            </td>
                            <td class="px-2.5 py-2.5 align-top text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a :href="order.wa_link" target="_blank" class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[11px] font-bold border border-emerald-200 transition whitespace-nowrap" title="হোয়াটসঅ্যাপে ১০০৳ অগ্রিম চার্জ দাবি করুন">
                                        <i class="fa-brands fa-whatsapp text-emerald-600"></i> অগ্রিম চান
                                    </a>
                                    <button @click="openAdvanceModal(order)" class="px-2 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-[11px] font-bold border border-blue-200 transition whitespace-nowrap cursor-pointer" title="অ্যাডভান্স পেমেন্ট এন্ট্রি / ভেরিফাই">
                                        <i class="fa-solid fa-credit-card"></i> <span x-text="order.rto_hold_status === 'advance_submitted' ? 'ভেরিফাই' : 'এন্ট্রি'"></span>
                                    </button>
                                    <template x-if="order.rto_hold_status === 'hold_advance' || order.rto_hold_status === 'hold_phone_confirm'">
                                        <button @click="clearHold(order)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition cursor-pointer" title="হোল্ড ক্লিয়ার করুন">
                                            <i class="fa-solid fa-unlock"></i>
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    <?php require_once __DIR__ . '/includes/components/rto_advance_modal.php'; ?>
</div>

<script src="../assets/js/rto_radar.js?v=<?= (string)time() ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
