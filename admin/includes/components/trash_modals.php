<?php
declare(strict_types=1);

/**
 * Trash Management Modals Component
 * Includes: Direct Single Purge Modal, Bulk Purge Modal, and Expired Trash Modal.
 * Zero-PIN Admin Architecture: Direct OK/Cancel confirmation with full admin power.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 *
 * @version 2.0.0
 */
?>
<!-- Single Purge Confirmation Modal -->
<div x-cloak x-show="purgeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="purgeModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-100">
        <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl mb-4">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900">পার্মানেন্ট ডিলিট নিশ্চিতকরণ</h3>
        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
            আপনি কি নিশ্চিতভাবে <strong class="text-slate-800" x-text="purgeTitle"></strong> ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলতে চান? এটি আর ফিরিয়ে আনা যাবে না।
        </p>
        <form method="POST" class="mt-5">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="purge">
            <input type="hidden" name="entity" :value="purgeEntity">
            <input type="hidden" name="id" :value="purgeId">
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" @click="purgeModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can"></i> হ্যাঁ, পার্মানেন্ট ডিলিট করুন
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Purge Confirmation Modal -->
<div x-cloak x-show="bulkPurgeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="bulkPurgeModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-100">
        <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl mb-4">
            <i class="fa-solid fa-fire text-rose-600"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900">একসাথে পার্মানেন্ট রিমুভ</h3>
        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
            আপনি চিহ্নিত মোট <strong class="text-rose-600" x-text="selectedItems.length"></strong>টি আইটেম একসাথে ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলতে যাচ্ছেন।
        </p>
        <form method="POST" class="mt-5">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="bulk_purge">
            <template x-for="item in selectedItems" :key="item">
                <input type="hidden" name="items[]" :value="item">
            </template>
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" @click="bulkPurgeModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can"></i> হ্যাঁ, সব পার্মানেন্ট মুছুন
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Expired Trash Modal -->
<div x-cloak x-show="expiredModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div @click.away="expiredModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-100">
        <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-4">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900">৩০+ দিনের মেয়াদোত্তীর্ণ ট্র্যাশ</h3>
        <p class="text-xs text-slate-500 mt-2 leading-relaxed">
            যেসব আইটেম ৩০ দিনের বেশি সময় ট্র্যাশে পড়ে রয়েছে সেগুলো ডাটাবেজ থেকে স্থায়ীভাবে মুছে ফেলা হবে।
        </p>
        <form method="POST" class="mt-5">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="purge_expired">
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" @click="expiredModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">বাতিল</button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <i class="fa-solid fa-fire"></i> হ্যাঁ, মেয়াদোত্তীর্ণ মুছুন
                </button>
            </div>
        </form>
    </div>
</div>
