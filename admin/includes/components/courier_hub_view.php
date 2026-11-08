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
$hubReadyCount = number_format((int)($hubSummary['ready_count'] ?? 0));
$hubReadyCod = number_format((float)($hubSummary['ready_cod'] ?? 0));
$hubTransitCount = number_format((int)($hubSummary['transit_count'] ?? 0));
$hubTransitCod = number_format((float)($hubSummary['transit_cod'] ?? 0));
$hubDeliveredCount = number_format((int)($hubSummary['delivered_count'] ?? 0));
$hubDeliveredCod = number_format((float)($hubSummary['delivered_cod'] ?? 0));
$hubReturnedCount = number_format((int)($hubSummary['returned_count'] ?? 0));
$hubReturnedCod = number_format((float)($hubSummary['returned_cod'] ?? 0));
?>
<div class="space-y-5">
    <!-- 1. Header (Luxury Fashion & Dispatch Hub) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-orange-950 to-slate-900 border border-orange-500/30 p-5 sm:p-6 text-white shadow-xl">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-lg shadow-orange-500/30 shrink-0">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">কুরিয়ার ও ডিসপ্যাচ হাব</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-500/20 text-orange-300 border border-orange-500/40 uppercase tracking-wider"><?= htmlspecialchars($hubStoreName) ?></span>
                    </div>
                    <p class="text-xs text-orange-200/80 mt-0.5 font-medium">সহজে কনফার্ম অর্ডার সিলেক্ট করে ১-ক্লিকে কুরিয়ারে পাঠান, ১২-পিস স্টিকার প্রিন্ট করুন ও ক্যাশ হিসাব রাখুন।</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="CourierHub.printLabels('a4')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-bold shadow-sm transition active:scale-95" title="প্যাকারের জন্য A4 সাইজে ১২-পিস স্টিকার প্রিন্ট">
                    <i class="fa-solid fa-print"></i> ১২-পিস স্টিকার প্রিন্ট
                </button>
                <button type="button" onclick="CourierHub.shareStickerLink()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-500/40 bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-200 text-xs font-bold transition active:scale-95" title="প্যাকারকে হোয়াটসঅ্যাপে নো-লগইন প্রিন্ট লিংক পাঠান">
                    <i class="fa-brands fa-whatsapp text-emerald-400 text-sm"></i> প্যাকার লিংক
                </button>
                <a href="scanner_desk.php" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-700 bg-slate-800/80 hover:bg-slate-700 text-slate-200 text-xs font-bold transition" title="মোবাইল ক্যামেরা বা বারকোড স্ক্যানার">
                    <i class="fa-solid fa-barcode text-slate-400"></i> স্ক্যানার
                </a>
                <button type="button" onclick="CourierHub.reload()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-700 bg-slate-800/80 hover:bg-slate-700 text-slate-200 text-xs font-bold transition">
                    <i class="fa-solid fa-rotate text-slate-400"></i> রিফ্রেশ
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Four Crystal Clear Metric Cards (সহজ ও স্বচ্ছ হিসাব-নিকাশ) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <!-- Ready Card -->
        <div onclick="CourierHub.switchTab('dispatch_queue')" class="cursor-pointer p-4 rounded-2xl bg-amber-50/70 border border-amber-200 hover:border-amber-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-amber-800 mb-1">
                <span>📦 প্যাকিং ও কুরিয়ার বাকি</span>
                <i class="fa-solid fa-box-open text-amber-600 text-sm"></i>
            </div>
            <div class="text-2xl font-black text-amber-950 mt-1" id="kpi-ready-count"><?= $hubReadyCount ?></div>
            <div class="text-[11px] font-semibold text-amber-700/80 mt-1 flex items-center justify-between">
                <span>মোট COD: ৳<span id="kpi-ready-cod"><?= $hubReadyCod ?></span></span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-200/60 font-bold">প্রস্তুত</span>
            </div>
        </div>

        <!-- In-Transit Card -->
        <div onclick="CourierHub.switchTab('in_transit')" class="cursor-pointer p-4 rounded-2xl bg-blue-50/70 border border-blue-200 hover:border-blue-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-blue-800 mb-1">
                <span>🚚 কুরিয়ারে পথে</span>
                <i class="fa-solid fa-truck-fast text-blue-600 text-sm"></i>
            </div>
            <div class="text-2xl font-black text-blue-950 mt-1" id="kpi-transit-count"><?= $hubTransitCount ?></div>
            <div class="text-[11px] font-semibold text-blue-700/80 mt-1 flex items-center justify-between">
                <span>চলমান COD: ৳<span id="kpi-transit-cod"><?= $hubTransitCod ?></span></span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-200/60 font-bold">চলমান</span>
            </div>
        </div>

        <!-- Delivered Card -->
        <div onclick="CourierHub.switchTab('delivered')" class="cursor-pointer p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 hover:border-emerald-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-emerald-800 mb-1">
                <span>💰 টাকা আদায় সম্পন্ন</span>
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            </div>
            <div class="text-2xl font-black text-emerald-950 mt-1" id="kpi-delivered-count"><?= $hubDeliveredCount ?></div>
            <div class="text-[11px] font-semibold text-emerald-700/80 mt-1 flex items-center justify-between">
                <span>আদায়: ৳<span id="kpi-delivered-cod"><?= $hubDeliveredCod ?></span></span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-200/60 font-bold">সফল</span>
            </div>
        </div>

        <!-- Returned Card -->
        <div onclick="CourierHub.switchTab('returned')" class="cursor-pointer p-4 rounded-2xl bg-rose-50/70 border border-rose-200 hover:border-rose-400 hover:shadow-md transition">
            <div class="flex items-center justify-between text-xs font-bold text-rose-800 mb-1">
                <span>↩️ রিটার্ন পার্সেল</span>
                <i class="fa-solid fa-rotate-left text-rose-600 text-sm"></i>
            </div>
            <div class="text-2xl font-black text-rose-950 mt-1" id="kpi-returned-count"><?= $hubReturnedCount ?></div>
            <div class="text-[11px] font-semibold text-rose-700/80 mt-1 flex items-center justify-between">
                <span>রিটার্ন COD: ৳<span id="kpi-returned-cod"><?= $hubReturnedCod ?></span></span>
                <span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-200/60 font-bold">ফেরত</span>
            </div>
        </div>
    </div>

    <!-- 3. Navigation Bar (Ultra Clean 3-Tab System + Filter) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
            <!-- 3 Simple Clean Tabs -->
            <div class="flex items-center gap-2" id="courier-hub-tabs">
                <button type="button" data-tab="dispatch_queue" onclick="CourierHub.switchTab('dispatch_queue')" class="hub-tab-btn px-4 py-2 rounded-xl text-xs font-black transition bg-orange-600 text-white shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-box-open"></i>
                    <span>১. প্যাকিং ও ডিসপ্যাচ</span>
                </button>
                <button type="button" data-tab="in_transit" onclick="CourierHub.switchTab('in_transit')" class="hub-tab-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-moving"></i>
                    <span>২. কুরিয়ার ট্র্যাকিং</span>
                </button>
                <button type="button" data-tab="ledger" onclick="CourierHub.switchTab('ledger')" class="hub-tab-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-calculator"></i>
                    <span>৩. ব্যালেন্স ও লেজার</span>
                </button>
            </div>

            <!-- Branch & Search Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <?php if (!empty($hubBranches)): ?>
                <label for="hub-branch-filter" class="sr-only">ব্রাঞ্চ ফিল্টার</label>
                <select id="hub-branch-filter" name="branch_filter" aria-label="ব্রাঞ্চ ফিল্টার" onchange="CourierHub.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-orange-500">
                    <option value="">সকল ব্রাঞ্চ (All)</option>
                    <?php foreach ($hubBranches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['branch_name'] ?? ('Branch #' . $b['id'])) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <label for="hub-provider-filter" class="sr-only">কুরিয়ার ফিল্টার</label>
                <select id="hub-provider-filter" name="provider_filter" aria-label="কুরিয়ার ফিল্টার" onchange="CourierHub.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-orange-500">
                    <option value="all">সব কুরিয়ার</option>
                    <option value="steadfast">Steadfast</option>
                    <option value="pathao">Pathao</option>
                    <option value="unassigned">এখনো বুকিং হয়নি</option>
                </select>
                <div class="relative">
                    <label for="hub-search-input" class="sr-only">অর্ডার খুঁজুন</label>
                    <input type="text" id="hub-search-input" name="hub_search" autocomplete="off" aria-label="নাম, ফোন বা অর্ডার # খুঁজুন" oninput="CourierHub.debouncedReload()" placeholder="নাম, ফোন বা অর্ডার # খুঁজুন..." class="w-48 sm:w-56 pl-8 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-orange-500">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
                </div>
            </div>
        </div>

        <!-- Status & Date Quick Filter Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
            <div class="flex flex-wrap items-center gap-1.5" id="hub-status-pills">
                <button type="button" onclick="CourierHub.setStatusFilter('confirmed')" data-status="confirmed" class="hub-status-pill px-3 py-1.5 rounded-xl text-xs font-black transition bg-emerald-600 text-white shadow-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i> সব কনফার্ম/প্রস্তুত অর্ডার
                </button>
                <button type="button" onclick="CourierHub.setDateFilter('today')" data-date="today" class="hub-date-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-calendar-day text-orange-500"></i> আজকের কনফার্ম অর্ডার <span id="hub-pill-today-count" class="px-1.5 py-0.5 rounded-full bg-orange-100 text-orange-800 font-black text-[10px]"><?= $hubSummary['today_count'] ?? 0 ?></span>
                </button>
                <button type="button" onclick="CourierHub.setStatusFilter('new')" data-status="new" class="hub-status-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-clock text-amber-500"></i> নিউ অর্ডার (কনফার্ম বাকি) <span id="hub-pill-new-count" class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-black text-[10px]"><?= $hubSummary['new_count'] ?? 0 ?></span>
                </button>
                <button type="button" onclick="CourierHub.setStatusFilter('all')" data-status="all" class="hub-status-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-list-check text-slate-500"></i> সকল অর্ডার
                </button>
            </div>
        </div>

        <!-- Intelligent Queue Telemetry & Auto-Routing Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-3 rounded-xl border border-indigo-900/60 shadow-xs text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-600 font-black text-white text-[11px]">
                    <i class="fa-solid fa-satellite-dish animate-pulse"></i> কিউ
                </span>
                <span onclick="CourierHub.setCohortFilter('all'); CourierHub.setGeoZoneFilter('all')" class="font-extrabold text-slate-200 cursor-pointer hover:text-amber-400 transition" title="সব প্রস্তুত অর্ডার দেখুন">
                    মোট প্রস্তুত: <strong id="hub-telemetry-ready" class="text-amber-400 font-black"><?= $hubReadyCount ?></strong>টি
                </span>
                <span class="text-slate-600">|</span>
                <span onclick="CourierHub.setCohortFilter('fresh_48h')" class="text-emerald-300 font-bold cursor-pointer hover:underline" title="ক্লিক করে তাজা ব্যাচ (৭২ ঘণ্টার অর্ডার) ফিল্টার করুন">
                    ⚡ তাজা ব্যাচ: <strong id="hub-telemetry-fresh" class="text-emerald-400 font-black"><?= $hubSummary['fresh_count'] ?? 0 ?></strong>টি
                </span>
                <span class="text-slate-600">|</span>
                <span onclick="CourierHub.setCohortFilter('backlog')" class="text-slate-400 font-bold cursor-pointer hover:underline" title="ক্লিক করে পুরোনো ব্যাকলগ ফিল্টার করুন">
                    ⏳ ব্যাকলগ: <strong id="hub-telemetry-backlog" class="text-slate-300 font-black"><?= $hubSummary['backlog_count'] ?? 0 ?></strong>টি
                </span>
                <span class="text-slate-600">|</span>
                <span onclick="CourierHub.setGeoZoneFilter('dhaka')" class="text-cyan-300 font-bold cursor-pointer hover:underline" title="ক্লিক করে ঢাকা সিটির অর্ডার ফিল্টার করুন">
                    📍 ঢাকা: <strong id="hub-telemetry-dhaka" class="text-cyan-400 font-black"><?= $hubSummary['dhaka_count'] ?? 0 ?></strong>
                </span>
                <span class="text-slate-600">|</span>
                <span onclick="CourierHub.setGeoZoneFilter('outside_dhaka')" class="text-cyan-300 font-bold cursor-pointer hover:underline" title="ক্লিক করে ঢাকার বাইরের অর্ডার ফিল্টার করুন">
                    বাইরে: <strong id="hub-telemetry-outside" class="text-cyan-400 font-black"><?= $hubSummary['outside_dhaka_count'] ?? 0 ?></strong>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <label for="hub-limit-select" class="sr-only">ব্যাচ সাইজ</label>
                <select id="hub-limit-select" aria-label="ব্যাচ সাইজ" onchange="CourierHub.setLimit(this.value)" class="rounded-lg bg-slate-800 border border-slate-700 text-slate-200 text-[11px] font-bold px-2 py-1 focus:outline-none">
                    <option value="150" selected>১৫০টি (তাজা ব্যাচ)</option>
                    <option value="300">৩০০টি লোড</option>
                    <option value="500">৫০০টি লোড</option>
                    <option value="1000">১০০০টি (সকল)</option>
                </select>
            </div>
        </div>

        <!-- Intelligent Multi-Dimension Breakdown Radar -->
        <div id="hub-breakdown-container"></div>

        <!-- 4. Action Bar (1-Click Push & Print) -->
        <div id="hub-actions-bar" class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
            <div class="flex items-center gap-3">
                <label for="hub-select-all" class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-800 cursor-pointer select-none">
                    <input type="checkbox" id="hub-select-all" name="hub_select_all" aria-label="সব অর্ডার নির্বাচন করুন" onchange="CourierHub.toggleAll(this.checked)" class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                    <span>সব সিলেক্ট (<span id="hub-selected-count" class="text-orange-600 font-black">0</span> টি • মোট COD: ৳<span id="hub-selected-cod" class="text-emerald-700 font-black">0</span>)</span>
                </label>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <!-- Clean Action Buttons -->
                <button type="button" onclick="CourierHub.pushSmartAutoRoute()" class="hub-booking-action inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="ঢাকা পার্সেল Pathao এবং ঢাকার বাইরেরগুলো Steadfast-এ অটো বুকিং দিন">
                    <i class="fa-solid fa-bolt-lightning text-amber-300"></i> অটো-রাউট বুকিং
                </button>
                <button type="button" onclick="CourierHub.pushSelected('steadfast')" class="hub-booking-action inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="সিলেক্ট করা পার্সেল Steadfast কুরিয়ারে বুকিং দিন">
                    <i class="fa-solid fa-truck-fast"></i> Steadfast বুকিং
                </button>
                <button type="button" onclick="CourierHub.openPathaoModal()" class="hub-booking-action inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black shadow-sm transition active:scale-95" title="সিলেক্ট করা পার্সেল Pathao কুরিয়ারে বুকিং দিন">
                    <i class="fa-solid fa-motorcycle"></i> Pathao বুকিং
                </button>
                <button type="button" onclick="CourierHub.exportPackingCsv()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm transition active:scale-95" title="প্যাকারের জন্য এক্সেল/সিএসভি ফাইল ডাউনলোড করুন (প্রিন্ট ছাড়া)">
                    <i class="fa-solid fa-file-excel"></i> প্যাকার ফাইল (CSV)
                </button>
                <div class="relative inline-block" id="hub-print-dropdown">
                    <button type="button" onclick="document.getElementById('hub-print-menu')?.classList.toggle('hidden')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition active:scale-95">
                        <i class="fa-solid fa-print"></i> A4 স্টিকার / শিট <i class="fa-solid fa-chevron-down text-[10px] ml-0.5"></i>
                    </button>
                    <div id="hub-print-menu" class="hidden absolute right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-xl shadow-2xl py-1 z-30">
                        <a href="javascript:void(0)" onclick="CourierHub.printLabels('12'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 flex items-center justify-between">
                            <span>১২-পিস স্টিকার (৩×৪)</span>
                            <span class="text-[10px] text-slate-400 font-normal">স্ট্যান্ডার্ড</span>
                        </a>
                        <a href="javascript:void(0)" onclick="CourierHub.printLabels('15'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 flex items-center justify-between">
                            <span>১৫-পিস স্টিকার (৩×৫)</span>
                            <span class="text-[10px] text-orange-600 font-bold">কাগজ সাশ্রয়ী</span>
                        </a>
                        <a href="javascript:void(0)" onclick="CourierHub.printLabels('16'); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 flex items-center justify-between">
                            <span>১৬-পিস স্টিকার (৪×৪)</span>
                            <span class="text-[10px] text-slate-400 font-normal">৪ কলাম</span>
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <a href="javascript:void(0)" onclick="CourierHub.printPackingDocument(); document.getElementById('hub-print-menu').classList.add('hidden')" class="px-3.5 py-2 text-xs font-black text-emerald-700 hover:bg-emerald-50 flex items-center gap-1.5">
                            <i class="fa-solid fa-table-list"></i> প্যাকিং ডকুমেন্ট (চেকলিস্ট)
                        </a>
                    </div>
                </div>
                <button type="button" onclick="CourierHub.syncSelectedStatus()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                    <i class="fa-solid fa-arrows-rotate text-slate-500"></i> লাইভ সিঙ্ক
                </button>
            </div>
        </div>

        <!-- Progress Banner -->
        <div id="hub-progress-banner" class="hidden rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-3 text-xs font-bold text-indigo-800 flex items-center justify-between">
            <span id="hub-progress-text"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> প্রসেস হচ্ছে...</span>
            <span id="hub-progress-count">0/0</span>
        </div>

        <!-- 5. Main Clean Parcels Table -->
        <div id="hub-parcels-panel" class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 uppercase font-black border-b border-slate-200">
                    <tr>
                        <th class="p-3 w-10 text-center">#</th>
                        <th class="p-3">অর্ডার ও তারিখ</th><th class="p-3">গ্রাহক ও ঠিকানা</th><th class="p-3">পণ্য ও সংখ্যা</th>
                        <th class="p-3">COD টাকা</th><th class="p-3">কুরিয়ার ও ট্র্যাকিং</th><th class="p-3">স্ট্যাটাস ও স্টিকার</th>
                        <th class="p-3 text-right">১-ক্লিক বুকিং</th>
                    </tr>
                </thead>
                <tbody id="hub-parcels-tbody" class="divide-y divide-slate-100 bg-white">
                    <?php require __DIR__ . '/courier/courier_hub_table_rows.php'; ?>
                </tbody>
            </table>
        </div>

        <!-- Sub-Panels (Ledger, Pathao Modal) -->
        <?php require __DIR__ . '/courier_hub_panels.php'; ?>
    </div>
</div>
