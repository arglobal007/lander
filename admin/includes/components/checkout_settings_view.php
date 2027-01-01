<?php
declare(strict_types=1);

/**
 * FAANG-Grade Checkout Settings View Component
 * Modern, responsive offer builder Dual-View (mobile cards + desktop table), modal, and high-z-index TomSelect.
 * Strictly < 250 lines (Rule 3).
 */
?>
<div class="space-y-5 max-w-7xl mx-auto pb-20 sm:pb-12">
    <!-- 1. Clean White & Orange Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200 p-4 sm:p-6 text-slate-900 shadow-sm">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-md shadow-orange-500/20 shrink-0">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg sm:text-2xl font-black tracking-tight text-slate-900"><?= lander_t('checkout_settings_title', 'Checkout Settings', 'চেকআউট পেজ বিল্ডার ও অফার বান্ডেল') ?></h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider whitespace-nowrap shrink-0"><?= htmlspecialchars($storeName ?? 'Misty Rani Shop') ?></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium"><?= lander_t('checkout_settings_sub', 'Create and manage reusable checkout offers for your landing pages.', 'ল্যান্ডিং পেজের জন্য রি-ইউজেবল অফার বান্ডেল ও ডেলিভারি প্রোফাইল পরিচালনা করুন।') ?></p>
                </div>
            </div>
            <div class="shrink-0">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 px-4 py-2.5 text-xs font-bold text-white shadow-md transition active:scale-95 focus:outline-none cursor-pointer whitespace-nowrap shrink-0"
                    id="createProfileBtn">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span><?= lander_t('create_new_profile', 'Create New Profile', 'নতুন প্রোফাইল তৈরি করুন') ?></span>
                </button>
            </div>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 shadow-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span><?= htmlspecialchars((string)$successMessage, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800 shadow-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
            <span><?= htmlspecialchars((string)$errorMessage, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($checkoutProfiles)): ?>
        <div class="rounded-2xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-500 shadow-xs">
            <i class="fa-solid fa-inbox text-3xl mb-2 text-slate-300 block"></i>
            কোনো চেকআউট প্রোফাইল পাওয়া যায়নি। "+ নতুন প্রোফাইল তৈরি করুন" বাটনে ক্লিক করুন।
        </div>
    <?php else: ?>
        <!-- 2. Dual-View: Mobile & Tablet Checkout Profile Cards (grid lg:hidden) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-3">
            <?php foreach ($checkoutProfiles as $profile):
                $isCurrentShop = ((int)($profile['tenant_id'] ?? 1) === (int)$activeTenantId);
            ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-orange-50 text-orange-700 font-mono font-black text-xs flex items-center justify-center shrink-0 border border-orange-200">
                                <i class="fa-solid fa-tag text-[10px]"></i>
                            </span>
                            <span class="font-bold text-xs text-slate-900 truncate" title="<?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <?php if ($isCurrentShop): ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-orange-100 text-orange-700 border border-orange-200 shrink-0">এই শপের</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">গ্লোবাল</span>
                        <?php endif; ?>
                    </div>

                    <!-- Products in this Offer -->
                    <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-100 text-xs">
                        <div class="text-[10px] font-bold text-slate-500 mb-1 flex items-center gap-1">
                            <i class="fa-solid fa-box-open text-orange-500"></i> অন্তর্ভুক্ত প্রোডাক্টসমূহ:
                        </div>
                        <p class="font-medium text-slate-700 line-clamp-2" title="<?= htmlspecialchars($profile['product_names'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars($profile['product_names'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>

                    <!-- Delivery Charge & Slug Info -->
                    <div class="flex items-center justify-between text-xs pt-1">
                        <div>
                            <?php if (!empty($profile['is_free_delivery']) || ((float)$profile['delivery_charge_inside'] <= 0 && (float)$profile['delivery_charge_outside'] <= 0)): ?>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-black text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-truck-fast text-[10px]"></i> ফ্রি ডেলিভারি
                                </span>
                            <?php else: ?>
                                <div class="text-[11px] text-slate-700 font-bold">
                                    <span>ভিতরে: ৳<?= number_format((float)$profile['delivery_charge_inside'], 0); ?></span> • 
                                    <span class="text-slate-500">বাইরে: ৳<?= number_format((float)$profile['delivery_charge_outside'], 0); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <span class="font-mono text-[10px] text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md truncate max-w-[120px]">
                            <?= htmlspecialchars($profile['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <!-- Action Dock -->
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" class="px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 profile-edit-btn cursor-pointer flex items-center gap-1" data-profile='<?= json_encode(['id' => (int)$profile['id'], 'profile_name' => $profile['profile_name'], 'slug' => $profile['slug'], 'delivery_charge_inside' => (float)$profile['delivery_charge_inside'], 'delivery_charge_outside' => (float)$profile['delivery_charge_outside'], 'is_free_delivery' => (int)($profile['is_free_delivery'] ?? 0)], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG); ?>'>
                            <i class="fa-solid fa-pen-to-square text-orange-600"></i> এডিট
                        </button>
                        <?php if ($isCurrentShop || (int)$activeTenantId === 1): ?>
                            <button type="button" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200 transition active:scale-95 profile-delete-btn cursor-pointer flex items-center gap-1" data-profile-id="<?= (int)$profile['id']; ?>" data-profile-name="<?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa-solid fa-trash text-rose-500"></i> মুছুন
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 3. Dual-View: Desktop Table Container (hidden lg:block) -->
        <div class="hidden lg:block rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-100 text-xs text-left">
                    <thead class="bg-slate-50 uppercase font-black tracking-wider text-slate-600 border-b border-slate-200 text-[10.5px]">
                    <tr>
                        <th class="px-2 py-3">প্রোফাইলের নাম</th>
                        <th class="px-2 py-3">প্রোডাক্টসমূহ</th>
                        <th class="px-2 py-3">ডেলিভারি চার্জ</th>
                        <th class="px-2 py-3">স্লাগ</th>
                        <th class="px-2 py-3 text-right">অ্যাকশন</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                    <?php foreach ($checkoutProfiles as $profile):
                        $isCurrentShop = ((int)($profile['tenant_id'] ?? 1) === (int)$activeTenantId);
                    ?>
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="px-2 py-3 font-bold text-slate-900">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span><?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if ($isCurrentShop): ?>
                                        <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-black bg-orange-100 text-orange-700 border border-orange-200 whitespace-nowrap">এই শপের</span>
                                    <?php else: ?>
                                        <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">গ্লোবাল</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-2 py-3 text-slate-700 text-[11px] max-w-[160px] truncate" title="<?= htmlspecialchars($profile['product_names'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($profile['product_names'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-2 py-3 text-slate-600 text-[11px] whitespace-nowrap">
                                <?php if (!empty($profile['is_free_delivery']) || ((float)$profile['delivery_charge_inside'] <= 0 && (float)$profile['delivery_charge_outside'] <= 0)): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10.5px] font-black text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap">
                                        <i class="fa-solid fa-truck-fast text-[9.5px]"></i> ফ্রি ডেলিভারি
                                    </span>
                                <?php else: ?>
                                    <div class="font-semibold text-slate-800">ভিতরে: ৳<?= number_format((float)$profile['delivery_charge_inside'], 0); ?></div>
                                    <div class="text-slate-500">বাইরে: ৳<?= number_format((float)$profile['delivery_charge_outside'], 0); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-2 py-3 text-slate-600 font-mono text-[10.5px] max-w-[110px] truncate" title="<?= htmlspecialchars($profile['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($profile['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-2 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" class="rounded-xl border border-orange-200 bg-orange-50 hover:bg-orange-100 px-2 py-1 text-[11px] font-bold text-orange-800 transition active:scale-95 profile-edit-btn cursor-pointer flex items-center gap-1" data-profile='<?= json_encode(['id' => (int)$profile['id'], 'profile_name' => $profile['profile_name'], 'slug' => $profile['slug'], 'delivery_charge_inside' => (float)$profile['delivery_charge_inside'], 'delivery_charge_outside' => (float)$profile['delivery_charge_outside'], 'is_free_delivery' => (int)($profile['is_free_delivery'] ?? 0)], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG); ?>'>
                                        <i class="fa-solid fa-pen-to-square text-orange-600"></i> এডিট
                                    </button>
                                    <?php if ($isCurrentShop || (int)$activeTenantId === 1): ?>
                                        <button type="button" class="rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2 py-1 text-[11px] font-bold text-rose-700 transition active:scale-95 profile-delete-btn cursor-pointer flex items-center gap-1" data-profile-id="<?= (int)$profile['id']; ?>" data-profile-name="<?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="fa-solid fa-trash text-rose-500"></i> মুছুন
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/checkout_settings_modals.php'; ?>

<!-- Tom Select CSS & Dynamic Script Injection -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css">
<style>
.ts-dropdown { z-index: 99999 !important; border-radius: 0.75rem !important; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important; border: 1px solid #e2e8f0 !important; max-height: 250px !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="assets/js/admin_checkout_settings.js?v=<?= htmlspecialchars((string)(defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : time())) ?>"></script>
