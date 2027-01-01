<?php
declare(strict_types=1);

/**
 * Public Shop Catalog Product Grid Component
 * Modular catalog grid extracted from shop.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
$shopTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../helpers/misty_image_helper.php';
require_once __DIR__ . '/../helpers/jskids_image_helper.php';
require_once __DIR__ . '/../helpers/ayan_image_helper.php';
$shopImgIdx = 0;
?>
<main class="mx-auto max-w-7xl px-4 lg:px-6 pt-2">
  <?php if (empty($filteredProducts)): ?>
    <div class="flex flex-col items-center justify-center rounded-3xl border border-neutral-200 bg-white p-12 text-center my-6">
      <div class="grid h-16 w-16 place-items-center rounded-full bg-rose-50 text-rose-500 mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
        </svg>
      </div>
      <h3 class="text-base font-bold text-neutral-900" data-i18n="no_products_found"><?= lander_t('no_products_found', 'No products found', 'কোনো পণ্য পাওয়া যায়নি') ?></h3>
      <p class="text-xs text-neutral-500 mt-1 max-w-xs" data-i18n="no_products_sub"><?= lander_t('no_products_sub', 'Please search with another category or keyword.', 'অনুগ্রহ করে অন্য কোনো ক্যাটাগরি বা কীওয়ার্ড দিয়ে অনুসন্ধান করুন।') ?></p>
      <a href="shop.php" data-i18n="view_all_products" class="mt-4 rounded-full bg-rose-600 px-5 py-2 text-xs font-bold text-white hover:bg-rose-700 transition-colors">
        <?= lander_t('view_all_products', 'View all products', 'সকল পণ্য দেখুন') ?>
      </a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 lg:gap-4">
      <?php foreach ($filteredProducts as $product): ?>
        <div class="product-item group relative flex flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-neutral-300 hover:shadow-lg">
          
          <!-- Image & Badge -->
          <div class="relative overflow-hidden bg-neutral-100 aspect-square">
            <?php if (!empty($product['discount'])): ?>
              <span class="absolute left-2.5 top-2.5 z-10 rounded-lg bg-rose-600 px-2.5 py-0.5 text-[11px] font-extrabold text-white shadow-sm badge-shimmer">
                -<?= htmlspecialchars((string)$product['discount']) ?>%
              </span>
            <?php endif; ?>

            <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" class="block h-full w-full">
              <img 
                src="<?= htmlspecialchars($shopTenantId === 2 ? misty_img_url((string)$product['image'], 360) : ($shopTenantId === 3 ? jskids_img_url((string)$product['image'], 360) : ($shopTenantId === 6 ? ayan_img_url((string)$product['image'], 360) : (string)$product['image']))) ?>" <?php if (in_array($shopTenantId, [2, 3, 6], true)): $mistySrcset = $shopTenantId === 2 ? misty_img_srcset((string)$product['image'], [240, 360, 480]) : ($shopTenantId === 6 ? ayan_img_srcset((string)$product['image'], [240, 360, 480]) : jskids_img_srcset((string)$product['image'], [240, 360, 480])); if ($mistySrcset !== ''): ?>srcset="<?= htmlspecialchars($mistySrcset) ?>"<?php endif; endif; ?> 
                alt="<?= htmlspecialchars($product['title']) ?>" 
                width="300"
                height="300"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
                loading="<?= ((in_array($shopTenantId, [2, 3, 6], true)) && $shopImgIdx < 2) ? 'eager' : 'lazy' ?>"
                decoding="async"
                <?php if (in_array($shopTenantId, [2, 3, 6], true)): ?><?= $shopImgIdx === 0 ? 'fetchpriority="high" ' : ($shopImgIdx >= 2 ? 'fetchpriority="low" ' : '') ?>sizes="(max-width: 767px) calc(50vw - 22px), (max-width: 1023px) calc(33vw - 27px), 296px"<?php endif; ?>
              />
              <?php $shopImgIdx++; ?>
            </a>

            <!-- Quick Add -->
            <button 
              type="button" 
              class="quick-add-btn absolute top-2.5 right-2.5 grid <?= $shopTenantId === 3 ? 'h-11 w-11' : 'h-9 w-9' ?> place-items-center rounded-full bg-white/95 text-rose-600 shadow-md backdrop-blur-sm transition-all hover:bg-rose-600 hover:text-white active:scale-90"
              data-id="<?= htmlspecialchars((string)$product['id']) ?>"
              data-title="<?= htmlspecialchars($product['title']) ?>"
              data-price="<?= htmlspecialchars((string)$product['price']) ?>"
              data-image="<?= htmlspecialchars($product['image']) ?>"
              data-stock="<?= (int)($product['stock_quantity'] ?? 0) ?>"
              title="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"
              data-i18n-title="add_to_cart"<?php if ($shopTenantId === 3): ?> aria-label="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"<?php endif; ?>
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
              </svg>
            </button>
          </div>

          <!-- Details -->
          <div class="flex flex-1 flex-col p-3 sm:p-3.5">
            <div class="flex items-center justify-between text-[11px] text-neutral-500">
              <span class="font-medium text-rose-600" data-i18n-badge="<?= htmlspecialchars($product['badge']) ?>"><?= htmlspecialchars(lander_translate_badge($product['badge'])) ?></span>
              <?php if (!empty($product['rating'])): ?>
              <span class="flex items-center gap-0.5 text-amber-500 font-bold">
                ★ <?= htmlspecialchars((string)$product['rating']) ?>
              </span>
              <?php endif; ?>
            </div>

            <h3 class="text-[13px] sm:text-[14px] font-bold text-neutral-900 line-clamp-2 mt-1 leading-snug group-hover:text-rose-600 transition-colors">
              <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>">
                <?= htmlspecialchars($product['title']) ?>
              </a>
            </h3>

            <!-- Price -->
            <div class="flex items-baseline gap-2 pt-2">
              <span class="text-[15px] sm:text-[17px] font-black text-neutral-900 tabular-nums">
                ৳<?= number_format($product['price']) ?>
              </span>
              <?php if (!empty($product['regular_price']) && $product['regular_price'] > $product['price']): ?>
                <span class="text-[11px] sm:text-[12px] text-neutral-400 line-through tabular-nums">
                  ৳<?= number_format($product['regular_price']) ?>
                </span>
              <?php endif; ?>
            </div>

            <!-- Order Action -->
            <div class="mt-auto pt-3">
              <a 
                href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" 
                class="flex min-h-10 w-full items-center justify-center gap-1.5 rounded-2xl px-3 py-2 text-[13px] font-bold text-white shadow-sm active:scale-95 transition-all text-center"
                style="background-color: <?= htmlspecialchars($shopTheme) ?>;"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                <span data-i18n="order_btn"><?= lander_t('order_btn', 'Order Now', 'অর্ডার করুন') ?></span>
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
