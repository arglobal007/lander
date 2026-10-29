<?php
/**
 * fb_order_modal.php - 1-Click AI-Powered Order From Chat Dialog
 * Modeled after Misty Rani Shop's FbOrderFromChatDialog.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
$storeProducts = FacebookCommerceService::getOrderProducts($tenantId);
?>
<div id="fb-order-modal" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="p-4 border-b border-gray-200 flex items-center justify-between bg-gradient-to-r from-emerald-600 to-teal-600 text-white">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping"></i> চ্যাট থেকে সরাসরি অর্ডার তৈরি (1-Click Order)
            </h3>
            <button type="button" onclick="window.closeOrderModal()" class="text-white/80 hover:text-white text-lg">✕</button>
        </div>

        <!-- Modal Body Form -->
        <form onsubmit="window.submitChatOrder(event)" class="p-5 overflow-y-auto space-y-4 text-xs flex-1">
            <input type="hidden" id="order-conv-id" name="conversation_id">

            <!-- AI Autofill Button -->
            <button type="button" onclick="window.aiAutofillOrder()" id="btn-ai-autofill" class="w-full py-2 bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold rounded-lg border border-purple-200 flex items-center justify-center gap-2 transition shadow-xs">
                <i class="fa-solid fa-wand-magic-sparkles text-purple-600"></i> AI দিয়ে চ্যাট হিস্ট্রি থেকে কাস্টমার তথ্য পূরণ করুন
            </button>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="order-name" class="block font-semibold text-gray-700 mb-1">কাস্টমার নাম <span class="text-red-500">*</span></label>
                    <input type="text" id="order-name" name="name" autocomplete="name" aria-label="কাস্টমার নাম" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-emerald-500" placeholder="যেমন: মো: রফিক">
                </div>
                <div>
                    <label for="order-phone" class="block font-semibold text-gray-700 mb-1">১১-ডিজিট মোবাইল <span class="text-red-500">*</span></label>
                    <input type="tel" id="order-phone" name="phone" autocomplete="tel" aria-label="মোবাইল নম্বর" required class="w-full border border-gray-300 rounded-lg p-2 font-mono focus:ring-2 focus:ring-emerald-500" placeholder="017XXXXXXXX">
                </div>
            </div>

            <div>
                <label for="order-address" class="block font-semibold text-gray-700 mb-1">সম্পূর্ণ ডেলিভারি ঠিকানা <span class="text-red-500">*</span></label>
                <textarea id="order-address" name="address" autocomplete="street-address" aria-label="সম্পূর্ণ ডেলিভারি ঠিকানা" rows="2" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-emerald-500" placeholder="বাসা/রোড, এলাকা, থানা ও জেলা..."></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="order-city" class="block font-semibold text-gray-700 mb-1">ডেলিভারি এরিয়া</label>
                    <select id="order-city" name="city" onchange="window.recalcOrderShipping()" class="w-full border border-gray-300 rounded-lg p-2 font-medium">
                        <option value="ঢাকা">ঢাকার ভেতরে (৳৭০)</option>
                        <option value="ঢাকার বাইরে">ঢাকার বাইরে (৳১৩০)</option>
                    </select>
                </div>
                <div>
                    <label for="order-shipping" class="block font-semibold text-gray-700 mb-1">ডেলিভারি চার্জ (৳)</label>
                    <input type="number" id="order-shipping" name="shipping" value="70" onchange="window.recalcOrderTotal()" class="w-full border border-gray-300 rounded-lg p-2 font-bold text-gray-900">
                </div>
            </div>

            <!-- Product Selection -->
            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 space-y-3">
                <label for="order-product-id" class="block font-semibold text-gray-800">পণ্য নির্বাচন করুন</label>
                <div>
                    <select id="order-product-id" name="product_id" onchange="window.onOrderProductChange(this)" class="w-full border border-gray-300 rounded-lg p-2 bg-white font-medium">
                        <option value="">-- ক্যাটালগ থেকে পণ্য বাছুন --</option>
                        <?php foreach ($storeProducts as $prod): ?>
                            <option value="<?= (int)$prod['id'] ?>" data-price="<?= (float)$prod['price'] ?>" data-name="<?= htmlspecialchars($prod['product_name']) ?>">
                                <?= htmlspecialchars($prod['product_name']) ?> — ৳<?= number_format((float)$prod['price'], 0) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="order-price" class="block text-[10px] text-gray-500 mb-0.5">ইউনিট মূল্য (৳)</label>
                        <input type="number" id="order-price" name="price" value="0" onchange="window.recalcOrderTotal()" class="w-full border border-gray-300 rounded-lg p-1.5 font-bold">
                    </div>
                    <div>
                        <label for="order-qty" class="block text-[10px] text-gray-500 mb-0.5">পরিমাণ (Qty)</label>
                        <input type="number" id="order-qty" name="quantity" value="1" min="1" onchange="window.recalcOrderTotal()" class="w-full border border-gray-300 rounded-lg p-1.5 font-bold">
                    </div>
                </div>
            </div>

            <!-- Total Bill Banner -->
            <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center justify-between">
                <span class="font-bold text-emerald-900">মোট ক্যাশ অন ডেলিভারি (COD):</span>
                <span class="text-base font-extrabold text-emerald-700" id="order-total-banner">৳৭০</span>
            </div>

            <!-- Modal Footer Actions -->
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="window.closeOrderModal()" class="px-4 py-2 border border-gray-300 rounded-lg font-semibold hover:bg-gray-50">বাতিল</button>
                <button type="submit" id="btn-submit-chat-order" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg shadow-sm transition">
                    অর্ডার কনফার্ম করুন
                </button>
            </div>
        </form>
    </div>
</div>
