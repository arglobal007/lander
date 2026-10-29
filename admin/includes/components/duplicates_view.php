<?php
declare(strict_types=1);

/**
 * Sector 5: Duplicate Circuit Breaker & Courier Dispute View
 * Strictly < 260 lines.
 */
?>
<div class="space-y-5" id="duplicates-root">
    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-shield-halved"></i> Fraud Detection & Dispute Center
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">
                সন্দেহ বক্স — ডুপ্লিকেট অর্ডার সার্কিট ব্রেকার ও কুরিয়ার ডিসপিউট
            </h1>
            <p class="text-sm text-slate-500">একই ক্রেতার একাধিকবার ক্লিক করা বা একাধিক ফানেল থেকে আসা ডুপ্লিকেট অর্ডার পাশাপাশি তুলনা করে যাচাই ও বাতিল করুন।</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="DuplicatesDesk.reload()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-rotate"></i> রিফ্রেশ করুন
            </button>
        </div>
    </div>

    <!-- Tabs: 1. Duplicate Comparator, 2. Courier Disputes -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <div class="flex gap-2">
                <button type="button" onclick="DuplicatesDesk.switchTab('duplicates')" id="tab-btn-duplicates" class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-600 text-white transition shadow-sm">
                    🔍 ডুপ্লিকেট জোড়া রিভিউ (<span id="dup-pairs-count">0</span>)
                </button>
                <button type="button" onclick="DuplicatesDesk.switchTab('disputes')" id="tab-btn-disputes" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                    ⚖️ কুরিয়ার ডিসপিউট সেন্টার
                </button>
            </div>
            <button type="button" onclick="DuplicatesDesk.openNewDisputeModal()" id="btn-new-dispute" class="hidden px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                <i class="fa-solid fa-plus"></i> নতুন কুরিয়ার অভিযোগ
            </button>
        </div>

        <!-- Panel 1: Duplicate Comparison Grid -->
        <div id="panel-duplicates" class="space-y-4">
            <div id="duplicate-pairs-container" class="space-y-4">
                <div class="p-8 text-center text-slate-400 font-medium">যাচাই হচ্ছে...</div>
            </div>
        </div>

        <!-- Panel 2: Courier Disputes Table -->
        <div id="panel-disputes" class="hidden space-y-4">
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-700 uppercase font-bold border-b border-slate-200">
                        <tr>
                            <th class="p-3">তারিখ</th>
                            <th class="p-3">CID / অর্ডার</th>
                            <th class="p-3">কুরিয়ার</th>
                            <th class="p-3">অভিযোগের ধরন</th>
                            <th class="p-3">টাকা</th>
                            <th class="p-3">অবস্থা</th>
                            <th class="p-3">নোট</th>
                            <th class="p-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody id="disputes-tbody" class="divide-y divide-slate-100 bg-white">
                        <tr><td colspan="8" class="p-6 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- New Dispute Modal -->
<div id="new-dispute-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="text-base font-bold text-slate-900">⚖️ নতুন কুরিয়ার ডিসপিউট</h3>
            <button type="button" onclick="DuplicatesDesk.closeNewDisputeModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="space-y-3 text-xs">
            <div>
                <label for="disp-cid" class="block font-bold text-slate-700 mb-1">Consignment ID / ট্র্যাকিং নম্বর</label>
                <input type="text" id="disp-cid" aria-label="Consignment ID / ট্র্যাকিং নম্বর" placeholder="e.g. SF-123456" class="w-full rounded-xl border border-slate-300 p-2 font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="disp-provider" class="block font-bold text-slate-700 mb-1">কুরিয়ার</label>
                    <select id="disp-provider" aria-label="কুরিয়ার" class="w-full rounded-xl border border-slate-300 p-2 font-bold">
                        <option value="steadfast">Steadfast</option>
                        <option value="pathao">Pathao</option>
                        <option value="redx">RedX</option>
                    </select>
                </div>
                <div>
                    <label for="disp-kind" class="block font-bold text-slate-700 mb-1">অভিযোগের ধরন</label>
                    <select id="disp-kind" aria-label="অভিযোগের ধরন" class="w-full rounded-xl border border-slate-300 p-2 font-bold">
                        <option value="lost">পার্সেল হারিয়ে গেছে (Lost)</option>
                        <option value="fake_delivery">ভুয়া ডেলিভারি মার্ক (Fake Delivery)</option>
                        <option value="cod_mismatch">COD টাকা কম দিয়েছে</option>
                        <option value="damaged">পণ্য ভেঙে গেছে (Damaged)</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="disp-amount" class="block font-bold text-slate-700 mb-1">দাবিকৃত টাকার পরিমাণ (৳)</label>
                <input type="number" id="disp-amount" aria-label="দাবিকৃত টাকার পরিমাণ (৳)" placeholder="0.00" class="w-full rounded-xl border border-slate-300 p-2 font-black">
            </div>
            <div>
                <label for="disp-note" class="block font-bold text-slate-700 mb-1">অভিযোগের বিস্তারিত নোট</label>
                <textarea id="disp-note" aria-label="অভিযোগের বিস্তারিত নোট" rows="3" placeholder="ঘটনা সংক্ষেপে লিখুন..." class="w-full rounded-xl border border-slate-300 p-2"></textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="DuplicatesDesk.closeNewDisputeModal()" class="px-4 py-2 rounded-xl border text-xs font-bold text-slate-600">বাতিল</button>
            <button type="button" onclick="DuplicatesDesk.submitDispute()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">অভিযোগ জমা দিন</button>
        </div>
    </div>
</div>
