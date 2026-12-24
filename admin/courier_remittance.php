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

<div class="max-w-7xl mx-auto p-4 sm:p-6 pb-20 sm:pb-6 space-y-5">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[11px] font-extrabold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-money-check-dollar text-orange-500"></i> Bank Payout &amp; COD Settlement
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">
                কুরিয়ার রেমিট্যান্স ও ব্যাংক পেআউট লেজার
            </h1>
            <?php $isRemitPathaoOnly = ((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) !== 6); ?>
            <p class="text-xs text-slate-500 mt-0.5 font-medium"><?= $isRemitPathaoOnly ? 'Pathao থেকে ব্যাংকে জমা হওয়া COD কালেকশন ও ডেলিভারি চার্জ রিকনসিলিয়েশন' : 'Steadfast ও Pathao থেকে ব্যাংকে জমা হওয়া COD কালেকশন ও ডেলিভারি চার্জ রিকনসিলিয়েশন' ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="courier_reconciliation.php" class="px-3.5 py-2 text-xs font-bold text-orange-800 bg-orange-50/70 border border-orange-200 rounded-xl hover:bg-orange-100 shadow-sm transition flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-boxes-packing text-orange-600"></i> পার্সেল অডিট হাব
            </a>
            <button type="button" onclick="openNewRemitModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 rounded-xl shadow-sm transition flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer">
                <i class="fa-solid fa-plus-circle"></i> নতুন রেমিট্যান্স ব্যাচ
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-emerald-500 shadow-sm"><div class="text-[11px] font-bold text-slate-500 truncate">মোট ব্যাংক পেআউট (Net)</div><div class="text-xl font-black text-emerald-600 mt-1.5">৳<span id="kpiNetDisbursed">0</span></div><div class="text-[10px] text-slate-400 mt-0.5">ব্যাংক অ্যাকাউন্টে জমাকৃত</div></div>
        <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-amber-500 shadow-sm"><div class="text-[11px] font-bold text-slate-500 truncate">বকেয়া COD (In-Transit)</div><div class="text-xl font-black text-amber-600 mt-1.5">৳<span id="kpiUnsettled">0</span></div><div class="text-[10px] text-slate-400 mt-0.5">কুরিয়ারে ডেলিভারি চলমান</div></div>
        <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-rose-500 shadow-sm"><div class="text-[11px] font-bold text-slate-500 truncate">কুরিয়ার চার্জ ও ফি কর্তন</div><div class="text-xl font-black text-rose-600 mt-1.5">৳<span id="kpiTotalFees">0</span></div><div class="text-[10px] text-slate-400 mt-0.5">ডেলিভারি চার্জ ও COD ফি</div></div>
        <div class="bg-white p-4 rounded-2xl border border-orange-200/70 border-l-4 border-l-orange-500 shadow-sm"><div class="text-[11px] font-bold text-slate-500 truncate">অমিল / ডিসক্রিপেন্সি ব্যাচ</div><div class="text-xl font-black text-orange-600 mt-1.5" id="kpiDiscrepancy">0</div><div class="text-[10px] text-slate-400 mt-0.5">টাকার গরমিল শনাক্ত</div></div>
    </div>

    <!-- Remittances Table -->
    <div class="bg-white rounded-2xl border border-orange-200/70 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-orange-100 bg-orange-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-orange-600"></i> রেমিট্যান্স স্টেটমেন্ট ও ইনভয়েস তালিকা
            </h3>
            <div class="flex items-center gap-2 text-xs">
                <label for="filterCourier" class="sr-only">কুরিয়ার নির্বাচন করুন</label>
                <select id="filterCourier" name="filter_courier" aria-label="কুরিয়ার নির্বাচন করুন" onchange="loadRemittances()" class="p-1.5 px-2.5 border border-orange-200 rounded-xl bg-white text-xs font-bold">
                    <option value="">সকল কুরিয়ার</option>
                    <?php if (empty($isRemitPathaoOnly)): ?>
                    <option value="steadfast">Steadfast</option>
                    <?php endif; ?>
                    <option value="pathao">Pathao</option>
                    <?php if (empty($isRemitPathaoOnly)): ?>
                    <option value="redx">RedX</option>
                    <?php endif; ?>
                </select>
                <button type="button" onclick="loadRemitData()" class="p-1.5 px-3 bg-white border border-orange-200 hover:bg-orange-50 rounded-xl text-orange-700 font-bold cursor-pointer" aria-label="ডাটা রিলোড করুন"><i class="fa-solid fa-rotate" aria-hidden="true"></i></button>
            </div>
        </div>
        <!-- Mobile Cards (< md) -->
        <div id="remitMobileCards" class="md:hidden p-3 space-y-2.5">
            <div class="py-6 text-center text-xs text-slate-400">ডাটা লোড হচ্ছে...</div>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-orange-50/70 text-orange-900 border-b border-orange-100 text-[10px] uppercase font-bold">
                    <tr>
                        <th class="py-2.5 px-3 whitespace-nowrap">ইনভয়েস / ব্যাচ</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">কুরিয়ার ও ব্যাংক</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">তারিখ</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">মোট COD (৳)</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">কর্তন (৳)</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">নেট জমা (৳)</th>
                        <th class="py-2.5 px-3 whitespace-nowrap">স্টেটাস</th>
                        <th class="py-2.5 px-3 text-right whitespace-nowrap">অ্যাকশন</th>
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
