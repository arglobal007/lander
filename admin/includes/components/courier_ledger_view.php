<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Ledger View Component
 * Metric KPI Cards, Financial Filters & Dispatched COD Table UI.
 * Strictly < 240 lines. Complies with 200-300 lines limit.
 */
?>

<!-- 4 Financial KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Card 1: Steadfast Live Balance -->
    <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Steadfast ব্যালেন্স</div>
            <div class="text-2xl font-black text-gray-900 mt-1" id="kpiSfBalance">৳0.00</div>
            <div class="text-[11px] text-emerald-600 font-medium mt-1 flex items-center gap-1">
                <i class="fa-solid fa-circle-check"></i> সরাসরি ওয়ালেট লাইভ ব্যালেন্স
            </div>
        </div>
        <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl shadow-inner">
            <i class="fa-solid fa-wallet"></i>
        </div>
    </div>

    <!-- Card 2: Pathao Stores -->
    <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">পাঠাও স্টোর ও হাব</div>
            <div class="text-2xl font-black text-gray-900 mt-1" id="kpiPathaoStores">0 টি</div>
            <div class="text-[11px] text-red-600 font-medium mt-1 flex items-center gap-1">
                <i class="fa-solid fa-motorcycle"></i> Pathao Aladdin Connected
            </div>
        </div>
        <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-xl shadow-inner">
            <i class="fa-solid fa-store"></i>
        </div>
    </div>

    <!-- Card 3: Total COD Invoiced -->
    <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">মোট বুকিংকৃত COD</div>
            <div class="text-2xl font-black text-blue-600 mt-1" id="kpiTotalCod">৳0.00</div>
            <div class="text-[11px] text-gray-500 font-medium mt-1">
                সকল ডিসপ্যাচ করা পার্সেল
            </div>
        </div>
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-inner">
            <i class="fa-solid fa-money-bill-transfer"></i>
        </div>
    </div>

    <!-- Card 4: In-Transit COD -->
    <div class="bg-white rounded-xl p-5 border border-gray-200 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">হাতে পাওয়ার বাকি (In Transit)</div>
            <div class="text-2xl font-black text-amber-600 mt-1" id="kpiInTransitCod">৳0.00</div>
            <div class="text-[11px] text-amber-700 font-medium mt-1">
                গ্রাহক ডেলিভারি ও রিলিজ সাপেক্ষ
            </div>
        </div>
        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shadow-inner">
            <i class="fa-solid fa-truck-ramp-box"></i>
        </div>
    </div>
</div>

<!-- Ledger Table Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <!-- Filter Toolbar -->
    <div class="p-4 border-b border-gray-100 bg-gray-50/50 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-orange-600"></i> ডিসপ্যাচড পার্সেল ফাইন্যান্সিয়াল হিস্ট্রি
            </h3>
            <span class="text-xs bg-gray-200 text-gray-700 font-bold px-2 py-0.5 rounded-full" id="ledgerCountBadge">0</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Search -->
            <div class="relative">
                <label for="ledgerSearchInput" class="sr-only">সার্চ</label>
                <input type="text" id="ledgerSearchInput" name="ledger_search" autocomplete="off" aria-label="সার্চ" oninput="filterLedgerTable()" placeholder="সার্চ (নাম, ফোন, অর্ডার #, CID)..." class="text-xs border border-gray-300 rounded-lg pl-8 pr-3 py-1.5 focus:ring-2 focus:ring-orange-500 focus:outline-none w-56">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-gray-400 text-xs"></i>
            </div>

            <!-- Provider Filter -->
            <label for="ledgerProviderFilter" class="sr-only">কুরিয়ার ফিল্টার</label>
            <select id="ledgerProviderFilter" name="ledger_provider" aria-label="কুরিয়ার ফিল্টার" onchange="filterLedgerTable()" class="text-xs border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white">
                <option value="all">সকল কুরিয়ার</option>
                <option value="steadfast">Steadfast</option>
                <option value="pathao">Pathao</option>
            </select>

            <!-- Status Filter -->
            <label for="ledgerStatusFilter" class="sr-only">স্ট্যাটাস ফিল্টার</label>
            <select id="ledgerStatusFilter" name="ledger_status" aria-label="স্ট্যাটাস ফিল্টার" onchange="filterLedgerTable()" class="text-xs border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white">
                <option value="all">সকল স্ট্যাটাস</option>
                <option value="delivered">ডেলিভার্ড / রিলিজড</option>
                <option value="in_transit">হাবে ট্রানজিটে</option>
            </select>
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-gray-50 text-gray-600 uppercase font-semibold border-b border-gray-200">
                <tr>
                    <th class="p-3">অর্ডার # / তারিখ</th>
                    <th class="p-3">গ্রাহক</th>
                    <th class="p-3">কুরিয়ার ও CID</th>
                    <th class="p-3 text-right">বুকিং COD</th>
                    <th class="p-3 text-right">আনুমানিক চার্জ</th>
                    <th class="p-3 text-right">নিট পাওনা (Net)</th>
                    <th class="p-3 text-center">ডেলিভারি স্ট্যাটাস</th>
                    <th class="p-3 text-center">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody id="ledgerTableBody" class="divide-y divide-gray-100">
                <tr>
                    <td colspan="8" class="p-8 text-center text-gray-400">
                        <i class="fa-solid fa-spinner fa-spin text-lg text-orange-500 mb-2 block"></i>
                        লেজার ডেটা লোড হচ্ছে...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
