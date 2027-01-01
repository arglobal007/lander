<?php
declare(strict_types=1);

/**
 * Featured Products Section Component
 * Matches mistyranishop.com "Featured." layout with responsive 6-col grid.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$allProducts = kintecay_products();
$gridStoreInfo = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$gridStoreName = $gridStoreInfo['name'] ?? 'Online Shop';
$gridTheme = $gridStoreInfo['theme_color'] ?? '#E11D48';
$gridTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../helpers/misty_image_helper.php';
require_once __DIR__ . '/../helpers/jskids_image_helper.php';
require_once __DIR__ . '/../helpers/ayan_image_helper.php';
$featuredProducts = count($allProducts) > 6 ? array_slice($allProducts, 0, 12) : $allProducts;
if (in_array($gridTenantId, [2, 3, 5, 6], true)) {
    // Avoid repeating the 4 flash-sale items above on the homepage.
    $featuredProducts = array_slice($allProducts, 4, 12);
    if (empty($featuredProducts)) $featuredProducts = array_slice($allProducts, 0, 12);
}
?>
<section id="all-products" class="mx-auto max-w-7xl px-4 pt-8 pb-4 lg:px-6 lg:pt-9">
  <div class="mb-4 flex items-end justify-between">
    <h2 class="text-[20px] font-bold text-neutral-900 lg:text-[24px]" <?= in_array($gridTenantId, [2, 3, 5, 6], true) ? '' : 'data-i18n="featured_title"' ?>>
      <?= in_array($gridTenantId, [2, 3, 5, 6], true) ? 'বাচ্চাদের সেরা পণ্য' : lander_t('featured_title', 'Featured.', 'ফিচার্ড') ?>
    </h2>
    <span class="text-xs text-neutral-500 font-medium" <?= in_array($gridTenantId, [2, 3, 5, 6], true) ? '' : 'data-i18n="premium_collection"' ?>>
      <?= in_array($gridTenantId, [2, 3, 5, 6], true) ? 'ক্যাশ অন ডেলিভারি সারা দেশে' : lander_t('premium_collection', 'Premium Collection', 'প্রিমিয়াম কালেকশন') ?>
    </span>
  </div>

  <?php if (empty($allProducts)): ?>
    <div class="rounded-2xl border border-dashed border-neutral-300 bg-white p-12 text-center my-6 shadow-xs">
      <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-neutral-100 text-neutral-400">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        </svg>
      </div>
      <h3 class="text-lg font-bold text-neutral-900">
        <?= lander_t('new_collection', 'New collections arriving soon', 'নতুন কালেকশন দ্রুত যোগ করা হচ্ছে') ?>
      </h3>
      <p class="text-sm text-neutral-500 mt-1 max-w-sm mx-auto">
        <?= htmlspecialchars($gridStoreName) ?> - <?= lander_t('shop_sub', 'Exciting products and offers will be live shortly.', 'এর সকল আকর্ষণীয় পণ্য ও অফার শীঘ্রই লাইভ হবে।') ?>
      </p>
      <a href="tel:<?= htmlspecialchars($gridStoreInfo['phone'] ?? '01700000000') ?>" class="mt-4 inline-flex items-center gap-2 rounded-full px-5 py-2 text-xs font-bold text-white shadow-sm" style="background-color: <?= htmlspecialchars($gridTheme) ?>;">
        <span><?= lander_t('call_hotline', 'Call Hotline Directly', 'সরাসরি হটলাইনে যোগাযোগ করুন') ?></span>
      </a>
    </div>
  <?php else: ?>
    <!-- 6-Column Responsive Grid -->
    <div id="catalog-grid" class="grid auto-rows-fr grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 lg:gap-4">
      <?php foreach ($featuredProducts as $product): ?>
        <div class="product-item group relative flex h-full flex-col overflow-hidden rounded-xl border border-neutral-200/80 bg-white p-2.5 sm:p-3 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-neutral-300 hover:shadow-md" data-category="<?= htmlspecialchars($product['category']) ?>" data-title="<?= htmlspecialchars($product['title']) ?>" itemscope itemtype="https://schema.org/Product">
          
          <!-- Image & Floating Quick Add -->
          <div class="relative overflow-hidden rounded-xl bg-neutral-100 aspect-square">
            <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" class="block h-full w-full">
              <img 
                src="<?= htmlspecialchars($gridTenantId === 2 ? misty_img_url((string)$product['image'], 360) : ($gridTenantId === 3 ? jskids_img_url((string)$product['image'], 360) : ($gridTenantId === 6 ? ayan_img_url((string)$product['image'], 360) : (string)$product['image']))) ?>" <?php if (in_array($gridTenantId, [2, 3, 6], true)): $mistySrcset = $gridTenantId === 2 ? misty_img_srcset((string)$product['image'], [240, 360, 480]) : ($gridTenantId === 6 ? ayan_img_srcset((string)$product['image'], [240, 360, 480]) : jskids_img_srcset((string)$product['image'], [240, 360, 480])); if ($mistySrcset !== ''): ?>srcset="<?= htmlspecialchars($mistySrcset) ?>"<?php endif; endif; ?> 
                alt="<?= htmlspecialchars($product['title']) ?>" 
                width="300"
                height="300"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105"
                loading="lazy"
                decoding="async"
                <?php if (in_array($gridTenantId, [2, 3, 6], true)): ?>fetchpriority="low" sizes="(max-width: 639px) calc(50vw - 42px), (max-width: 767px) calc(33vw - 32px), (max-width: 1023px) calc(25vw - 32px), (max-width: 1279px) calc(20vw - 32px), 170px"<?php endif; ?>
                itemprop="image"
              />
            </a>

            <button 
              type="button" 
              class="quick-add-btn absolute top-2 right-2 grid <?= $gridTenantId === 3 ? 'h-11 w-11' : 'h-8 w-8' ?> place-items-center rounded-full bg-white shadow-md transition-transform hover:scale-110 active:scale-90"
              style="color: <?= htmlspecialchars($gridTheme) ?>;"
              data-id="<?= htmlspecialchars((string)$product['id']) ?>"
              data-title="<?= htmlspecialchars($product['title']) ?>"
              data-price="<?= htmlspecialchars((string)$product['price']) ?>"
              data-currency="BDT"
              data-image="<?= htmlspecialchars($product['image']) ?>"
              data-stock="<?= (int)($product['stock_quantity'] ?? 0) ?>"
              title="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"
              data-i18n-title="add_to_cart"<?php if ($gridTenantId === 3): ?> aria-label="<?= htmlspecialchars(lander_t('add_to_cart', 'Add to Cart', 'কার্টে যোগ করুন')) ?>"<?php endif; ?>
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
              </svg>
            </button>
          </div>

          <!-- Details -->
          <div class="flex flex-1 flex-col pt-2">
            <span class="text-[10px] text-neutral-400 font-medium line-clamp-1" itemprop="brand"><?= htmlspecialchars($gridStoreName) ?></span>
            
            <h3 class="text-[12px] sm:text-[13px] font-medium leading-snug line-clamp-2 text-neutral-900 mt-0.5 transition-colors" itemprop="name">
              <a href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>">
                <?= htmlspecialchars($product['title']) ?>
              </a>
            </h3>

            <!-- Price -->
            <div class="flex items-baseline gap-1.5 mt-auto pt-2" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
              <meta itemprop="priceCurrency" content="BDT" />
              <meta itemprop="price" content="<?= htmlspecialchars((string)$product['price']) ?>" />
              <meta itemprop="availability" content="https://schema.org/InStock" />
              <span class="text-[14px] sm:text-[15px] font-bold text-neutral-900 tabular-nums">
                ৳<?= number_format($product['price']) ?>
              </span>
              <?php if (!empty($product['regular_price']) && $product['regular_price'] > $product['price']): ?>
                <span class="text-[11px] text-neutral-400 line-through tabular-nums">
                  ৳<?= number_format($product['regular_price']) ?>
                </span>
              <?php endif; ?>
            </div>

            <!-- Dynamic Theme Button -->
            <a 
              href="product.php?id=<?= htmlspecialchars((string)$product['id']) ?>" 
              class="mt-2 inline-flex min-h-9 sm:min-h-10 w-full items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-[12px] sm:text-[13px] font-bold text-white shadow-sm active:scale-95 transition-all text-center"
              style="background-color: <?= htmlspecialchars($gridTheme) ?>;"
            >
              <span data-i18n="order_now"><?= lander_t('order_now', 'Order Now', 'অর্ডার নাও') ?></span>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- View More Button -->
    <div class="mt-8 flex justify-center">
      <a href="shop.php" class="inline-flex items-center gap-1.5 rounded-full border border-neutral-200 bg-white px-6 py-2.5 text-xs font-bold text-neutral-700 hover:border-neutral-400 transition-colors shadow-2xs">
        <span data-i18n="see_more"><?= lander_t('see_more', 'View More', 'আরও দেখুন') ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="m9 18 6-6-6-6"/>
        </svg>
      </a>
    </div>
  <?php endif; ?>
</section>
