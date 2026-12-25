<?php
declare(strict_types=1);

/**
 * Checkout Settings View - Profile & Delete Dialog Modals Component
 * Extracted from admin/includes/components/checkout_settings_view.php (< 90 lines, Rule 3).
 */
?>
<!-- Add/Edit Profile Modal -->
<div id="profileModal" class="fixed inset-0 z-[9999] hidden items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 max-h-[92vh] overflow-y-auto">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 id="profileModalTitle" class="text-xl font-black text-slate-900">Create Profile</h2>
                <p class="text-xs text-slate-500 mt-0.5">ল্যান্ডিং পেজের অফার প্যাকেজ ও ডেলিভারি চার্জ নির্ধারণ করুন</p>
            </div>
            <button type="button" class="modal-close text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form id="profileForm" method="POST" class="mt-5 space-y-4">
            <input type="hidden" name="action" value="save_profile">
            <input type="hidden" name="profile_id" id="profileIdField" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="grid gap-4 md:grid-cols-2">
                <div><label for="profileNameField" class="block text-xs font-bold text-slate-700 uppercase mb-1">প্রোফাইলের নাম <span class="text-rose-500">*</span></label><input type="text" name="profile_name" id="profileNameField" autocomplete="off" aria-label="প্রোফাইলের নাম" required placeholder="যেমন: ২ পিস ডায়াপার কম্বো অফার" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200"></div>
                <div><label for="slugField" class="block text-xs font-bold text-slate-700 uppercase mb-1">স্লাগ (ঐচ্ছিক)</label><input type="text" name="slug" id="slugField" autocomplete="off" aria-label="স্লাগ" placeholder="যেমন: 2-pcs-combo-offer" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200 font-mono"></div>
                <div><label for="chargeInsideField" class="block text-xs font-bold text-slate-700 uppercase mb-1">ঢাকার ভেতরে ডেলিভারি চার্জ (৳) <span class="text-rose-500">*</span></label><input type="number" step="0.01" min="0" name="delivery_charge_inside" id="chargeInsideField" autocomplete="off" aria-label="ঢাকার ভেতরে ডেলিভারি চার্জ" value="60" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200 font-bold"></div>
                <div><label for="chargeOutsideField" class="block text-xs font-bold text-slate-700 uppercase mb-1">ঢাকার বাইরে ডেলিভারি চার্জ (৳) <span class="text-rose-500">*</span></label><input type="number" step="0.01" min="0" name="delivery_charge_outside" id="chargeOutsideField" autocomplete="off" aria-label="ঢাকার বাইরে ডেলিভারি চার্জ" value="120" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200 font-bold"></div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-3 flex items-start gap-3">
                <input type="checkbox" name="is_free_delivery" id="isFreeDeliveryField" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <label for="isFreeDeliveryField" class="text-xs font-medium text-emerald-950 cursor-pointer"><strong class="font-bold block text-sm text-emerald-800">সারা বাংলাদেশ ফ্রি ডেলিভারি (Free Delivery)</strong> চিহ্নিত থাকলে চেকআউট ফর্মে ডেলিভারি চার্জ সম্পূর্ণ ফ্রি (৳০) থাকবে।</label>
            </div>

            <!-- Product Multi-Select Container -->
            <div>
                <label for="productsSelect" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                    অফারের অন্তর্ভুক্ত প্রোডাক্টসমূহ <span class="text-rose-500">*</span>
                    <span class="text-[11px] font-normal text-slate-400 lowercase">(ড্রপডাউনে ক্লিক করে বা নাম লিখে সার্চ করুন)</span>
                </label>
                <div class="relative">
                    <select name="products[]" id="productsSelect" aria-label="অফারের অন্তর্ভুক্ত প্রোডাক্টসমূহ" multiple required class="w-full">
                        <?php foreach ($products as $product): ?>
                            <?php 
                                $isShopProd = ((int)($product['tenant_id'] ?? 1) === (int)$activeTenantId);
                                $statusNote = (!empty($product['status']) && $product['status'] !== 'Published') ? ' [' . htmlspecialchars((string)$product['status']) . ']' : '';
                            ?>
                            <option value="<?= (int)$product['id']; ?>" <?= $isShopProd ? 'data-is-shop="1"' : '' ?>>
                                <?= htmlspecialchars((string)($product['name'] ?? 'Product'), ENT_QUOTES, 'UTF-8'); ?> — ৳<?= number_format((float)($product['price'] ?? 0), 2); ?><?= $isShopProd ? ' [এই শপের]' : ' [গ্লোবাল]' ?><?= $statusNote ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">একাধিক প্রোডাক্ট নির্বাচন করতে পারেন। ল্যান্ডিং পেজে ক্রেতারা এখান থেকে প্যাকেজ চয়েস করতে পারবে।</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" class="modal-close rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer">বাতিল</button>
                <button type="submit" id="saveProfileBtn" class="inline-flex items-center rounded-xl bg-orange-600 hover:bg-orange-700 px-5 py-2 text-xs font-black text-white shadow-md transition cursor-pointer">
                    <i class="fa-solid fa-circle-check mr-1.5"></i> প্রোফাইল সংরক্ষণ করুন
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-[9999] hidden items-center justify-center p-3 bg-slate-900/60 backdrop-blur-xs">
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-200">
        <div class="flex items-start justify-between border-b border-slate-100 pb-3">
            <h2 class="text-lg font-bold text-slate-900">প্রোফাইল মুছুন</h2>
            <button type="button" class="delete-modal-close text-slate-400 hover:text-slate-600 w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <form id="deleteForm" method="POST" class="mt-4 space-y-4">
            <input type="hidden" name="action" value="delete_profile">
            <input type="hidden" name="profile_id" id="deleteProfileIdField" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <p id="deleteProfileName" class="text-sm text-slate-700 font-medium"></p>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="delete-modal-close rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">বাতিল</button>
                <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-bold text-white shadow-md cursor-pointer">ডিলিট করুন</button>
            </div>
        </form>
    </div>
</div>
