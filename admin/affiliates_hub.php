<?php
declare(strict_types=1);

/**
 * affiliates_hub.php - Influencer & Affiliate Partner Tracking Command Center
 * Manage partner profiles, referral codes, commission calculations & payouts.
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/affiliate_partner_service.php';

$pdo = baby_katha_db();
AffiliatePartnerService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-white border border-orange-200 rounded-3xl p-6 text-slate-900 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-purple-50 text-purple-700 border border-purple-200 inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-users-viewfinder text-purple-600"></i> INFLUENCER & AFFILIATE DESK
                </span>
                <span class="text-xs text-slate-500">• পার্টনার্স ও কমিশন কমান্ড সেন্টার</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-handshake text-orange-500"></i>
                <span>ইনফ্লুয়েন্সার ও অ্যাফিলিয়েট পার্টনার হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">রেফারেল লিংক ও কুপন কোডের মাধ্যমে সেলস বৃদ্ধি করুন এবং বিকাশ/নগদে অটোমেটেড কমিশন পেআউট ট্র্যাক করুন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button" onclick="AffiliatesManager.openAddModal()" class="px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white font-black rounded-2xl text-xs shadow-md transition active:scale-95 flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-user-plus"></i> <span>+ নতুন পার্টনার যুক্ত করুন</span>
            </button>
            <a href="../marketing/affiliates.php" target="_blank" class="px-4 py-2.5 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-chart-line text-orange-600"></i> <span>মার্কেটিং পোর্টাল</span>
            </a>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট সক্রিয় পার্টনার</span>
            <strong id="kpiActivePartners" class="text-2xl font-black text-purple-700">0 জন</strong>
        </div>
        <div class="p-4 bg-indigo-50/80 rounded-2xl border border-indigo-100 shadow-xs">
            <span class="text-xs font-bold text-indigo-700 uppercase block mb-1">রেফার্ড অর্ডার</span>
            <strong id="kpiReferredOrders" class="text-2xl font-black text-indigo-800">0 টি</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">বাকি কমিশন (Unpaid)</span>
            <strong id="kpiUnpaidCommission" class="text-2xl font-black text-amber-800">৳0</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">পরিশোধিত কমিশন</span>
            <strong id="kpiTotalPaidOut" class="text-2xl font-black text-emerald-800">৳0</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 pb-1 text-xs">
            <button onclick="AffiliatesManager.setFilter('all')" data-filter="all" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-orange-600 text-white transition">সকল পার্টনার</button>
            <button onclick="AffiliatesManager.setFilter('active')" data-filter="active" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">✓ সক্রিয়</button>
            <button onclick="AffiliatesManager.setFilter('paused')" data-filter="paused" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition">⏳ পজড</button>
        </div>
        <div class="relative w-full md:w-72" role="search">
            <label for="affiliateSearchInput" class="sr-only">নাম, ফোন বা কোড দিয়ে খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
            <input type="text" id="affiliateSearchInput" name="affiliate_search" autocomplete="off" aria-label="নাম, ফোন বা কোড দিয়ে খুঁজুন" placeholder="নাম, ফোন বা কোড দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-purple-500 font-medium">
        </div>
    </div>

    <!-- Partners Ledger Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div id="partnersMobileCards" class="block lg:hidden p-4 space-y-3">
            <div class="p-6 text-center text-slate-400 text-xs">পার্টনার তথ্য লোড হচ্ছে...</div>
        </div>
        <div id="affiliatesTableWrap" class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="p-3.5">ইনফ্লুয়েন্সার</th>
                        <th class="p-3.5">রেফারেল কোড</th>
                        <th class="p-3.5">কমিশন রেট</th>
                        <th class="p-3.5 text-center">সেলস সংখ্যা</th>
                        <th class="p-3.5 text-right">মোট ও বাকি কমিশন</th>
                        <th class="p-3.5 text-center">স্ট্যাটাস</th>
                        <th class="p-3.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="partnersTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="7" class="p-8 text-center text-slate-400 text-xs">পার্টনার তথ্য লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/affiliate_modals.php'; ?>

<script src="../assets/js/affiliates_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/affiliates_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
