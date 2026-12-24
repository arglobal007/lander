<?php
declare(strict_types=1);

/**
 * Sector 2: Ultra Clean & User-Friendly Courier Hub UI Component
 * FAANG Modular Architecture (Strictly 200-280 lines).
 */
$hubTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../../../includes/services/branch_service.php';
$hubBranches = BranchService::getAllBranches($pdo ?? null, (int)($hubTenantId ?? 1));
$hubStoreName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $hubGs = baby_katha_general_settings((int)($hubTenantId ?? 1));
    if (!empty($hubGs['site_name'])) $hubStoreName = (string)$hubGs['site_name'];
}
$hubSummary = !empty($initialSummary) && is_array($initialSummary) ? $initialSummary : [];
$hubReadyCount = number_format((int)($hubSummary['ready_count'] ?? 0)); $hubReadyCod = number_format((float)($hubSummary['ready_cod'] ?? 0));
$hubTransitCount = number_format((int)($hubSummary['transit_count'] ?? 0)); $hubTransitCod = number_format((float)($hubSummary['transit_cod'] ?? 0));
$hubDeliveredCount = number_format((int)($hubSummary['delivered_count'] ?? 0)); $hubDeliveredCod = number_format((float)($hubSummary['delivered_cod'] ?? 0));
$hubReturnedCount = number_format((int)($hubSummary['returned_count'] ?? 0)); $hubReturnedCod = number_format((float)($hubSummary['returned_cod'] ?? 0));
?>
<div class="space-y-5">
    <!-- 1. Header (Misty Rani Brand Dispatch Hub) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 border border-orange-400 p-5 sm:p-6 text-white shadow-md">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-white/20 text-white flex items-center justify-center font-black text-xl shadow-xs border border-white/30 shrink-0">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">কুরিয়ার ও ডিসপ্যাচ হাব</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-white/25 text-white border border-white/40 uppercase tracking-wider"><?= htmlspecialchars($hubStoreName) ?></span>
                    </div>
                    <p class="text-xs text-orange-50/90 mt-0.5 font-medium">সহজে কনফার্ম অর্ডার সিলেক্ট করে ১-ক্লিকে কুরিয়ারে পাঠান, ১২-পিস স্টিকার প্রিন্ট করুন ও ক্যাশ হিসাব রাখুন।</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnCourierReconcile" onclick="CourierHub.reconcileCourier()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-white/60 bg-slate-900/35 hover:bg-slate-900/50 text-white text-xs font-bold transition active:scale-95 shadow-xs backdrop-blur-xs" title="পাঠাও ও অন্যান্য কুরিয়ার থেকে অটো-রিকনসাইল করে পাঠানো পার্সেল সিঙ্ক করুন"><i class="fa-solid fa-arrows-rotate text-white"></i> কুরিয়ার অটো-সিঙ্ক</button>
                <button type="button" onclick="CourierHub.printLabels('a4')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-orange-50 text-orange-600 text-xs font-black shadow-sm transition active:scale-95" title="প্যাকারের জন্য A4 সাইজে ১২-পিস স্টিকার প্রিন্ট"><i class="fa-solid fa-print"></i> ১২-পিস স্টিকার প্রিন্ট</button>
                <button type="button" onclick="CourierHub.shareStickerLink()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-400 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition active:scale-95 shadow-2xs" title="প্যাকারকে হোয়াটসঅ্যাপে নো-লগইন প্রিন্ট লিংক পাঠান"><i class="fa-brands fa-whatsapp text-white text-sm"></i> প্যাকার লিংক</button>
                <a href="scanner_desk.php" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-white/60 bg-slate-900/35 hover:bg-slate-900/50 text-white text-xs font-bold transition shadow-xs backdrop-blur-xs" title="মোবাইল ক্যামেরা বা বারকোড স্ক্যানার"><i class="fa-solid fa-barcode text-white"></i> স্ক্যানার</a>
                <button type="button" onclick="CourierHub.reload()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-white/60 bg-slate-900/35 hover:bg-slate-900/50 text-white text-xs font-bold transition shadow-xs backdrop-blur-xs"><i class="fa-solid fa-rotate text-white"></i> রিফ্রেশ</button>
            </div>
        </div>
    </div>

    <!-- 2. Four Crystal Clear Metric Cards (সহজ ও স্বচ্ছ হিসাব-নিকাশ) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div onclick="CourierHub.switchTab('dispatch_queue')" class="cursor-pointer p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 hover:border-amber-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-amber-800 mb-0.5"><span>📦 প্যাকিং ও কুরিয়ার বাকি</span><i class="fa-solid fa-box-open text-amber-600 text-sm"></i></div>
            <div class="text-2xl font-black text-amber-950 mt-1" id="kpi-ready-count"><?= $hubReadyCount ?></div>
            <div class="text-[11px] font-semibold text-amber-700/80 mt-1 flex items-center justify-between"><span>মোট COD: ৳<span id="kpi-ready-cod"><?= $hubReadyCod ?></span></span><span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-200/60 font-bold">প্রস্তুত</span></div>
        </div>
        <div onclick="CourierHub.switchTab('in_transit')" class="cursor-pointer p-3.5 rounded-2xl bg-blue-50/70 border border-blue-200 hover:border-blue-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-blue-800 mb-0.5"><span>🚚 কুরিয়ারে পথে</span><i class="fa-solid fa-truck-fast text-blue-600 text-sm"></i></div>
            <div class="text-2xl font-black text-blue-950 mt-1" id="kpi-transit-count"><?= $hubTransitCount ?></div>
            <div class="text-[11px] font-semibold text-blue-700/80 mt-1 flex items-center justify-between"><span>চলমান COD: ৳<span id="kpi-transit-cod"><?= $hubTransitCod ?></span></span><span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-200/60 font-bold">চলমান</span></div>
        </div>
        <div onclick="CourierHub.switchTab('delivered')" class="cursor-pointer p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 hover:border-emerald-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-emerald-800 mb-0.5"><span>💰 টাকা আদায় সম্পন্ন</span><i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i></div>
            <div class="text-2xl font-black text-emerald-950 mt-1" id="kpi-delivered-count"><?= $hubDeliveredCount ?></div>
            <div class="text-[11px] font-semibold text-emerald-700/80 mt-1 flex items-center justify-between"><span>আদায়: ৳<span id="kpi-delivered-cod"><?= $hubDeliveredCod ?></span></span><span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-200/60 font-bold">সফল</span></div>
        </div>
        <div onclick="CourierHub.switchTab('returned')" class="cursor-pointer p-3.5 rounded-2xl bg-rose-50/70 border border-rose-200 hover:border-rose-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-rose-800 mb-0.5"><span>↩️ রিটার্ন পার্সেল</span><i class="fa-solid fa-rotate-left text-rose-600 text-sm"></i></div>
            <div class="text-2xl font-black text-rose-950 mt-1" id="kpi-returned-count"><?= $hubReturnedCount ?></div>
            <div class="text-[11px] font-semibold text-rose-700/80 mt-1 flex items-center justify-between"><span>রিটার্ন COD: ৳<span id="kpi-returned-cod"><?= $hubReturnedCod ?></span></span><span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-200/60 font-bold">ফেরত</span></div>
        </div>
    </div>

    <!-- 3. Navigation Bar (Ultra Clean 3-Tab System + Filter) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3 border-b border-slate-100 pb-3">
            <!-- 3 Simple Clean Tabs -->
            <?php $isPathaoOnly = true; ?>
            <script>window.COURIER_HUB_PATHAO_ONLY = <?= $isPathaoOnly ? 'true' : 'false' ?>;</script>
            <div class="relative min-w-0">
            <div class="flex flex-nowrap items-center gap-1 overflow-x-auto pb-1 pr-6 sm:pr-0 no-scrollbar" id="courier-hub-tabs">
                <button type="button" data-tab="dispatch_queue" onclick="CourierHub.switchTab('dispatch_queue')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-black transition bg-orange-600 text-white shadow-sm flex items-center gap-1">
                    <i class="fa-solid fa-box-open"></i>
                    <span>১. প্যাকিং ও ডিসপ্যাচ</span>
                </button>
                <button type="button" data-tab="in_transit" onclick="CourierHub.switchTab('in_transit')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1">
                    <i class="fa-solid fa-truck-moving"></i>
                    <span>২. কুরিয়ার ট্র্যাকিং</span>
                </button>
                <button type="button" data-tab="ledger" onclick="CourierHub.switchTab('ledger')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1">
                    <i class="fa-solid fa-calculator"></i>
                    <span>৩. ব্যালেন্স ও লেজার</span>
                </button>
                <button type="button" data-tab="manual_entry" onclick="CourierHub.switchTab('manual_entry')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle text-orange-500"></i>
                    <span>৪. ম্যানুয়াল এন্ট্রি</span>
                </button>
                <button type="button" data-tab="tracking" onclick="CourierHub.switchTab('tracking')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1">
                    <i class="fa-solid fa-magnifying-glass-location text-blue-600"></i>
                    <span>৫. লাইভ ট্র্যাক</span>
                </button>
                <button type="button" data-tab="api_tester" onclick="CourierHub.switchTab('api_tester')" class="hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1">
                    <i class="fa-solid fa-terminal text-indigo-600"></i>
                    <span>৬. API টেস্টার</span>
                </button>
            </div>
            <div class="pointer-events-none absolute right-0 top-0 bottom-1 w-8 bg-gradient-to-l from-white to-transparent sm:hidden"></div>
            </div>

            <div id="hub-filter-toolbar-wrap"><?php require __DIR__ . '/courier/courier_hub_filter_toolbar.php'; ?></div>
        </div>

        <div id="hub-queue-controls" class="space-y-4">
        <?php require __DIR__ . '/courier/courier_hub_date_toolbar.php'; ?>

        <!-- Intelligent Queue Telemetry Bar (Clean Light VIP) -->
        <div id="hub-telemetry-bar" class="flex flex-wrap items-center justify-between gap-3 bg-slate-100 text-slate-800 p-2.5 sm:p-3 rounded-xl border border-slate-200 shadow-2xs text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-600 font-black text-white text-[11px] shadow-2xs">
                    <i class="fa-solid fa-satellite-dish animate-pulse"></i> কিউ
                </span>
                <span onclick="CourierHub.setCohortFilter('all'); CourierHub.setGeoZoneFilter('all')" class="font-extrabold text-slate-800 cursor-pointer hover:text-orange-600 transition" title="সব প্রস্তুত অর্ডার দেখুন">
                    মোট প্রস্তুত: <strong id="hub-telemetry-ready" class="text-orange-600 font-black"><?= $hubReadyCount ?></strong>টি
                </span>
                <span class="text-slate-300">|</span>
                <span onclick="CourierHub.setCohortFilter('fresh_48h')" class="text-emerald-700 font-bold cursor-pointer hover:underline" title="ক্লিক করে তাজা ব্যাচ (৭২ ঘণ্টার অর্ডার) ফিল্টার করুন">
                    ⚡ তাজা ব্যাচ: <strong id="hub-telemetry-fresh" class="text-emerald-700 font-black"><?= $hubSummary['fresh_count'] ?? 0 ?></strong>টি
                </span>
                <span class="text-slate-300">|</span>
                <span onclick="CourierHub.setCohortFilter('backlog')" class="text-slate-600 font-bold cursor-pointer hover:underline" title="ক্লিক করে পুরোনো ব্যাকলগ ফিল্টার করুন">
                    ⏳ ব্যাকলগ: <strong id="hub-telemetry-backlog" class="text-slate-700 font-black"><?= $hubSummary['backlog_count'] ?? 0 ?></strong>টি
                </span>
                <span class="text-slate-300">|</span>
                <span onclick="CourierHub.setGeoZoneFilter('dhaka')" class="text-cyan-700 font-bold cursor-pointer hover:underline" title="ক্লিক করে ঢাকা সিটির অর্ডার ফিল্টার করুন">
                    📍 ঢাকা: <strong id="hub-telemetry-dhaka" class="text-cyan-800 font-black"><?= $hubSummary['dhaka_count'] ?? 0 ?></strong>
                </span>
                <span class="text-slate-300">|</span>
                <span onclick="CourierHub.setGeoZoneFilter('outside_dhaka')" class="text-cyan-700 font-bold cursor-pointer hover:underline" title="ক্লিক করে ঢাকার বাইরের অর্ডার ফিল্টার করুন">
                    বাইরে: <strong id="hub-telemetry-outside" class="text-cyan-800 font-black"><?= $hubSummary['outside_dhaka_count'] ?? 0 ?></strong>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <label for="hub-limit-select" class="sr-only">ব্যাচ সাইজ</label>
                <select id="hub-limit-select" aria-label="ব্যাচ সাইজ" onchange="CourierHub.setLimit(this.value)" class="rounded-lg bg-white border border-slate-300 text-slate-700 text-[11px] font-bold px-2 py-1 focus:outline-none shadow-sm">
                    <option value="150">১৫০টি (তাজা ব্যাচ)</option>
                    <option value="300">৩০০টি লোড</option>
                    <option value="500">৫০০টি লোড</option>
                    <option value="2000" selected>২০০০টি (সকল)</option>
                </select>
            </div>
        </div>

        <!-- Intelligent Multi-Dimension Breakdown Radar -->
        <div id="hub-breakdown-container"></div>

        <!-- 4. Table-Level Quick Control & Scope Deck (Clean Light VIP) -->
        <div class="bg-slate-50 rounded-2xl p-3 sm:p-3.5 border border-slate-200 text-slate-800 shadow-xs space-y-3">
            <!-- Row 1: Instant Scope Filters (কর্মী ও এলাকা জোন) -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 pb-2.5 border-b border-slate-200 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-orange-600 font-black flex items-center gap-1 shrink-0">
                        <i class="fa-solid fa-filter"></i> টেবিল ফিল্টার:
                    </span>
                    <!-- Employee Dropdown right at the table -->
                    <select id="hub-table-employee-filter" onchange="CourierHubQuickFilters.onEmployeeChange(this.value)" class="rounded-xl bg-white border border-slate-300 text-slate-800 text-xs font-bold px-3 py-1.5 focus:outline-none focus:border-orange-500 cursor-pointer shadow-2xs" aria-label="কর্মী ফিল্টার">
                        <option value="">👤 সকল কর্মী (All)</option>
                    </select>

                    <!-- Destination Zone Pills -->
                    <div class="inline-flex p-0.5 bg-slate-200/80 rounded-xl border border-slate-300/80 gap-1 text-xs">
                        <button type="button" data-zone="all" onclick="CourierHubQuickFilters.onZoneChange('all')" class="hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 bg-cyan-600 text-white shadow-2xs">🌐 সব এলাকা</button>
                        <button type="button" data-zone="dhaka" onclick="CourierHubQuickFilters.onZoneChange('dhaka')" class="hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 bg-white text-slate-700 hover:bg-slate-100 border border-slate-200">📍 ঢাকা সিটি</button>
                        <button type="button" data-zone="outside_dhaka" onclick="CourierHubQuickFilters.onZoneChange('outside_dhaka')" class="hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 bg-white text-slate-700 hover:bg-slate-100 border border-slate-200">🚚 ঢাকার বাইরে</button>
                        <button type="button" data-zone="jashore" onclick="CourierHubQuickFilters.onZoneChange('jashore')" class="hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 bg-white text-slate-700 hover:bg-slate-100 border border-slate-200">🏡 যশোর জেলা</button>
                    </div>
                </div>

                <!-- Quick Multi-Select Helpers -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-slate-500 text-[11px] font-bold">কুইক মার্ক:</span>
                    <button type="button" onclick="CourierHub.selectZoneVisible('dhaka')" class="px-2 py-1 rounded-lg bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 text-[11px] font-bold transition active:scale-95 flex items-center gap-1 shadow-2xs" title="বর্তমানে প্রদর্শিত তালিকার ঢাকা পার্সেলগুলো নির্বাচন করুন">
                        <i class="fa-solid fa-check text-cyan-600"></i> শুধু ঢাকা মার্ক
                    </button>
                    <button type="button" onclick="CourierHub.selectZoneVisible('outside_dhaka')" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition active:scale-95 flex items-center gap-1 shadow-2xs" title="বর্তমানে প্রদর্শিত তালিকার ঢাকার বাইরের পার্সেলগুলো নির্বাচন করুন">
                        <i class="fa-solid fa-check text-amber-600"></i> শুধু বাইরে মার্ক
                    </button>
                </div>
            </div>

            <!-- Row 2: Selection Counter, Multi-Employee Breakdown, Store Selector & Actions -->
            <div id="hub-actions-bar" class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5 select-none flex-wrap">
                    <div class="flex items-center gap-2 bg-white px-2.5 py-1.5 rounded-xl border border-slate-200 shadow-2xs">
                        <input type="checkbox" id="hub-select-all" name="hub_select_all" aria-label="সব অর্ডার নির্বাচন করুন" onchange="CourierHub.toggleAll(this.checked)" class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500 cursor-pointer">
                        <label for="hub-select-all" class="text-xs font-extrabold text-slate-800 cursor-pointer inline-flex items-center gap-1">সব সিলেক্ট (<span id="hub-selected-count" class="text-orange-600 font-black">0</span> টি • ৳<span id="hub-selected-cod" class="text-emerald-700 font-black">0</span>)</label>
                    </div>

                    <!-- Dynamic Multi-Employee / Zone Selection Breakdown Badge -->
                    <span id="hub-selection-breakdown" class="hidden text-[10px] font-black bg-indigo-50 text-indigo-900 px-2.5 py-1 rounded-lg border border-indigo-200 shadow-2xs"></span>

                    <!-- Clear Selection Button -->
                    <button type="button" id="hub-clear-selection-btn" onclick="CourierHub.clearSelection()" class="hidden px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-black transition active:scale-95 flex items-center gap-1 shadow-2xs" title="সকল সিলেকশন মুছে ফেলুন">
                        <i class="fa-solid fa-xmark"></i> সিলেকশন মুছুন
                    </button>

                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer hover:bg-slate-100 transition shadow-2xs" title="পূর্বে প্রিন্ট করা স্টিকার বাদ দিয়ে শুধু নতুন অপ্রিন্ট করা পার্সেল দেখুন">
                        <input type="checkbox" id="hub-unprinted-toggle" onchange="CourierHub.toggleUnprintedFilter(this.checked)" class="w-3.5 h-3.5 rounded text-orange-600 focus:ring-orange-500"> <span>🖨️ শুধু অপ্রিন্ট করা</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <?php if (empty($isPathaoOnly)): ?>
                    <button type="button" onclick="CourierHub.pushSmartAutoRoute()" class="hub-booking-action inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="ঢাকা পার্সেল Pathao এবং ঢাকার বাইরেরগুলো Steadfast-এ অটো বুকিং দিন">
                        <i class="fa-solid fa-bolt-lightning text-amber-300"></i> অটো-রাউট বুকিং
                    </button>
                    <button type="button" onclick="CourierHub.pushSelected('steadfast')" class="hub-booking-action inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="সিলেক্ট করা পার্সেল Steadfast কুরিয়ারে বুকিং দিন">
                        <i class="fa-solid fa-truck-fast"></i> Steadfast
                    </button>
                    <?php endif; ?>

                    <!-- Pathao Pickup Store Selector -->
                    <div class="hub-booking-action inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white border border-rose-300 text-xs font-bold text-rose-800 shadow-2xs" title="পাঠাও পিকআপ স্টোর / ওয়্যারহাউজ">
                        <i class="fa-solid fa-warehouse text-rose-600 text-[11px]"></i>
                        <select id="hub-global-pathao-store" onchange="if(document.getElementById('hub-pathao-store')) document.getElementById('hub-pathao-store').value = this.value;" class="bg-transparent text-xs font-black text-rose-700 border-0 p-0 focus:ring-0 cursor-pointer" aria-label="পাঠাও পিকআপ স্টোর">
                            <?php
                            $hubPathaoStores = array_values(array_filter($hubBranches ?? [], static fn($b) => !empty($b['pathao_store_id'])));
                            if (!empty($hubPathaoStores)):
                                foreach ($hubPathaoStores as $idx => $b):
                                    $sid = (int)$b['pathao_store_id'];
                                    $sname = htmlspecialchars((string)($b['branch_name'] ?? ('Store #' . $sid)));
                            ?>
                                <option value="<?= $sid ?>"<?= $idx === 0 ? ' selected' : '' ?> class="bg-white text-slate-800">🏬 <?= $sname ?></option>
                            <?php endforeach; else: ?>
                                <option value="258728" selected class="bg-white text-slate-800">🏬 Default Store</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <button type="button" onclick="CourierHub.openPathaoModal()" class="hub-booking-action inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="সিলেক্ট করা পার্সেল Pathao কুরিয়ারে বুকিং দিন">
                        <i class="fa-solid fa-motorcycle"></i> Pathao
                    </button>
                    <button type="button" id="hub-sync-status-btn" onclick="CourierHub.syncSelectedStatus()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition active:scale-95" title="সিলেক্ট করা পার্সেলের লাইভ কুরিয়ার স্ট্যাটাস সিঙ্ক করুন">
                        <i class="fa-solid fa-arrows-rotate"></i> লাইভ সিঙ্ক
                    </button>
                    <button type="button" onclick="CourierHub.exportPackingCsv()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm transition active:scale-95" title="প্যাকারের জন্য এক্সেল/সিএসভি ফাইল ডাউনলোড করুন">
                        <i class="fa-solid fa-file-excel"></i> CSV
                    </button>
                    <div class="relative inline-block" id="hub-print-dropdown">
                        <button type="button" onclick="document.getElementById('hub-print-menu')?.classList.toggle('hidden')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition active:scale-95">
                            <i class="fa-solid fa-print"></i> A4 স্টিকার <i class="fa-solid fa-chevron-down text-[10px] ml-0.5"></i>
                        </button>
                        <div id="hub-print-menu" class="hidden absolute right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-xl shadow-2xl py-1 z-30 text-slate-800">
                            <a href="javascript:void(0)" onclick="CourierHub.printLabels('12'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold hover:bg-slate-100 flex items-center justify-between"><span>১২-পিস স্টিকার (৩×৪)</span><span class="text-[10px] text-slate-400">স্ট্যান্ডার্ড</span></a>
                            <a href="javascript:void(0)" onclick="CourierHub.printLabels('15'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold hover:bg-slate-100 flex items-center justify-between"><span>১৫-পিস স্টিকার (৩×৫)</span><span class="text-[10px] text-orange-600 font-bold">কাগজ সাশ্রয়ী</span></a>
                            <a href="javascript:void(0)" onclick="CourierHub.printLabels('16'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold hover:bg-slate-100 flex items-center justify-between"><span>১৬-পিস স্টিকার (৪×৪)</span><span class="text-[10px] text-slate-400">৪ কলাম</span></a>
                            <a href="javascript:void(0)" onclick="CourierHub.printLabels('24'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold hover:bg-slate-100 flex items-center justify-between"><span>২৪-পিস স্টিকার (৩×৮)</span><span class="text-[10px] text-emerald-600 font-bold">সুপার সাশ্রয়ী</span></a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="javascript:void(0)" onclick="CourierHub.printPackingDocument(); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-black text-emerald-700 hover:bg-emerald-50 flex items-center gap-1.5"><i class="fa-solid fa-table-list"></i> প্যাকিং চেকলিস্ট</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- Progress Banner -->
        <div id="hub-progress-banner" class="hidden rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-3 text-xs font-bold text-indigo-800 flex items-center justify-between">
            <span id="hub-progress-text"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> প্রসেস হচ্ছে...</span>
            <span id="hub-progress-count">0/0</span>
        </div>

        <!-- 5. Main Clean Parcels Table + Mobile/Tablet Cards -->
        <div id="hub-parcels-panel" class="pb-24 lg:pb-4 space-y-3">
            <div id="hub-parcels-mobile" class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-3"></div>
            <div id="hub-parcels-table-wrap" class="hidden lg:block overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-700 uppercase font-black border-b border-slate-200">
                        <tr>
                            <th class="p-3 w-10 text-center">#</th>
                            <th class="p-3">অর্ডার ও তারিখ</th><th class="p-3">গ্রাহক ও ঠিকানা</th><th class="p-3">পণ্য ও সংখ্যা</th>
                            <th class="p-3 whitespace-nowrap">COD টাকা</th><th class="p-3">কুরিয়ার ও ট্র্যাকিং</th><th class="p-3 min-w-[125px] whitespace-nowrap">স্ট্যাটাস ও স্টিকার</th>
                            <th class="p-3 text-right whitespace-nowrap sticky right-0 bg-slate-100 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.12)]">১-ক্লিক বুকিং</th>
                        </tr>
                    </thead>
                    <tbody id="hub-parcels-tbody" class="divide-y divide-slate-100 bg-white">
                        <?php require __DIR__ . '/courier/courier_hub_table_rows.php'; ?>
                    </tbody>
                </table>
            </div>
            <div id="hub-pagination-bar" class="hidden flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700"></div>
        </div>

        <!-- Sub-Panels (Ledger, Pathao Modal) -->
        <?php require __DIR__ . '/courier_hub_panels.php'; ?>
    </div>
</div>
