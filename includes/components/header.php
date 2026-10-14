<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/i18n_helper.php';

$storeInfo = function_exists('kintecay_store_info') ? kintecay_store_info() : ['name' => 'Kintecay shop'];
$curStoreName = $storeInfo['name'] ?? 'Kintecay shop';
$curThemeColor = $storeInfo['theme_color'] ?? '#E11D48';
$isCustomStore = !empty($storeInfo['is_custom']);
?>
<header class="sticky top-0 z-40 border-b border-neutral-200 bg-white">
  <!-- Desktop Header -->
  <div class="hidden lg:block">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-2.5 xl:gap-6">
      
      <!-- Brand Logo -->
      <a href="/" class="inline-flex items-center gap-2 min-h-10 shrink-0 group" aria-label="<?= htmlspecialchars($curStoreName) ?>">
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-sm font-black text-lg group-hover:scale-105 transition-transform" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          <?= htmlspecialchars(mb_substr($curStoreName, 0, 1)) ?>
        </div>
        <span class="tracking-tight whitespace-nowrap text-[20px] font-extrabold" style="color: <?= htmlspecialchars($curThemeColor) ?>;">
          <?php if ($isCustomStore): ?>
            <?= htmlspecialchars($curStoreName) ?>
          <?php else: ?>
            KhajuraBazar <span class="text-neutral-900 font-bold text-[18px]">Shop</span>
          <?php endif; ?>
        </span>
      </a>

      <!-- Search Bar -->
      <div class="mx-4 flex h-10 w-full min-w-0 max-w-xl shrink items-center gap-2 rounded-full border border-neutral-300 bg-neutral-50 px-4 transition-all focus-within:border-rose-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-rose-500/15">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <input 
          id="store-search-desktop" 
          type="text" 
          aria-label="<?= htmlspecialchars(lander_t('search_placeholder', 'Search products', 'পণ্য খুঁজুন')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('search_placeholder', 'Search products...', 'পণ্য খুঁজুন...')) ?>" 
          data-i18n-placeholder="search_placeholder"
          class="h-full min-h-10 w-full min-w-0 flex-1 border-0 bg-transparent text-[14px] text-neutral-900 placeholder:text-neutral-400 focus:outline-none" 
        />
      </div>

      <!-- Action Items -->
      <div class="flex shrink-0 items-center gap-2.5">
        <!-- App Button -->
        <button id="header-app-install-btn" type="button" class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-100 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>
          </svg>
          <span data-i18n="app"><?= lander_t('app', 'App', 'অ্যাপ') ?></span>
        </button>

        <!-- Track Order Button -->
        <a href="track.php" class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-neutral-100 px-3 py-1.5 text-xs font-bold text-neutral-700 hover:bg-neutral-200 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s-8-4.5-8-11.8A8 8 0 0 1 12 2a8 8 0 0 1 8 8.2c0 7.3-8 11.8-8 11.8z"/><circle cx="12" cy="10" r="3"/>
          </svg>
          <span data-i18n="tracking"><?= lander_t('tracking', 'Tracking', 'ট্র্যাকিং') ?></span>
        </a>

        <!-- Dual-Language Switcher (EN | বাং) -->
        <?php require __DIR__ . '/lang_switcher.php'; ?>

        <!-- Cart Trigger -->
        <button id="cart-drawer-trigger-desktop" type="button" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full text-neutral-700 hover:bg-neutral-100 transition-colors" title="<?= htmlspecialchars(lander_t('cart', 'Cart', 'কার্ট')) ?>" data-i18n-title="cart">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span id="cart-badge-desktop" class="absolute -top-1 -right-1 grid h-4 w-4 place-items-center rounded-full text-[10px] font-bold text-white leading-none" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">0</span>
        </button>
      </div>
    </div>

    <!-- Category Sub-Nav -->
    <?php $headerCats = function_exists('kintecay_categories') ? kintecay_categories() : []; ?>
    <div class="border-t border-neutral-200/70 bg-neutral-50/60">
      <nav class="mx-auto flex max-w-7xl items-center gap-6 overflow-x-auto px-6 py-2 text-[13px] font-medium text-neutral-700 no-scrollbar xl:text-[14px]">
        <a href="#flash-sale" data-i18n="offers" class="inline-flex shrink-0 items-center whitespace-nowrap pb-0.5 font-bold transition-colors" style="color: <?= htmlspecialchars($curThemeColor) ?>;"><?= lander_t('offers', 'Offers', 'অফার') ?></a>
        <?php foreach (array_slice($headerCats, 1, 6) as $hCat): ?>
          <a href="shop.php?cat=<?= htmlspecialchars($hCat['id']) ?>" data-i18n-cat="<?= htmlspecialchars($hCat['name']) ?>" class="inline-flex shrink-0 items-center whitespace-nowrap pb-0.5 transition-colors hover:text-neutral-900"><?= htmlspecialchars(lander_translate_category($hCat['name'])) ?></a>
        <?php endforeach; ?>
        <a href="shop.php" data-i18n="all_products" class="inline-flex shrink-0 items-center whitespace-nowrap pb-0.5 font-bold hover:underline" style="color: <?= htmlspecialchars($curThemeColor) ?>;"><?= lander_t('all_products', 'All Products', 'সব প্রোডাক্ট') ?></a>
      </nav>
    </div>
  </div>

  <!-- Mobile Header -->
  <div class="lg:hidden">
    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
      <a href="/" class="inline-flex items-center gap-2">
        <div class="h-8 w-8 rounded-lg flex items-center justify-center text-white shadow-xs font-black text-base" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">
          <?= htmlspecialchars(mb_substr($curStoreName, 0, 1)) ?>
        </div>
        <span class="text-[18px] font-extrabold tracking-tight" style="color: <?= htmlspecialchars($curThemeColor) ?>;">
          <?php if ($isCustomStore): ?>
            <?= htmlspecialchars($curStoreName) ?>
          <?php else: ?>
            KhajuraBazar <span class="text-neutral-900 font-bold text-base">Shop</span>
          <?php endif; ?>
        </span>
      </a>

      <div class="flex items-center gap-1.5 sm:gap-2">
        <?php require __DIR__ . '/lang_switcher.php'; ?>
        <button id="cart-drawer-trigger-mobile" type="button" class="relative grid h-9 w-9 place-items-center rounded-full bg-neutral-100 text-neutral-800" title="<?= htmlspecialchars(lander_t('cart', 'Cart', 'কার্ট')) ?>" data-i18n-title="cart">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
          </svg>
          <span id="cart-badge-mobile" class="absolute -top-1 -right-1 grid h-4 w-4 place-items-center rounded-full text-[10px] font-bold text-white leading-none" style="background-color: <?= htmlspecialchars($curThemeColor) ?>;">0</span>
        </button>
      </div>
    </div>

    <!-- Mobile Search -->
    <div class="px-4 pb-2">
      <div class="flex h-9 items-center gap-2 rounded-full border border-neutral-300 bg-neutral-50 px-3.5 focus-within:border-neutral-500 focus-within:bg-white focus-within:ring-2 focus-within:ring-black/5">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <input 
          id="store-search-mobile" 
          type="text" 
          aria-label="<?= htmlspecialchars(lander_t('search_placeholder', 'Search products', 'পণ্য খুঁজুন')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('search_placeholder', 'Search products...', 'পণ্য খুঁজুন...')) ?>" 
          data-i18n-placeholder="search_placeholder"
          class="h-full w-full border-0 bg-transparent text-[13px] text-neutral-800 placeholder:text-neutral-400 focus:outline-none" 
        />
      </div>
    </div>

    <!-- Mobile Category Strip -->
    <div class="border-t border-neutral-100 bg-neutral-50/90 px-4 py-1.5 overflow-x-auto no-scrollbar">
      <div class="flex items-center gap-4 text-xs font-semibold text-neutral-700 whitespace-nowrap">
        <a href="#flash-sale" data-i18n="offers" class="font-bold" style="color: <?= htmlspecialchars($curThemeColor) ?>;"><?= lander_t('offers', 'Offers', 'অফার') ?></a>
        <?php foreach (array_slice($headerCats, 1, 5) as $mCat): ?>
          <a href="shop.php?cat=<?= htmlspecialchars($mCat['id']) ?>" data-i18n-cat="<?= htmlspecialchars($mCat['name']) ?>" class="hover:text-neutral-900 transition-colors"><?= htmlspecialchars(lander_translate_category($mCat['name'])) ?></a>
        <?php endforeach; ?>
        <a href="shop.php" data-i18n="all" class="font-bold" style="color: <?= htmlspecialchars($curThemeColor) ?>;"><?= lander_t('all', 'All', 'সব') ?></a>
      </div>
    </div>
  </div>
</header>
