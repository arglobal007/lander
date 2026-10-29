<?php
declare(strict_types=1);

/**
 * Sector 3: Shared Recall & Re-Engagement Board View (Admin & Employee)
 * Strictly < 250 lines.
 */
$isAdminView = !empty($isAdminRecallMode);
$apiEndpoint = $isAdminView ? 'api_recall.php' : '../admin/api_recall.php';
$employeesList = $recallEmployees ?? [];
?>
<div class="space-y-5" id="recall-center-root" data-api="<?php echo htmlspecialchars($apiEndpoint); ?>" data-admin="<?php echo $isAdminView ? '1' : '0'; ?>">
    <!-- Top Banner -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-phone-volume"></i> Customer Recall & Retention Engine
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">
                <?php echo $isAdminView ? 'কাস্টমার রিকল ও রি-অর্ডার কমান্ড সেন্টার' : 'আমার ডেইলি ফলোআপ ও রিকল ডেস্ক'; ?>
            </h1>
            <p class="text-sm text-slate-500">পুরাতন ডেলিভার্ড গ্রাহক, অন-হোল্ড এবং ক্যানসেল অর্ডারে নিয়মিত ফলোআপ কল করে পুনরায় অর্ডার (Repeat Sales) নিশ্চিত করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="RecallCenter.reload()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-rotate"></i> রিফ্রেশ করুন
            </button>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <div onclick="RecallCenter.filterStage('open')" class="cursor-pointer bg-white hover:border-amber-400 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-amber-700">🔔 ওপেন (কল বাকি)</div>
            <div class="text-2xl font-black text-amber-600 mt-1" id="rc-kpi-open">0</div>
        </div>
        <div onclick="RecallCenter.filterStage('working')" class="cursor-pointer bg-white hover:border-blue-400 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-blue-700">⏳ চলমান / কলব্যাক</div>
            <div class="text-2xl font-black text-blue-600 mt-1" id="rc-kpi-working">0</div>
        </div>
        <div onclick="RecallCenter.filterStage('reordered')" class="cursor-pointer bg-white hover:border-emerald-400 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-emerald-700">🛍️ পুনরায় অর্ডার করেছে</div>
            <div class="text-2xl font-black text-emerald-600 mt-1" id="rc-kpi-reordered">0</div>
        </div>
        <div onclick="RecallCenter.filterStage('done')" class="cursor-pointer bg-white hover:border-teal-400 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-teal-700">✅ আজ সম্পন্ন</div>
            <div class="text-2xl font-black text-teal-600 mt-1" id="rc-kpi-done-today">0</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-rose-700">⚠️ ওভারডিউ (Overdue)</div>
            <div class="text-2xl font-black text-rose-600 mt-1" id="rc-kpi-overdue">0</div>
        </div>
        <div onclick="RecallCenter.filterStage('all')" class="cursor-pointer bg-white hover:border-purple-400 p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-bold text-purple-700">📊 মোট রিকল টাস্ক</div>
            <div class="text-2xl font-black text-purple-700 mt-1" id="rc-kpi-total">0</div>
        </div>
    </div>

    <?php if ($isAdminView): ?>
    <!-- Admin Auto-Lead Generator & Round-Robin Distributor -->
    <div class="bg-gradient-to-r from-purple-50 via-indigo-50 to-white p-4 rounded-2xl border border-purple-200 shadow-sm flex flex-wrap items-end justify-between gap-3">
        <div class="space-y-1">
            <div class="text-xs font-extrabold text-purple-900 flex items-center gap-1.5">
                <i class="fa-solid fa-wand-magic-sparkles text-purple-600"></i> অটোমেটিক রিকল লিড জেনারেটর ও রাউন্ড-রবিন বণ্টন (Auto Recall Cadence)
            </div>
            <p class="text-[11px] text-slate-600">অর্ডার ডাটাবেজ থেকে স্বয়ংক্রিয়ভাবে পুরাতন গ্রাহক খুঁজে বের করে সকল অ্যাক্টিভ কর্মীর মাঝে সমান কোটায় ভাগ করে দিন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <div>
                <label for="rc-gen-bucket" class="block text-[10px] font-bold text-slate-500 mb-0.5">গ্রাহক সোর্স বাকেট</label>
                <select id="rc-gen-bucket" name="rc_gen_bucket" aria-label="গ্রাহক সোর্স বাকেট" class="rounded-xl border border-purple-300 bg-white px-3 py-2 font-bold text-slate-800">
                    <option value="delivered">✅ ডেলিভার্ড / রিপিট বায়ার (Delivered)</option>
                    <option value="on_hold">⏸️ অন-হোল্ড অর্ডার রিকভারি (On Hold)</option>
                    <option value="canceled">❌ ক্যানসেল/রিটার্ন উইন-ব্যাক (Canceled)</option>
                </select>
            </div>
            <div>
                <label for="rc-gen-days" class="block text-[10px] font-bold text-slate-500 mb-0.5">কত দিন আগের অর্ডার?</label>
                <select id="rc-gen-days" name="rc_gen_days" aria-label="কত দিন আগের অর্ডার?" class="rounded-xl border border-purple-300 bg-white px-3 py-2 font-bold text-slate-800">
                    <option value="0">যেকোনো দিন (সব যোগ্য গ্রাহক)</option>
                    <option value="3">৩+ দিন আগের</option>
                    <option value="7">৭+ দিন আগের</option>
                    <option value="14" selected>১৪+ দিন আগের</option>
                    <option value="30">৩০+ দিন আগের</option>
                </select>
            </div>
            <div>
                <label for="rc-gen-quota" class="block text-[10px] font-bold text-slate-500 mb-0.5">প্রতি কর্মীর ডেইলি কোটা</label>
                <input type="number" id="rc-gen-quota" name="rc_gen_quota" aria-label="প্রতি কর্মীর ডেইলি কোটা" value="25" min="1" max="200" class="w-24 rounded-xl border border-purple-300 bg-white px-3 py-2 font-bold text-slate-800">
            </div>
            <button type="button" onclick="RecallCenter.autoGenerate(this)" class="mt-4 px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-bolt"></i> লিড জেনারেট ও বণ্টন করুন
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter & Task Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <label for="rc-stage-filter" class="sr-only">রিকল স্টেজ ফিল্টার</label>
                <select id="rc-stage-filter" name="rc_stage_filter" aria-label="রিকল স্টেজ ফিল্টার" onchange="RecallCenter.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700">
                    <option value="all">সব স্টেজ (All Stages)</option>
                    <option value="open">🔔 ওপেন (Open)</option>
                    <option value="working">⏳ চলমান / কলব্যাক (Working)</option>
                    <option value="reordered">🛍️ পুনরায় অর্ডার করেছে (Reordered)</option>
                    <option value="done">✅ সম্পন্ন (Done)</option>
                    <option value="dnc">🚫 Do Not Call</option>
                </select>

                <?php if ($isAdminView): ?>
                <label for="rc-emp-filter" class="sr-only">কর্মী ফিল্টার</label>
                <select id="rc-emp-filter" name="rc_emp_filter" aria-label="কর্মী ফিল্টার" onchange="RecallCenter.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700">
                    <option value="all">সব কর্মী (All Staff)</option>
                    <?php foreach ($employeesList as $emp): ?>
                        <option value="<?php echo (int)$emp['id']; ?>"><?php echo htmlspecialchars((string)$emp['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>

            <div class="relative" role="search">
                <label for="rc-search-input" class="sr-only">নাম, মোবাইল বা আগের পণ্য খুঁজুন</label>
                <input type="text" id="rc-search-input" name="rc_search" autocomplete="off" aria-label="নাম, মোবাইল বা আগের পণ্য খুঁজুন" oninput="RecallCenter.debouncedReload()" placeholder="নাম, মোবাইল বা আগের পণ্য খুঁজুন..." class="w-64 pl-8 pr-3 py-2 rounded-xl border border-slate-300 text-xs">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-700 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="p-3">গ্রাহক ও মোবাইল</th>
                        <th class="p-3">পূর্বের অর্ডার ও পণ্য</th>
                        <th class="p-3">মোট খরচ ও বাকেট</th>
                        <th class="p-3">অ্যাসাইনড কর্মী</th>
                        <th class="p-3">স্টেজ ও শেষ নোট</th>
                        <th class="p-3 text-right">১-ক্লিক কল ও ফলোআপ অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="rc-tasks-tbody" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Log Outcome Modal -->
<div id="rc-outcome-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">📞 ফলোআপ কলের ফলাফল (Call Outcome)</h3>
            <button type="button" onclick="RecallCenter.closeOutcomeModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <input type="hidden" id="rc-modal-task-id" value="">
        <div class="space-y-3 text-xs">
            <div class="p-3 rounded-xl bg-purple-50 text-purple-900 font-bold" id="rc-modal-customer-label"></div>
            <div>
                <label for="rc-modal-outcome" class="block font-bold text-slate-700 mb-1">কলের ফলাফল নির্বাচন করুন</label>
                <select id="rc-modal-outcome" name="rc_modal_outcome" aria-label="কলের ফলাফল নির্বাচন করুন" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-bold text-slate-800">
                    <option value="reordered">🛍️ আলহামদুলিল্লাহ! পুনরায় অর্ডার করেছেন (Reordered)</option>
                    <option value="callback_15d">📅 পরে নিবেন / ১৫ দিন পর কল করতে বলেছেন</option>
                    <option value="no_answer">📵 কল ধরেননি (৩ দিন পর অটো-রিমাইন্ডার)</option>
                    <option value="switched_off">📴 নম্বর বন্ধ আছে (৩ দিন পর আবার চেষ্টা)</option>
                    <option value="completed">✅ কথা হয়েছে — আপাতত লাগবে না (৩০ দিন পর)</option>
                    <option value="dnc">🚫 বিরক্ত — আর কল করতে নিষেধ করেছেন (DNC)</option>
                </select>
            </div>
            <div>
                <label for="rc-modal-note" class="block font-bold text-slate-700 mb-1">কাস্টমারের মন্তব্য / স্পেশাল নোট</label>
                <textarea id="rc-modal-note" name="rc_modal_note" autocomplete="off" aria-label="কাস্টমারের মন্তব্য / স্পেশাল নোট" rows="3" placeholder="কাস্টমার কী বলেছেন সংক্ষেপে লিখুন..." class="w-full rounded-xl border border-slate-300 p-2.5"></textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="RecallCenter.closeOutcomeModal()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">বাতিল</button>
            <button type="button" onclick="RecallCenter.submitOutcome()" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold">💾 ফলাফল সেভ করুন</button>
        </div>
    </div>
</div>
