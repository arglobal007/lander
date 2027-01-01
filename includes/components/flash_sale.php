<?php
declare(strict_types=1);

/**
 * Flash Sale ("On sale.") Component
 * Matches mistyranishop.com aesthetic with magenta accents and clean product cards.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$allProducts = kintecay_products();
if (empty($allProducts)) {
    return;
}
$flashProducts = array_filter($allProducts, static fn($p) => !empty($p['is_flash_sale']));
$flashTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../helpers/misty_image_helper.php';
require_once __DIR__ . '/../helpers/jskids_image_helper.php';
require_once __DIR__ . '/../helpers/ayan_image_helper.php';
if (in_array($flashTenantId, [2, 3, 5, 6], true)) { $flashProducts = array_slice(array_values($flashProducts), 0, 4); }
if (empty($flashProducts)) {
    $flashProducts = array_slice($allProducts, 0, 4);
}
$flashStoreInfo = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$flashStoreName = $flashStoreInfo['name'] ?? 'Online Shop';
$flashTheme = $flashStoreInfo['theme_color'] ?? '#E11D48';
$flashImgIdx = 0;
?>
<section id="flash-sale" class="mx-auto max-w-7xl px-4 pt-8 lg:px-6 lg:pt-9">
  <div class="rounded-2xl border border-neutral-200/80 bg-neutral-50/50 p-4 lg:p-5 shadow-xs">
    
    <!-- Header with Countdown Timer -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <span class="inline-flex items-center gap-1.5 text-[16px] font-extrabold lg:text-[18px]" style="color: <?= htmlspecialchars($flashTheme) ?>;">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 fill-current" viewBox="0 0 24 24">
            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
          </svg>
          <span data-i18n="on_sale"><?= lander_t('on_sale', 'On sale.', 'অন সেল') ?></span>
        </span>

        <?php if ($flashTenantId !== 5): ?>
        <!-- Live Countdown (hidden for Maya Moni: no evergreen urgency) -->
        <div class="flex items-center gap-1.5 text-xs font-semibold text-neutral-700 bg-white px-2.5 py-1 rounded-full border border-neutral-200 shadow-2xs">
          <span class="text-neutral-500 text-[11px]" data-i18n="ends_in"><?= lander_t('ends_in', 'Ends in:', 'সময় বাকি:') ?></span>
          <span id="flash-hours" class="rounded px-1.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums" style="background-color: <?= htmlspecialchars($flashTheme) ?>;">04</span>
          <span class="font-bold">:</span>
          <span id="flash-minutes" class="rounded px-1.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums" style="background-color: <?= htmlspecialchars($flashTheme) ?>;">59</span>
          <span class="font-bold">:</span>
          <span id="flash-seconds" class="rounded px-1.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums" style="background-color: <?= htmlspecialchars($flashTheme) ?>;">37</span>
        </div>
        <?php endif; ?>
      </div>

      <a href="shop.php" class="inline-flex items-center gap-0.5 text-[13px] font-medium hover:underline" style="color: <?= htmlspecialchars($flashTheme) ?>;">
        <span data-i18n="see_more"><?= lander_t('see_more', 'See more', 'আরও দেখুন') ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m9 18 6-6-6-6"/>
        </svg>
      </a>
    </div>

    <!-- On Sale Products Grid -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 lg:gap-4">
      <?php foreach ($flashProducts as $product): ?>
        <div class="product-item group relative flex flex-col overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-2.5 sm:p-3 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-neutral-300 hover:shadow-md" itemscope itemtype="https://schema.org/Product">
          
          <!-- Image Wrapper -->
          <div class="relative overflow-hidden rounded-xl bg-neutral-100 aspect-square">
            <?php if (!empty($product['discount'])): ?>
              <span class="absolute left-2 top-2 z-10 rounded-md bg-rose-600 px-2 py-0.5 text-[10px] sm:text-[11px] font-extrabold text-white shadow-xs">
                -<?= htmlspecialchars((string)$product['discount']) ?>%
              </span>
            <?php endif; ?>

            <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" class="block h-full w-full">
              <img 
                src="<?= htmlspecialchars($flashTenantId === 2 ? misty_img_url((string)$product['image'], 360) : ($flashTenantId === 3 ? jskids_img_url((string)$product['image'], 360) : ($flashTenantId === 6 ? ayan_img_url((string)$product['image'], 360) : (string)$product['image']))) ?>" <?php if (in_array($flashTenantId, [2, 3, 6], true)): $mistySrcset = $flashTenantId === 2 ? misty_img_srcset((string)$product['image'], [240, 360, 480]) : ($flashTenantId === 6 ? ayan_img_srcset((string)$product['image'], [240, 360, 480]) : jskids_img_srcset((string)$product['image'], [240, 360, 480])); if ($mistySrcset !== ''): ?>srcset="<?= htmlspecialchars($mistySrcset) ?>"<?php endif; endif; ?> 
                alt="<?= htmlspecialchars($product['title']) ?>" 
                width="300"
                height="300"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
                loading="lazy"
                decoding="async"
                <?php if (in_array($flashTenantId, [2, 3, 6], true)): ?><?= $flashImgIdx >= 2 ? 'fetchpriority="low" ' : '' ?>sizes="(max-width: 767px) calc(50vw - 58px), (max-width: 1023px) calc(33vw - 53px), 262px"<?php endif; ?>
                itemprop="image"
              />
              <?php $flashImgIdx++; ?>
            </a>

            <!-- Quick Add to Cart -->
            <button 
              type="button" 
              class="quick-add-btn absolute top-2 right-2 grid <?= $flashTenantId === 3 ? 'h-11 w-11' : 'h-8 w-8' ?> place-items-center rounded-full bg-white text-rose-600 shadow-md transition-transform hover:scale-110 active:scale-90"
              data-id="<?= htmlspecialchars((string)$product['id']) ?>"
              data-title="<?= htmlspecialchars($product['title']) ?>"
              data-price="<?= htmlspecialchars((string)$product['price']) ?>"
              data-currency="BDT"
              data-image="<?= htmlspecialchars($product['image']) ?>"
              data-stock="<?= (int)($product['stock_quantity'] ?? 0) ?>"
              title="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"
              data-i18n-title="add_to_cart"<?php if ($flashTenantId === 3): ?> aria-label="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"<?php endif; ?>
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
              </svg>
            </button>
          </div>

          <!-- Product Details -->
          <div class="flex flex-1 flex-col pt-2">
            <span class="text-[10px] text-neutral-400 font-medium line-clamp-1" itemprop="brand"><?= htmlspecialchars($flashStoreName) ?></span>
            
            <h3 class="text-[12px] sm:text-[13px] font-bold text-neutral-900 line-clamp-2 mt-0.5 leading-snug group-hover:text-rose-600 transition-colors" itemprop="name">
              <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>">
                <?= htmlspecialchars($product['title']) ?>
              </a>
            </h3>

            <!-- Price -->
            <div class="flex items-baseline gap-1.5 mt-auto pt-2" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
              <meta itemprop="priceCurrency" content="BDT" />
              <meta itemprop="price" content="<?= htmlspecialchars((string)$product['price']) ?>" />
              <meta itemprop="availability" content="https://schema.org/InStock" />
              <span class="text-[14px] sm:text-[16px] font-extrabold text-neutral-900 tabular-nums">
                ৳<?= number_format($product['price']) ?>
              </span>
              <?php if (!empty($product['regular_price']) && $product['regular_price'] > $product['price']): ?>
                <span class="text-[11px] text-neutral-400 line-through tabular-nums">
                  ৳<?= number_format($product['regular_price']) ?>
                </span>
              <?php endif; ?>
            </div>

            <!-- Dynamic Brand Order Button -->
            <a 
              href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" 
              class="mt-2 inline-flex min-h-9 sm:min-h-10 w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-[12px] sm:text-[13px] font-bold text-white shadow-sm active:scale-95 transition-all text-center"
              style="background-color: <?= htmlspecialchars($flashTheme) ?>;"
            >
              <span data-i18n="order_now"><?= lander_t('order_now', 'Order Now', 'অর্ডার নাও') ?></span>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>
