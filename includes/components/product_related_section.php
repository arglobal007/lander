<?php
declare(strict_types=1);

/**
 * Product Details Page Related Products Section Component
 * Modular sub-component extracted from product.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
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
            <img src="<?= htmlspecialchars($rel['image']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" class="h-full w-full object-cover group-hover:scale-105 transition-transform" loading="lazy" decoding="async" />
          </div>
          <h4 class="text-xs font-bold text-neutral-900 line-clamp-1 group-hover:text-rose-600 transition-colors"><?= htmlspecialchars($rel['title']) ?></h4>
          <div class="text-xs font-black text-rose-600 mt-1">৳<?= number_format($rel['price']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
