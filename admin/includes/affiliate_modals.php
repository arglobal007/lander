<?php
declare(strict_types=1);

/**
 * affiliate_modals.php - Partner Management, Payout Records & Order Ledger Drawer
 * Sub-view for affiliates_hub.php (FAANG Modular Rule 3)
 */
?>

<!-- Modal: Add / Edit Partner -->
<div id="modalPartner" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 id="partnerModalTitle" class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-handshake text-purple-600"></i> নতুন পার্টনার যুক্ত করুন
            </h4>
            <button type="button" onclick="document.getElementById('modalPartner').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="partnerForm" onsubmit="AffiliatesManager.handleSavePartner(event)" class="space-y-3 text-xs">
            <input type="hidden" id="partnerId" name="id" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="partnerName" class="block font-bold text-slate-700 mb-1">পার্টনারের নাম *</label>
                    <input type="text" id="partnerName" name="name" autocomplete="name" aria-label="পার্টনারের নাম" required placeholder="মোঃ শাকিল" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                </div>
                <div>
                    <label for="partnerPhone" class="block font-bold text-slate-700 mb-1">ফোন নম্বর *</label>
                    <input type="text" id="partnerPhone" name="phone" autocomplete="tel" aria-label="ফোন নম্বর" required placeholder="017xxxxxxxx" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-mono font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="partnerChannel" class="block font-bold text-slate-700 mb-1">চ্যানেল বা পেজের নাম</label>
                    <input type="text" id="partnerChannel" name="channel_name" autocomplete="off" aria-label="চ্যানেল বা পেজের নাম" placeholder="Shakil Vlogs" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
                <div>
                    <label for="partnerRefCode" class="block font-bold text-slate-700 mb-1">রেফারেল কোড *</label>
                    <input type="text" id="partnerRefCode" name="referral_code" autocomplete="off" aria-label="রেফারেল কোড" required placeholder="SHAKIL10" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 uppercase font-mono font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="partnerCommType" class="block font-bold text-slate-700 mb-1">কমিশনের ধরন</label>
                    <select id="partnerCommType" name="commission_type" aria-label="কমিশনের ধরন" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-medium">
                        <option value="flat">ফিক্সড টাকা (৳ / অর্ডার)</option>
                        <option value="percentage">পারসেন্টেজ (%)</option>
                    </select>
                </div>
                <div>
                    <label for="partnerCommRate" class="block font-bold text-slate-700 mb-1">কমিশন রেট</label>
                    <input type="number" step="0.5" id="partnerCommRate" name="commission_rate" aria-label="কমিশন রেট" required value="50" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="partnerPayChannel" class="block font-bold text-slate-700 mb-1">পেআউট মাধ্যম</label>
                    <select id="partnerPayChannel" name="payout_channel" aria-label="পেআউট মাধ্যম" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-medium">
                        <option value="bkash">bKash (বিকাশ)</option>
                        <option value="nagad">Nagad (নগদ)</option>
                        <option value="rocket">Rocket (রকেট)</option>
                        <option value="bank">Bank Transfer</option>
                    </select>
                </div>
                <div>
                    <label for="partnerPayAccount" class="block font-bold text-slate-700 mb-1">অ্যাকাউন্ট নম্বর</label>
                    <input type="text" id="partnerPayAccount" name="payout_account" autocomplete="off" aria-label="অ্যাকাউন্ট নম্বর" placeholder="017xxxxxxxx" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-mono">
                </div>
            </div>
            <button type="submit" class="w-full py-3 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-save"></i> <span>সংরক্ষণ করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Modal: Record Payout -->
<div id="modalPayout" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-money-bill-transfer text-emerald-600"></i> কমিশন পরিশোধ রেকর্ড
            </h4>
            <button type="button" onclick="document.getElementById('modalPayout').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-3 bg-purple-50 rounded-2xl text-xs space-y-1">
            <div class="text-slate-500">পার্টনার: <strong id="payoutPartnerName" class="text-slate-900"></strong></div>
            <div class="text-slate-500">অনুমোদিত বাকি: <strong id="payoutUnpaidDisplay" class="text-emerald-700 font-mono">৳0</strong> <span id="payoutAccount" class="text-slate-400 font-mono"></span></div>
        </div>
        <form id="payoutForm" onsubmit="AffiliatesManager.handlePayoutSubmit(event)" class="space-y-3 text-xs">
            <input type="hidden" id="payoutPartnerId" name="partner_id" value="">
            <input type="hidden" id="payoutChannel" name="payout_channel" value="bkash">
            <div>
                <label for="payoutAmount" class="block font-bold text-slate-700 mb-1">পরিশোধের পরিমাণ (৳) *</label>
                <input type="number" step="1" id="payoutAmount" name="amount" aria-label="পরিশোধের পরিমাণ" required class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold font-mono">
            </div>
            <div>
                <label for="payoutTrxId" class="block font-bold text-slate-700 mb-1">ট্রানজেকশন আইডি (TrxID) *</label>
                <input type="text" id="payoutTrxId" name="trx_id" autocomplete="off" aria-label="ট্রানজেকশন আইডি" required placeholder="BKASH-TRX-XXXX" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono font-bold uppercase">
            </div>
            <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-check-circle"></i> <span>পেআউট কনফার্ম করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Drawer: Commission Order Ledger -->
<div id="drawerLedger" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex justify-end hidden">
    <div class="bg-white w-full max-w-xl h-full p-6 shadow-2xl flex flex-col space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 id="ledgerDrawerTitle" class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-receipt text-purple-600"></i> অর্ডার কমিশন লেজার
            </h4>
            <button type="button" onclick="document.getElementById('drawerLedger').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="flex-1 overflow-x-auto overflow-y-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[10px] uppercase">
                    <tr>
                        <th class="p-2.5">অর্ডার</th>
                        <th class="p-2.5">গ্রাহক</th>
                        <th class="p-2.5 text-right">মোট (৳)</th>
                        <th class="p-2.5 text-right">কমিশন (৳)</th>
                        <th class="p-2.5 text-center">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody id="ledgerDrawerBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>document.addEventListener('keydown',function(e){if(e.key==='Escape'){['modalPartner','modalPayout','drawerLedger'].forEach(id=>document.getElementById(id)?.classList.add('hidden'));}});</script>
