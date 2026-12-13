<?php
declare(strict_types=1);

/**
 * Sector 4: Shared Daily Desk & Payout Ledger View (Admin & Employee)
 * Strictly < 260 lines.
 */
$isAdminDesk = !empty($isAdminDailyDesk);
$apiDesk = $isAdminDesk ? 'api_daily_desk.php' : '../admin/api_daily_desk.php';
$employeesList = $deskEmployees ?? [];
?>
<div class="space-y-5" id="daily-desk-root" data-api="<?php echo htmlspecialchars($apiDesk); ?>" data-admin="<?php echo $isAdminDesk ? '1' : '0'; ?>">
    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-clipboard-check"></i> Daily Operations & Resolution Desk
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-slate-100">
                <?php echo $isAdminDesk ? 'দৈনিক অপারেশনাল ডেস্ক — ক্যানসেল ও রিটার্ন রিকভারি' : 'আমার ডেইলি ওয়ার্কডেস্ক ও কমিশন লেজার'; ?>
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">প্রতিদিনের ক্যানসেল ও রিটার্ন পার্সেল আলাদা তালিকায়—আজকের ইস্যু আজই সমাধান ও রিকভার করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="DailyDesk.reload()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-rotate"></i> রিফ্রেশ করুন
            </button>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
        <div onclick="DailyDesk.filterScope('today')" class="cursor-pointer bg-white dark:bg-slate-900 hover:border-rose-400 dark:hover:border-rose-500 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="text-xs font-bold text-rose-700 dark:text-rose-400">📋 আজকের মোট কেস</div>
            <div class="text-2xl font-black text-slate-900 dark:text-slate-100 mt-1" id="dd-kpi-today-total">0</div>
        </div>
        <div onclick="DailyDesk.filterStatus('open')" class="cursor-pointer bg-white dark:bg-slate-900 hover:border-amber-400 dark:hover:border-amber-500 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="text-xs font-bold text-amber-700 dark:text-amber-400">⏳ সমাধান বাকি (Open)</div>
            <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1" id="dd-kpi-today-open">0</div>
        </div>
        <div onclick="DailyDesk.filterStatus('resolved')" class="cursor-pointer bg-white dark:bg-slate-900 hover:border-emerald-400 dark:hover:border-emerald-500 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="text-xs font-bold text-emerald-700 dark:text-emerald-400">✅ আজ সমাধান হয়েছে</div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1" id="dd-kpi-today-resolved">0</div>
        </div>
        <div onclick="DailyDesk.filterScope('backlog')" class="cursor-pointer bg-white dark:bg-slate-900 hover:border-indigo-400 dark:hover:border-indigo-500 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="text-xs font-bold text-indigo-700 dark:text-indigo-400">📂 পূর্বের ব্যাকলগ কেস</div>
            <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1" id="dd-kpi-backlog">0</div>
        </div>
    </div>

    <!-- Cases List Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
            <div class="flex flex-wrap gap-1.5" id="dd-scope-tabs">
                <button type="button" data-scope="today" onclick="DailyDesk.filterScope('today')" class="dd-scope-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-rose-600 text-white shadow-sm">
                    📅 আজকের কেস
                </button>
                <button type="button" data-scope="backlog" onclick="DailyDesk.filterScope('backlog')" class="dd-scope-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-750">
                    📂 অসমাপ্ত ব্যাকলগ
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto" role="search">
                <label for="dd-kind-filter" class="sr-only">কেসের ধরন ফিল্টার</label>
                <select id="dd-kind-filter" name="dd_kind_filter" aria-label="কেসের ধরন ফিল্টার" onchange="DailyDesk.reload()" class="flex-1 sm:flex-none rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 sm:px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                    <option value="all">সব ধরন (All Kinds)</option>
                    <option value="cancel">❌ ক্যানসেল অর্ডার</option>
                    <option value="return">↩️ রিটার্ন পার্সেল</option>
                    <option value="on_hold">⏸️ অন-হোল্ড অর্ডার</option>
                </select>

                <label for="dd-status-filter" class="sr-only">কেসের স্ট্যাটাস ফিল্টার</label>
                <select id="dd-status-filter" name="dd_status_filter" aria-label="কেসের স্ট্যাটাস ফিল্টার" onchange="DailyDesk.reload()" class="flex-1 sm:flex-none rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 sm:px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                    <option value="all">সব স্ট্যাটাস</option>
                    <option value="open">⏳ সমাধান বাকি (Open)</option>
                    <option value="resolved">✅ সমাধান সম্পন্ন (Resolved)</option>
                </select>

                <div class="relative w-full sm:w-auto">
                    <label for="dd-search-input" class="sr-only">অর্ডার #, নাম বা ফোন নম্বর দিয়ে খুঁজুন</label>
                    <input type="text" id="dd-search-input" name="dd_search" autocomplete="off" aria-label="অর্ডার #, নাম বা ফোন নম্বর দিয়ে খুঁজুন" oninput="DailyDesk.debouncedReload()" placeholder="অর্ডার #, নাম বা ফোন..." class="w-full sm:w-56 pl-8 pr-3 py-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 text-xs">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 dark:text-slate-500 text-xs"></i>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="w-full text-xs text-left" style="table-layout:fixed">
                <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 uppercase font-bold border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-2 py-2.5" style="width:12%">তারিখ ও ধরন</th>
                        <th class="px-2 py-2.5" style="width:15%">অর্ডার # ও পণ্য</th>
                        <th class="px-2 py-2.5" style="width:18%">গ্রাহক ও মোবাইল</th>
                        <th class="px-2 py-2.5" style="width:9%">টাকা</th>
                        <th class="px-2 py-2.5" style="width:15%">অবস্থা ও সমাধান</th>
                        <th class="px-2 py-2.5" style="width:12%">কর্মী</th>
                        <th class="px-2 py-2.5 text-right" style="width:19%">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="dd-cases-tbody" class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    <tr><td colspan="7" class="p-8 text-center text-slate-400 dark:text-slate-500">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Resolve Case Modal -->
