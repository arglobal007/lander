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

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-5">
    <!-- Header & Action Toolbar -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[11px] font-extrabold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-book-open text-orange-500"></i> Daily Financial Ledger Hub
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">
                প্রতিদিনের বিজ্ঞাপন ও অর্ডার খাতা (Daily Matrix)
            </h1>
            <p class="text-xs text-slate-500 font-medium">কার কোনদিন কত ডলার কাটছে, কয়টা অর্ডার পড়ছে এবং প্রতি অর্ডারে খরচ (CPO) এর স্বয়ংক্রিয় হিসাব।</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Preset Pills -->
            <div class="inline-flex rounded-xl bg-orange-50/70 border border-orange-200/60 p-1 text-xs font-bold text-slate-600 gap-1">
                <button type="button" onclick="DailyHishab.setPreset('today')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="dh-pill-today">আজ</button>
                <button type="button" onclick="DailyHishab.setPreset('yesterday')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="dh-pill-yesterday">গতকাল</button>
                <button type="button" onclick="DailyHishab.setPreset('last_7_days')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="dh-pill-last_7_days">৭ দিন</button>
                <button type="button" onclick="DailyHishab.setPreset('this_month')" class="px-2.5 py-1 rounded-lg bg-white text-orange-700 font-black shadow-sm transition cursor-pointer" id="dh-pill-this_month">চলতি মাস</button>
            </div>

            <!-- Date Inputs -->
            <div class="flex items-center gap-1.5 text-xs bg-orange-50/50 p-1.5 rounded-xl border border-orange-200">
                <input type="date" id="dh-date-from" aria-label="শুরুর তারিখ" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-01') ?>" onchange="DailyHishab.reload()" class="rounded-lg border border-orange-200 bg-white p-1 font-bold text-slate-700 text-xs">
                <span class="text-slate-400 font-bold">হতে</span>
                <input type="date" id="dh-date-to" aria-label="শেষ তারিখ" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d') ?>" onchange="DailyHishab.reload()" class="rounded-lg border border-orange-200 bg-white p-1 font-bold text-slate-700 text-xs">
            </div>

            <!-- Branch & Employee Filters -->
            <select id="dh-filter-branch" aria-label="ব্রাঞ্চ ফিল্টার" onchange="DailyHishab.reload()" class="text-xs font-bold text-slate-700 bg-orange-50/50 border border-orange-200 rounded-xl p-2">
                <option value="">🏢 সকল ব্রাঞ্চ</option>
            </select>

            <select id="dh-filter-employee" aria-label="কর্মী ফিল্টার" onchange="DailyHishab.reload()" class="text-xs font-bold text-slate-700 bg-orange-50/50 border border-orange-200 rounded-xl p-2">
                <option value="">👤 সকল কর্মী / অপারেটর</option>
            </select>

            <!-- Actions -->
            <button type="button" onclick="DailyHishab.openSpendModal()" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-black shadow-sm transition flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-plus"></i> ডলার এন্ট্রি
            </button>
            <button type="button" onclick="DailyHishab.exportCsv()" class="px-3 py-2 rounded-xl border border-orange-200 bg-white hover:bg-orange-50 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer" title="CSV ডাউনলোড">
                <i class="fa-solid fa-file-csv text-orange-600"></i> <span>CSV</span>
            </button>
        </div>
    </div>

    <!-- 6 KPI Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-6 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-orange-500 min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">মোট ডলার খরচ ($)</span>
            <div class="text-lg font-black text-orange-600 mt-1 tabular-nums" id="dh-kpi-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5 tabular-nums" id="dh-kpi-bdt">৳0</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-emerald-500 min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">মোট অর্ডারের সংখ্যা</span>
            <div class="text-lg font-black text-slate-900 mt-1 tabular-nums"><span id="dh-kpi-orders">0</span> টি</div>
            <div class="text-[11px] text-emerald-600 font-semibold mt-0.5">গৃহীত পার্সেল</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-amber-500 min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">গড় CPO ($/অর্ডার)</span>
            <div class="text-lg font-black text-amber-700 mt-1 tabular-nums" id="dh-kpi-cpo-usd">$0.00</div>
            <div class="text-[11px] text-slate-500 font-bold mt-0.5 tabular-nums" id="dh-kpi-cpo-bdt">৳0 / অর্ডার</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-emerald-600 min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">মোট বিক্রয় রেভিনিউ</span>
            <div class="text-lg font-black text-emerald-700 mt-1 tabular-nums" id="dh-kpi-rev">৳0</div>
            <div class="text-[11px] text-slate-400 mt-0.5">অর্ডার সেলস ভ্যালু</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-orange-600 min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">ওভারঅল ROAS</span>
            <div class="text-lg font-black text-orange-700 mt-1 tabular-nums" id="dh-kpi-roas">0.00x</div>
            <div class="text-[11px] text-slate-400 mt-0.5">টাকা রিটার্ন রেট</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-slate-700 flex flex-col justify-between min-w-0">
            <span class="text-[11px] font-bold text-slate-500 block truncate">লাইভ সিনক্রোনাইজেশন</span>
            <div class="text-xs font-black text-slate-900 flex items-center gap-1.5 mt-1">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>রিয়েল-টাইম সিঙ্ক</span>
            </div>
            <button type="button" onclick="DailyHishab.reload()" class="text-[11px] text-orange-600 font-bold hover:underline text-left mt-1 cursor-pointer">
                <i class="fa-solid fa-rotate mr-0.5"></i> রিফ্রেশ করুন
            </button>
        </div>
    </div>

    <!-- Daily Matrix Ledger Table -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-orange-200/70 shadow-sm space-y-3">
        <div class="flex items-center justify-between pb-3 border-b border-orange-100">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center text-xs font-black">
                    <i class="fa-solid fa-table-list"></i>
                </span>
                <h2 class="text-sm font-extrabold text-slate-900">দৈনিক হিসাব বিস্তারিত তালিকা</h2>
            </div>
            <span class="text-xs text-slate-400">তারিখ ও কর্মীভিত্তিক দৈনিক খাতা</span>
        </div>

        <!-- Mobile & Tablet Cards (< lg) -->
        <div id="dh-matrix-mobile" class="lg:hidden space-y-2.5"></div>
        <div class="hidden lg:block overflow-x-auto border border-orange-100 rounded-xl">
            <table class="w-full text-[11px] text-left divide-y divide-slate-200">
                <thead class="bg-orange-50/70 text-orange-900 font-extrabold uppercase text-[10px]">
                    <tr>
                        <th class="px-2 py-2.5 whitespace-nowrap">তারিখ</th>
                        <th class="px-2 py-2.5 whitespace-nowrap">ব্রাঞ্চ</th>
                        <th class="px-2 py-2.5 whitespace-nowrap">কর্মী</th>
                        <th class="px-2 py-2.5 whitespace-nowrap">ডলার ($)</th>
                        <th class="px-2 py-2.5 whitespace-nowrap">টাকা (৳)</th>
                        <th class="px-2 py-2.5 text-center whitespace-nowrap">অর্ডার</th>
                        <th class="px-2 py-2.5 whitespace-nowrap">CPO</th>
                        <th class="px-2 py-2.5 text-right whitespace-nowrap">বিক্রয় (৳)</th>
                    </tr>
                </thead>
                <tbody id="dh-matrix-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/components/daily_hishab_modal.php'; ?>
<script src="/assets/js/daily_hishab.js?v=<?= $appVer ?>"></script>
<script>
    (() => {
        const bootDailyHishab = () => DailyHishab.init({ endpoint: '/api/api_daily_hishab.php', isPartner: false });
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bootDailyHishab);
        } else {
            bootDailyHishab();
        }
    })();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
