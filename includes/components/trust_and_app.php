<?php
declare(strict_types=1);

/**
 * Trust Badges & App Install Strip Component
 * Matches mistyranishop.com layout exactly.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
$trustTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
?>
<!-- 3-Column Trust Strip -->
<section class="mx-auto max-w-7xl px-4 py-6 lg:px-6 lg:py-8">
  <div class="grid grid-cols-3 gap-2 rounded-2xl border border-neutral-200/80 bg-white p-3 lg:gap-4 lg:p-5 shadow-2xs">
    
    <!-- Fast Delivery -->
    <div class="flex flex-col items-center justify-center gap-1.5 py-2 text-center">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-rose-600 lg:h-7 lg:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-5l-3-4h-5v10"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>
      </svg>
      <span class="text-xs font-bold text-neutral-800 lg:text-sm" data-i18n="fast_delivery">
        <?= lander_t('fast_delivery', 'Fast Delivery', 'দ্রুত ডেলিভারি') ?>
      </span>
      <?php if ($trustTenantId === 5): ?>
      <span class="text-[11px] text-neutral-500 text-center leading-tight">প্যান্ট ডায়াপারে ফ্রি ডেলিভারি; অন্য পণ্যে ঢাকায় ৳৬০, বাইরে ৳১০০</span>
      <?php endif; ?>
    </div>

    <!-- Safe Payment -->
    <div class="flex flex-col items-center justify-center gap-1.5 py-2 text-center">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-rose-600 lg:h-7 lg:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
      </svg>
      <span class="text-xs font-bold text-neutral-800 lg:text-sm" data-i18n="safe_payment">
        <?= lander_t('safe_payment', 'Secure Payment', 'নিরাপদ পেমেন্ট') ?>
      </span>
    </div>

    <!-- Easy Return -->
    <div class="flex flex-col items-center justify-center gap-1.5 py-2 text-center">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-rose-600 lg:h-7 lg:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>
      </svg>
      <span class="text-xs font-bold text-neutral-800 lg:text-sm" <?= $trustTenantId === 5 ? '' : 'data-i18n="easy_return"' ?>>
        <?= $trustTenantId === 5 ? 'ভুল/নষ্ট পণ্যে ২৪ ঘণ্টায় রিটার্ন' : lander_t('easy_return', 'Easy Return', 'সহজ রিটার্ন') ?>
      </span>
    </div>

  </div>
</section>


