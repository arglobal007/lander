<?php
declare(strict_types=1);

/**
 * Component: Pathao Merchant Parity Sub-Views
 * Invoices, Stores, Requests (Return/Schedule/No-Entry), Coverage & Price Calculator, Order Detail Modal.
 * Strictly < 190 lines (Rule 3 Compliant).
 */
?>
<!-- 1. Invoices & Payments Section -->
<div id="ptSecInvoices" class="hidden space-y-4">
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
            <div>
                <h2 class="text-lg font-black text-gray-900"><i class="fa-solid fa-file-invoice-dollar text-[#EA0029] mr-1.5"></i> Pathao Invoices &amp; Payouts</h2>
                <p class="text-xs text-gray-500">সকল পেমেন্ট ইনভয়েস, কুরিয়ার চার্জ ও নেট রিসিভেবল হিসাব (সরাসরি পাঠাও OMS থেকে)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="ptInvTypeFilter" onchange="MerchantParity.loadInvoices(1)" class="px-3 py-1.5 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700">
                    <option value="all">সব ইনভয়েস (All)</option>
                    <option value="paid">শুধু Paid</option>
                    <option value="unpaid">শুধু Unpaid</option>
                </select>
                <button type="button" onclick="MerchantParity.exportInvoicesCsv()" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer"><i class="fa-solid fa-file-csv mr-1"></i> CSV</button>
                <button type="button" onclick="MerchantParity.loadInvoices(1)" class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold cursor-pointer"><i class="fa-solid fa-arrows-rotate mr-1"></i> রিফ্রেশ</button>
            </div>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><span class="text-[10px] font-bold text-slate-500 uppercase block">Total Collected</span><span id="ptInvCollected" class="text-lg font-black font-mono text-slate-900">৳0</span></div>
            <div class="p-3 rounded-xl bg-rose-50 border border-rose-200"><span class="text-[10px] font-bold text-rose-700 uppercase block">Total Fee</span><span id="ptInvFee" class="text-lg font-black font-mono text-rose-700">৳0</span></div>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><span class="text-[10px] font-bold text-emerald-700 uppercase block">Total Received</span><span id="ptInvReceived" class="text-lg font-black font-mono text-emerald-700">৳0</span></div>
            <div class="p-3 rounded-xl bg-blue-50 border border-blue-200"><span class="text-[10px] font-bold text-blue-700 uppercase block">Total Receivable</span><span id="ptInvReceivable" class="text-lg font-black font-mono text-blue-700">৳0</span></div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 font-bold uppercase text-[10px] border-b">
                    <tr><th class="p-3">Invoice ID</th><th class="p-3">তারিখ ও সময়</th><th class="p-3 font-mono text-right">Collected</th><th class="p-3 font-mono text-right">Delivery Fee</th><th class="p-3 font-mono text-right">Discount / Net Fee</th><th class="p-3 font-mono text-right">Receivable</th><th class="p-3 text-center">স্ট্যাটাস</th></tr>
                </thead>
                <tbody id="ptInvoicesBody" class="divide-y divide-gray-100 font-mono">
                    <tr><td colspan="7" class="p-6 text-center text-gray-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="ptInvPagination" class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-gray-600 pt-1"></div>
    </div>
</div>

