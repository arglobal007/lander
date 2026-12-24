<?php
declare(strict_types=1);

/**
 * Sector 6: Marketing ROI & Multi-Asset Ad Spend Command Center View
 * Strictly < 250 lines (FAANG Modular Standard).
 */
?>
<div class="space-y-5" id="roi-root">
    <!-- Top Header & Filter Bar -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[11px] font-extrabold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-bullhorn text-orange-500"></i> Marketing ROI & Multi-Asset Costing Hub
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">
                বিজ্ঞাপন খরচ (Ad Spend) ও ROI কমান্ড সেন্টার
            </h1>
            <p class="text-xs text-slate-500 font-medium">কর্মীভিত্তিক ওয়েবসাইট ল্যান্ডিং পেজ ও ফেসবুক পেজ ডলার খরচ, ROAS রিটার্ন ও স্প্রেডশিট লেজার।</p>
        </div>

        <!-- Global Filter Toolbar -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Preset Pills -->
            <div class="inline-flex rounded-xl bg-orange-50/70 border border-orange-200/60 p-1 text-[11px] font-bold text-slate-600 gap-1">
                <button type="button" onclick="MarketingRoi.setPreset('today')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="pill-today">আজকে</button>
                <button type="button" onclick="MarketingRoi.setPreset('yesterday')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="pill-yesterday">গতকাল</button>
                <button type="button" onclick="MarketingRoi.setPreset('last_7_days')" class="px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer" id="pill-last_7_days">৭ দিন</button>
                <button type="button" onclick="MarketingRoi.setPreset('this_month')" class="px-2.5 py-1 rounded-lg bg-white text-orange-700 font-black shadow-sm transition cursor-pointer" id="pill-this_month">এই মাস</button>
            </div>

            <!-- Date Range -->
            <div class="flex items-center gap-1.5 text-xs bg-orange-50/50 p-1.5 rounded-xl border border-orange-200">
                <label for="roi-date-from" class="sr-only">শুরুর তারিখ</label>
                <input type="date" id="roi-date-from" name="roi_date_from" aria-label="শুরুর তারিখ" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-01') ?>" onchange="MarketingRoi.reload()" class="rounded-lg border border-orange-200 bg-white p-1 font-bold text-slate-700 text-xs">
                <span class="text-slate-400 font-bold">হতে</span>
                <label for="roi-date-to" class="sr-only">শেষ তারিখ</label>
                <input type="date" id="roi-date-to" name="roi_date_to" aria-label="শেষ তারিখ" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d') ?>" onchange="MarketingRoi.reload()" class="rounded-lg border border-orange-200 bg-white p-1 font-bold text-slate-700 text-xs">
            </div>

            <!-- Employee Filter Dropdown -->
            <label for="roi-filter-employee" class="sr-only">কর্মী ফিল্টার</label>
            <select id="roi-filter-employee" name="roi_filter_employee" aria-label="কর্মী ফিল্টার" onchange="MarketingRoi.reload()" class="text-xs font-bold text-slate-700 bg-orange-50/50 border border-orange-200 rounded-xl p-2">
                <option value="">👤 সকল কর্মী</option>
            </select>

            <!-- Channel Filter Dropdown -->
            <label for="roi-filter-channel" class="sr-only">চ্যানেল ফিল্টার</label>
            <select id="roi-filter-channel" name="roi_filter_channel" aria-label="চ্যানেল ফিল্টার" onchange="MarketingRoi.reload()" class="text-xs font-bold text-slate-700 bg-orange-50/50 border border-orange-200 rounded-xl p-2">
                <option value="">🎯 সকল চ্যানেল</option>
                <option value="landing_page">🌐 ওয়েবসাইট ল্যান্ডিং পেজ</option>
                <option value="facebook_page">📱 ফেসবুক পেজ</option>
            </select>

            <!-- Daily Hishab Ledger Link -->
            <a href="daily_hishab.php" class="px-3.5 py-2 rounded-xl border border-orange-200 bg-orange-50/70 hover:bg-orange-100 text-orange-800 text-xs font-extrabold shadow-sm transition flex items-center gap-1.5 whitespace-nowrap" title="প্রতিদিনের বিজ্ঞাপন ও অর্ডার খাতা">
                <i class="fa-solid fa-book-open text-orange-600"></i> দৈনিক খাতা
            </a>

            <!-- New Entry Button -->
            <button type="button" onclick="MarketingRoi.openSpendModal()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-extrabold shadow-sm transition flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-plus"></i> কস্টিং এন্ট্রি যোগ করুন
            </button>
        </div>
    </div>

    <!-- 6 KPI Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-orange-500 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">📢 মোট অ্যাড খরচ</div>
            <div class="text-base sm:text-lg font-black text-orange-600 mt-1 tabular-nums break-words">৳<span id="roi-kpi-spend">0</span></div>
            <div class="text-[11px] text-slate-600 font-extrabold mt-0.5 tabular-nums">$<span id="roi-kpi-spend-usd">0.00</span> USD</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-emerald-500 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">💰 মোট সেলস ভ্যালু</div>
            <div class="text-base sm:text-lg font-black text-emerald-700 mt-1 tabular-nums break-words">৳<span id="roi-kpi-revenue">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5"><span id="roi-kpi-orders">0</span> টি অর্ডার</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-amber-500 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">⚡ ROAS রিটার্ন</div>
            <div class="text-base sm:text-lg font-black text-amber-700 mt-1 tabular-nums"><span id="roi-kpi-roas">0.00</span>x</div>
            <div class="text-[11px] text-slate-400 mt-0.5">৳১ খরচে বিক্রয়</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-orange-600 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">🎯 CPA (অর্ডার খরচ)</div>
            <div class="text-base sm:text-lg font-black text-slate-900 mt-1 tabular-nums">৳<span id="roi-kpi-cpa">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5">প্রতি অর্ডারে খরচ</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-slate-700 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">🛒 AOV (গড় বাস্কেট)</div>
            <div class="text-base sm:text-lg font-black text-slate-900 mt-1 tabular-nums">৳<span id="roi-kpi-aov">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5">Average Order Value</div>
        </div>

        <div class="bg-white p-3.5 rounded-2xl border border-orange-200/70 shadow-sm border-l-4 border-l-emerald-600 min-w-0">
            <div class="text-[11px] font-bold text-slate-500 truncate">💎 ইউনিক ক্রেতা</div>
            <div class="text-base sm:text-lg font-black text-teal-700 mt-1 tabular-nums"><span id="roi-kpi-unique">0</span> জন</div>
            <div class="text-[11px] text-slate-400 mt-0.5">নতুন গ্রাহক ভিত্তি</div>
        </div>
    </div>

    <!-- Daily Breakdown & Ad Spend Ledger -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <!-- Daily Trend Table (4 Cols) -->
        <div class="xl:col-span-5 bg-white p-4 rounded-2xl border border-orange-200/70 shadow-sm space-y-3">
            <div class="font-bold text-slate-900 text-sm flex flex-wrap items-center justify-between gap-1.5">
                <span>📈 দৈনিক খরচ বনাম বিক্রি (Daily Trend)</span>
                <span class="text-[10px] text-slate-400 font-normal">সর্বশেষ ৩১ দিন</span>
            </div>
            <!-- Mobile & Tablet Cards (< lg) -->
            <div id="roi-daily-mobile" class="lg:hidden space-y-2 max-h-96 overflow-y-auto">
                <div class="p-4 text-center text-xs text-slate-400 font-bold"><i class="fa-solid fa-spinner fa-spin text-orange-500 mr-1.5"></i>ডেটা লোড হচ্ছে...</div>
            </div>
            <div class="hidden lg:block overflow-x-auto max-h-96 border border-orange-100 rounded-xl">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-orange-50/70 text-orange-900 font-bold border-b border-orange-100 sticky top-0">
                        <tr>
                            <th class="p-2.5">তারিখ</th>
                            <th class="p-2.5">অর্ডার</th>
                            <th class="p-2.5">অ্যাড খরচ ($ / ৳)</th>
                            <th class="p-2.5">বিক্রি (৳)</th>
                        </tr>
                    </thead>
                    <tbody id="roi-daily-tbody" class="divide-y divide-slate-100">
                        <tr><td colspan="4" class="p-6 text-center text-slate-400 font-bold"><i class="fa-solid fa-spinner fa-spin text-orange-500 mr-1.5"></i>ডেটা লোড হচ্ছে...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ad Spend Spreadsheet Ledger Table (7 Cols) -->
        <div class="xl:col-span-7 bg-white p-4 rounded-2xl border border-orange-200/70 shadow-sm space-y-3">
            <div class="font-bold text-slate-900 text-sm flex flex-wrap items-center justify-between gap-1.5">
                <span>📜 স্প্রেডশিট খরচ লেজার (Costing Ledger)</span>
                <span class="text-[11px] text-slate-500 font-medium">ডলার, রেট ও কর্মীভিত্তিক তালিকা</span>
            </div>
            <!-- Mobile & Tablet Cards (< lg) -->
            <div id="roi-spend-mobile" class="lg:hidden space-y-2 max-h-96 overflow-y-auto">
                <div class="p-4 text-center text-xs text-slate-400 font-bold"><i class="fa-solid fa-spinner fa-spin text-orange-500 mr-1.5"></i>অ্যাড খরচ লোড হচ্ছে...</div>
            </div>
            <div class="hidden lg:block overflow-x-auto max-h-96 border border-orange-100 rounded-xl">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b sticky top-0">
                        <tr>
                            <th class="p-2.5">তারিখ</th>
                            <th class="p-2.5">কর্মী</th>
                            <th class="p-2.5">চ্যানেল / পেজ</th>
                            <th class="p-2.5">ডলারে ($)</th>
                            <th class="p-2.5">টাকায় (৳)</th>
                            <th class="p-2.5">ক্যাম্পেইন</th>
                            <th class="p-2.5 text-center">মুছুন</th>
                        </tr>
                    </thead>
                    <tbody id="roi-spend-tbody" class="divide-y divide-slate-100">
                        <tr><td colspan="7" class="p-6 text-center text-slate-400 font-bold"><i class="fa-solid fa-spinner fa-spin text-orange-500 mr-1.5"></i>অ্যাড খরচ লোড হচ্ছে...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/marketing_roi_modal.php'; ?>
