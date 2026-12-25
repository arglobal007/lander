<?php
declare(strict_types=1);

/**
 * rto_advance_modal.php - Advance Payment Recording & Unlock Modal
 * Sub-view for admin/rto_radar.php (FAANG Modular Rule 3)
 */
?>

<!-- Modal: Record Advance Payment -->
<div x-show="advanceModalOpen" x-cloak @keydown.escape.window="advanceModalOpen = false" class="fixed inset-0 z-[80] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-200" @click.outside="advanceModalOpen = false">
        <div class="flex justify-between items-center pb-2 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-credit-card text-emerald-600"></i> অগ্রিম পেমেন্ট রেকর্ড
            </h3>
            <button @click="advanceModalOpen = false" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="text-xs text-slate-600 space-y-1 bg-slate-50 p-3 rounded-xl">
            <p>অর্ডার: <strong class="text-slate-900" x-text="'#' + (selectedOrder.order_number || selectedOrder.id)"></strong></p>
            <p>গ্রাহক: <strong class="text-slate-900" x-text="selectedOrder.customer_name + ' (' + selectedOrder.customer_phone + ')'"></strong></p>
        </div>
        <div class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="rtoAdvAmount" class="block text-xs font-bold text-slate-700 mb-1">টাকার পরিমাণ (৳)</label>
                    <input type="number" id="rtoAdvAmount" name="rto_adv_amount" aria-label="টাকার পরিমাণ" x-model="advanceForm.amount" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
                <div>
                    <label for="rtoAdvMethod" class="block text-xs font-bold text-slate-700 mb-1">মেথড</label>
                    <select id="rtoAdvMethod" name="rto_adv_method" aria-label="পেমেন্ট মেথড" x-model="advanceForm.method" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold focus:ring-2 focus:ring-orange-500 outline-none">
                        <option value="bkash">বিকাশ (bKash)</option>
                        <option value="nagad">নগদ (Nagad)</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="rtoAdvTrxId" class="block text-xs font-bold text-slate-700 mb-1">ট্রানজেকশন আইডি (TrxID) *</label>
                <input type="text" id="rtoAdvTrxId" name="rto_adv_trxid" autocomplete="off" aria-label="ট্রানজেকশন আইডি" x-model="advanceForm.trxid" placeholder="উদা: 9A8B7C6D5E" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold uppercase focus:ring-2 focus:ring-orange-500 outline-none">
            </div>
            <div>
                <label for="rtoAdvNotes" class="block text-xs font-bold text-slate-700 mb-1">মন্তব্য (ঐচ্ছিক)</label>
                <input type="text" id="rtoAdvNotes" name="rto_adv_notes" autocomplete="off" aria-label="মন্তব্য" x-model="advanceForm.notes" placeholder="উদা: গ্রাহক ফোনে নিশ্চিত করেছেন" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-orange-500 outline-none">
            </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button @click="advanceModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">বাতিল</button>
            <button @click="submitAdvance()" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">সংরক্ষণ ও ক্লিয়ার করুন</button>
        </div>
    </div>
</div>
