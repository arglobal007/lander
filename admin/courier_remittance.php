<?php
declare(strict_types=1);

/**
 * courier_remittance.php - Enterprise Courier Remittance & Payout Reconciliation Hub
 * Strictly enforces FAANG modular architecture & < 210 lines limit (Global Rule 3).
 *
 * @version 2.2.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

require_once __DIR__ . '/../includes/services/courier_remittance_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
CourierRemittanceService::ensureSchema($pdo);

$pageTitle = 'কুরিয়ার রেমিট্যান্স ও ব্যাংক পেআউট লেজার';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-money-check-dollar text-emerald-600"></i>
                কুরিয়ার রেমিট্যান্স ও ব্যাংক পেআউট লেজার
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-medium">Steadfast ও Pathao থেকে ব্যাংকে জমা হওয়া COD কালেকশন ও ডেলিভারি চার্জ রিকনসিলিয়েশন</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="courier_reconciliation.php" class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-boxes-packing text-indigo-600"></i> পার্সেল অডিট হাব
            </a>
            <button onclick="openNewRemitModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle"></i> + নতুন রেমিট্যান্স ব্যাচ
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">মোট ব্যাংক পেআউট (Net)</div><div class="text-xl font-black text-emerald-600 mt-2">৳<span id="kpiNetDisbursed">0</span></div><div class="text-[10px] text-gray-400 mt-1">ব্যাংক অ্যাকাউন্টে জমাকৃত</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">বকেয়া COD পাওনা (In-Transit)</div><div class="text-xl font-black text-amber-600 mt-2">৳<span id="kpiUnsettled">0</span></div><div class="text-[10px] text-gray-400 mt-1">কুরিয়ারে ডেলিভারি চলমান</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">কুরিয়ার চার্জ ও ফি কর্তন</div><div class="text-xl font-black text-rose-600 mt-2">৳<span id="kpiTotalFees">0</span></div><div class="text-[10px] text-gray-400 mt-1">ডেলিভারি চার্জ ও COD ফি</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">অমিল / ডিসক্রিপেন্সি ব্যাচ</div><div class="text-xl font-black text-cyan-600 mt-2" id="kpiDiscrepancy">0</div><div class="text-[10px] text-gray-400 mt-1">টাকার গরমিল শনাক্ত</div></div>
    </div>

    <!-- Remittances Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-600"></i> রেমিট্যান্স স্টেটমেন্ট ও ইনভয়েস তালিকা
            </h3>
            <div class="flex items-center gap-2 text-xs">
                <label for="filterCourier" class="sr-only">কুরিয়ার নির্বাচন করুন</label>
                <select id="filterCourier" name="filter_courier" aria-label="কুরিয়ার নির্বাচন করুন" onchange="loadRemittances()" class="p-1.5 border border-gray-200 rounded-lg bg-gray-50 text-xs">
                    <option value="">সকল কুরিয়ার</option>
                    <option value="steadfast">Steadfast</option>
                    <option value="pathao">Pathao</option>
                    <option value="redx">RedX</option>
                </select>
                <button onclick="loadRemitData()" class="p-1.5 px-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700 font-bold" aria-label="ডাটা রিলোড করুন"><i class="fa-solid fa-rotate" aria-hidden="true"></i></button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 text-gray-500 border-b border-gray-100 text-[11px]">
                    <tr>
                        <th class="py-3 px-4">ইনভয়েস / ব্যাচ নং</th>
                        <th class="py-3 px-4">কুরিয়ার ও ব্যাংক</th>
                        <th class="py-3 px-4">তারিখ</th>
                        <th class="py-3 px-4">মোট COD (৳)</th>
                        <th class="py-3 px-4">কর্তন (৳)</th>
                        <th class="py-3 px-4">নেট ব্যাংক জমা (৳)</th>
                        <th class="py-3 px-4">স্টেটাস</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="remitTbody" class="divide-y divide-gray-100">
                    <tr><td colspan="8" class="py-8 text-center text-gray-400">ডাটা লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/components/courier_remittance_modal.php'; ?>

<script src="assets/js/courier_remittance.js?v=<?= filemtime(__DIR__ . '/assets/js/courier_remittance.js') ?>"></script>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
