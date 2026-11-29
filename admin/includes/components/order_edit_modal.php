<?php
declare(strict_types=1);

/**
 * Admin Order Edit & Confirmation Modal Component
 * FAANG-Grade Architecture - Strictly < 250 lines
 */
?>
<!-- Admin Order Edit Modal -->
<div id="adminOrderEditModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs hidden z-50 items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[92vh] overflow-hidden shadow-2xl border border-gray-100 flex flex-col">
        <!-- Modal Header -->
        <div class="sticky top-0 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white px-5 py-3.5 flex justify-between items-center z-10 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center font-bold text-sm shadow-xs">
                    <i class="fa-solid fa-pen-to-square text-base"></i>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold" id="adminEditOrderTitle">Edit Order</h2>
                    <p class="text-[11px] text-amber-100 font-mono" id="adminEditOrderSubtitle">Loading order data...</p>
                </div>
            </div>
            <button type="button" onclick="closeAdminEditModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Form Body -->
        <form id="adminOrderEditForm" onsubmit="event.preventDefault(); saveAdminEditOrder();" class="overflow-y-auto p-4 sm:p-5 space-y-4 text-xs flex-1">
            <input type="hidden" id="adminEditOrderId" value="">

            <!-- Customer Details Card -->
            <div class="bg-slate-50/80 rounded-xl p-3.5 border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200/60 pb-2">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5 text-xs">
                        <i class="fa-solid fa-circle-user text-orange-500"></i> <span data-i18n="customer_info">Customer Information</span>
                    </span>
                    <span class="text-[10px] text-slate-500">Update based on call or customer request</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="adminEditCustomerName" class="block font-semibold text-slate-700 mb-1">Customer Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="adminEditCustomerName" name="customer_name" autocomplete="name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:ring-2 focus:ring-orange-400 focus:outline-none font-medium">
                    </div>
                    <div>
                        <label for="adminEditCustomerPhone" class="block font-semibold text-slate-700 mb-1">Phone Number <span class="text-rose-500">*</span></label>
                        <input type="tel" id="adminEditCustomerPhone" name="customer_phone" autocomplete="tel" required maxlength="14" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white font-mono focus:ring-2 focus:ring-orange-400 focus:outline-none font-bold">
                    </div>
                </div>
                <div>
                    <label for="adminEditShippingAddress" class="block font-semibold text-slate-700 mb-1">Delivery Address <span class="text-rose-500">*</span></label>
                    <textarea id="adminEditShippingAddress" name="shipping_address" autocomplete="street-address" rows="2" required class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:ring-2 focus:ring-orange-400 focus:outline-none font-medium leading-relaxed"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-0.5">
                    <div>
                        <label for="adminEditCustomerSize" class="block text-[10px] font-semibold text-slate-600 mb-0.5">Size (if any)</label>
                        <input type="text" id="adminEditCustomerSize" name="size" autocomplete="off" placeholder="e.g. XL / Free" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label for="adminEditCustomerColor" class="block text-[10px] font-semibold text-slate-600 mb-0.5">Color (if any)</label>
                        <input type="text" id="adminEditCustomerColor" name="color" autocomplete="off" placeholder="e.g. Blue / Black" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label for="adminEditCustomerNote" class="block text-[10px] font-semibold text-slate-600 mb-0.5">Special Note</label>
                        <input type="text" id="adminEditCustomerNote" name="note" autocomplete="off" placeholder="e.g. Call before delivery" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                </div>
            </div>

            <!-- Exchange Parcel Indicator & Return Notes Card -->
            <div class="bg-gradient-to-r from-purple-50/90 to-indigo-50/70 rounded-xl p-3 border border-purple-200/90 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" id="adminEditIsExchange" onchange="toggleAdminEditExchangeBox(this.checked)" class="rounded border-purple-400 text-purple-600 focus:ring-purple-500 h-4 w-4">
                        <span class="font-bold text-xs text-purple-950 flex items-center gap-1.5">
                            <i class="fa-solid fa-arrows-rotate text-purple-600"></i> এটি এক্সচেঞ্জ পার্সেল (Mark as Exchange Order)
                        </span>
                    </label>
                    <span id="adminEditExchangeBadge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-600 text-white shadow-2xs">
                        ⚠️ এক্সচেঞ্জ একটিভ
                    </span>
                </div>
                <div id="adminEditExchangeNoteBox" class="hidden space-y-1 pt-1">
                    <label for="adminEditExchangeNote" class="block text-[11px] font-semibold text-purple-900">
                        🔄 এক্সচেঞ্জ সংক্রান্ত নির্দেশনা (আগের কী ফেরত নেওয়া লাগবে):
                    </label>
                    <input type="text" id="adminEditExchangeNote" autocomplete="off" placeholder="যেমন: আগের L সাইজের বদলে XL দিন এবং আগের প্যাকেটটি ফেরত নিন..." class="w-full px-3 py-1.5 border border-purple-300 rounded-lg bg-white text-xs text-slate-800 focus:ring-2 focus:ring-purple-400 focus:outline-none">
                    <p class="text-[10px] text-purple-700 font-medium">কুরিয়ার স্টিকার ও রাইডার অ্যাপে এই নির্দেশনা বোল্ড টেক্সটে দেখা যাবে।</p>
                </div>
            </div>

            <!-- Dynamic Product Manager Card -->
            <div class="bg-amber-50/40 rounded-xl p-3.5 border border-amber-200/80 space-y-3">
                <div class="flex items-center justify-between border-b border-amber-200/60 pb-2">
                    <span class="font-bold text-amber-950 flex items-center gap-1.5 text-xs">
                        <i class="fa-solid fa-box-open text-orange-500"></i> Products & Pricing
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="addAdminEditManualItemRow()" class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg font-bold text-[11px] shadow-2xs flex items-center gap-1 transition cursor-pointer" title="কাস্টম নাম, সাইজ ও অ্যামাউন্ট লিখে আইটেম যোগ করুন">
                            <i class="fa-solid fa-pen-nib text-[9px]"></i> ➕ ম্যানুয়াল আইটেম
                        </button>
                        <button type="button" onclick="addAdminEditProductRow()" class="px-2.5 py-1 bg-white hover:bg-orange-50 text-orange-600 border border-orange-200 rounded-lg font-bold text-[11px] shadow-2xs flex items-center gap-1 transition cursor-pointer">
                            <i class="fa-solid fa-plus text-[9px]"></i> রেডি প্রোডাক্ট
                        </button>
                    </div>
                </div>

                <!-- Quick Preset Chips for Common Items -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-[11px]">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider shrink-0">কুইক চিপস:</span>
                    <button type="button" onclick="addAdminEditManualItemRow('প্যান্ট ডায়াপার', 'L', 1, 175)" class="px-2 py-0.5 rounded-full bg-orange-100 hover:bg-orange-200 text-orange-800 font-semibold shrink-0 transition cursor-pointer">🩲 প্যান্ট ডায়াপার (L)</button>
                    <button type="button" onclick="addAdminEditManualItemRow('ডিএলজি বাটন ডায়াপার', 'Free', 1, 200)" class="px-2 py-0.5 rounded-full bg-teal-100 hover:bg-teal-200 text-teal-800 font-semibold shrink-0 transition cursor-pointer">🔘 ডিএলজি বাটন</button>
                    <button type="button" onclick="addAdminEditManualItemRow('২ পিস ডায়াপার প্যাড', '', 1, 100)" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold shrink-0 transition cursor-pointer">🧻 ২ পিস প্যাড (৳১০০)</button>
                    <button type="button" onclick="addAdminEditManualItemRow('৩ পিস ডায়াপার প্যাড', '', 1, 150)" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold shrink-0 transition cursor-pointer">🧻 ৩ পিস প্যাড (৳১৫০)</button>
                    <button type="button" onclick="addAdminEditManualItemRow('', '', 1, 0)" class="px-2 py-0.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold shrink-0 transition cursor-pointer">✏️ কাস্টম</button>
                </div>

                <div id="adminEditProductRows" class="space-y-2">
                    <!-- Dynamic Product Rows Injected by JS -->
                </div>
            </div>

            <!-- Pricing, Delivery & Discount Adjustments -->
            <div class="bg-white rounded-xl p-3.5 border border-slate-200 space-y-3 shadow-2xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="adminEditShippingCharge" class="block font-semibold text-slate-700 mb-1">
                            <i class="fa-solid fa-truck text-indigo-500 mr-1"></i> Delivery Charge (৳)
                        </label>
                        <input type="number" id="adminEditShippingCharge" name="shipping_charge" autocomplete="off" value="60" min="0" oninput="recalcAdminEditOrderTotal()" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-bold text-slate-800 text-sm focus:ring-2 focus:ring-indigo-400">
                        <div class="flex gap-1 mt-1.5">
                            <button type="button" onclick="setAdminEditDeliveryFee(0)" class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 rounded text-[10px] font-semibold text-slate-700 cursor-pointer">Free (৳0)</button>
                            <button type="button" onclick="setAdminEditDeliveryFee(60)" class="px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 rounded text-[10px] font-semibold text-indigo-700 cursor-pointer">Dhaka (৳60)</button>
                            <button type="button" onclick="setAdminEditDeliveryFee(120)" class="px-2 py-0.5 bg-purple-50 hover:bg-purple-100 rounded text-[10px] font-semibold text-purple-700 cursor-pointer">Outside (৳120)</button>
                        </div>
                    </div>

                    <div>
                        <label for="adminEditDiscountAmount" class="block font-semibold text-slate-700 mb-1">
                            <i class="fa-solid fa-gift text-rose-500 mr-1"></i> Discount (৳)
                        </label>
                        <input type="number" id="adminEditDiscountAmount" name="discount" autocomplete="off" value="0" min="0" oninput="recalcAdminEditOrderTotal()" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-bold text-rose-600 text-sm focus:ring-2 focus:ring-rose-400">
                        <p class="text-[10px] text-slate-400 mt-1.5">Special call confirmation discount</p>
                    </div>

                    <div>
                        <label for="adminEditOrderStatus" class="block font-semibold text-slate-700 mb-1">
                            <i class="fa-solid fa-flag text-amber-500 mr-1"></i> Order Status
                        </label>
                        <select id="adminEditOrderStatus" name="status" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg font-bold bg-indigo-50 text-indigo-900 text-xs focus:ring-2 focus:ring-orange-400">
                            <option value="new">নিউ অর্ডার (New Order)</option>
                            <option value="processing" selected>কনফার্ম (Confirmed)</option>
                            <option value="on_hold">অন হোল্ড (On Hold)</option>
                            <option value="canceled">বাতিল (Cancelled)</option>
                        </select>
                    </div>
                </div>

                <!-- Final Real-time Calculation Summary -->
                <div class="bg-gradient-to-r from-orange-50 to-amber-50 p-3 rounded-xl border border-orange-200/80 flex flex-wrap justify-between items-center gap-2">
                    <div class="space-y-0.5">
                        <span class="text-[11px] text-slate-500 block">Subtotal: <strong id="adminEditSubtotalDisplay" class="text-slate-800">৳0</strong> | Delivery: <strong id="adminEditDeliveryDisplay" class="text-slate-800">+৳60</strong> | Discount: <strong id="adminEditDiscountDisplay" class="text-rose-600">-৳0</strong></span>
                        <span class="text-xs font-bold text-slate-800 block">Total Cash on Delivery (COD):</span>
                    </div>
                    <div class="text-right">
                        <strong id="adminEditTotalDisplay" class="text-xl sm:text-2xl font-black text-orange-600 font-mono tracking-tight">৳0</strong>
                    </div>
                </div>
            </div>
        </form>

        <!-- Sticky Footer -->
        <div class="sticky bottom-0 bg-gray-50 px-5 py-3 border-t border-slate-200 flex flex-wrap justify-between items-center gap-2 shrink-0">
            <button type="button" id="adminEditCopyMessengerBtn" onclick="copyAdminEditOrderInfo(this)" class="px-3.5 py-2 bg-white border border-gray-300 hover:bg-orange-50 hover:text-orange-600 text-gray-700 rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-2xs transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-copy text-gray-500"></i>
                <span data-i18n="copy_info">Copy Info</span>
            </button>

            <div class="flex items-center gap-2">
                <button type="button" onclick="closeAdminEditModal()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-xl text-xs font-bold transition cursor-pointer" data-i18n="cancel">
                    Cancel
                </button>
                <button type="button" id="adminEditSubmitBtn" onclick="saveAdminEditOrder()" class="px-5 py-2 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-95 text-white rounded-xl text-xs font-extrabold shadow-md flex items-center gap-1.5 transition cursor-pointer">
                    <i class="fa-solid fa-circle-check"></i>
                    <span data-i18n="save_confirm">Save & Confirm</span>
                </button>
            </div>
        </div>
    </div>
</div>
