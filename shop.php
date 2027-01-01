<?php
declare(strict_types=1);

/**
 * Public Shop / All Products Catalog Page
 * Strictly modular & FAANG-Grade (< 200 lines limit)
 * 
 * @version 2.1.0 (SemVer 2.0.0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (file_exists(__DIR__ . '/system/bootstrap.php')) {
        require_once __DIR__ . '/system/bootstrap.php';
    }
} catch (Throwable $e) {}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/i18n_helper.php';
require_once __DIR__ . '/includes/components/store_data.php';

$store = kintecay_store_info();
$currentCat = isset($_GET['cat']) ? trim((string)$_GET['cat']) : 'all';
$searchQuery = isset($_GET['q']) ? trim((string)$_GET['q']) : (isset($_GET['search']) ? trim((string)$_GET['search']) : '');
$sort = isset($_GET['sort']) ? trim((string)$_GET['sort']) : 'newest';

$allProducts = kintecay_products();
$categories = kintecay_categories();

// Filter by category
$filteredProducts = $allProducts;
if ($currentCat !== '' && $currentCat !== 'all') {
    $filteredProducts = array_values(array_filter($filteredProducts, static fn($p) => $p['category'] === $currentCat));
}

// Filter by search query
if ($searchQuery !== '') {
    $qLower = mb_strtolower($searchQuery, 'UTF-8');
    $filteredProducts = array_values(array_filter($filteredProducts, static function ($p) use ($qLower) {
        return mb_strpos(mb_strtolower($p['title'], 'UTF-8'), $qLower) !== false
            || mb_strpos(mb_strtolower($p['category_name'] ?? '', 'UTF-8'), $qLower) !== false;
    }));
}

// Sort products
if ($sort === 'price_low') {
    usort($filteredProducts, static fn($a, $b) => $a['price'] <=> $b['price']);
} elseif ($sort === 'price_high') {
    usort($filteredProducts, static fn($a, $b) => $b['price'] <=> $a['price']);
}

// Find current category name for heading
$activeCatName = 'সকল পণ্য';
foreach ($categories as $cat) {
    if ($cat['id'] === $currentCat) {
        $activeCatName = $cat['name'];
        break;
    }
}
$shopTheme = $store['theme_color'] ?? '#E11D48';
$isJskidsShop = (int)($store['id'] ?? 0) === 3;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title><?= htmlspecialchars(lander_translate_category($activeCatName)) ?> — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['tagline']) ?>" />
  
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
  <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer<?= $isJskidsShop ? ' fetchpriority="low"' : '' ?>></script>
  <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
  
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <style>
    :root {
      --brand-color: <?= htmlspecialchars($shopTheme) ?>;
    }
  </style>
  <?php if ($isJskidsShop): ?><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap"><?php
    // Tenant 3 only: inline storefront.css (its @import duplicates the
    // font link above) to drop one render-blocking request + chain.
    $jskidsCss = @file_get_contents(__DIR__ . '/assets/css/storefront.css');
    if (is_string($jskidsCss)) $jskidsCss = preg_replace('/^\s*@import\s+url\([^)]*\)\s*;\s*/', '', $jskidsCss, 1);
    if (!is_string($jskidsCss) || $jskidsCss === '' || stripos($jskidsCss, '@import') !== false || stripos($jskidsCss, '</style') !== false) $jskidsCss = null;
  ?><?php if ($jskidsCss !== null): ?><style><?= $jskidsCss ?></style><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?>
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"<?= $isJskidsShop ? ' defer' : '' ?>></script>
  <?php if (function_exists('render_tracking_header')) { render_tracking_header(); } ?>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-neutral-900 selection:text-white pb-24 lg:pb-12">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <!-- Breadcrumbs & Heading -->
  <div class="mx-auto max-w-7xl px-4 pt-4 lg:px-6">
    <nav class="flex items-center gap-1.5 text-xs text-neutral-500 mb-2">
      <a href="/" data-i18n="home" class="hover:underline transition-colors" style="color: <?= htmlspecialchars($shopTheme) ?>;"><?= lander_t('home', 'Home', 'হোম') ?></a>
      <span>/</span>
      <span class="font-bold" style="color: <?= htmlspecialchars($shopTheme) ?>;" data-i18n-cat="<?= htmlspecialchars($activeCatName) ?>"><?= htmlspecialchars(lander_translate_category($activeCatName)) ?></span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-neutral-200/80 pb-4">
      <div>
        <h1 class="text-[22px] sm:text-[28px] font-black text-neutral-900 tracking-tight" data-i18n-cat="<?= htmlspecialchars($activeCatName) ?>">
          <?= htmlspecialchars(lander_translate_category($activeCatName)) ?>
        </h1>
        <p class="text-xs text-neutral-500 mt-0.5">
          <?= lander_t('total', 'Total', 'মোট') ?> <?= count($filteredProducts) ?> <span data-i18n="found_products"><?= lander_t('found_products', 'products found', 'টি পণ্য পাওয়া গেছে') ?></span>
        </p>
      </div>

      <!-- Sorting Controls -->
      <form method="GET" action="shop.php" class="flex items-center gap-2">
        <?php if ($currentCat !== 'all'): ?>
          <input type="hidden" name="cat" value="<?= htmlspecialchars($currentCat) ?>" />
        <?php endif; ?>
        <?php if ($searchQuery !== ''): ?>
          <input type="hidden" name="q" value="<?= htmlspecialchars($searchQuery) ?>" />
        <?php endif; ?>
        
        <label for="sort-select" class="text-xs text-neutral-500 font-medium shrink-0" data-i18n="sort_label"><?= lander_t('sort_label', 'Sort by:', 'সর্ট করুন:') ?></label>
        <select 
          id="sort-select" 
          name="sort" 
          aria-label="<?= htmlspecialchars(lander_t('sort_label', 'Sort by', 'সর্ট করুন')) ?>"
          onchange="this.form.submit()"
          class="<?= $isJskidsShop ? 'h-11' : 'h-8' ?> leading-normal py-0 rounded-xl border border-neutral-300 bg-white px-2.5 text-xs font-semibold text-neutral-800 focus:border-rose-500 focus:outline-none"
        >
          <option value="newest" data-i18n="sort_newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= lander_t('sort_newest', 'Newest items', 'সর্বশেষ পণ্য') ?></option>
          <option value="price_low" data-i18n="sort_price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>><?= lander_t('sort_price_low', 'Price: Low to High', 'মূল্য: কম থেকে বেশি') ?></option>
          <option value="price_high" data-i18n="sort_price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>><?= lander_t('sort_price_high', 'Price: High to Low', 'মূল্য: বেশি থেকে কম') ?></option>
        </select>
      </form>
    </div>
  </div>

  <?php if ((int)($store['id'] ?? 0) === 5): ?>
  <div class="mx-auto max-w-7xl px-4 pt-3 lg:px-6">
    <p class="rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-800">ডেলিভারি চার্জ: প্যান্ট ডায়াপারে সারা দেশে ফ্রি ডেলিভারি; অন্য পণ্যে ঢাকায় ৳৬০, ঢাকার বাইরে ৳১০০। ক্যাশ অন ডেলিভারি।</p>
  </div>
  <?php endif; ?>

  <!-- Category Pills Filter -->
  <div class="mx-auto max-w-7xl px-4 py-3 lg:px-6">
    <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar">
      <?php foreach ($categories as $cat): ?>
        <a 
          href="shop.php?cat=<?= htmlspecialchars($cat['id']) ?>" 
          data-i18n-cat="<?= htmlspecialchars($cat['name']) ?>"
          class="shrink-0 rounded-full px-4 <?= $isJskidsShop ? 'py-3' : 'py-1.5' ?> text-xs font-bold transition-all <?= $currentCat === $cat['id'] ? 'bg-rose-600 text-white shadow-sm' : 'bg-white border border-neutral-200 text-neutral-700 hover:border-rose-300' ?>"
        >
          <?= htmlspecialchars(lander_translate_category($cat['name'])) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Product Catalog Grid -->
  <?php require_once __DIR__ . '/includes/components/shop_catalog_grid.php'; ?>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/cart_drawer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>
  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"<?= $isJskidsShop ? ' defer' : '' ?>></script>
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
