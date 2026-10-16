<?php
declare(strict_types=1);

/**
 * Coupon Create Modal Dialog Component
 * Modular component extracted from admin/coupons.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- Create Coupon Modal -->
<div x-cloak x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="createModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-ticket text-amber-500"></i> নতুন কুপন তৈরি করুন
            </h3>
            <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">কুপন কোড (যেমন: EID50, VIP10)</label>
                <input type="text" name="code" required uppercase placeholder="কোড লিখুন" class="w-full uppercase font-mono px-3 py-2 border border-slate-300 rounded-lg text-sm font-bold tracking-wider">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ডিসকাউন্ট টাইপ</label>
                    <select name="discount_type" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                        <option value="percent">শতকরা (%)</option>
                        <option value="flat">নির্দিষ্ট টাকা (৳ Flat)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">ছাড়ের মান (% বা ৳)</label>
                    <input type="number" step="0.01" name="discount_value" required placeholder="মান" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">সর্বনিম্ন অর্ডার (৳)</label>
                    <input type="number" name="min_order_amount" value="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">সর্বোচ্চ ছাড় (৳ Cap)</label>
                    <input type="number" name="max_discount" placeholder="ঐচ্ছিক" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">মোট ব্যবহারের সীমা</label>
                    <input type="number" name="usage_limit" placeholder="অসীম হলে খালি রাখুন" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">মেয়াদ উত্তীর্ণের তারিখ</label>
                    <input type="date" name="expires_at" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="createModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg shadow-sm">কুপন প্রকাশ করুন</button>
            </div>
        </form>
    </div>
</div>
