<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Ledger View Component
 * Metric KPI Cards, Financial Filters & Dispatched COD Table UI.
 * Strictly < 240 lines. Complies with 200-300 lines limit.
 */
?>

<?php $isLedgerPathaoOnly = !empty($isLedgerPathaoOnly) || ((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) !== 6); ?>
<!-- Financial KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 <?= $isLedgerPathaoOnly ? 'lg:grid-cols-3' : 'lg:grid-cols-4' ?> gap-4">
    <?php if (!$isLedgerPathaoOnly): ?>
    <!-- Card 1: Steadfast Live Balance -->
    <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Steadfast ব্যালেন্স</div>
            <div class="text-lg sm:text-xl font-black text-gray-900 mt-1 whitespace-nowrap" id="kpiSfBalance">৳0.00</div>
            <div class="text-[11px] text-emerald-600 font-medium mt-1 flex items-center gap-1">
                <i class="fa-solid fa-circle-check"></i> সরাসরি ওয়ালেট লাইভ ব্যালেন্স
            </div>
        </div>
        <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg shadow-inner shrink-0">
            <i class="fa-solid fa-wallet"></i>
        </div>
    </div>
    <?php endif; ?>

    <!-- Card 2: Pathao Stores -->
    <div class="bg-white rounded-2xl p-4 border border-orange-200/70 border-l-4 border-l-orange-500 shadow-sm flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">পাঠাও স্টোর ও হাব</div>
            <div class="text-lg sm:text-xl font-black text-slate-900 mt-1 whitespace-nowrap" id="kpiPathaoStores">0 টি</div>
            <div class="text-[11px] text-orange-600 font-semibold mt-1 flex items-center gap-1">
                <i class="fa-solid fa-motorcycle"></i> Pathao Connected
            </div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-base shrink-0">
            <i class="fa-solid fa-store"></i>
        </div>
    </div>

    <!-- Card 3: Total COD Invoiced -->
    <div class="bg-white rounded-2xl p-4 border border-orange-200/70 border-l-4 border-l-emerald-500 shadow-sm flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">মোট বুকিংকৃত COD</div>
            <div class="text-lg sm:text-xl font-black text-emerald-700 mt-1 whitespace-nowrap" id="kpiTotalCod">৳0.00</div>
            <div class="text-[11px] text-slate-500 font-medium mt-1">
                সকল ডিসপ্যাচ করা পার্সেল
            </div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base shrink-0">
            <i class="fa-solid fa-money-bill-transfer"></i>
        </div>
    </div>

    <!-- Card 4: In-Transit COD -->
    <div class="bg-white rounded-2xl p-4 border border-orange-200/70 border-l-4 border-l-amber-500 shadow-sm flex items-center justify-between gap-2">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">হাতে পাওয়ার বাকি (In Transit)</div>
            <div class="text-lg sm:text-xl font-black text-amber-600 mt-1 whitespace-nowrap" id="kpiInTransitCod">৳0.00</div>
            <div class="text-[11px] text-amber-700 font-medium mt-1">
                চার্জ বাদে নিট পাওনা
            </div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base shrink-0">
            <i class="fa-solid fa-truck-ramp-box"></i>
        </div>
    </div>
</div>

<!-- Ledger Table Card -->
<div class="bg-white rounded-2xl shadow-sm border border-orange-200/70 overflow-hidden">
    <!-- Filter Toolbar -->
    <div class="p-4 border-b border-orange-100 bg-orange-50/40 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 shrink-0">
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-receipt text-orange-600"></i> ডিসপ্যাচড পার্সেল হিস্ট্রি
            </h3>
            <span class="text-xs bg-orange-100 text-orange-800 border border-orange-200 font-bold px-2 py-0.5 rounded-full" id="ledgerCountBadge">0</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Search -->
            <div class="relative">
                <label for="ledgerSearchInput" class="sr-only">সার্চ</label>
                <input type="text" id="ledgerSearchInput" name="ledger_search" autocomplete="off" aria-label="সার্চ" oninput="filterLedgerTable()" placeholder="নাম, ফোন, অর্ডার #, CID..." class="text-xs border border-orange-200 rounded-xl pl-7 pr-2.5 py-1.5 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none w-44">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-slate-400 text-xs"></i>
            </div>

            <!-- Provider Filter -->
            <label for="ledgerProviderFilter" class="sr-only">কুরিয়ার ফিল্টার</label>
            <select id="ledgerProviderFilter" name="ledger_provider" aria-label="কুরিয়ার ফিল্টার" onchange="filterLedgerTable()" class="text-xs font-bold border border-orange-200 rounded-xl px-2.5 py-1.5 bg-white">
                <option value="all">সকল কুরিয়ার</option>
                <?php if (!$isLedgerPathaoOnly): ?>
                <option value="steadfast">Steadfast</option>
                <?php endif; ?>
                <option value="pathao">Pathao</option>
            </select>

            <!-- Status Filter -->
            <label for="ledgerStatusFilter" class="sr-only">স্ট্যাটাস ফিল্টার</label>
            <select id="ledgerStatusFilter" name="ledger_status" aria-label="স্ট্যাটাস ফিল্টার" onchange="filterLedgerTable()" class="text-xs font-bold border border-orange-200 rounded-xl px-2.5 py-1.5 bg-white">
                <option value="all">সকল স্ট্যাটাস</option>
                <option value="delivered">ডেলিভার্ড / রিলিজড</option>
                <option value="in_transit">হাবে ট্রানজিটে</option>
                <option value="returned">রিটার্ন / বাতিল</option>
            </select>
        </div>
    </div>

    <!-- Mobile Cards (< md) -->
    <div id="ledgerMobileCards" class="md:hidden p-3 space-y-2.5">
        <div class="p-6 text-center text-xs text-slate-400">
            <i class="fa-solid fa-spinner fa-spin text-base text-orange-500 mb-1.5 block"></i> লেজার ডেটা লোড হচ্ছে...
        </div>
    </div>

    <!-- Table (Desktop >= md) -->
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-[11px]">
            <thead class="bg-orange-50/70 text-orange-900 uppercase font-bold border-b border-orange-100 text-[10px]">
                <tr>
                    <th class="px-1.5 py-2.5 whitespace-nowrap">অর্ডার #</th>
                    <th class="px-1.5 py-2.5 whitespace-nowrap">গ্রাহক</th>
                    <th class="px-1.5 py-2.5 whitespace-nowrap">কুরিয়ার ও CID</th>
                    <th class="px-1.5 py-2.5 text-right whitespace-nowrap">COD</th>
                    <th class="px-1.5 py-2.5 text-right whitespace-nowrap">চার্জ</th>
                    <th class="px-1.5 py-2.5 text-right whitespace-nowrap">নিট</th>
                    <th class="px-1.5 py-2.5 text-center whitespace-nowrap">স্ট্যাটাস</th>
                    <th class="px-1.5 py-2.5 text-center whitespace-nowrap">অ্যাকশন</th>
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
