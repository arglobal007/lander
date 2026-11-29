<?php
declare(strict_types=1);
?>
<!-- Order Edit & Call Confirmation Modal -->
<div id="orderEditModal" class="fixed inset-0 z-[100005] bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden items-center justify-center p-2 sm:p-4 overscroll-contain" onclick="if (event.target === this) closeEditModal();" style="position: fixed !important; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100dvh; z-index: 100005 !important; flex-direction: column !important; align-items: center !important; justify-content: center !important; padding: 8px 10px calc(8px + env(safe-area-inset-bottom, 0px)) 10px !important; box-sizing: border-box !important; overflow: hidden !important; touch-action: pan-y; background-color: rgba(15, 23, 42, 0.82) !important; display: none;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl max-w-xl w-full shadow-2xl border border-slate-200/90 dark:border-slate-800 flex flex-col mx-auto overflow-hidden" style="width: min(calc(100% - 16px), 560px) !important; max-width: min(calc(100% - 16px), 560px) !important; height: auto !important; max-height: calc(100% - 16px) !important; margin: auto !important; transform: none !important; left: auto !important; right: auto !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; box-sizing: border-box !important;">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white px-4 sm:px-5 py-2.5 sm:py-3.5 flex justify-between items-center shrink-0 z-10">
            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-white/20 flex items-center justify-center font-bold text-sm shadow-xs shrink-0">
                    <i class="fas fa-edit text-sm sm:text-base"></i>
                </span>
                <div class="min-w-0 truncate">
                    <h2 class="text-xs sm:text-base font-extrabold truncate" id="modalEditOrderTitle">অর্ডার এডিট ও কল কনফার্মেশন</h2>
                    <p class="text-[10px] sm:text-[11px] text-amber-100 font-mono truncate" id="modalEditOrderSubtitle">অর্ডার লোড হচ্ছে...</p>
                </div>
            </div>
            <button type="button" onclick="closeEditModal()" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition shrink-0 ml-2" aria-label="বন্ধ করুন">
                <i class="fas fa-times text-xs sm:text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Form Body -->
        <form id="orderEditForm" onsubmit="event.preventDefault(); saveEditOrder();" class="overflow-y-auto p-3 sm:p-5 space-y-2.5 sm:space-y-3.5 text-xs flex-1 min-h-0 overscroll-contain" style="-webkit-overflow-scrolling: touch;">
            <input type="hidden" id="editOrderId" value="">

            <!-- Customer Details Card -->
            <div class="bg-slate-50/80 dark:bg-slate-800/80 rounded-xl p-2.5 sm:p-3.5 border border-slate-200/80 dark:border-slate-700 space-y-2.5">
                <div class="flex items-center justify-between border-b border-slate-200/60 dark:border-slate-700/60 pb-1.5">
                    <span class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-1.5 text-xs">
                        <i class="fas fa-user-circle text-orange-500"></i> গ্রাহকের তথ্য
                    </span>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">অন-কল তথ্য</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3">
                    <div>
                        <label for="editCustomerName" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5 sm:mb-1">গ্রাহকের নাম <span class="text-rose-500">*</span></label>
                        <input type="text" id="editCustomerName" name="customer_name" autocomplete="name" required class="w-full px-2.5 sm:px-3 py-1.5 sm:py-2 border border-slate-300 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-orange-400 focus:outline-none font-medium">
                    </div>
                    <div>
                        <label for="editCustomerPhone" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5 sm:mb-1">মোবাইল নম্বর <span class="text-rose-500">*</span></label>
                        <input type="tel" id="editCustomerPhone" name="customer_phone" autocomplete="tel" required maxlength="14" class="w-full px-2.5 sm:px-3 py-1.5 sm:py-2 border border-slate-300 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white font-mono focus:ring-2 focus:ring-orange-400 focus:outline-none font-bold">
                    </div>
                </div>
                <div>
                    <label for="editShippingAddress" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5 sm:mb-1">ডেলিভারি ঠিকানা <span class="text-rose-500">*</span></label>
                    <textarea id="editShippingAddress" name="shipping_address" autocomplete="street-address" rows="2" required class="w-full px-2.5 sm:px-3 py-1.5 sm:py-2 border border-slate-300 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-orange-400 focus:outline-none font-medium leading-relaxed"></textarea>
                </div>
                <div class="grid grid-cols-3 gap-1.5 sm:gap-2 pt-0.5">
                    <div>
                        <label for="editCustomerSize" class="block text-[10px] font-semibold text-slate-600 dark:text-slate-400 mb-0.5">সাইজ</label>
                        <input type="text" id="editCustomerSize" name="variant_size" autocomplete="off" placeholder="XL / Free" class="w-full px-2 py-1 sm:px-2.5 sm:py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-xs">
                    </div>
                    <div>
                        <label for="editCustomerColor" class="block text-[10px] font-semibold text-slate-600 dark:text-slate-400 mb-0.5">কালার</label>
                        <input type="text" id="editCustomerColor" name="variant_color" autocomplete="off" placeholder="কালার" class="w-full px-2 py-1 sm:px-2.5 sm:py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-xs">
                    </div>
                    <div>
                        <label for="editCustomerNote" class="block text-[10px] font-semibold text-slate-600 dark:text-slate-400 mb-0.5">নোট</label>
                        <input type="text" id="editCustomerNote" name="note" autocomplete="off" placeholder="বিশেষ নোট" class="w-full px-2 py-1 sm:px-2.5 sm:py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Exchange Parcel Indicator & Return Notes Card -->
            <div class="bg-gradient-to-r from-purple-50/90 to-indigo-50/70 dark:from-purple-950/40 dark:to-slate-800 rounded-xl p-2.5 sm:p-3 border border-purple-200/90 dark:border-purple-800 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" id="editIsExchange" onchange="toggleEditExchangeBox(this.checked)" class="rounded border-purple-400 text-purple-600 focus:ring-purple-500 h-4 w-4">
                        <span class="font-bold text-xs text-purple-950 dark:text-purple-200 flex items-center gap-1.5">
                            <i class="fa-solid fa-arrows-rotate text-purple-600"></i> এটি এক্সচেঞ্জ পার্সেল (Mark as Exchange Order)
                        </span>
                    </label>
                    <span id="editExchangeBadge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-600 text-white shadow-2xs">
                        ⚠️ এক্সচেঞ্জ একটিভ
                    </span>
                </div>
                <div id="editExchangeNoteBox" class="hidden space-y-1 pt-1">
                    <label for="editExchangeNote" class="block text-[11px] font-semibold text-purple-900 dark:text-purple-300">
                        🔄 এক্সচেঞ্জ সংক্রান্ত নির্দেশনা (আগের কী ফেরত নেওয়া লাগবে):
                    </label>
                    <input type="text" id="editExchangeNote" autocomplete="off" placeholder="যেমন: আগের L সাইজের বদলে XL দিন এবং আগের প্যাকেটটি ফেরত নিন..." class="w-full px-2.5 py-1.5 border border-purple-300 dark:border-purple-700 rounded-lg bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-white focus:ring-2 focus:ring-purple-400 focus:outline-none">
                    <p class="text-[10px] text-purple-700 dark:text-purple-400 font-medium">কুরিয়ার স্টিকার ও রাইডার অ্যাপে এই নির্দেশনা বোল্ড টেক্সটে দেখা যাবে।</p>
                </div>
            </div>

            <!-- Dynamic Product Manager Card -->
            <div class="bg-amber-50/40 dark:bg-slate-800/50 rounded-xl p-2.5 sm:p-3.5 border border-amber-200/80 dark:border-slate-700 space-y-2 sm:space-y-2.5">
                <div class="flex items-center justify-between border-b border-amber-200/60 dark:border-slate-700/60 pb-1.5">
                    <span class="font-bold text-amber-950 dark:text-amber-300 flex items-center gap-1.5 text-xs">
                        <i class="fas fa-box-open text-orange-500"></i> পণ্য ও প্রাইস কাস্টমাইজেশন
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="addEditManualItemRow()" class="px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded-lg font-bold text-[10px] sm:text-[11px] shadow-2xs flex items-center gap-1 transition cursor-pointer" title="কাস্টম নাম, সাইজ ও অ্যামাউন্ট লিখে আইটেম যোগ করুন">
                            <i class="fa-solid fa-pen-nib text-[9px]"></i> ➕ ম্যানুয়াল আইটেম
                        </button>
                        <button type="button" onclick="addEditProductRow()" class="px-2 sm:px-2.5 py-1 bg-white dark:bg-slate-800 hover:bg-orange-50 dark:hover:bg-slate-700 text-orange-600 dark:text-orange-400 border border-orange-200 dark:border-slate-700 rounded-lg font-bold text-[10px] sm:text-[11px] shadow-2xs flex items-center gap-1 transition">
                            <i class="fas fa-plus text-[9px]"></i> রেডি পণ্য
                        </button>
                    </div>
                </div>

                <!-- Quick Preset Chips for Custom Items -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-[11px]">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider shrink-0">কুইক চিপস:</span>
                    <button type="button" onclick="addEditManualItemRow('প্যান্ট ডায়াপার', 'L', 1, 175)" class="px-2 py-0.5 rounded-full bg-orange-100 hover:bg-orange-200 text-orange-800 font-semibold shrink-0 transition cursor-pointer">🩲 প্যান্ট ডায়াপার (L)</button>
                    <button type="button" onclick="addEditManualItemRow('ডিএলজি বাটন ডায়াপার', 'Free', 1, 200)" class="px-2 py-0.5 rounded-full bg-teal-100 hover:bg-teal-200 text-teal-800 font-semibold shrink-0 transition cursor-pointer">🔘 ডিএলজি বাটন</button>
                    <button type="button" onclick="addEditManualItemRow('২ পিস ডায়াপার প্যাড', '', 1, 100)" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold shrink-0 transition cursor-pointer">🧻 ২ পিস প্যাড (৳১০০)</button>
                    <button type="button" onclick="addEditManualItemRow('৩ পিস ডায়াপার প্যাড', '', 1, 150)" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold shrink-0 transition cursor-pointer">🧻 ৩ পিস প্যাড (৳১৫০)</button>
                    <button type="button" onclick="addEditManualItemRow('', '', 1, 0)" class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 text-slate-700 dark:text-slate-200 font-semibold shrink-0 transition cursor-pointer">✏️ কাস্টম</button>
                </div>

                <div id="editProductRows" class="space-y-2">
                    <!-- Dynamic Product Rows Injected by JS -->
                </div>
            </div>

            <!-- Pricing, Delivery & Discount Adjustments -->
            <div class="bg-white dark:bg-slate-850 rounded-xl p-2.5 sm:p-3.5 border border-slate-200 dark:border-slate-700 space-y-2.5 shadow-2xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
                    <div>
                        <label for="editShippingCharge" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5">
                            <i class="fas fa-truck text-indigo-500 mr-1"></i> ডেলিভারি চার্জ (৳)
                        </label>
                        <input type="number" id="editShippingCharge" name="shipping_charge" autocomplete="off" value="60" min="0" oninput="recalcEditOrderTotal()" class="w-full px-2.5 py-1 sm:py-1.5 border border-slate-300 dark:border-slate-700 rounded-lg font-bold text-slate-800 dark:text-white bg-white dark:bg-slate-900 text-xs sm:text-sm focus:ring-2 focus:ring-indigo-400">
                        <div class="flex gap-1 mt-1">
                            <button type="button" onclick="setEditDeliveryFee(0)" class="flex-1 px-1.5 py-0.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 rounded text-[9px] sm:text-[10px] font-semibold text-slate-700 dark:text-slate-200 text-center">ফ্রি (৳০)</button>
                            <button type="button" onclick="setEditDeliveryFee(60)" class="flex-1 px-1.5 py-0.5 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 rounded text-[9px] sm:text-[10px] font-semibold text-indigo-700 dark:text-indigo-300 text-center">ঢাকা (৳৬০)</button>
                            <button type="button" onclick="setEditDeliveryFee(120)" class="flex-1 px-1.5 py-0.5 bg-purple-50 dark:bg-purple-950/60 hover:bg-purple-100 dark:hover:bg-purple-900/60 rounded text-[9px] sm:text-[10px] font-semibold text-purple-700 dark:text-purple-300 text-center">বাহিরে (৳১২০)</button>
                        </div>
                    </div>

                    <div>
                        <label for="editDiscountAmount" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5">
                            <i class="fas fa-gift text-rose-500 mr-1"></i> ডিসকাউন্ট (৳)
                        </label>
                        <input type="number" id="editDiscountAmount" name="discount" autocomplete="off" value="0" min="0" oninput="recalcEditOrderTotal()" class="w-full px-2.5 py-1 sm:py-1.5 border border-slate-300 dark:border-slate-700 rounded-lg font-bold text-rose-600 text-xs sm:text-sm bg-white dark:bg-slate-900 focus:ring-2 focus:ring-rose-400">
                        <p class="text-[9px] sm:text-[10px] text-slate-400 mt-1">কল কনফার্মেশনে ছাড়</p>
                    </div>

                    <div>
                        <label for="editOrderStatus" class="block font-semibold text-slate-700 dark:text-slate-300 mb-0.5">
                            <i class="fas fa-flag text-amber-500 mr-1"></i> স্ট্যাটাস
                        </label>
                        <select id="editOrderStatus" name="status" class="w-full px-2.5 py-1 sm:py-1.5 border border-slate-300 dark:border-slate-700 rounded-lg font-bold bg-indigo-50 dark:bg-slate-900 text-indigo-900 dark:text-indigo-200 text-xs focus:ring-2 focus:ring-orange-400">
                            <option value="new">নিউ অর্ডার (New Order)</option>
                            <option value="processing">কনফার্ম (Processing)</option>
                            <option value="on_hold">অন হোল্ড (On Hold)</option>
                            <option value="canceled">ক্যানসেল (Canceled)</option>
                        </select>
                    </div>
                </div>

                <!-- Final Real-time Calculation Summary -->
                <div class="bg-gradient-to-r from-orange-50 to-amber-50 dark:from-slate-800 dark:to-slate-850 p-2.5 sm:p-3 rounded-xl border border-orange-200/80 dark:border-slate-700 flex flex-wrap justify-between items-center gap-2">
                    <div class="space-y-0.5">
                        <span class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 block">সাবটোটাল: <strong id="editSubtotalDisplay" class="text-slate-800 dark:text-slate-200">৳০</strong> | ডেলিভারি: <strong id="editDeliveryDisplay" class="text-slate-800 dark:text-slate-200">+৳৬০</strong> | ডিসকাউন্ট: <strong id="editDiscountDisplay" class="text-rose-600">-৳০</strong></span>
                        <span class="text-[11px] sm:text-xs font-bold text-slate-800 dark:text-slate-200 block">সর্বমোট ক্যাশ অন ডেলিভারি (COD):</span>
                    </div>
                    <div class="text-right">
                        <strong id="editTotalDisplay" class="text-lg sm:text-2xl font-black text-orange-600 dark:text-orange-400 font-mono tracking-tight">৳০</strong>
                    </div>
                </div>
            </div>
        </form>

        <!-- Sticky Footer -->
        <div class="sticky bottom-0 bg-gray-50 dark:bg-slate-900 px-4 sm:px-5 py-2.5 sm:py-3 border-t border-gray-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <button type="button" id="editCopyMessengerBtn" onclick="copyEditOrderInfo(this)" class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 hover:bg-orange-50 dark:hover:bg-slate-700 hover:text-orange-600 text-gray-700 dark:text-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-2xs transition active:scale-95">
                <i class="fas fa-copy text-gray-500 dark:text-gray-400"></i>
                <span data-i18n="copy_info" class="hidden xs:inline">কপি ইনফো</span>
            </button>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <button type="button" onclick="closeEditModal()" class="px-3 sm:px-4 py-1.5 sm:py-2 bg-gray-200 dark:bg-slate-800 hover:bg-gray-300 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-200 rounded-xl text-xs font-bold transition" data-i18n="cancel">
                    বাতিল
                </button>
                <button type="button" id="editSubmitBtn" onclick="saveEditOrder()" class="px-3.5 sm:px-5 py-1.5 sm:py-2 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-95 text-white rounded-xl text-xs font-extrabold shadow-md flex items-center gap-1.5 transition">
                    <i class="fas fa-check-circle"></i>
                    <span data-i18n="save_confirm">সংরক্ষণ ও কনফার্ম</span>
                </button>
            </div>
        </div>
    </div>
</div>