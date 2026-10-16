<?php
declare(strict_types=1);

/**
 * Product Sticky Mobile Buy Bar Component
 * Modular sub-component extracted from product.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<div class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-neutral-200 p-2.5 px-4 flex items-center justify-between shadow-2xl">
  <div class="flex items-center gap-3">
    <a href="/" class="flex flex-col items-center text-neutral-500 hover:text-rose-600 text-[10px] font-medium" title="<?= htmlspecialchars(lander_t('home', 'Home', 'হোম')) ?>">
      <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      <span data-i18n="home"><?= lander_t('home', 'Home', 'হোম') ?></span>
    </a>
    <div class="h-5 w-px bg-neutral-200"></div>
    <div>
      <div class="text-[10px] text-neutral-500 font-medium" data-i18n="order_amount_label"><?= lander_t('order_amount_label', 'Order Total:', 'অর্ডার মূল্য:') ?></div>
      <div class="text-base font-black text-rose-600 leading-none tabular-nums">৳<?= number_format($product['price']) ?></div>
    </div>
  </div>
  <?php if ($isOutOfStock): ?>
    <a href="tel:<?= htmlspecialchars($store['phone']) ?>" class="rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-2.5 text-xs font-black text-white shadow-md active:scale-95 transition-transform flex items-center gap-1.5">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span data-i18n="out_of_stock"><?= lander_t('out_of_stock', 'Out of Stock (Call us)', 'স্টক শেষ (কল করুন)') ?></span>
    </a>
  <?php else: ?>
    <a href="#order-section" class="rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-md active:scale-95 transition-transform">
      <span data-i18n="order_now_btn"><?= lander_t('order_now_btn', 'Order Now', 'এখনই অর্ডার করুন') ?></span>
    </a>
  <?php endif; ?>
</div>