<!-- 2. Stores Section -->
<div id="ptSecStores" class="hidden space-y-4">
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 space-y-4">
        <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-gray-900"><i class="fa-solid fa-store text-[#EA0029] mr-1.5"></i> Pathao Pickup &amp; Return Stores</h2>
                <p class="text-xs text-gray-500">আপনার পাঠাও অ্যাকাউন্টের সকল সক্রিয় স্টোর ও ডিফল্ট পিকআপ সেটিংস</p>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 font-bold uppercase text-[10px] border-b">
                    <tr><th class="p-3">Store ID</th><th class="p-3">স্টোরের নাম</th><th class="p-3">ঠিকানা</th><th class="p-3">হাব</th><th class="p-3 text-right">অ্যাকশন</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($ptStores as $st): $sid = (string)($st['store_id'] ?? ''); $isDef = ($sid === $activeStoreId); ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 font-mono font-black text-gray-900">#<?= htmlspecialchars($sid) ?></td>
                            <td class="p-3 font-bold text-gray-800"><?= htmlspecialchars((string)($st['store_name'] ?? '')) ?> <?= $isDef ? '<span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">DEFAULT</span>' : '' ?></td>
                            <td class="p-3 text-gray-600"><?= htmlspecialchars((string)($st['store_address'] ?? '')) ?></td>
                            <td class="p-3 font-mono text-gray-500">Hub #<?= (int)($st['hub_id'] ?? 0) ?></td>
                            <td class="p-3 text-right space-x-1">
                                <button type="button" onclick="MerchantParity.switchStore('<?= htmlspecialchars($sid) ?>')" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-[#EA0029] font-bold text-[11px] cursor-pointer">ড্যাশবোর্ডে দেখুন</button>
                                <button type="button" onclick="MerchantParity.setDefaultStore('<?= htmlspecialchars($sid) ?>')" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] cursor-pointer">ডিফল্ট করুন</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3. Requests (Return / Schedule / No-Entry) -->
<div id="ptSecRequests" class="hidden space-y-4">
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <h2 class="text-lg font-black text-gray-900"><i class="fa-solid fa-bell text-[#EA0029] mr-1.5"></i> Pathao Requests &amp; No-Entry Queue</h2>
            <div class="flex items-center gap-1.5 text-xs">
                <button type="button" onclick="MerchantParity.loadRequests('return')" class="pt-req-tab px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white cursor-pointer" data-req="return">Return Requested</button>
                <button type="button" onclick="MerchantParity.loadRequests('schedule')" class="pt-req-tab px-3 py-1.5 rounded-xl font-bold bg-gray-100 text-gray-700 cursor-pointer" data-req="schedule">Schedule Delivery</button>
                <button type="button" onclick="MerchantParity.loadRequests('no_entry')" class="pt-req-tab px-3 py-1.5 rounded-xl font-bold bg-gray-100 text-gray-700 cursor-pointer" data-req="no_entry">No Entry Orders</button>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600 font-bold uppercase text-[10px] border-b">
                    <tr><th class="p-3">Consignment ID</th><th class="p-3">গ্রাহক ও ফোন</th><th class="p-3">কারণ / নোট</th><th class="p-3">তারিখ</th><th class="p-3 text-right">অ্যাকশন</th></tr>
                </thead>
                <tbody id="ptRequestsBody" class="divide-y divide-gray-100">
                    <tr><td colspan="5" class="p-6 text-center text-gray-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 4. Coverage Area & Live Price Calculator -->
<div id="ptSecCoverage" class="hidden space-y-4">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 space-y-3 text-xs">
            <h3 class="text-base font-black text-gray-900"><i class="fa-solid fa-map-location-dot text-[#EA0029] mr-1.5"></i> ৬৪ জেলা কভারেজ এরিয়া এক্সপ্লোরার</h3>
            <div class="space-y-2.5">
                <div><label class="font-bold text-gray-700 block mb-1">জেলা / সিটি</label><select id="covCitySelect" onchange="MerchantParity.loadZones(this.value)" class="w-full rounded-xl border border-gray-300 px-3 py-2 font-bold"></select></div>
                <div><label class="font-bold text-gray-700 block mb-1">জোন</label><select id="covZoneSelect" onchange="MerchantParity.loadAreas(this.value)" class="w-full rounded-xl border border-gray-300 px-3 py-2 font-bold"></select></div>
                <div><label class="font-bold text-gray-700 block mb-1">এরিয়া তালিকা</label><div id="covAreasBox" class="p-3 rounded-xl bg-gray-50 border border-gray-200 max-h-48 overflow-y-auto flex flex-wrap gap-1.5 text-[11px] text-gray-700">সিটি ও জোন নির্বাচন করুন...</div></div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 space-y-3 text-xs">
            <h3 class="text-base font-black text-gray-900"><i class="fa-solid fa-calculator text-[#EA0029] mr-1.5"></i> লাইভ ডেলিভারি চার্জ ক্যালকুলেটর</h3>
            <div class="grid grid-cols-2 gap-2.5">
                <div><label class="font-bold text-gray-700 block mb-1">ওজন (KG)</label><input type="number" id="calcWeight" value="0.5" min="0.5" step="0.5" class="w-full rounded-xl border border-gray-300 px-3 py-2 font-bold"></div>
                <div><label class="font-bold text-gray-700 block mb-1">ডেলিভারি টাইপ</label><select id="calcDelType" class="w-full rounded-xl border border-gray-300 px-3 py-2 font-bold"><option value="48">Normal (48h)</option><option value="12">On Demand (12h)</option></select></div>
            </div>
            <button type="button" onclick="MerchantParity.calculatePrice()" class="w-full py-2.5 rounded-xl bg-[#EA0029] hover:bg-[#c90023] text-white font-black cursor-pointer">ডেলিভারি চার্জ হিসাব করুন</button>
            <div id="calcPriceResult" class="hidden p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 font-bold"></div>
        </div>
    </div>
</div>

<!-- 5. Order Detail Modal -->
<div id="modalPtOrderDetail" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl border border-gray-200 space-y-4 text-xs">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="text-base font-black text-gray-900"><i class="fa-solid fa-box text-[#EA0029] mr-1.5"></i> পাঠাও অর্ডার ডিটেইল</h3>
            <button type="button" onclick="document.getElementById('modalPtOrderDetail').classList.add('hidden')" class="text-gray-400 hover:text-gray-700 cursor-pointer"><i class="fa-solid fa-xmark text-base"></i></button>
        </div>
        <div id="ptOrderDetailBody" class="space-y-3">লোড হচ্ছে...</div>
    </div>
</div>
