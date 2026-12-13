<?php
declare(strict_types=1);

/**
 * Super-Admin Partner Monitor Monthly Cutoff & Filter Toolbar
 * Strictly < 80 lines (Rule 3 Compliant).
 */
$prevMonthYm = date('Y-m', strtotime('first day of last month'));
$prevMonthLabel = date('M Y', strtotime('first day of last month'));
$thisMonthYm = date('Y-m');
$activeMonthYm = htmlspecialchars($settlementMonth ?? date('Y-m'));
?>
<div class="bg-white p-4 sm:p-5 rounded-2xl border border-orange-200/80 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <a href="?range=all_time" class="px-3 py-1.5 rounded-xl font-black transition whitespace-nowrap <?= $range === 'all_time' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-orange-50/70 text-slate-700 hover:bg-orange-100 border border-orange-200/60' ?>">
                🚀 শুরু থেকে (০১ নভে)
            </a>
            <a href="?range=last_month" class="px-3 py-1.5 rounded-xl font-black transition whitespace-nowrap <?= $range === 'last_month' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-orange-50/70 text-slate-700 hover:bg-orange-100 border border-orange-200/60' ?>">
                📅 গত মাস (<?= htmlspecialchars($prevMonthLabel) ?>)
            </a>
            <a href="?range=this_month" class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap <?= $range === 'this_month' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-orange-50/70 text-slate-700 hover:bg-orange-100 border border-orange-200/60' ?>">
                চলতি মাস
            </a>
            <a href="?range=last_7_days" class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap <?= $range === 'last_7_days' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-orange-50/70 text-slate-700 hover:bg-orange-100 border border-orange-200/60' ?>">
                গত ৭ দিন
            </a>
            <a href="?range=today" class="px-3 py-1.5 rounded-xl font-bold transition whitespace-nowrap <?= $range === 'today' ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'bg-orange-50/70 text-slate-700 hover:bg-orange-100 border border-orange-200/60' ?>">
                আজ
            </a>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="range" value="month">
            <label for="pm-month-pick" class="font-bold text-slate-600">মাস:</label>
            <input type="month" id="pm-month-pick" name="month" value="<?= $activeMonthYm ?>" class="rounded-xl border border-orange-200 px-3 py-1.5 font-bold text-slate-800 focus:border-orange-500 focus:outline-none">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold transition cursor-pointer whitespace-nowrap">দেখুন</button>
        </form>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-2.5 border-t border-orange-100 text-xs">
        <div class="flex flex-wrap items-center gap-2 text-slate-700 font-bold">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-50 text-orange-800 border border-orange-200 font-black">
                <i class="fa-solid fa-calendar-check text-orange-600"></i>
                হিসাবের সময়সীমা: <?= date('d M Y', strtotime($startDate)) ?> — <?= date('d M Y', strtotime($endDate)) ?>
            </span>
            <span class="text-slate-500 font-semibold">• ১ তারিখ কাটঅফ হিসাব</span>
        </div>

        <form method="POST" onsubmit="return confirm('আপনি কি <?= $activeMonthYm ?> মাসের জন্য সকল পার্টনারের সেটেলমেন্ট একসাথে ক্লোজ ও লক করতে চান?');" class="inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="lock_all_settlements">
            <input type="hidden" name="settlement_month" value="<?= $activeMonthYm ?>">
            <button type="submit" class="w-full sm:w-auto justify-center px-3.5 py-2 sm:py-1.5 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black text-xs shadow-sm transition flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-lock"></i> সকল পার্টনারের <?= $activeMonthYm ?> হিসাব ক্লোজ করুন
            </button>
        </form>
    </div>
</div>
