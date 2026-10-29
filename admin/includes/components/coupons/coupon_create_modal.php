<?php
declare(strict_types=1);

/**
 * Coupon Create Modal Dialog Component
 * Modular component extracted from admin/coupons.php respecting Rule 3.
 * Strictly < 80 lines (FAANG Modular Rule 3).
 * 
 * @version 3.529.0
 */
?>
<!-- Create Coupon Modal -->
<div x-cloak x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="createModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl space-y-4 border border-stone-100">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-ticket text-amber-500"></i> নতুন কুপন তৈরি করুন
            </h3>
            <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600 text-lg p-1 cursor-pointer">&times;</button>
        </div>
        <form method="POST" class="space-y-3.5 text-xs">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div>
                <label for="couponCode" class="block font-bold text-slate-700 mb-1">কুপন কোড (যেমন: EID50, VIP10)</label>
                <input type="text" id="couponCode" name="code" required uppercase placeholder="কোড লিখুন" autocomplete="off" aria-label="কুপন কোড" class="w-full uppercase font-mono px-3 py-2 border border-stone-300 rounded-xl text-sm font-bold tracking-wider focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="couponDiscountType" class="block font-bold text-slate-700 mb-1">ডিসকাউন্ট টাইপ</label>
                    <select id="couponDiscountType" name="discount_type" aria-label="ডিসকাউন্ট টাইপ" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs bg-white focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                        <option value="percent">শতকরা (%)</option>
                        <option value="flat">নির্দিষ্ট টাকা (৳ Flat)</option>
                    </select>
                </div>
                <div>
                    <label for="couponDiscountValue" class="block font-bold text-slate-700 mb-1">ছাড়ের মান (% বা ৳)</label>
                    <input type="number" step="0.01" id="couponDiscountValue" name="discount_value" required placeholder="মান" inputmode="decimal" autocomplete="off" aria-label="ছাড়ের মান" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="couponMinOrder" class="block font-bold text-slate-700 mb-1">সর্বনিম্ন অর্ডার (৳)</label>
                    <input type="number" id="couponMinOrder" name="min_order_amount" value="0" inputmode="numeric" autocomplete="off" aria-label="সর্বনিম্ন অর্ডার" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
                <div>
                    <label for="couponMaxDiscount" class="block font-bold text-slate-700 mb-1">সর্বোচ্চ ছাড় (৳ Cap)</label>
                    <input type="number" id="couponMaxDiscount" name="max_discount" placeholder="ঐচ্ছিক" inputmode="numeric" autocomplete="off" aria-label="সর্বোচ্চ ছাড়" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="couponUsageLimit" class="block font-bold text-slate-700 mb-1">মোট ব্যবহারের সীমা</label>
                    <input type="number" id="couponUsageLimit" name="usage_limit" placeholder="অসীম হলে খালি রাখুন" inputmode="numeric" autocomplete="off" aria-label="মোট ব্যবহারের সীমা" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
                <div>
                    <label for="couponExpiresAt" class="block font-bold text-slate-700 mb-1">মেয়াদ উত্তীর্ণের তারিখ</label>
                    <input type="date" id="couponExpiresAt" name="expires_at" autocomplete="off" aria-label="মেয়াদ উত্তীর্ণের তারিখ" class="w-full px-3 py-2 border border-stone-300 rounded-xl text-xs focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
            </div>
            <div class="flex justify-end gap-2.5 pt-2 border-t border-stone-100">
                <button type="button" @click="createModal = false" class="px-4 py-2 text-xs font-bold text-slate-700 hover:bg-stone-50 rounded-xl border border-stone-300 cursor-pointer">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 rounded-xl shadow-md transition active:scale-95 cursor-pointer">কুপন প্রকাশ করুন</button>
            </div>
        </form>
    </div>
</div>