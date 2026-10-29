<?php
declare(strict_types=1);

/**
 * In-Chat Express Checkout Form Partial
 * Touch-optimized order form for Messenger, WhatsApp & Instagram In-App Webviews.
 * Global Rule 3: < 90 lines.
 */
?>
        <!-- Order Form -->
        <form id="sheetForm" method="POST" action="sheet.php" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs space-y-3.5">
            <input type="hidden" name="product_id" value="<?= $pId ?>">
            <input type="hidden" name="product_name" value="<?= htmlspecialchars($pName) ?>">
            <input type="hidden" name="product_price" id="hiddenPrice" value="<?= $pPrice ?>">
            <input type="hidden" name="product_image" value="<?= htmlspecialchars($pImg) ?>">

            <!-- Quantity Selector -->
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100">
                <span class="text-xs font-bold text-slate-700">পরিমাণ (Quantity):</span>
                <div class="flex items-center gap-3">
                    <button type="button" onclick="updateQty(-1)" class="w-8 h-8 rounded-lg bg-white border border-slate-300 font-black text-slate-700 active:scale-95 shadow-2xs">-</button>
                    <span id="qtyDisplay" class="font-black text-sm text-slate-900 w-4 text-center">1</span>
                    <button type="button" onclick="updateQty(1)" class="w-8 h-8 rounded-lg bg-white border border-slate-300 font-black text-slate-700 active:scale-95 shadow-2xs">+</button>
                    <input type="hidden" name="quantity" id="hiddenQty" value="1">
                </div>
            </div>

            <!-- Customer Info -->
            <div class="space-y-2.5">
                <div>
                    <label for="chat_customer_name" class="block text-[11px] font-bold text-slate-600 mb-1">আপনার নাম *</label>
                    <input type="text" id="chat_customer_name" aria-label="আপনার নাম" autocomplete="name" name="customer_name" value="<?= htmlspecialchars($initName) ?>" required placeholder="যেমন: মোঃ সাকিব হাসান" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs">
                </div>
                <div>
                    <label for="chat_customer_phone" class="block text-[11px] font-bold text-slate-600 mb-1">মোবাইল নম্বর *</label>
                    <input type="tel" id="chat_customer_phone" aria-label="মোবাইল নম্বর" autocomplete="tel" name="customer_phone" value="<?= htmlspecialchars($initPhone) ?>" required placeholder="যেমন: 017XXXXXXXX" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs">
                </div>
                <div>
                    <label for="chat_customer_address" class="block text-[11px] font-bold text-slate-600 mb-1">ডেলিভারির সম্পূর্ণ ঠিকানা *</label>
                    <textarea id="chat_customer_address" aria-label="ডেলিভারির সম্পূর্ণ ঠিকানা" autocomplete="street-address" name="customer_address" required rows="2" placeholder="রোড, বাড়ি, এলাকা ও থানা..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs"><?= htmlspecialchars($initAddr) ?></textarea>
                </div>
            </div>

            <!-- Delivery Zone Selection -->
            <div>
                <span class="block text-[11px] font-bold text-slate-600 mb-1.5">ডেলিভারি এরিয়া</span>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/50">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="shipping_charge" aria-label="ঢাকার ভেতরে" value="70" checked onchange="calcTotal()" class="text-emerald-600 focus:ring-emerald-500">
                            <span class="font-bold text-[11px]">ঢাকার ভেতরে</span>
                        </div>
                        <span class="font-black text-[11px] text-slate-700">৳৭০</span>
                    </label>
                    <label class="p-2.5 rounded-xl border border-slate-200 flex items-center justify-between cursor-pointer has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/50">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="shipping_charge" aria-label="ঢাকার বাইরে" value="130" onchange="calcTotal()" class="text-emerald-600 focus:ring-emerald-500">
                            <span class="font-bold text-[11px]">ঢাকার বাইরে</span>
                        </div>
                        <span class="font-black text-[11px] text-slate-700">৳১৩০</span>
                    </label>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-500">সর্বমোট প্রদেয় মূল্য:</span>
                <span id="totalDisplay" class="text-lg font-black text-emerald-600">৳<?= number_format($pPrice + 70, 0) ?></span>
            </div>

            <!-- Sticky Submit Dock -->
            <div class="fixed bottom-0 left-0 right-0 p-3 bg-white/95 backdrop-blur-md border-t border-slate-200 z-40">
                <div class="max-w-lg mx-auto">
                    <button type="submit" class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white font-black text-sm rounded-2xl shadow-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-bolt"></i>
                        <span>অর্ডার সম্পন্ন করুন (ক্যাশ অন ডেলিভারি)</span>
                    </button>
                    <p class="text-[10px] text-center text-slate-400 mt-1">পণ্য হাতে পেয়ে চেক করে মূল্য পরিশোধের ১০০% গ্যারান্টি</p>
                </div>
            </div>
        </form>
