<?php
declare(strict_types=1);

/**
 * Enterprise Partner: Daily Operator Ad Spend & Orders Ledger
 * Dedicated Branch Manager View with Strict Branch Isolation.
 * Strictly < 190 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/daily_hishab_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$branchName = (string)($partner['branch_name'] ?? 'Main Branch');

$pageTitle = 'দৈনিক বিজ্ঞাপন ও অর্ডার খাতা | ' . $branchName;
$appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time();

require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-6">
    <!-- Top Header Banner (Amber & Orange Gradient) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-6 sm:p-7 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30">
                    📖 দৈনিক হিসাব খাতা
                </span>
                <span class="text-xs text-amber-100 font-semibold"><?= htmlspecialchars($branchName) ?></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">দৈনিক বিজ্ঞাপন ও অর্ডার খাতা</h1>
            <p class="text-xs sm:text-sm text-amber-50 mt-1">
                আপনার ব্রাঞ্চের কোন অপারেটর কোনদিন কত ডলার কাটছে, কয়টা অর্ডার এনেছে এবং প্রতি অর্ডারে কত ডলার খরচ পড়েছে তার পূর্ণ বিবরণী।
            </p>
        </div>

        <!-- Filter Presets & Actions -->
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl bg-black/15 p-1 text-xs font-bold text-white gap-1">
                <button type="button" onclick="DailyHishab.setPreset('today')" class="px-3 py-1.5 rounded-lg hover:bg-black/25 transition" id="dh-pill-today">আজ</button>
                <button type="button" onclick="DailyHishab.setPreset('yesterday')" class="px-3 py-1.5 rounded-lg hover:bg-black/25 transition" id="dh-pill-yesterday">গতকাল</button>
                <button type="button" onclick="DailyHishab.setPreset('last_7_days')" class="px-3 py-1.5 rounded-lg hover:bg-black/25 transition" id="dh-pill-last_7_days">৭ দিন</button>
                <button type="button" onclick="DailyHishab.setPreset('this_month')" class="px-3 py-1.5 rounded-lg bg-white text-amber-900 font-black shadow-xs transition" id="dh-pill-this_month">চলতি মাস</button>
            </div>

            <button type="button" onclick="DailyHishab.openSpendModal()" class="px-3.5 py-2 rounded-xl bg-white text-orange-700 hover:bg-orange-50 font-black text-xs shadow-md transition flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> ডলার খরচ এন্ট্রি
            </button>
            <button type="button" onclick="DailyHishab.exportCsv()" class="p-2 rounded-xl bg-black/20 hover:bg-black/30 text-white text-xs font-bold transition" title="CSV ডাউনলোড">
                <i class="fa-solid fa-file-csv"></i>
            </button>
        </div>
    </div>

    <!-- Date Range & Operator Filter Bar -->
    <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-bold text-slate-700">তারিখ রেঞ্জ:</span>
            <input type="date" id="dh-date-from" value="<?= date('Y-m-01') ?>" onchange="DailyHishab.reload()" class="rounded-xl border border-stone-300 p-2 font-bold text-slate-800 text-xs">
            <span class="text-slate-400 font-bold">হতে</span>
            <input type="date" id="dh-date-to" value="<?= date('Y-m-d') ?>" onchange="DailyHishab.reload()" class="rounded-xl border border-stone-300 p-2 font-bold text-slate-800 text-xs">

            <select id="dh-filter-employee" onchange="DailyHishab.reload()" class="rounded-xl border border-stone-300 p-2 font-bold text-slate-800 text-xs">
                <option value="">👤 সকল কর্মী / অপারেটর</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <a href="pnl.php" class="text-xs font-bold text-amber-700 hover:text-amber-800 underline flex items-center gap-1">
                <i class="fa-solid fa-calculator"></i> পূর্ণ P&L লেজার দেখুন
            </a>
        </div>
    </div>

    <!-- Core KPI Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs border-t-4 border-t-indigo-500">
            <span class="text-[11px] font-bold text-indigo-700 block">মোট ডলার খরচ ($)</span>
            <div class="text-xl font-black text-indigo-950 mt-1" id="dh-kpi-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5" id="dh-kpi-bdt">৳0</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs border-t-4 border-t-emerald-500">
            <span class="text-[11px] font-bold text-emerald-700 block">মোট অর্ডারের সংখ্যা</span>
            <div class="text-xl font-black text-emerald-950 mt-1"><span id="dh-kpi-orders">0</span> টি</div>
            <div class="text-[11px] text-slate-400 mt-0.5">গৃহীত পার্সেল</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs border-t-4 border-t-amber-500">
            <span class="text-[11px] font-bold text-amber-700 block">গড় CPO ($/অর্ডার)</span>
            <div class="text-xl font-black text-amber-950 mt-1" id="dh-kpi-cpo-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5" id="dh-kpi-cpo-bdt">৳0 / অর্ডার</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs border-t-4 border-t-teal-500">
            <span class="text-[11px] font-bold text-teal-700 block">মোট বিক্রয় রেভিনিউ</span>
            <div class="text-xl font-black text-teal-950 mt-1" id="dh-kpi-rev">৳0</div>
            <div class="text-[11px] text-slate-400 mt-0.5">অর্ডার সেলস ভ্যালু</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-white border border-stone-200 shadow-xs border-t-4 border-t-purple-500">
            <span class="text-[11px] font-bold text-purple-700 block">ওভারঅল ROAS</span>
            <div class="text-xl font-black text-purple-950 mt-1" id="dh-kpi-roas">0.00x</div>
            <div class="text-[11px] text-slate-400 mt-0.5">টাকা রিটার্ন রেট</div>
        </div>

        <div class="executive-card p-4 rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50/40 to-white border border-amber-300 shadow-xs flex flex-col justify-between">
            <span class="text-[11px] font-extrabold text-amber-900 block">ব্রাঞ্চ স্ট্যাটাস</span>
            <div class="text-xs font-black text-amber-950 flex items-center gap-1.5 mt-1">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>স্বচ্ছ পার্টনার সিঙ্ক</span>
            </div>
            <button type="button" onclick="DailyHishab.reload()" class="text-[11px] text-amber-800 font-black hover:underline text-left mt-1">
                <i class="fa-solid fa-rotate mr-0.5"></i> রিলোড হিসাব
            </button>
        </div>
    </div>

    <!-- Daily Matrix Ledger Table -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs space-y-3">
        <div class="flex items-center justify-between pb-3 border-b border-stone-200">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-sm font-black">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">ব্রাঞ্চ কর্মীদের দৈনিক খরচ ও সেলস তালিকা</h2>
                    <p class="text-[11px] text-slate-500">তারিখ ও অপারেটর অনুযায়ী স্বচ্ছ লেজার</p>
                </div>
            </div>
            <span class="text-xs text-amber-700 font-bold bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                <?= htmlspecialchars($branchName) ?>
            </span>
        </div>

        <div class="overflow-x-auto border border-stone-200 rounded-xl">
            <table class="min-w-full text-xs text-left divide-y divide-stone-200">
                <thead class="bg-stone-50 text-slate-600 font-extrabold uppercase text-[11px]">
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
                <tbody id="dh-matrix-tbody" class="divide-y divide-stone-100 bg-white"></tbody>
            </table>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/components/daily_hishab_modal.php'; ?>
<script src="/assets/js/daily_hishab.js?v=<?= $appVer ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        DailyHishab.init({ endpoint: '/api/api_daily_hishab.php', isPartner: true });
    });
</script>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
