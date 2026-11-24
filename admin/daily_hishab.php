<?php
declare(strict_types=1);

/**
 * Enterprise Admin: Daily Operator Ad Spend & Orders Ledger
 * Strictly < 190 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/daily_hishab_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$pageTitle = 'প্রতিদিনের বিজ্ঞাপন ও অর্ডার খাতা | KhajuraBazar Admin';
$appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time();

require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50 space-y-6">
    <!-- Header & Action Toolbar -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-book-open"></i> Daily Financial Ledger Hub
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                প্রতিদিনের বিজ্ঞাপন ও অর্ডার খাতা (Daily Matrix)
            </h1>
            <p class="text-xs text-slate-500 font-medium">কার কোনদিন কত ডলার কাটছে, কয়টা অর্ডার পড়ছে এবং প্রতি অর্ডারে খরচ (CPO) এর স্বয়ংক্রিয় হিসাব।</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Preset Pills -->
            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold text-slate-600 gap-1">
                <button type="button" onclick="DailyHishab.setPreset('today')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="dh-pill-today">আজ</button>
                <button type="button" onclick="DailyHishab.setPreset('yesterday')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="dh-pill-yesterday">গতকাল</button>
                <button type="button" onclick="DailyHishab.setPreset('last_7_days')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="dh-pill-last_7_days">৭ দিন</button>
                <button type="button" onclick="DailyHishab.setPreset('this_month')" class="px-2.5 py-1 rounded-lg bg-white text-blue-700 shadow-xs transition" id="dh-pill-this_month">চলতি মাস</button>
            </div>

            <!-- Date Inputs -->
            <div class="flex items-center gap-1.5 text-xs bg-slate-50 p-1.5 rounded-xl border border-slate-200">
                <input type="date" id="dh-date-from" value="<?= date('Y-m-01') ?>" onchange="DailyHishab.reload()" class="rounded-lg border border-slate-300 p-1 font-bold text-slate-700 text-xs">
                <span class="text-slate-400 font-bold">হতে</span>
                <input type="date" id="dh-date-to" value="<?= date('Y-m-d') ?>" onchange="DailyHishab.reload()" class="rounded-lg border border-slate-300 p-1 font-bold text-slate-700 text-xs">
            </div>

            <!-- Branch & Employee Filters -->
            <select id="dh-filter-branch" onchange="DailyHishab.reload()" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-2">
                <option value="">🏢 সকল ব্রাঞ্চ</option>
            </select>

            <select id="dh-filter-employee" onchange="DailyHishab.reload()" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-2">
                <option value="">👤 সকল কর্মী / অপারেটর</option>
            </select>

            <!-- Actions -->
            <button type="button" onclick="DailyHishab.openSpendModal()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> ডলার এন্ট্রি
            </button>
            <button type="button" onclick="DailyHishab.exportCsv()" class="px-3 py-2 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold transition flex items-center gap-1" title="CSV ডাউনলোড">
                <i class="fa-solid fa-file-csv text-blue-600"></i>
            </button>
        </div>
    </div>

    <!-- 6 KPI Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-indigo-500">
            <span class="text-[11px] font-bold text-indigo-700 block">মোট ডলার খরচ ($)</span>
            <div class="text-xl font-black text-indigo-900 mt-1" id="dh-kpi-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5" id="dh-kpi-bdt">৳0</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-emerald-500">
            <span class="text-[11px] font-bold text-emerald-700 block">মোট অর্ডারের সংখ্যা</span>
            <div class="text-xl font-black text-emerald-900 mt-1"><span id="dh-kpi-orders">0</span> টি</div>
            <div class="text-[11px] text-slate-400 mt-0.5">গৃহীত পার্সেল</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-amber-500">
            <span class="text-[11px] font-bold text-amber-700 block">গড় CPO ($/অর্ডার)</span>
            <div class="text-xl font-black text-amber-900 mt-1" id="dh-kpi-cpo-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5" id="dh-kpi-cpo-bdt">৳0 / অর্ডার</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-teal-500">
            <span class="text-[11px] font-bold text-teal-700 block">মোট বিক্রয় রেভিনিউ</span>
            <div class="text-xl font-black text-teal-900 mt-1" id="dh-kpi-rev">৳0</div>
            <div class="text-[11px] text-slate-400 mt-0.5">অর্ডার সেলস ভ্যালু</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-purple-500">
            <span class="text-[11px] font-bold text-purple-700 block">ওভারঅল ROAS</span>
            <div class="text-xl font-black text-purple-900 mt-1" id="dh-kpi-roas">0.00x</div>
            <div class="text-[11px] text-slate-400 mt-0.5">টাকা রিটার্ন রেট</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs border-t-4 border-t-rose-500 flex flex-col justify-between">
            <span class="text-[11px] font-bold text-slate-600 block">লাইভ সিনক্রোনাইজেশন</span>
            <div class="text-xs font-black text-slate-900 flex items-center gap-1.5 mt-1">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>রিয়েল-টাইম সিঙ্ক</span>
            </div>
            <button type="button" onclick="DailyHishab.reload()" class="text-[11px] text-blue-600 font-bold hover:underline text-left mt-1">
                <i class="fa-solid fa-rotate mr-0.5"></i> রিফ্রেশ করুন
            </button>
        </div>
    </div>

    <!-- Daily Matrix Ledger Table -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-3">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-black">
                    <i class="fa-solid fa-table-list"></i>
                </span>
                <h2 class="text-sm font-extrabold text-slate-900">দৈনিক হিসাব বিস্তারিত তালিকা</h2>
            </div>
            <span class="text-xs text-slate-400">তারিখ ও কর্মীভিত্তিক দৈনিক খাতা</span>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full text-xs text-left divide-y divide-slate-200">
                <thead class="bg-slate-100 text-slate-700 font-extrabold uppercase text-[11px]">
                    <tr>
                        <th class="p-3">তারিখ</th>
                        <th class="p-3">ব্রাঞ্চ</th>
                        <th class="p-3">দায়িত্বপ্রাপ্ত কর্মী</th>
                        <th class="p-3">ডলার খরচ ($)</th>
                        <th class="p-3">টাকা খরচ (৳)</th>
                        <th class="p-3 text-center">অর্ডার সংখ্যা</th>
                        <th class="p-3">প্রতি অর্ডারে খরচ (CPO)</th>
                        <th class="p-3 text-right">মোট বিক্রয় (৳)</th>
                    </tr>
                </thead>
                <tbody id="dh-matrix-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/components/daily_hishab_modal.php'; ?>
<script src="/assets/js/daily_hishab.js?v=<?= $appVer ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        DailyHishab.init({ endpoint: '/api/api_daily_hishab.php', isPartner: false });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
