<?php
declare(strict_types=1);

/**
 * Product Details Page Related Products Section Component
 * Modular sub-component extracted from product.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
$relTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
if ($relTenantId === 3) require_once __DIR__ . '/../helpers/jskids_image_helper.php';
?>
<?php if (!empty($relatedProducts)): ?>
  <div class="pt-12">
    <h2 class="text-[18px] sm:text-[22px] font-black text-neutral-900 mb-4" data-i18n="related_products">
      <?= lander_t('related_products', 'You May Also Like', 'আরও পছন্দ হতে পারে') ?>
    </h2>
    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
      <?php foreach ($relatedProducts as $rel): ?>
        <a href="product.php?id=<?= $rel['id'] ?>" class="group block rounded-2xl border border-neutral-200 bg-white p-3 hover:border-rose-400 hover:shadow-md transition-all">
          <div class="aspect-square rounded-xl overflow-hidden bg-neutral-100 mb-2">
            <?php $relImg = $relTenantId === 3 ? jskids_img_url((string)$rel['image'], 360) : (string)$rel['image']; $relSrcset = $relTenantId === 3 ? jskids_img_srcset((string)$rel['image'], [240, 360, 480]) : ''; ?><img src="<?= htmlspecialchars($relImg) ?>"<?php if ($relSrcset !== ''): ?> srcset="<?= htmlspecialchars($relSrcset) ?>" sizes="(max-width: 639px) calc(50vw - 42px), 260px"<?php endif; ?> alt="<?= htmlspecialchars($rel['title']) ?>" width="300" height="300" class="h-full w-full object-cover group-hover:scale-105 transition-transform" loading="lazy" decoding="async" fetchpriority="low" />
          </div>
          <h4 class="text-xs font-bold text-neutral-900 line-clamp-1 group-hover:text-rose-600 transition-colors"><?= htmlspecialchars($rel['title']) ?></h4>
          <div class="text-xs font-black text-rose-600 mt-1">৳<?= number_format($rel['price']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
