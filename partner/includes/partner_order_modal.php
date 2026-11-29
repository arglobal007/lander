<?php
declare(strict_types=1);

/**
 * Component: Partner Order Details & Address Edit Modal
 * Modular Sub-Component for partner/orders.php (< 90 lines, Global Rule 3).
 */
?>
<div id="partnerOrderEditModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="w-full max-w-lg rounded-2xl p-6 bg-white border border-stone-200 shadow-2xl relative animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-stone-200">
            <div>
                <h3 class="text-sm font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-amber-500"></i>
                    গ্রাহক তথ্য ও ঠিকানা এডিট
                </h3>
                <span id="modalOrderNumber" class="text-xs font-mono text-amber-700 font-bold block mt-0.5">#---</span>
            </div>
            <button type="button" onclick="closePartnerOrderEdit()" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Ordered Items Preview Banner -->
        <div class="my-4 p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-xs">
            <div class="text-[11px] text-amber-800 font-bold mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-bag-shopping text-amber-600"></i> অর্ডারের ভেতরের পণ্য:
            </div>
            <div id="modalItemsSummary" class="text-amber-950 font-black leading-relaxed">---</div>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="update_order_details">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
            <input type="hidden" name="order_id" id="modalOrderId" value="0">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">গ্রাহকের নাম</label>
                <input type="text" name="customer_name" id="modalCustomerName" required
                       class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">মোবাইল নাম্বার</label>
                <input type="text" name="customer_phone" id="modalCustomerPhone" required
                       class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">ডেলিভারি ঠিকানা (জেলা, থানা সহ)</label>
                <textarea name="shipping_address" id="modalShippingAddress" rows="2" required
                          class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">কাস্টমার নোট / স্পেশাল নির্দেশনা (কালার, সাইজ ইত্যাদি)</label>
                <input type="text" name="notes" id="modalOrderNotes" placeholder="যেমন: নীল কালার / বিকেলে ডেলিভারি"
                       class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">মোট আদায়ের পরিমাণ (COD ৳)</label>
                <input type="number" step="1" name="total_amount" id="modalTotalAmount" required
                       class="w-full px-3 py-2 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-stone-200">
                <button type="button" onclick="closePartnerOrderEdit()" class="px-4 py-2 rounded-xl text-xs font-bold bg-stone-100 hover:bg-stone-200 text-slate-700 border border-stone-200">
                    বাতিল
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-xs flex items-center gap-1.5 active:scale-95">
                    <i class="fa-solid fa-floppy-disk"></i> সংরক্ষণ করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openPartnerOrderEdit(data) {
    if (!data) return;
    document.getElementById('modalOrderId').value = data.id || 0;
    document.getElementById('modalOrderNumber').textContent = data.order_number || ('#' + data.id);
    document.getElementById('modalCustomerName').value = data.customer_name || '';
    document.getElementById('modalCustomerPhone').value = data.customer_phone || '';
    document.getElementById('modalShippingAddress').value = data.shipping_address || '';
    document.getElementById('modalOrderNotes').value = data.notes || '';
    document.getElementById('modalTotalAmount').value = Math.round(data.total_amount || 0);
    document.getElementById('modalItemsSummary').textContent = data.items_summary || 'স্ট্যান্ডার্ড আইটেম';
    document.getElementById('partnerOrderEditModal').classList.remove('hidden');
}
function closePartnerOrderEdit() {
    document.getElementById('partnerOrderEditModal').classList.add('hidden');
}
</script>
