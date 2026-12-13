<?php
declare(strict_types=1);

/**
 * Sector 2: Central Courier & Dispatch Hub Modular Sub-Panels
 * Ported from Misty Rani Shop (CourierNew, TrackPage, ApiTester, Ledger)
 * Strictly < 125 lines (FAANG modular architecture safe buffer).
 * 
 * @version 3.378.0
 */

// 1. Manual Parcel Entry Panel Component
require __DIR__ . '/courier/courier_hub_manual_entry_panel.php';
?>

<!-- 2. Live Tracking Panel -->
<div id="hub-tracking-panel" class="hidden bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
    <div class="border-b border-slate-100 pb-3">
        <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-magnifying-glass-location text-blue-600"></i> লাইভ কুরিয়ার পার্সেল ট্র্যাকিং (Realtime API Lookup)
        </h3>
        <p class="text-xs text-slate-500 mt-0.5"><?= !empty($isPathaoOnly) ? 'যেকোনো পার্সেলের Consignment ID দিয়ে Pathao সার্ভার থেকে লাইভ স্ট্যাটাস দেখুন।' : 'যেকোনো পার্সেলের Consignment ID দিয়ে Steadfast বা Pathao সার্ভার থেকে লাইভ স্ট্যাটাস দেখুন।' ?></p>
    </div>

    <form onsubmit="CourierHub.trackSingleParcel(event)" class="flex flex-wrap items-center gap-3 text-xs">
        <label for="track-input-cid" class="sr-only">Consignment ID বা Tracking Code</label>
        <input type="text" id="track-input-cid" name="tracking_code" autocomplete="off" aria-label="Consignment ID বা Tracking Code" required placeholder="Consignment ID বা Tracking Code দিন..." class="flex-1 min-w-[240px] rounded-xl border border-slate-300 px-4 py-2.5 font-bold text-slate-900 focus:border-blue-500 focus:outline-hidden">
        <label for="track-provider" class="sr-only">কুরিয়ার সিলেক্ট করুন</label>
        <select id="track-provider" name="tracking_provider" aria-label="কুরিয়ার সিলেক্ট করুন" class="rounded-xl border border-slate-300 px-3.5 py-2.5 font-bold text-slate-700 focus:outline-hidden">
            <option value="pathao">Pathao Aladdin</option>
            <option value="auto">Auto Detect Provider</option>
            <?php if (empty($isPathaoOnly)): ?>
            <option value="steadfast">Steadfast Courier</option>
            <?php endif; ?>
        </select>
        <button type="submit" id="btn-track-submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-xs transition flex items-center gap-2">
            <i class="fa-solid fa-magnifying-glass"></i> ট্র্যাক করুন
        </button>
    </form>

    <div id="track-result-box" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-600" id="track-res-provider">Provider</span>
            <span class="px-3 py-1 rounded-full text-xs font-black uppercase" id="track-res-badge">Status</span>
        </div>
        <div class="text-sm font-bold text-slate-900" id="track-res-details"></div>
        <pre class="text-[11px] bg-slate-900 text-emerald-400 p-3 rounded-lg overflow-x-auto" id="track-res-raw"></pre>
    </div>
</div>

<!-- 4. Ledger & Balance Panel -->
<div id="hub-ledger-panel" class="hidden space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
            <div class="text-xs font-bold text-emerald-700">মোট ডেলিভার্ড COD কালেকশন</div>
            <div class="text-2xl font-black text-emerald-900 mt-1">৳<span id="ledger-del-cod">0</span></div>
            <p class="text-[11px] text-emerald-700 mt-1">সফলভাবে গ্রাহকের হাতে পৌঁছে দেওয়া পার্সেলের মূল্য</p>
        </div>
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
            <div class="text-xs font-bold text-amber-700">আনুমানিক কুরিয়ার ডেলিভারি ও রিটার্ন চার্জ</div>
            <div class="text-2xl font-black text-amber-900 mt-1">৳<span id="ledger-fees">0</span></div>
            <p class="text-[11px] text-amber-700 mt-1">আসল কুরিয়ার ফি সেভ না থাকলে ডেলিভার্ড ৳৮০ ও রিটার্ন ৳৬০ ধরে আনুমানিক হিসাব</p>
        </div>
        <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200">
            <div class="text-xs font-bold text-indigo-700">নেট প্রাপ্য কুরিয়ার পেআউট (Net Balance)</div>
            <div class="text-2xl font-black text-indigo-900 mt-1">৳<span id="ledger-net">0</span></div>
            <p class="text-[11px] text-indigo-700 mt-1">কুরিয়ার চার্জ বাদে মার্চেন্ট একাউন্টে প্রাপ্য টাকা</p>
        </div>
    </div>

    <!-- Audit Logs Table -->
    <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
        <div class="bg-slate-100 px-4 py-2.5 font-bold text-xs text-slate-700 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <span>📜 সাম্প্রতিক কুরিয়ার ডিসপ্যাচ ও সিঙ্ক অডিট লগ (Latest 60 Events)</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="CourierHub.exportLedgerCsv()" class="px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-2xs transition">
                    <i class="fa-solid fa-file-csv mr-1"></i> CSV এক্সপোর্ট
                </button>
                <button type="button" onclick="CourierHub.reload()" class="text-orange-600 hover:text-orange-700 text-xs font-bold">
                    <i class="fa-solid fa-arrows-rotate"></i> রিফ্রেশ
                </button>
            </div>
        </div>
        <div class="overflow-x-auto max-h-96">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 border-b">
                    <tr>
                        <th class="p-2.5">সময়</th><th class="p-2.5">অর্ডার #</th><th class="p-2.5">গ্রাহক</th>
                        <th class="p-2.5">কুরিয়ার</th><th class="p-2.5">Consignment ID</th><th class="p-2.5">অ্যাকশন / স্ট্যাটাস</th><th class="p-2.5">অপারেটর</th>
                    </tr>
                </thead>
                <tbody id="hub-logs-tbody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>

<?php
// 3 & 5. Diagnostics Panel & Pathao Selection Modal Components
require __DIR__ . '/courier/courier_hub_diagnostics_modal.php';
?>
