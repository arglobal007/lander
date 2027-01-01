<?php
declare(strict_types=1);

/**
 * Hero Banner Component for storefront
 * Matches luxury aesthetic with dynamic store identity & clean typography.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$heroStoreInfo = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$heroStoreName = $heroStoreInfo['name'] ?? 'Online Shop';
$heroTagline = !empty($heroStoreInfo['tagline']) 
    ? $heroStoreInfo['tagline'] 
    : lander_t('tagline', 'Premium collection & 100% authentic products', 'প্রিমিয়াম কালেকশন ও ১০০% অথেনটিক পণ্য');
$heroThemeColor = $heroStoreInfo['theme_color'] ?? '#E11D48';

// Signature KhajuraBazar banner headline
$headline = !empty($heroStoreInfo['banner_headline']) 
    ? (string)$heroStoreInfo['banner_headline'] 
    : lander_t('headline', 'A New Dimension of Tradition.', 'ঐতিহ্যের নতুন রূপ।');
$heroTenantId = (int)($heroStoreInfo['id'] ?? 0);
$heroIsMisty = in_array($heroTenantId, [2, 3, 5, 6], true);
if ($heroIsMisty) {
    $headline = 'ধোয়া যায় এমন কাপড়ের ডায়পার ও নকশী কাঁথা';
    $heroTagline = 'বাচ্চার জন্য আরামদায়ক ওয়াশেবল ডায়পার, নকশী কাঁথা ও বেবি আইটেম। সারা দেশে ক্যাশ অন ডেলিভারি — পণ্য হাতে পেয়ে টাকা দিন।';
}
if ($heroTenantId === 3) {
    $headline = 'বাচ্চাদের ডায়াপার, নকশী কাঁথা ও সরিষা বালিশ';
    $heroTagline = 'JS Kids Mart — ধোয়া যায় এমন কাপড়ের ডায়পার, নরম নকশী কাঁথা ও সরিষা বালিশ। সারা দেশে ক্যাশ অন ডেলিভারি — পণ্য হাতে পেয়ে টাকা দিন।';
}
$heroImg = !empty($heroStoreInfo['banner_image'])
    ? (string)$heroStoreInfo['banner_image']
    : 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?w=2000&auto=format&fit=crop&q=85';
if ($heroTenantId === 3 && function_exists('kintecay_products')) {
    // JS Kids Mart: use its own baby-product photo instead of the generic
    // sofa stock hero (first real কাঁথা/ডায়াপার product image wins).
    try {
        $heroFallbackImg = '';
        foreach (kintecay_products() as $heroProd) {
            $heroProdImg = trim((string)($heroProd['image'] ?? ''));
            if ($heroProdImg === '' || str_starts_with($heroProdImg, 'data:')) continue;
            if ($heroFallbackImg === '') $heroFallbackImg = $heroProdImg;
            $heroProdTitle = (string)($heroProd['title'] ?? '');
            if (str_contains($heroProdTitle, 'কাঁথা') || str_contains($heroProdTitle, 'ডায়পার') || str_contains($heroProdTitle, 'ডায়াপার')) {
                $heroFallbackImg = $heroProdImg;
                break;
            }
        }
        if ($heroFallbackImg !== '') $heroImg = $heroFallbackImg;
    } catch (Throwable $e) {}
}
if ($heroTenantId === 6) {
    // Ayan Shop: Bangla headline + its own baby-product photo (first
    // real কাঁথা/ডায়াপার product image), not the generic sofa stock hero.
    $headline = 'বাচ্চাদের ডায়াপার, নকশী কাঁথা ও সরিষা বালিশ';
    $heroTagline = 'Ayan Shop — ধোয়া যায় এমন কাপড়ের ডায়াপার, নরম নকশী কাঁথা ও সরিষা বালিশ। সারা দেশে ক্যাশ অন ডেলিভারি — পণ্য হাতে পেয়ে টাকা দিন।';
    if (function_exists('kintecay_products')) {
        try {
            $heroFallbackImg = '';
            foreach (kintecay_products() as $heroProd) {
                $heroProdImg = trim((string)($heroProd['image'] ?? ''));
                if ($heroProdImg === '' || str_starts_with($heroProdImg, 'data:')) continue;
                if ($heroFallbackImg === '') $heroFallbackImg = $heroProdImg;
                $heroProdTitle = (string)($heroProd['title'] ?? '');
                if (str_contains($heroProdTitle, 'কাঁথা') || str_contains($heroProdTitle, 'ডায়াপার') || str_contains($heroProdTitle, 'ডায়াপার')) {
                    $heroFallbackImg = $heroProdImg;
                    break;
                }
            }
            if ($heroFallbackImg !== '') $heroImg = $heroFallbackImg;
        } catch (Throwable $e) {}
    }
}
if ($heroTenantId === 5) {
    // Maya Moni's own diaper-pack photo (same image as its landing page),
    // replacing the generic sofa stock hero.
    $heroImg = '/storage/uploads/media/media_20251119_013140_bfeade39.jpg';
}
$heroSrcset = '';
if ($heroTenantId === 2 && str_contains($heroImg, 'images.unsplash.com')) {
    // Tenant 2 only: the hero renders at most ~1280px wide (684x385 on
    // mobile), so w=2000/q=85 is wasted bytes. Serve responsive widths.
    $heroVariant = static function (string $url, int $w): string {
        $url = preg_replace('/([?&])w=\d+/', '$1w=' . $w, $url) ?? $url;
        if (!str_contains($url, 'w=' . $w)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'w=' . $w;
        }
        $url = preg_replace('/([?&])q=\d+/', '$1q=75', $url) ?? $url;
        if (!preg_match('/[?&]q=75(&|$)/', $url)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'q=75';
        }
        return $url;
    };
    $heroSrcset = $heroVariant($heroImg, 640) . ' 640w, '
        . $heroVariant($heroImg, 900) . ' 900w, '
        . $heroVariant($heroImg, 1280) . ' 1280w';
    $heroImg = $heroVariant($heroImg, 900);
}
if ($heroTenantId === 2 && !str_contains($heroImg, 'images.unsplash.com')) {
    require_once __DIR__ . '/../helpers/misty_image_helper.php';
    $heroSrcset = misty_img_srcset($heroImg, [640, 960, 1200]);
    if ($heroSrcset !== '') $heroImg = misty_img_url($heroImg, 960);
}
$heroSizes = $heroTenantId === 3 ? '(max-width: 1023px) calc(100vw - 32px), 1280px' : '(max-width: 1023px) 100vw, 1280px';
if ($heroTenantId === 2 && !empty($GLOBALS['kb_misty_hero']['src'])) {
    // Speed round 4: index.php already resolved + preloaded these exact
    // URLs in <head>; render them verbatim so preload and <img> match.
    $heroImg = (string)$GLOBALS['kb_misty_hero']['src'];
    $heroSrcset = (string)($GLOBALS['kb_misty_hero']['srcset'] ?? '');
    $heroSizes = (string)($GLOBALS['kb_misty_hero']['sizes'] ?? $heroSizes);
}
if ($heroTenantId === 3 && !str_contains($heroImg, 'images.unsplash.com')) {
    // JS Kids Mart: hero is a full-size product photo; serve mobile
    // WebP variants instead of the original (homepage LCP was 7.0s).
    require_once __DIR__ . '/../helpers/jskids_image_helper.php';
    $heroSrcset = jskids_img_srcset($heroImg, [480, 640, 800]);
    if ($heroSrcset !== '') $heroImg = jskids_img_url($heroImg, 640);
}
?>
<section class="mx-auto max-w-7xl px-4 pt-4 lg:px-6 lg:pt-6">
  <a href="shop.php" class="relative block overflow-hidden rounded-2xl group shadow-sm">
    <img 
      src="<?= htmlspecialchars($heroImg) ?>"
      <?php if ($heroSrcset !== ''): ?>srcset="<?= htmlspecialchars($heroSrcset) ?>" sizes="<?= htmlspecialchars($heroSizes) ?>"<?php endif; ?>
      alt="<?= htmlspecialchars($heroStoreName) ?>" 
      width="1280"
      height="300"
      class="h-[220px] w-full object-cover lg:h-[280px] xl:h-[300px] transition-transform duration-700 ease-out group-hover:scale-105" 
      loading="eager"
      fetchpriority="high"
      decoding="<?= $heroTenantId === 2 ? 'sync' : 'async' ?>"
    />
    <div class="absolute inset-0" style="background: <?= ($heroTenantId === 2 || $heroTenantId === 3)
        ? 'linear-gradient(90deg, rgba(0,0,0,0.48) 0%, rgba(0,0,0,0.32) 55%, rgba(0,0,0,0.12) 100%), linear-gradient(90deg, ' . htmlspecialchars($heroThemeColor) . 'CC 0%, ' . htmlspecialchars($heroThemeColor) . '66 55%, transparent 100%)'
        : 'linear-gradient(90deg, ' . htmlspecialchars($heroThemeColor) . 'EA 0%, ' . htmlspecialchars($heroThemeColor) . '88 55%, transparent 100%)' ?>;"></div>
    <div class="absolute inset-0 flex flex-col justify-center gap-2 sm:gap-3 p-6 text-white lg:p-12"<?= ($heroTenantId === 2 || $heroTenantId === 3) ? ' style="text-shadow: 0 1px 4px rgba(0,0,0,0.55);"' : '' ?>>
      <span <?= $heroIsMisty ? '' : 'data-i18n="new_collection"' ?> class="inline-flex w-fit rounded-md bg-white/20 backdrop-blur-sm px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide">
        <?= $heroIsMisty ? 'বাচ্চাদের যত্নের পণ্য' : lander_t('new_collection', 'New Collection', 'নতুন কালেকশন') ?>
      </span>
      <h1 class="max-w-md text-[26px] font-bold leading-tight lg:text-[42px] tracking-tight">
        <?= htmlspecialchars($headline) ?>
      </h1>
      <p class="<?= $heroIsMisty ? '' : 'hidden sm:block' ?> max-w-md text-[14px] text-white/95 leading-relaxed">
        <?= htmlspecialchars($heroTagline) ?>
      </p>
      <span class="mt-2 inline-flex w-fit items-center gap-2 rounded-full bg-neutral-900 px-4 py-2 text-[13px] font-semibold text-white shadow-md hover:bg-neutral-800 transition-colors">
        <span <?= $heroIsMisty ? '' : 'data-i18n="explore_collection"' ?>><?= $heroIsMisty ? 'পণ্য দেখুন ও অর্ডার করুন' : lander_t('explore_collection', 'Explore Collection', 'কালেকশন দেখুন') ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m9 18 6-6-6-6"/>
        </svg>
      </span>
    </div>
  </a>
</section>
