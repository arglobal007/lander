<?php
declare(strict_types=1);

/**
 * Multi-Warehouse Radar Modals & Drawers Component
 * Includes: New Warehouse Modal, Inter-Warehouse Transfer Modal, and Transfer Ledger Drawer.
 * @version 1.0.0
 */
?>
<!-- Modal: New Warehouse Location -->
<div id="modalWarehouse" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-warehouse text-indigo-600"></i> নতুন ওয়্যারহাউস ডিপো যোগ
            </h4>
            <button type="button" onclick="document.getElementById('modalWarehouse').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="whForm" onsubmit="WarehouseRadarManager.handleSaveWarehouse(event)" class="space-y-3 text-xs">
            <div>
                <label for="whNameInput" class="block font-bold text-slate-700 mb-1">গোডাউনের নাম *</label>
                <input type="text" id="whNameInput" name="name" autocomplete="off" aria-label="গোডাউনের নাম" required placeholder="উত্তরা ডিপো বা সিলেট হাব" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-bold">
            </div>
            <div>
                <label for="whCodeInput" class="block font-bold text-slate-700 mb-1">ইউনিক কোড *</label>
                <input type="text" id="whCodeInput" name="code" autocomplete="off" aria-label="ইউনিক কোড" required placeholder="WH-UTTARA" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono font-bold uppercase">
            </div>
            <div>
                <label for="whAddressInput" class="block font-bold text-slate-700 mb-1">ঠিকানা / লোকেশন</label>
                <input type="text" id="whAddressInput" name="address" autocomplete="street-address" aria-label="ঠিকানা বা লোকেশন" placeholder="রোড ৩, সেক্টর ৯, উত্তরা" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label for="whPhoneInput" class="block font-bold text-slate-700 mb-1">যোগাযোগ ফোন</label>
                <input type="text" id="whPhoneInput" name="phone" autocomplete="tel" aria-label="যোগাযোগ ফোন" placeholder="017XXXXXXXX" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
            </div>
            <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-save"></i> <span>গোডাউন সেভ করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Modal: Inter-Warehouse Stock Transfer -->
<div id="modalTransfer" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-arrow-right-arrow-left text-indigo-600"></i> আন্তঃগোডাউন স্টক ট্রান্সফার
            </h4>
            <button type="button" onclick="document.getElementById('modalTransfer').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="p-3 bg-indigo-50 rounded-2xl text-xs space-y-0.5">
            <div class="text-slate-500">পণ্য: <strong id="transferProdName" class="text-slate-900"></strong></div>
            <div class="text-slate-500">বর্তমান মোট স্টক: <strong id="transferMaxStock" class="text-indigo-700"></strong></div>
        </div>
        <form id="transferForm" onsubmit="WarehouseRadarManager.handleTransferSubmit(event)" class="space-y-3 text-xs">
            <input type="hidden" id="transferProdId" name="product_id" value="">
            <div>
                <label for="transferFromWh" class="block font-bold text-slate-700 mb-1">উৎস গোডাউন (From) *</label>
                <select id="transferFromWh" name="from_warehouse_id" aria-label="উৎস গোডাউন" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-bold"></select>
            </div>
            <div>
                <label for="transferToWh" class="block font-bold text-slate-700 mb-1">গন্তব্য গোডাউন (To) *</label>
                <select id="transferToWh" name="to_warehouse_id" aria-label="গন্তব্য গোডাউন" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-bold"></select>
            </div>
            <div>
                <label for="transferQty" class="block font-bold text-slate-700 mb-1">ট্রান্সফার পরিমাণ (পিস) *</label>
                <input type="number" id="transferQty" name="quantity" autocomplete="off" aria-label="ট্রান্সফার পরিমাণ" required min="1" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-bold font-mono">
            </div>
            <div>
                <label for="transferNotes" class="block font-bold text-slate-700 mb-1">নোট বা রেফারেন্স</label>
                <input type="text" id="transferNotes" name="notes" autocomplete="off" aria-label="নোট বা রেফারেন্স" placeholder="জরুরি কুরিয়ার সাপোর্টের জন্য" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> <span>ট্রান্সফার চালানে পাঠান</span>
            </button>
        </form>
    </div>
</div>

<!-- Drawer: Transfers Audit Ledger -->
<div id="drawerTransfers" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex justify-end hidden">
    <div class="bg-white w-full max-w-xl h-full p-6 shadow-2xl flex flex-col space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-truck-ramp-box text-indigo-600"></i> আন্তঃগোডাউন ট্রান্সফার লেজার
            </h4>
            <button type="button" onclick="document.getElementById('drawerTransfers').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="flex-1 overflow-x-auto overflow-y-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[10px] uppercase">
                    <tr>
                        <th class="p-2.5">চালান নং</th>
                        <th class="p-2.5">পণ্য ও রুট</th>
                        <th class="p-2.5 text-center">পরিমাণ</th>
                        <th class="p-2.5 text-center">স্ট্যাটাস</th>
                        <th class="p-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="transfersDrawerBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>document.addEventListener('keydown',function(e){if(e.key==='Escape'){['modalWarehouse','modalTransfer','drawerTransfers'].forEach(id=>document.getElementById(id)?.classList.add('hidden'));}});</script>
