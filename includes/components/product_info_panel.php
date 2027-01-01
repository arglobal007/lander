<?php
declare(strict_types=1);

/**
 * Product Details Page - Main Information & Pricing Panel
 * Displays badges, rating, product title, prices, savings, description & delivery guarantee.
 * Strictly < 60 lines (Rule 3 compliant).
 */
?>
<div>
  <div class="flex items-center gap-2 mb-2">
    <span class="rounded-full bg-rose-50 px-3 py-1 text-[11px] font-bold text-rose-600 border border-rose-200" data-i18n-badge="<?= htmlspecialchars($product['badge']) ?>">
      <?= htmlspecialchars(lander_translate_badge($product['badge'])) ?>
    </span>
    <?php if (!empty($product['rating'])): ?><span class="text-amber-500 font-bold text-xs">★ <?= htmlspecialchars((string)$product['rating']) ?> (<?= htmlspecialchars((string)$product['reviews']) ?>+ <span data-i18n="reviews_count"><?= lander_t('reviews_count', 'Reviews', 'রিভিউ') ?></span>)</span><?php endif; ?>
  </div>

  <h1 class="text-[20px] sm:text-[26px] font-black text-neutral-900 leading-snug">
    <?= htmlspecialchars($product['title']) ?>
  </h1>

  <!-- Price & Savings -->
  <div class="flex items-baseline gap-3 my-3">
    <span class="text-[26px] sm:text-[30px] font-black text-rose-600 tabular-nums">
      ৳<?= number_format($product['price']) ?>
    </span>
    <?php if (!empty($product['regular_price']) && $product['regular_price'] > $product['price']): ?>
      <span class="text-sm sm:text-base text-neutral-400 line-through tabular-nums">
        ৳<?= number_format($product['regular_price']) ?>
      </span>
      <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200">
        <span data-i18n="savings"><?= lander_t('savings', 'Save', 'সাশ্রয়!') ?></span> ৳<?= number_format($product['regular_price'] - $product['price']) ?>
      </span>
    <?php endif; ?>
  </div>

  <!-- Description -->
  <p class="text-xs sm:text-sm text-neutral-600 leading-relaxed border-y border-neutral-100 py-3 my-3">
    <?= htmlspecialchars($product['description']) ?>
  </p>

  <!-- Delivery Notice -->
  <div class="flex items-center gap-2 text-xs font-semibold text-neutral-700 bg-rose-50/70 p-3 rounded-xl border border-rose-100 mb-4">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-rose-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    </svg>
    <span data-i18n="delivery_guarantee"><?= lander_t('delivery_guarantee', 'Home delivery in 2-3 days nationwide. No advance payment needed.', 'সারা দেশে ২-৩ দিনে হোম ডেলিভারি। কোনো অগ্রিম পেমেন্ট লাগবে না।') ?></span>
  </div>
</div>
