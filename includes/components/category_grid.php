<?php
declare(strict_types=1);

/**
 * Category Grid Component for storefront
 * Matches mistyranishop.com 6-column category cards with clean icons.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$categories = kintecay_categories();
$catTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if (in_array($catTenantId, [2, 3, 5, 6], true)) {
    $catMap = ['baby items'=>'বাচ্চাদের পণ্য','baby diapers'=>'ডায়পার','baby diaper'=>'ডায়পার','প্যান্ট ডায়পার'=>'প্যান্ট ডায়পার','বাটন ডায়পার'=>'বাটন ডায়পার','diapers'=>'ডায়পার'];
    if ($catTenantId === 3) $catMap += ['ডায়াপার'=>'ডায়পার','katha'=>'নকশী কাঁথা','কাঁথা'=>'নকশী কাঁথা','pillow'=>'সরিষা বালিশ','pellow'=>'সরিষা বালিশ','বালিশ'=>'সরিষা বালিশ','blanket'=>'বেবি ব্ল্যাংকেট','ব্ল্যাংকেট'=>'বেবি ব্ল্যাংকেট'];
    if ($catTenantId === 3) $catMap += ['ডায়াপার'=>'ডায়াপার','katha'=>'নকশী কাঁথা','কাঁথা'=>'নকশী কাঁথা','pillow'=>'সরিষা বালিশ','pellow'=>'সরিষা বালিশ','বালিশ'=>'সরিষা বালিশ','blanket'=>'বেবি ব্ল্যাংকেট','ব্ল্যাংকেট'=>'বেবি ব্ল্যাংকেট'];
    if ($catTenantId === 5) $catMap += ['diapers'=>'ডায়াপার','all products'=>'সকল পণ্য','katha'=>'নকশী কাঁথা','bedsheet'=>'ওয়াটারপ্রুফ বেডশিট'];
    $seenCat = []; $cleanCats = [];
    foreach ($categories as $cat) {
        $display = $catMap[mb_strtolower(trim((string)$cat['name']), 'UTF-8')] ?? (string)$cat['name'];
        $key = mb_strtolower($display, 'UTF-8');
        if (isset($seenCat[$key])) continue;
        $seenCat[$key] = true; $cat['name'] = $display; $cleanCats[] = $cat;
    }
    $categories = $cleanCats;
}
$catStore = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$catTheme = $catStore['theme_color'] ?? '#E11D48';
?>
<section class="mx-auto max-w-7xl px-4 pt-8 lg:px-6 lg:pt-9">
  <div class="mb-4 flex items-end justify-between">
    <h2 class="text-[20px] font-bold text-neutral-900 lg:text-[24px]" data-i18n="categories_title">
      <?= lander_t('categories_title', 'Categories', 'ক্যাটাগরি সমূহ') ?>
    </h2>
    <a href="shop.php" class="inline-flex <?= $catTenantId === 3 ? 'min-h-11' : 'min-h-10' ?> items-center gap-0.5 text-[13px] font-medium hover:underline" style="color: <?= htmlspecialchars($catTheme) ?>;">
      <span data-i18n="view_all"><?= lander_t('view_all', 'View All', 'সব দেখুন') ?></span>
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m9 18 6-6-6-6"/>
      </svg>
    </a>
  </div>

  <?php // Category cards use inline SVG icons (no raster image to lazy-load);
        // the fixed h-12/w-12 (sm:h-14/w-14) icon box reserves space, so no CLS. ?>
  <div class="grid grid-cols-3 gap-2.5 sm:gap-3 md:grid-cols-6 lg:grid-cols-6 lg:gap-4">
    <?php foreach ($categories as $cat): ?>
      <a 
        href="shop.php?cat=<?= htmlspecialchars($cat['id']) ?>"
        class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-neutral-200/80 bg-white p-3 sm:p-4 text-center transition-all duration-200 hover:border-neutral-300 hover:shadow-md hover:-translate-y-0.5 active:scale-95"
      >
        <div class="grid h-12 w-12 sm:h-14 sm:w-14 place-items-center rounded-2xl bg-neutral-100/80 group-hover:bg-neutral-900 group-hover:text-white transition-all shadow-xs" style="color: <?= htmlspecialchars($catTheme) ?>;"<?= ($catTenantId === 2 || $catTenantId === 3) ? ' aria-hidden="true"' : '' ?>>
          <?php if ($cat['icon'] === 'baby'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M19 6.3a9 9 0 0 1 1.8 3.9 2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1"/>
            </svg>
          <?php elseif ($cat['icon'] === 'shopping-basket'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/>
            </svg>
          <?php elseif ($cat['icon'] === 'shirt'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>
            </svg>
          <?php elseif ($cat['icon'] === 'sofa'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v3"/><path d="M2 11v5a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-5a2 2 0 0 0-4 0v2H6v-2a2 2 0 0 0-4 0Z"/><path d="M4 18v2"/><path d="M20 18v2"/>
            </svg>
          <?php elseif ($cat['icon'] === 'heart-pulse'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/>
            </svg>
          <?php elseif ($cat['icon'] === 'smartphone'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>
            </svg>
          <?php else: ?>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
            </svg>
          <?php endif; ?>
        </div>
        <span data-i18n-cat="<?= htmlspecialchars($cat['name']) ?>" class="text-[12px] sm:text-[13px] font-bold text-neutral-800 <?= $catTenantId === 3 ? 'line-clamp-2 leading-tight min-h-[2.2em] flex items-center' : 'line-clamp-1' ?> group-hover:text-rose-600 transition-colors">
          <?= htmlspecialchars(lander_translate_category($cat['name'])) ?>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
