<?php
declare(strict_types=1);
/**
 * KhajuraBazar In-Chat Checkout Sheet & Product Picker Modals
 * Strict Line Limit: < 190 lines
 */
?>
<!-- 1. Zero-Latency In-Chat Checkout Bottom Sheet Modal -->
<div id="modalInChatCheckout" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 hidden transition-opacity">
    <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto transform transition-transform">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-black text-slate-900 text-base flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-bolt"></i></span>
                    <span>ইন-চ্যাট ইনস্ট্যান্ট চেকআউট</span>
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">গ্রাহককে বাইরে না পাঠিয়ে ০.১ সেকেন্ডে অর্ডার বুকিং</p>
            </div>
            <button type="button" onclick="InboxCheckout.closeCheckout()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Selected Product Header -->
        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-2xl border border-slate-100">
            <div id="chkProdImg" class="w-12 h-12 rounded-xl bg-slate-200 flex items-center justify-center text-lg overflow-hidden shrink-0">👗</div>
            <div class="flex-1 min-w-0">
                <h4 id="chkProdName" class="font-bold text-slate-900 text-xs truncate">প্রোডাক্টের নাম</h4>
                <div class="flex items-center gap-2 mt-0.5">
                    <span id="chkProdPrice" class="font-black text-emerald-600 text-xs">৳০</span>
                    <span id="chkProdCode" class="text-[10px] text-slate-400 font-mono">P-00</span>
                </div>
            </div>
        </div>

        <form id="inChatCheckoutForm" onsubmit="event.preventDefault(); InboxCheckout.submitOrder();" class="space-y-3.5 text-xs">
            <input type="hidden" id="chkProdId" name="product_id" value="0">

            <!-- Size / Variant Selector -->
            <div>
                <span class="block font-bold text-slate-700 mb-1.5">সাইজ / ভ্যারিয়েন্ট:</span>
                <div class="flex flex-wrap gap-2" id="chkSizeContainer">
                    <button type="button" onclick="InboxCheckout.selectSize('M')" class="chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500">M</button>
                    <button type="button" onclick="InboxCheckout.selectSize('L')" class="chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500">L</button>
                    <button type="button" onclick="InboxCheckout.selectSize('XL')" class="chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500">XL</button>
                    <button type="button" onclick="InboxCheckout.selectSize('XXL')" class="chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500">XXL</button>
                    <button type="button" onclick="InboxCheckout.selectSize('Free Size')" class="chk-size-btn px-3.5 py-1.5 rounded-xl border border-slate-200 font-bold bg-white text-slate-700 hover:border-emerald-500">ফ্রি সাইজ</button>
                </div>
                <input type="hidden" id="chkSelectedSize" name="size" value="L">
            </div>

            <!-- Customer Name & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="chkCustomerName" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম:</label>
                    <input type="text" id="chkCustomerName" name="customer_name" required placeholder="নাম লিখুন" autocomplete="name" aria-label="গ্রাহকের নাম" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-medium">
                </div>
                <div>
                    <label for="chkCustomerPhone" class="block font-bold text-slate-700 mb-1">মোবাইল নম্বর:</label>
                    <input type="tel" id="chkCustomerPhone" name="customer_phone" required placeholder="01XXXXXXXXX" autocomplete="tel" aria-label="মোবাইল নম্বর" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold font-mono">
                </div>
            </div>

            <!-- Shipping Address -->
            <div>
                <label for="chkCustomerAddress" class="block font-bold text-slate-700 mb-1">ডেলিভারি ঠিকানা:</label>
                <textarea id="chkCustomerAddress" name="shipping_address" required rows="2" placeholder="বাড়ি/রোড নং, থানা, জেলা..." autocomplete="street-address" aria-label="ডেলিভারি ঠিকানা" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
            </div>

            <!-- Delivery Area & Quantity -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <span class="block font-bold text-slate-700 mb-1">ডেলিভারি এলাকা:</span>
                    <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 rounded-xl">
                        <button type="button" id="btnAreaInside" onclick="InboxCheckout.setDeliveryArea('inside', 70)" class="py-1.5 text-center font-bold rounded-lg bg-white text-emerald-700 shadow-xs">ঢাকা (৳৭০)</button>
                        <button type="button" id="btnAreaOutside" onclick="InboxCheckout.setDeliveryArea('outside', 130)" class="py-1.5 text-center font-bold rounded-lg text-slate-600">ঢাকার বাইরে (৳১৩০)</button>
                    </div>
                    <input type="hidden" id="chkDeliveryCharge" name="delivery_charge" value="70">
                </div>
                <div>
                    <label for="chkQuantity" class="block font-bold text-slate-700 mb-1">পরিমাণ (Quantity):</label>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="InboxCheckout.stepQty(-1)" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 font-black text-slate-700 hover:bg-slate-100 text-sm">-</button>
                        <input type="number" id="chkQuantity" name="quantity" value="1" min="1" max="50" autocomplete="off" aria-label="পরিমাণ" class="w-14 text-center font-black p-2 rounded-xl border border-slate-200 text-sm" readonly>
                        <button type="button" onclick="InboxCheckout.stepQty(1)" class="w-9 h-9 rounded-xl border border-slate-200 bg-slate-50 font-black text-slate-700 hover:bg-slate-100 text-sm">+</button>
                    </div>
                </div>
            </div>

            <!-- Total Calculation Bar -->
            <div class="p-3 bg-emerald-50 rounded-2xl border border-emerald-100 flex items-center justify-between text-xs">
                <div>
                    <span class="text-slate-500 block">ক্যাশ অন ডেলিভারি মোট:</span>
                    <span class="text-[10px] text-emerald-600 font-bold">🚚 আনুমানিক ডেলিভারি: ২-৩ দিন</span>
                </div>
                <div class="text-right">
                    <strong id="chkTotalDisplay" class="font-black text-emerald-700 text-lg">৳০</strong>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="btnConfirmInChatOrder" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-check-circle"></i>
                <span>অর্ডার কনফার্ম করুন (ক্যাশ অন ডেলিভারি)</span>
            </button>
        </form>
    </div>
</div>

<!-- 2. Product Card Catalog Picker Modal -->
<div id="modalProductPicker" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h4 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-tags text-emerald-500"></i> ইনবক্সে প্রোডাক্ট কার্ড পাঠান
            </h4>
            <button type="button" onclick="document.getElementById('modalProductPicker').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div role="search">
            <label for="pickerSearchInput" class="sr-only">প্রোডাক্ট নাম বা কোড খুঁজুন</label>
            <input type="text" id="pickerSearchInput" name="picker_search" placeholder="প্রোডাক্ট নাম বা কোড খুঁজুন..." oninput="InboxCheckout.searchProducts(this.value)" autocomplete="off" aria-label="প্রোডাক্ট নাম বা কোড খুঁজুন" class="w-full text-xs p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div id="pickerProductList" class="space-y-2 max-h-72 overflow-y-auto pr-1">
            <!-- Dynamically populated -->
        </div>
    </div>
</div>
