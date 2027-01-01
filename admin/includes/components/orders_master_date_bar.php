<?php
declare(strict_types=1);

/**
 * Orders Hub - Master Unified Date Range Filter Bar
 * Positioned above KPI cards and tables to orchestrate synchronized filtering across:
 * 1. Top KPI Summary Cards (All Orders, New, Pending, Confirmed, On Hold, In-Transit, etc.)
 * 2. Employee Desk Breakdown Table (Staff lead, confirm, hold, and cancel rates)
 * 3. Master Order Management Table (Detailed list below)
 *
 * FAANG Rule 3 Compliant: Strictly < 120 lines.
 * 
 * @package Khajurabazar
 * @version 3.451.0
 */

$currentRange = (string)($empRange ?? 'today');
$currentStartDate = (string)($empStart ?? date('Y-m-d'));
$currentEndDate = (string)($empEnd ?? date('Y-m-d'));

$rangeBadges = [
    'today' => ['label' => 'আজকের লাইভ ডাটা', 'icon' => 'fa-bolt', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
    'yesterday' => ['label' => 'গতকালের পূর্ণাঙ্গ রিপোর্ট', 'icon' => 'fa-clock-rotate-left', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
    '7days' => ['label' => 'বিগত ৭ দিনের সামগ্রিক ডাটা', 'icon' => 'fa-chart-simple', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
    'custom' => ['label' => 'কাস্টম সময়কাল', 'icon' => 'fa-calendar-check', 'class' => 'bg-purple-50 text-purple-700 border-purple-200'],
];
$activeBadge = $rangeBadges[$currentRange] ?? $rangeBadges['today'];
?>

<!-- Master Date Filter Bar -->
<div id="masterDateFilterBar" data-range="<?= htmlspecialchars($currentRange) ?>" data-start="<?= htmlspecialchars($currentStartDate) ?>" data-end="<?= htmlspecialchars($currentEndDate) ?>" class="mb-4 rounded-2xl border border-slate-200/90 bg-white p-3 sm:p-3.5 shadow-xs transition-all">
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
        
        <!-- Left: Context Title & Active Period Badge -->
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white flex items-center justify-center text-xs shadow-xs shrink-0">
                <i class="fa-solid fa-calendar-week"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs sm:text-sm font-black text-slate-800">সময়কাল ফিল্টার:</span>
                    <span id="masterDateBadge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= $activeBadge['class'] ?>">
                        <i class="fa-solid <?= $activeBadge['icon'] ?> text-[10px]"></i>
                        <span id="masterDateBadgeText"><?= htmlspecialchars($activeBadge['label']) ?></span>
                    </span>
                    <span id="masterDateSyncSpinner" class="hidden text-xs text-indigo-600 animate-spin">
                        <i class="fa-solid fa-spinner"></i>
                    </span>
                </div>
                <p class="text-[11px] text-slate-400">এই তারিখ ফিল্টার নিচের টেবিল ও এমপ্লয়ি ব্রেকডাউনের জন্য; KPI কার্ড সব সময়ের মোট (শুধু Today's New ও Canceled Today আজকের)</p>
            </div>
        </div>

        <!-- Right: Tab Switcher & Custom Range Pickers -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            
            <!-- Quick Range Selector Pills -->
            <div class="inline-flex flex-wrap p-1 bg-orange-50/70 border border-orange-200/70 rounded-xl shadow-sm gap-1">
                <button type="button" data-range="today" onclick="switchEmpBreakdownRange('today')" class="emp-pill-btn px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === 'today') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">
                    আজ (Today)
                </button>
                <button type="button" data-range="yesterday" onclick="switchEmpBreakdownRange('yesterday')" class="emp-pill-btn px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === 'yesterday') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">
                    গতকাল (Yesterday)
                </button>
                <button type="button" data-range="7days" onclick="switchEmpBreakdownRange('7days')" class="emp-pill-btn px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 <?= ($currentRange === '7days') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">
                    গত ৭ দিন (7 Days)
                </button>
                <button type="button" data-range="custom" onclick="toggleEmpCustomDate()" class="emp-pill-btn px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 flex items-center gap-1.5 <?= ($currentRange === 'custom') ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80' ?>">
                    <i class="fa-regular fa-calendar-days text-[11px]"></i>
                    <span>তারিখ ফিল্টার</span>
                </button>
            </div>

            <!-- Custom Date Range Sub-Bar -->
            <div id="empCustomDateBar" class="<?= ($currentRange === 'custom') ? 'flex' : 'hidden' ?> items-center gap-1.5 flex-wrap">
                <div class="flex items-center gap-1 bg-white px-2.5 py-1 rounded-xl border border-slate-200 shadow-2xs">
                    <label for="empBreakdownStart" class="text-[10px] font-bold text-slate-400">শুরু:</label>
                    <input type="date" id="empBreakdownStart" name="emp_start" aria-label="শুরুর তারিখ" value="<?= htmlspecialchars($currentStartDate) ?>" class="text-xs font-semibold text-slate-700 bg-transparent border-0 focus:outline-none cursor-pointer">
                </div>
                <div class="flex items-center gap-1 bg-white px-2.5 py-1 rounded-xl border border-slate-200 shadow-2xs">
                    <label for="empBreakdownEnd" class="text-[10px] font-bold text-slate-400">শেষ:</label>
                    <input type="date" id="empBreakdownEnd" name="emp_end" aria-label="শেষের তারিখ" value="<?= htmlspecialchars($currentEndDate) ?>" class="text-xs font-semibold text-slate-700 bg-transparent border-0 focus:outline-none cursor-pointer">
                </div>
                <button type="button" id="btnApplyEmpCustomDate" onclick="applyEmpCustomDate()" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-2xs active:scale-95 transition cursor-pointer">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    <span>ফিল্টার করুন</span>
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Quick-Jump Bar (< 1024px) -->
    <div class="lg:hidden mt-3 pt-2.5 border-t border-orange-100 flex flex-wrap items-center gap-1.5">
        <a href="?status=new" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold active:scale-95 transition">🆕 নতুন</a>
        <a href="?status=confirmed" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold active:scale-95 transition">✅ কনফার্ম</a>
        <a href="?status=shipped" class="px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 border border-orange-200 text-[11px] font-bold active:scale-95 transition">🚚 পথে আছে</a>
        <a href="?status=delivered" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold active:scale-95 transition">📦 ডেলিভার্ড</a>
        <button type="button" onclick="const t=document.querySelector('#ordersTableBody, #mobileOrderCards, table'); if(t) t.scrollIntoView({behavior:'smooth',block:'start'});" class="px-2.5 py-1 rounded-lg bg-orange-600 text-white text-[11px] font-bold active:scale-95 transition cursor-pointer">অর্ডার তালিকা ↓</button>
    </div>
</div>
