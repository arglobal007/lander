<?php
declare(strict_types=1);

/**
 * fraud_disputes.php - Enterprise Courier Dispute Center & High-Risk Radar Hub
 * 
 * @version 3.351.0
 * Rule 3 Compliant: Modular architecture (< 220 lines safe buffer)
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

require_once __DIR__ . '/../includes/services/fraud_dispute_service.php';
require_once __DIR__ . '/../includes/services/anti_fraud_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
FraudDisputeService::ensureSchema($pdo);
AntiFraudService::ensureSchema($pdo);

$pageTitle = 'কুরিয়ার ডিসপিউট ও ফ্রড শিল্ড';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 pb-20 sm:pb-6 space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-shield-halved text-rose-600"></i> কুরিয়ার ডিসপিউট ও ফ্রড রাডার
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-medium">ফেক ডেলিভারি অ্যাটেম্পট ক্লেইম, কুরিয়ার ক্ষতিপূরণ ট্র্যাকিং ও ফোন নম্বর ফ্রড স্কোরিং</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="fraud_manager.php" class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 shadow-sm transition flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-ban text-rose-500"></i> ব্লকলিস্ট ম্যানেজার
            </a>
            <button type="button" onclick="openNewDisputeModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap shrink-0">
                <i class="fa-solid fa-plus-circle"></i> নতুন ডিসপিউট ক্লেইম
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ওপেন ডিসপিউট ক্লেইম</div><div class="text-xl font-black text-amber-600 mt-2" id="kpiOpen">...</div><div class="text-[10px] text-gray-400 mt-1">তদন্তাধীন পার্সেল</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">উদ্ধারকৃত ক্লেইম টাকা</div><div class="text-xl font-black text-emerald-600 mt-2">৳<span id="kpiRecovered">0</span></div><div class="text-[10px] text-gray-400 mt-1">কুরিয়ার ক্ষতিপূরণ আদায়</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ডিসপিউট উইন রেট</div><div class="text-xl font-black text-cyan-600 mt-2"><span id="kpiWinRate">0</span>%</div><div class="text-[10px] text-gray-400 mt-1">সফল নিষ্পত্তি হার</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ব্ল্যাকলিস্টেড সত্ত্বা</div><div class="text-xl font-black text-rose-600 mt-2" id="kpiBlacklist">0</div><div class="text-[10px] text-gray-400 mt-1">আইপি, ফোন ও ডিভাইস</div></div>
    </div>

    <!-- Live Customer Phone Risk Radar Tool -->
    <div class="bg-white text-slate-900 p-4 sm:p-5 rounded-2xl shadow-sm border border-rose-200 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <span class="font-bold flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-mono text-[10px] font-black">PHONE RISK RADAR</span>
                <span class="text-slate-800">অর্ডার কনফার্ম করার আগে গ্রাহকের ফ্রড স্কোর যাচাই করুন</span>
            </span>
            <span class="text-[11px] text-emerald-700 font-semibold">রিস্ক স্কোরিং ইঞ্জিন সক্রিয়</span>
        </div>
        <div class="flex flex-col sm:flex-row items-center gap-2" role="search">
            <label for="checkPhoneInput" class="sr-only">গ্রাহকের মোবাইল নম্বর</label>
            <input type="text" id="checkPhoneInput" name="check_phone" autocomplete="off" aria-label="গ্রাহকের মোবাইল নম্বর" placeholder="গ্রাহকের ১১ ডিজিটের মোবাইল নম্বর লিখুন (017...)" class="flex-1 w-full bg-slate-50 border border-slate-300 rounded-lg p-2.5 text-xs text-slate-900 focus:outline-none focus:border-orange-500 font-mono">
            <button onclick="checkPhoneRisk()" class="w-full sm:w-auto px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-magnifying-glass"></i> ফ্রড স্কোর চেক
            </button>
        </div>
        <div id="riskResultBox" class="hidden bg-rose-50/70 p-3 rounded-xl border border-rose-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span id="riskScoreBadge" class="px-2 py-0.5 rounded font-black text-xs font-mono">...</span>
                    <strong id="riskPhoneDisplay" class="font-mono text-slate-900"></strong>
                </div>
                <p id="riskRecText" class="text-slate-700 text-[11px]"></p>
            </div>
            <button id="quickBanBtn" onclick="quickBlacklist()" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 rounded-lg text-white text-xs font-bold transition cursor-pointer">
                🚫 নম্বরটি ব্ল্যাকলিস্ট করুন
            </button>
        </div>
    </div>

    <!-- Disputes Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-rose-600"></i> কুরিয়ার ডিসপিউট ও ক্লেইম তালিকা
            </h3>
            <div class="flex items-center gap-2 text-xs">
                <label for="filterStatus" class="sr-only">স্ট্যাটাস ফিল্টার</label>
                <select id="filterStatus" name="filter_status" aria-label="স্ট্যাটাস ফিল্টার" onchange="loadDisputes()" class="p-1.5 border border-gray-200 rounded-lg bg-gray-50 text-xs">
                    <option value="">সকল স্ট্যাটাস</option>
                    <option value="open">ওপেন (Open)</option>
                    <option value="under_review">তদন্তাধীন (Under Review)</option>
                    <option value="resolved_won">জয়ী ক্লেইম (Won)</option>
                    <option value="resolved_lost">বাতিল (Lost)</option>
                </select>
                <button onclick="loadDisputes()" class="p-1.5 px-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700 font-bold cursor-pointer" aria-label="ডিসপিউট তালিকা রিলোড"><i class="fa-solid fa-rotate" aria-hidden="true"></i></button>
            </div>
        </div>
        <div id="disputesMobileList" class="md:hidden divide-y divide-gray-100">
            <div class="py-8 text-center text-xs text-gray-400">ডিসপিউট ডাটা লোড হচ্ছে...</div>
        </div>
        <div id="disputesTableWrap" class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 text-gray-500 border-b border-gray-100 text-[11px]">
                    <tr>
                        <th class="py-3 px-4">অর্ডার নং</th><th class="py-3 px-4">কুরিয়ার ও ট্র্যাকিং</th><th class="py-3 px-4">ডিসপিউট টাইপ</th>
                        <th class="py-3 px-4">ক্লেইম টাকা</th><th class="py-3 px-4">উদ্ধার টাকা</th><th class="py-3 px-4">স্টেটাস</th><th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="disputesTbody" class="divide-y divide-gray-100">
                    <tr><td colspan="7" class="py-8 text-center text-gray-400">ডিসপিউট ডাটা লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: New Dispute Component -->
<?php require __DIR__ . '/includes/components/fraud/new_dispute_modal.php'; ?>

<script src="assets/js/fraud_disputes.js?v=<?= filemtime(__DIR__ . '/assets/js/fraud_disputes.js') ?>"></script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
