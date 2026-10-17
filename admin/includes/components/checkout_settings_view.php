<?php
declare(strict_types=1);

/**
 * FAANG-Grade Checkout Settings View Component
 * Modern, responsive offer builder table, modal, and high-z-index TomSelect.
 * Strictly < 210 lines (Rule 3).
 */
?>
<div class="space-y-6">
    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900"><?= lander_t('checkout_settings_title', 'Checkout Settings', 'চেকআউট পেজ বিল্ডার ও সেটিংস') ?></h1>
            <p class="text-sm text-slate-500"><?= lander_t('checkout_settings_sub', 'Create and manage reusable checkout offers for your landing pages.', 'ল্যান্ডিং পেজের জন্য রি-ইউজেবল অফার বান্ডেল ও ডেলিভারি প্রোফাইল পরিচালনা করুন।') ?></p>
        </div>
        <button
            type="button"
            class="inline-flex items-center rounded-xl bg-orange-600 hover:bg-orange-700 px-4 py-2.5 text-sm font-bold text-white shadow-md transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 cursor-pointer"
            id="createProfileBtn">
            <i class="fa-solid fa-circle-plus mr-2 text-xs"></i>
            <?= lander_t('create_new_profile', 'Create New Profile', '+ নতুন প্রোফাইল তৈরি করুন') ?>
        </button>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span><?= htmlspecialchars((string)$successMessage, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span><?= htmlspecialchars((string)$errorMessage, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <!-- Profiles Table -->
    <div class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-600">
            <tr>
                <th class="px-4 py-3.5">প্রোফাইলের নাম</th>
                <th class="px-4 py-3.5">অফারের অন্তর্ভুক্ত প্রোডাক্টসমূহ</th>
                <th class="px-4 py-3.5">ডেলিভারি চার্জ</th>
                <th class="px-4 py-3.5">স্লাগ / টাইপ</th>
                <th class="px-4 py-3.5 text-center">অ্যাকশন</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
            <?php if (empty($checkoutProfiles)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                        <i class="fa-solid fa-inbox text-3xl mb-2 text-slate-300 block"></i>
                        কোনো চেকআউট প্রোফাইল পাওয়া যায়নি। "+ নতুন প্রোফাইল তৈরি করুন" বাটনে ক্লিক করুন।
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($checkoutProfiles as $profile): ?>
                    <?php 
                        $isCurrentShop = ((int)($profile['tenant_id'] ?? 1) === (int)$activeTenantId);
                    ?>
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-4 py-4 font-bold text-slate-900">
                            <div class="flex items-center gap-2">
                                <span><?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ($isCurrentShop): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-orange-100 text-orange-700 border border-orange-200">এই শপের</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">গ্লোবাল</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-slate-700 text-xs max-w-xs truncate" title="<?= htmlspecialchars($profile['product_names'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars($profile['product_names'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td class="px-4 py-4 text-slate-600 text-xs">
                            <?php if (!empty($profile['is_free_delivery'])): ?>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-black text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    <i class="fa-solid fa-truck-fast text-[10px]"></i> ফ্রি ডেলিভারি
                                </span>
                            <?php else: ?>
                                <div class="font-semibold text-slate-800">ঢাকার ভিতরে: ৳<?= number_format((float)$profile['delivery_charge_inside'], 2); ?></div>
                                <div class="text-slate-500">ঢাকার বাইরে: ৳<?= number_format((float)$profile['delivery_charge_outside'], 2); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-4 text-slate-600 font-mono text-xs">
                            <?= htmlspecialchars($profile['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <button type="button" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100 profile-edit-btn cursor-pointer" data-profile='<?= json_encode(['id' => (int)$profile['id'], 'profile_name' => $profile['profile_name'], 'slug' => $profile['slug'], 'delivery_charge_inside' => (float)$profile['delivery_charge_inside'], 'delivery_charge_outside' => (float)$profile['delivery_charge_outside'], 'is_free_delivery' => (int)($profile['is_free_delivery'] ?? 0)], JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG); ?>'><i class="fa-solid fa-pen-to-square mr-1 text-slate-400"></i> এডিট</button>
                                <?php if ($isCurrentShop || (int)$activeTenantId === 1): ?>
                                    <button type="button" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-600 transition hover:bg-rose-50 profile-delete-btn cursor-pointer" data-profile-id="<?= (int)$profile['id']; ?>" data-profile-name="<?= htmlspecialchars($profile['profile_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-trash-can mr-1 text-rose-400"></i> মুছুন</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/checkout_settings_modals.php'; ?>

<!-- Tom Select CSS & Dynamic Script Injection -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css">
<style>
.ts-dropdown { z-index: 99999 !important; border-radius: 0.75rem !important; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important; border: 1px solid #e2e8f0 !important; max-height: 250px !important; }
.ts-control { border-radius: 0.75rem !important; min-height: 42px !important; border-color: #cbd5e1 !important; padding: 6px 10px !important; }
.ts-control.focus { border-color: #ea580c !important; box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15) !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>window._checkoutCsrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>;</script>
<script src="../assets/js/checkout_settings.js?v=<?= (string)(@filemtime(__DIR__ . '/../../../assets/js/checkout_settings.js') ?: time()) ?>"></script>
