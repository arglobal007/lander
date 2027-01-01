<?php
declare(strict_types=1);

/**
 * Product Details Page - Gallery & Trust Badges Component
 * Displays main product image, discount tag, and 3-pillar trust guarantee cards.
 * Strictly < 60 lines (Rule 3 compliant).
 */
$galleryTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
$galleryImg = (string)$product['image']; $gallerySrcset = '';
if ($galleryTenantId === 3) {
    require_once __DIR__ . '/../helpers/jskids_image_helper.php';
    $gallerySrcset = jskids_img_srcset($galleryImg, [480, 640, 800]);
    if ($gallerySrcset !== '') $galleryImg = jskids_img_url($galleryImg, 640);
}
?>
<!-- Left: Product Image & Badges -->
<div class="md:col-span-1 lg:col-span-6 space-y-4">
  <div class="relative overflow-hidden rounded-2xl bg-neutral-100 aspect-square border border-neutral-200">
    <?php if (!empty($product['discount'])): ?>
      <span class="absolute left-3 top-3 z-10 rounded-lg px-2.5 py-1 text-xs font-black text-white shadow-sm" style="background-color: <?= htmlspecialchars($productTheme) ?>;">
        -<?= htmlspecialchars((string)$product['discount']) ?>% <span data-i18n="off"><?= lander_t('off', 'OFF', 'ছাড়') ?></span>
      </span>
    <?php endif; ?>
    
    <img 
      src="<?= htmlspecialchars($galleryImg) ?>"<?php if ($gallerySrcset !== ''): ?> srcset="<?= htmlspecialchars($gallerySrcset) ?>" sizes="(max-width: 767px) 100vw, 600px"<?php endif; ?> 
      alt="<?= htmlspecialchars($product['title']) ?>" 
      width="600"
      height="600"
      class="h-full w-full object-cover transition-transform duration-500 hover:scale-105"
      loading="eager"
      fetchpriority="high"
      decoding="async"
    />
  </div>

  <!-- Trust Features -->
  <div class="grid grid-cols-3 gap-2 sm:gap-2.5 pt-2 text-center text-xs">
    <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
      <div class="font-bold" data-i18n="authentic_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('authentic_badge', '100% Authentic', '১০০% অথেনটিক') ?></div>
      <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="quality_sub"><?= lander_t('quality_sub', 'Premium Quality', 'প্রিমিয়াম কোয়ালিটি') ?></div>
    </div>
    <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
      <div class="font-bold" data-i18n="cod_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('cod_badge', 'Cash on Delivery', 'ক্যাশ অন ডেলিভারি') ?></div>
      <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="cod_sub"><?= lander_t('cod_sub', 'Pay Upon Inspection', 'দেখে মূল্য দিন') ?></div>
    </div>
    <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
      <div class="font-bold" data-i18n="return_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('return_badge', 'Return Guarantee', 'রিটার্ন গ্যারান্টি') ?></div>
      <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="return_sub"><?= lander_t('return_sub', 'Within 7 Days', '৭ দিনের মধ্যে') ?></div>
    </div>
  </div>
</div>
