<?php
declare(strict_types=1);

/**
 * Mobile Bottom Navigation Bar Component
 * Fixed at the bottom for smooth app-like navigation on smartphones.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$navStore = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$navPhone = !empty($navStore['phone']) ? $navStore['phone'] : '01700000000';
$navIsMisty = (int)($navStore['id'] ?? 0) === 2;
$navIsJskids = (int)($navStore['id'] ?? 0) === 3;
?>
<?php if ($navIsMisty || $navIsJskids): ?>
<style>
/* Tenant 2 + tenant 3 (jskidsmart.com): 44px bottom-nav tap targets + safe area. */
@media (max-width: 1023px) {
  #mistyMobileNav { padding-bottom: calc(0.375rem + env(safe-area-inset-bottom, 0px)); }
  #mistyMobileNav a, #mistyMobileNav button { min-height: 44px; min-width: 44px; justify-content: center; }
}
</style>
<?php endif; ?>
<nav<?= ($navIsMisty || $navIsJskids) ? ' id="mistyMobileNav"' : '' ?> class="lg:hidden fixed bottom-0 left-0 right-0 z-40 border-t border-neutral-200/90 bg-white/95 backdrop-blur-md px-3 py-1.5 shadow-lg">
  <div class="flex items-center justify-around">
    
    <!-- Home -->
    <a href="/" class="flex flex-col items-center gap-0.5 text-rose-600 font-bold">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span class="text-[10px]" data-i18n="nav_home"><?= lander_t('nav_home', 'Home', 'হোম') ?></span>
    </a>

    <!-- Shop / Catalog -->
    <a href="shop.php" class="flex flex-col items-center gap-0.5 text-neutral-600 hover:text-rose-600 transition-colors font-medium">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
      </svg>
      <span class="text-[10px]" data-i18n="nav_shop"><?= lander_t('nav_shop', 'Shop', 'শপ') ?></span>
    </a>

    <!-- Order Tracking -->
    <a href="track.php" class="flex flex-col items-center gap-0.5 text-neutral-600 hover:text-rose-600 transition-colors font-medium">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s-8-4.5-8-11.8A8 8 0 0 1 12 2a8 8 0 0 1 8 8.2c0 7.3-8 11.8-8 11.8z"/><circle cx="12" cy="10" r="3"/>
      </svg>
      <span class="text-[10px]" data-i18n="nav_tracking"><?= lander_t('nav_tracking', 'Tracking', 'ট্র্যাকিং') ?></span>
    </a>

    <!-- Cart Trigger -->
    <button id="mobile-nav-cart-btn" type="button" class="relative flex flex-col items-center gap-0.5 text-neutral-600 hover:text-rose-600 transition-colors font-medium">
      <div class="relative">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        </svg>
        <span id="mobile-nav-cart-badge" class="absolute -top-1 -right-2 grid h-4 w-4 place-items-center rounded-full bg-rose-600 text-[10px] font-bold text-white leading-none">0</span>
      </div>
      <span class="text-[10px]" data-i18n="nav_cart"><?= lander_t('nav_cart', 'Cart', 'কার্ট') ?></span>
    </button>

    <!-- Hotline Call -->
    <a href="tel:<?= htmlspecialchars($navPhone) ?>" class="flex flex-col items-center gap-0.5 text-neutral-600 hover:text-rose-600 transition-colors font-medium">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
      </svg>
      <span class="text-[10px]" data-i18n="nav_call"><?= lander_t('nav_call', 'Call Us', 'কল করুন') ?></span>
    </a>

  </div>
</nav>