<div id="dd-resolve-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">🛠️ কেস সমাধান ও নিষ্পত্তি</h3>
            <button type="button" onclick="DailyDesk.closeResolveModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <input type="hidden" id="dd-modal-case-id" value="">
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 font-bold border border-rose-200/60 dark:border-rose-800" id="dd-modal-order-label"></div>
            <div>
                <label for="dd-modal-resolution" class="block font-bold text-slate-700 dark:text-slate-300 mb-1">সমাধানের ধরন নির্বাচন করুন</label>
                <select id="dd-modal-resolution" name="dd_resolution" aria-label="সমাধানের ধরন নির্বাচন করুন" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2.5 font-bold text-slate-800 dark:text-slate-200">
                    <option value="reconfirmed">🎉 আলহামদুলিল্লাহ! গ্রাহককে বুঝিয়ে অর্ডার রিকনফার্ম করা হয়েছে</option>
                    <option value="recovered_discount">💰 বিশেষ ডিসকাউন্ট দিয়ে রাজি করানো হয়েছে</option>
                    <option value="exchange_arranged">🔄 সাইজ/কালার বা পণ্য পরিবর্তন করে রিসিভ করতে সম্মত</option>
                    <option value="confirmed_cancel">❌ কাস্টমার একেবারেই নিতে চান না — নিশ্চিত বাতিল</option>
                    <option value="courier_fault">🚚 কুরিয়ারের ভুলের কারণে রিটার্ন হয়েছে</option>
                    <option value="other">📝 অন্যান্য সমাধান</option>
                </select>
            </div>
            <div>
                <label for="dd-modal-note" class="block font-bold text-slate-700 dark:text-slate-300 mb-1">সমাধানের বিবরণ / বিস্তারিত নোট</label>
                <textarea id="dd-modal-note" name="dd_note" autocomplete="off" aria-label="সমাধানের বিবরণ / বিস্তারিত নোট" rows="3" placeholder="কীভাবে সমাধান করলেন বা কাস্টমার কী বললেন লিখুন..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 p-2.5"></textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="DailyDesk.closeResolveModal()" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">বাতিল</button>
            <button type="button" onclick="DailyDesk.submitResolve()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">💾 সমাধান সেভ করুন</button>
        </div>
    </div>
</div>
