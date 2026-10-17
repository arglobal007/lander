<?php
declare(strict_types=1);

/**
 * Trust Badges & App Install Strip Component
 * Matches mistyranishop.com layout exactly.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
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
      <span class="text-xs font-bold text-neutral-800 lg:text-sm" data-i18n="easy_return">
        <?= lander_t('easy_return', 'Easy Return', 'সহজ রিটার্ন') ?>
      </span>
    </div>

  </div>
</section>

<!-- App Install Banner Strip -->
<div class="border-y border-neutral-200/80 bg-gradient-to-r from-rose-500/10 via-rose-500/5 to-rose-500/10">
  <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-4 sm:flex-row">
    <div class="flex items-center gap-3 text-center sm:text-left">
      <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-rose-500/15 text-rose-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>
        </svg>
      </div>
      <div class="min-w-0">
        <div class="text-sm font-bold text-rose-600" data-i18n="install_app_title">
          <?= lander_t('install_app_title', 'Install our App', 'আমাদের App ইনস্টল করুন') ?>
        </div>
        <div class="mt-0.5 text-[11px] text-neutral-500" data-i18n="install_app_sub">
          <?= lander_t('install_app_sub', 'Fast Ordering · Offline Access · Instant Updates', 'দ্রুত অর্ডার · অফলাইন ব্রাউজিং · ইনস্ট্যান্ট নোটিফিকেশন') ?>
        </div>
      </div>
    </div>

    <button 
      type="button" 
      id="strip-app-install-btn" 
      class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-rose-700 active:scale-95 transition-all whitespace-nowrap cursor-pointer"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>
      </svg>
      <span data-i18n="install_app_btn"><?= lander_t('install_app_btn', 'Install App', 'অ্যাপ ইনস্টল করুন') ?></span>
    </button>
  </div>
</div>
