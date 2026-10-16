<?php
declare(strict_types=1);

/**
 * Trash Management Modals Component
 * Includes: Purge PIN Confirmation Modal, Security PIN Settings Modal, and Expired Trash Modal.
 * @version 1.0.0
 */
?>
<!-- Purge PIN Confirmation Modal -->
<div x-cloak x-show="purgeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="purgeModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-shield-cat text-rose-600"></i> পার্মানেন্ট ডিলিট কনফার্মেশন</h3>
        <p class="text-xs text-slate-500 mt-2">আপনি স্থায়ীভাবে <strong x-text="purgeTitle"></strong> মুছে ফেলতে যাচ্ছেন। মুছে ফেলার পর এটি আর রিস্টোর করা যাবে না।</p>
        <form method="POST" class="mt-4 space-y-3">
            <input type="hidden" name="action" value="purge">
            <input type="hidden" name="entity" :value="purgeEntity">
            <input type="hidden" name="id" :value="purgeId">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">৪-ডিজিট সিকিউরিটি পিন (ডিফল্ট: 1234)</label>
                <input type="password" name="security_pin" required placeholder="PIN প্রবেশ করুন" class="w-full text-center text-lg tracking-widest px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:outline-none">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="purgeModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm">স্থায়ীভাবে মুছুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Security PIN Settings Modal -->
<div x-cloak x-show="pinModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="pinModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-lock text-amber-500"></i> সিকিউরিটি পিন পরিবর্তন</h3>
        <p class="text-xs text-slate-500 mt-2">নতুন ৪ থেকে ৮ ডিজিটের সংখ্যামূলক পিন সেট করুন। ডিফল্ট পিন ছিল: <code>1234</code>।</p>
        <form method="POST" class="mt-4 space-y-3">
            <input type="hidden" name="action" value="update_pin">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">বর্তমান পিন</label>
                <input type="password" name="current_pin" required placeholder="বর্তমান PIN" class="w-full text-center tracking-widest px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">নতুন পিন (৪–৮ ডিজিট)</label>
                <input type="password" name="new_pin" required pattern="[0-9]{4,8}" placeholder="নতুন PIN" class="w-full text-center tracking-widest px-3 py-2 border border-slate-300 rounded-lg text-sm">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="pinModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg shadow-sm">পিন সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Expired Trash Modal -->
<div x-cloak x-show="expiredModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="expiredModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-fire text-rose-600"></i> ৩০+ দিনের মেয়াদোত্তীর্ণ ট্র্যাশ</h3>
        <p class="text-xs text-slate-500 mt-2">যেসব আইটেম ৩০ দিনের বেশি সময় ট্র্যাশে পড়ে রয়েছে সেগুলো ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলা হবে।</p>
        <form method="POST" class="mt-4 space-y-3">
            <input type="hidden" name="action" value="purge_expired">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">সিকিউরিটি পিন প্রবেশ করুন</label>
                <input type="password" name="security_pin" required placeholder="PIN" class="w-full text-center text-lg tracking-widest px-3 py-2 border border-slate-300 rounded-lg">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="expiredModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm">মুছে ফেলুন</button>
            </div>
        </form>
    </div>
</div>
