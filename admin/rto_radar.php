<?php
declare(strict_types=1);

/**
 * Executive RTO Return Prevention Radar & High-Risk COD Advance Gateway
 * Real-time Return Risk Scoring, Dispatch Hold Locks & COD Advance Management.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/rto_prevention_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
RtoPreventionService::ensureSchema($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6 max-w-7xl mx-auto pb-12" x-data="rtoRadarApp()" x-init="init()">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shadow-sm border border-rose-100">
                    <i class="fa-solid fa-radar"></i>
                </span>
                <span>RTO রিটার্ন প্রিভেনশন রাডার ও স্মার্ট ফেক শিল্ড</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">কুরিয়ার হিস্ট্রি বিশ্লেষণ, উচ্চ ঝুঁকিপূর্ণ ফেক অর্ডার শনাক্তকরণ ও ১০০ টাকা অগ্রিম চার্জ গেটওয়ে</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button @click="triggerBulkScan()" :disabled="scanning" class="px-3.5 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-sm disabled:opacity-50">
                <i class="fa-solid fa-arrows-rotate" :class="{ 'fa-spin': scanning }"></i>
                <span x-text="scanning ? 'স্ক্যানিং চলছে...' : 'নতুন অর্ডার স্ক্যান'"></span>
            </button>
            <button @click="fetchData()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                <i class="fa-solid fa-rotate"></i>
            </button>
        </div>
    </div>

    <!-- 4 Tactile KPI Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-blue-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">মোট স্ক্যানকৃত অর্ডার</p>
            <h3 class="text-2xl font-black text-slate-900 mt-1" x-text="stats.scanned_count + ' টি'">--</h3>
            <p class="text-[11px] text-blue-600 mt-0.5 font-semibold">সর্বমোট <span x-text="stats.total_orders">0</span> টি অর্ডারের মধ্যে</p>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-rose-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">উচ্চ ঝুঁকি / হোল্ডে আটকানো</p>
            <h3 class="text-2xl font-black text-rose-600 mt-1" x-text="stats.hold_advance_count + ' টি'">--</h3>
            <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">অগ্রিম ছাড়া কুরিয়ারে বুকিং বন্ধ</p>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-emerald-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">সংগৃহীত কুরিয়ার অগ্রিম</p>
            <h3 class="text-2xl font-black text-emerald-600 mt-1" x-text="'৳' + formatMoney(stats.total_advance_collected)">--</h3>
            <p class="text-[11px] text-emerald-600 mt-0.5 font-semibold">নিশ্চিত পেমেন্ট সংগৃহীত</p>
        </div>
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 border-l-4 border-l-purple-500">
            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">সম্ভাব্য ক্ষতি রোধ (Prevented)</p>
            <h3 class="text-2xl font-black text-purple-600 mt-1" x-text="'৳' + formatMoney(stats.prevented_loss_est)">--</h3>
            <p class="text-[11px] text-purple-600 mt-0.5 font-semibold">রিটার্ন ও কুরিয়ার ফি সেভিংস</p>
        </div>
    </div>

    <!-- Filter Tabs & Search Bar -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-200 space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3">
            <!-- Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none text-xs">
                <button @click="setTab('all')" :class="tab === 'all' ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100 font-medium'" class="px-3.5 py-1.5 rounded-xl transition whitespace-nowrap">সবগুলো</button>
                <button @click="setTab('hold_advance')" :class="tab === 'hold_advance' ? 'bg-rose-600 text-white font-bold' : 'text-rose-600 hover:bg-rose-50 font-medium'" class="px-3.5 py-1.5 rounded-xl transition whitespace-nowrap">
                    🔴 অগ্রিম প্রয়োজন (<span x-text="stats.hold_advance_count">0</span>)
                </button>
                <button @click="setTab('advance_submitted')" :class="tab === 'advance_submitted' ? 'bg-amber-600 text-white font-bold' : 'text-amber-600 hover:bg-amber-50 font-medium'" class="px-3.5 py-1.5 rounded-xl transition whitespace-nowrap">
                    ⏳ TrxID সাবমিটেড (<span x-text="stats.advance_submitted_count">0</span>)
                </button>
                <button @click="setTab('moderate_risk')" :class="tab === 'moderate_risk' ? 'bg-amber-500 text-white font-bold' : 'text-amber-700 hover:bg-amber-50 font-medium'" class="px-3.5 py-1.5 rounded-xl transition whitespace-nowrap">
                    🟡 ফোন কনফার্মেশন
                </button>
                <button @click="setTab('cleared')" :class="tab === 'cleared' ? 'bg-emerald-600 text-white font-bold' : 'text-emerald-700 hover:bg-emerald-50 font-medium'" class="px-3.5 py-1.5 rounded-xl transition whitespace-nowrap">
                    🟢 ক্লিয়ারড / সেইফ
                </button>
            </div>

            <!-- Search -->
            <div class="relative min-w-[240px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" x-model="searchQuery" @input.debounce.300ms="fetchOrders()" placeholder="নাম, ফোন বা অর্ডার নং..." class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-orange-500 outline-none">
            </div>
        </div>

        <!-- Orders Table -->
        <div class="overflow-x-auto rounded-xl border border-slate-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">অর্ডার</th>
                        <th class="px-4 py-3">গ্রাহক ও ঠিকানা</th>
                        <th class="px-4 py-3">কুরিয়ার ট্রাস্ট রেট</th>
                        <th class="px-4 py-3">RTO রিস্ক স্কোর</th>
                        <th class="px-4 py-3">হোল্ড স্ট্যাটাস</th>
                        <th class="px-4 py-3 text-center">অ্যাকশন হাব</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="loading">
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin text-xl mr-2"></i> লোডিং হচ্ছে...</td></tr>
                    </template>
                    <template x-if="!loading && orders.length === 0">
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">কোনো অর্ডার পাওয়া যায়নি</td></tr>
                    </template>
                    <template x-for="order in orders" :key="order.id">
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 align-top font-medium">
                                <span class="font-bold text-slate-900 block font-mono">#<span x-text="order.order_number || order.id"></span></span>
                                <span class="text-[10px] text-slate-400" x-text="order.order_date"></span>
                                <span class="inline-block mt-1 font-bold text-slate-700">৳<span x-text="formatMoney(order.total_amount)"></span></span>
                            </td>
                            <td class="px-4 py-3 align-top max-w-[220px]">
                                <p class="font-bold text-slate-900" x-text="order.customer_name"></p>
                                <p class="font-mono text-slate-600 text-[11px]" x-text="order.customer_phone"></p>
                                <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="order.shipping_address" :title="order.shipping_address"></p>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="getTrustBadgeClass(order.trust_badge)">
                                    <i class="fa-solid fa-shield-halved mr-1"></i>
                                    <span x-text="(order.courier_rate || 'New') + ' (' + (order.courier_delivered || 0) + '/' + (order.courier_total || 0) + ')'"></span>
                                </span>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <div class="w-16 bg-slate-100 rounded-full h-2 overflow-hidden">
                                            <div class="h-full rounded-full transition-all" :style="'width: ' + (order.rto_risk_score || 0) + '%;'" :class="getScoreColor(order.rto_risk_score)"></div>
                                        </div>
                                        <span class="font-black text-xs" :class="getScoreTextColor(order.rto_risk_score)" x-text="(order.rto_risk_score || 0) + '/100'"></span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 line-clamp-1" x-text="order.rto_hold_reason || 'স্বাভাবিক'"></p>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="getHoldBadgeClass(order.rto_hold_status)">
                                    <span x-text="getHoldLabel(order.rto_hold_status, order.rto_advance_paid)"></span>
                                </span>
                                <template x-if="order.rto_advance_trxid">
                                    <p class="text-[10px] font-mono text-emerald-700 mt-0.5 font-bold">Trx: <span x-text="order.rto_advance_trxid"></span></p>
                                </template>
                            </td>
                            <td class="px-4 py-3 align-top text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a :href="order.wa_link" target="_blank" class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[11px] font-bold border border-emerald-200 transition" title="হোয়াটসঅ্যাপে ১০০৳ অগ্রিম চার্জ দাবি করুন">
                                        <i class="fa-brands fa-whatsapp text-emerald-600"></i> অগ্রিম চান
                                    </a>
                                    <button @click="openAdvanceModal(order)" class="px-2 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-[11px] font-bold border border-blue-200 transition" title="অ্যাডভান্স পেমেন্ট এন্ট্রি">
                                        <i class="fa-solid fa-credit-card"></i> এন্ট্রি
                                    </button>
                                    <template x-if="order.rto_hold_status === 'hold_advance' || order.rto_hold_status === 'hold_phone_confirm'">
                                        <button @click="clearHold(order)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition" title="হোল্ড ক্লিয়ার করুন">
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

<script src="../assets/js/rto_radar.js?v=<?= (string)time() ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

