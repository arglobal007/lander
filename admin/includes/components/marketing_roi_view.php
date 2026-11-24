<?php
declare(strict_types=1);

/**
 * Sector 6: Marketing ROI & Multi-Asset Ad Spend Command Center View
 * Strictly < 250 lines (FAANG Modular Standard).
 */
?>
<div class="space-y-5" id="roi-root">
    <!-- Top Header & Filter Bar -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-bullhorn"></i> Marketing ROI & Multi-Asset Costing Hub
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                বিজ্ঞাপন খরচ (Ad Spend) ও ROI কমান্ড সেন্টার
            </h1>
            <p class="text-xs text-slate-500 font-medium">কর্মীভিত্তিক ওয়েবসাইট ল্যান্ডিং পেজ ও ফেসবুক পেজ ডলার খরচ, ROAS রিটার্ন ও স্প্রেডশিট লেজার।</p>
        </div>

        <!-- Global Filter Toolbar -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Preset Pills -->
            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-[11px] font-bold text-slate-600 gap-1">
                <button type="button" onclick="MarketingRoi.setPreset('today')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="pill-today">আজকে</button>
                <button type="button" onclick="MarketingRoi.setPreset('yesterday')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="pill-yesterday">গতকাল</button>
                <button type="button" onclick="MarketingRoi.setPreset('last_7_days')" class="px-2.5 py-1 rounded-lg hover:bg-white transition" id="pill-last_7_days">৭ দিন</button>
                <button type="button" onclick="MarketingRoi.setPreset('this_month')" class="px-2.5 py-1 rounded-lg bg-white text-blue-700 shadow-sm transition" id="pill-this_month">এই মাস</button>
            </div>

            <!-- Date Range -->
            <div class="flex items-center gap-1.5 text-xs bg-slate-50 p-1.5 rounded-xl border border-slate-200">
                <label for="roi-date-from" class="sr-only">শুরুর তারিখ</label>
                <input type="date" id="roi-date-from" name="roi_date_from" aria-label="শুরুর তারিখ" value="<?php echo date('Y-m-01'); ?>" onchange="MarketingRoi.reload()" class="rounded-lg border border-slate-300 p-1 font-bold text-slate-700 text-xs">
                <span class="text-slate-400 font-bold">হতে</span>
                <label for="roi-date-to" class="sr-only">শেষ তারিখ</label>
                <input type="date" id="roi-date-to" name="roi_date_to" aria-label="শেষ তারিখ" value="<?php echo date('Y-m-d'); ?>" onchange="MarketingRoi.reload()" class="rounded-lg border border-slate-300 p-1 font-bold text-slate-700 text-xs">
            </div>

            <!-- Employee Filter Dropdown -->
            <label for="roi-filter-employee" class="sr-only">কর্মী ফিল্টার</label>
            <select id="roi-filter-employee" name="roi_filter_employee" aria-label="কর্মী ফিল্টার" onchange="MarketingRoi.reload()" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-2">
                <option value="">👤 সকল কর্মী</option>
            </select>

            <!-- Channel Filter Dropdown -->
            <label for="roi-filter-channel" class="sr-only">চ্যানেল ফিল্টার</label>
            <select id="roi-filter-channel" name="roi_filter_channel" aria-label="চ্যানেল ফিল্টার" onchange="MarketingRoi.reload()" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-2">
                <option value="">🎯 সকল চ্যানেল</option>
                <option value="landing_page">🌐 ওয়েবসাইট ল্যান্ডিং পেজ</option>
                <option value="facebook_page">📱 ফেসবুক পেজ</option>
            </select>

            <!-- Daily Hishab Ledger Link -->
            <a href="daily_hishab.php" class="px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-extrabold shadow-2xs transition flex items-center gap-1.5" title="প্রতিদিনের বিজ্ঞাপন ও অর্ডার খাতা">
                <i class="fa-solid fa-book-open"></i> দৈনিক খাতা
            </a>

            <!-- New Entry Button -->
            <button type="button" onclick="MarketingRoi.openSpendModal()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> কস্টিং এন্ট্রি যোগ করুন
            </button>
        </div>
    </div>

    <!-- 6 KPI Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-blue-500">
            <div class="text-[11px] font-bold text-blue-700">📢 মোট অ্যাড খরচ</div>
            <div class="text-xl font-black text-slate-900 mt-1">৳<span id="roi-kpi-spend">0</span></div>
            <div class="text-[11px] text-blue-600 font-extrabold mt-0.5">$<span id="roi-kpi-spend-usd">0.00</span> USD</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-emerald-500">
            <div class="text-[11px] font-bold text-emerald-700">💰 মোট সেলস ভ্যালু</div>
            <div class="text-xl font-black text-emerald-700 mt-1">৳<span id="roi-kpi-revenue">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5"><span id="roi-kpi-orders">0</span> টি অর্ডার</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-indigo-500">
            <div class="text-[11px] font-bold text-indigo-700">⚡ ROAS রিটার্ন</div>
            <div class="text-xl font-black text-indigo-700 mt-1"><span id="roi-kpi-roas">0.00</span>x</div>
            <div class="text-[11px] text-slate-400 mt-0.5">৳১ খরচে বিক্রয়</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-amber-500">
            <div class="text-[11px] font-bold text-amber-700">🎯 CPA (অর্ডার খরচ)</div>
            <div class="text-xl font-black text-amber-700 mt-1">৳<span id="roi-kpi-cpa">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5">প্রতি অর্ডারে খরচ</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-purple-500">
            <div class="text-[11px] font-bold text-purple-700">🛒 AOV (গড় বাস্কেট)</div>
            <div class="text-xl font-black text-purple-700 mt-1">৳<span id="roi-kpi-aov">0</span></div>
            <div class="text-[11px] text-slate-400 mt-0.5">Average Order Value</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm border-t-4 border-t-teal-500">
            <div class="text-[11px] font-bold text-teal-700">💎 ইউনিক ক্রেতা</div>
            <div class="text-xl font-black text-teal-700 mt-1"><span id="roi-kpi-unique">0</span> জন</div>
            <div class="text-[11px] text-slate-400 mt-0.5">নতুন গ্রাহক ভিত্তি</div>
        </div>
    </div>

    <!-- Daily Breakdown & Ad Spend Ledger -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <!-- Daily Trend Table (4 Cols) -->
        <div class="xl:col-span-5 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="font-bold text-slate-900 text-sm flex items-center justify-between">
                <span>📈 দৈনিক খরচ বনাম বিক্রি (Daily Trend)</span>
                <span class="text-[10px] text-slate-400 font-normal">সর্বশেষ ৩১ দিন</span>
            </div>
            <div class="overflow-x-auto max-h-96 border rounded-xl">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b sticky top-0">
                        <tr>
                            <th class="p-2.5">তারিখ</th>
                            <th class="p-2.5">অর্ডার</th>
                            <th class="p-2.5">অ্যাড খরচ ($ / ৳)</th>
                            <th class="p-2.5">বিক্রি (৳)</th>
                        </tr>
                    </thead>
                    <tbody id="roi-daily-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>

        <!-- Ad Spend Spreadsheet Ledger Table (7 Cols) -->
        <div class="xl:col-span-7 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
            <div class="font-bold text-slate-900 text-sm flex items-center justify-between">
                <span>📜 স্প্রেডশিট খরচ লেজার (Costing Ledger)</span>
                <span class="text-[11px] text-slate-500">ডলার, রেট ও কর্মীভিত্তিক তালিকা</span>
            </div>
            <div class="overflow-x-auto max-h-96 border rounded-xl">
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
                    <tbody id="roi-spend-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/marketing_roi_modal.php'; ?>
