<?php
declare(strict_types=1);

/**
 * Public Storefront Controller for "কিনতে চাই শপ" (Kintecay Shop)
 * Modern, High-Converting, FAANG-Grade Modular E-Commerce Architecture.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/components/store_data.php';

// Dynamic Tenant Landing Page Router (if explicit landing parameter is provided)
$currentTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : [];
if (!empty($_GET['landing_page'])) {
    $_GET['page'] = (string)$_GET['landing_page'];
    require_once __DIR__ . '/system/master_template.php';
    exit;
}

// Enterprise SaaS Master Hub Showcase on khajurabazar.store (Zero retail products)
$rawHost = $_SERVER['HTTP_HOST'] ?? 'khajurabazar.store';
$currentHost = strtolower(trim(explode(':', $rawHost)[0]));
$isMasterPlatformHost = in_array($currentHost, ['khajurabazar.store', 'www.khajurabazar.store', 'localhost', '127.0.0.1'], true)
    || str_ends_with($currentHost, '.khajurabazar.store');

if ($isMasterPlatformHost && (int)($currentTenant['id'] ?? 1) === 1) {
    require_once __DIR__ . '/includes/components/saas_platform_landing.php';
    exit;
}

$store = kintecay_store_info();
$brandColor = $store['theme_color'] ?? '#E11D48';
$isMistyHome = (int)($store['id'] ?? $currentTenant['id'] ?? 0) === 2;
$isJskidsHome = (int)($store['id'] ?? $currentTenant['id'] ?? 0) === 3;

// Tenant 2 only (speed round 4): the hero photo is the homepage LCP
// element but was only discovered when the parser reached hero_banner
// in <body>, after the render-blocking CSS. Resolve the exact same
// variant URLs hero_banner.php will render (it reads them back from
// $GLOBALS, so preload and <img> can never drift) and preload in <head>.
// Sizes are the real rendered width: section px-4 => 100vw-32px mobile,
// max-w-7xl minus lg:px-6 => 1232px desktop. A 768w candidate is added
// so mobile (380 CSS px x 1.75 DPR ~= 665 device px) no longer has to
// jump straight to the 900/960w variant.
$mistyHeroPreload = null;
if ($isMistyHome) {
    $mistyHeroImg = !empty($store['banner_image'])
        ? (string)$store['banner_image']
        : 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?w=2000&auto=format&fit=crop&q=85';
    $mistyHeroSizes = '(max-width: 1023px) calc(100vw - 32px), 1232px';
    $mistyHeroSrcset = '';
    if (str_contains($mistyHeroImg, 'images.unsplash.com')) {
        $mistyHeroVariant = static function (string $url, int $w): string {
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
        $mistyHeroSrcset = $mistyHeroVariant($mistyHeroImg, 640) . ' 640w, '
            . $mistyHeroVariant($mistyHeroImg, 768) . ' 768w, '
            . $mistyHeroVariant($mistyHeroImg, 900) . ' 900w, '
            . $mistyHeroVariant($mistyHeroImg, 1280) . ' 1280w';
        $mistyHeroImg = $mistyHeroVariant($mistyHeroImg, 900);
    } else {
        require_once __DIR__ . '/includes/helpers/misty_image_helper.php';
        $mistyHeroSrcset = misty_img_srcset($mistyHeroImg, [640, 768, 960, 1200]);
        if ($mistyHeroSrcset !== '') $mistyHeroImg = misty_img_url($mistyHeroImg, 960);
    }
    $mistyHeroPreload = ['src' => $mistyHeroImg, 'srcset' => $mistyHeroSrcset, 'sizes' => $mistyHeroSizes];
    $GLOBALS['kb_misty_hero'] = $mistyHeroPreload;
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title><?= htmlspecialchars($store['name']) ?><?= trim((string)$store['tagline']) !== '' && trim((string)$store['tagline']) !== trim((string)$store['name']) ? ' — ' . htmlspecialchars($store['tagline']) : '' ?></title>
  <meta name="description" content="<?= htmlspecialchars($store['name']) ?><?= trim((string)$store['tagline']) !== '' && trim((string)$store['tagline']) !== trim((string)$store['name']) ? ' — ' . htmlspecialchars($store['tagline']) : '' ?>। ক্যাশ অন ডেলিভারি সারা বাংলাদেশে।" />
  <?php if ($mistyHeroPreload !== null): ?><link rel="preload" as="image" href="<?= htmlspecialchars($mistyHeroPreload['src']) ?>"<?php if ($mistyHeroPreload['srcset'] !== ''): ?> imagesrcset="<?= htmlspecialchars($mistyHeroPreload['srcset']) ?>" imagesizes="<?= htmlspecialchars($mistyHeroPreload['sizes']) ?>"<?php endif; ?> fetchpriority="high" /><?php endif; ?>

  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
  <?php /* Tenant 2: pwa_meta.php below already emits this same
           apple-touch-icon; skip the duplicate. Other tenants unchanged. */ ?>
  <?php if (!$isMistyHome && !$isJskidsHome): ?><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><?php endif; ?>
  <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer<?= ($isMistyHome || $isJskidsHome) ? ' fetchpriority="low"' : '' ?>></script>
  <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
  <?php require_once __DIR__ . '/includes/components/schema_org.php'; ?>
  
  <!-- Open Graph -->
  <meta property="og:title" content="<?= htmlspecialchars($store['name']) ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($store['tagline']) ?>" />
  <meta property="og:type" content="website" />
  <meta property="og:image" content="<?= htmlspecialchars((defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '') . '/assets/icons/icon-512x512.png') ?>" />

  <!-- FAANG-Grade Compiled Static Tailwind CSS -->
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <style>
    :root {
      --brand-color: <?= htmlspecialchars($brandColor) ?>;
    }
  </style>

  <!-- Storefront Custom Styles & Typography -->
  <?php if ($isMistyHome || $isJskidsHome): ?>
  <?php /* Tenant 2 + tenant 3 (jskidsmart.com): storefront.css is 3.1KB and its
           first line @imports the exact Google Fonts URL linked directly
           below, so the external sheet cost one render-blocking request
           plus an @import chain for a duplicate font fetch. Inline the
           file (read at runtime, so it can never drift from
           assets/css/storefront.css) with only that @import stripped;
           the direct font link stays render-blocking ahead of it, so
           first paint still waits for the font CSS exactly as before
           (no extra FOUT/CLS). Font preconnects already come from
           pwa_meta.php above; the duplicates that were here are gone.
           Any read/strip failure falls back to the original link.
           Other tenants keep the classic external sheet below. */ ?>
  <?php if ($isJskidsHome): /* tenant 3 round 2: drop unused 900 weights */ ?><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap"><?php else: ?><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap"><?php endif; ?>
  <?php
    $mistyStorefrontCss = @file_get_contents(__DIR__ . '/assets/css/storefront.css');
    if (is_string($mistyStorefrontCss)) {
        $mistyStorefrontCss = preg_replace('/^\s*@import\s+url\([^)]*\)\s*;\s*/', '', $mistyStorefrontCss, 1);
    }
  ?>
  <?php if (is_string($mistyStorefrontCss) && $mistyStorefrontCss !== '' && stripos($mistyStorefrontCss, '</style') === false): ?><style><?= $mistyStorefrontCss ?></style><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?>
  <!-- Tenant 2/3: room for sticky header / bottom nav
       and floating buttons when jumping to in-page anchors. -->
  <link rel="preconnect" href="https://images.unsplash.com" crossorigin />
  <style>
    @media (max-width: 1023px) {
      html { scroll-padding-top: 8.5rem; scroll-padding-bottom: 9rem; }
    }
  </style>
  <?php else: ?>
  <link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" />
  <?php endif; ?>

  <!-- Universal Tri-Language Localization Engine -->
  <?php /* Tenant 2: i18n.js + storefront.js both deferred (audited round 2:
           kbI18n use is guarded / click- or DCL-time, order preserved).
           Other tenants keep classic loading. */ ?>
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"<?= ($isMistyHome || $isJskidsHome) ? ' defer' : '' ?>></script>

  <!-- Tracking Scripts (Pixel / Analytics / GTM) if configured -->
  <?php if (function_exists('render_tracking_header')) { render_tracking_header(); } ?>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-rose-500 selection:text-white">

  <!-- Top Header Component -->
  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <?php if (!empty($_SESSION['checkout_error'])): ?>
    <div id="checkoutErrorBanner" class="mx-auto max-w-7xl px-4 pt-4">
      <div class="flex items-center justify-between rounded-2xl bg-amber-500/10 border border-amber-500/30 p-4 text-amber-900 shadow-sm animate-pulse">
        <div class="flex items-center gap-3">
          <span class="text-xl">⚠️</span>
          <p class="text-sm font-semibold"><?= htmlspecialchars((string)$_SESSION['checkout_error']) ?></p>
        </div>
        <button type="button" onclick="document.getElementById('checkoutErrorBanner').remove()" class="text-amber-700 hover:text-amber-900 font-bold text-sm">✕</button>
      </div>
    </div>
    <?php unset($_SESSION['checkout_error']); ?>
  <?php endif; ?>

  <!-- Main Storefront Sections -->
  <main class="pb-24 lg:pb-12">
    <!-- Hero Banner -->
    <?php require_once __DIR__ . '/includes/components/hero_banner.php'; ?>

    <!-- Category Grid -->
    <?php require_once __DIR__ . '/includes/components/category_grid.php'; ?>

    <!-- Flash Sale with Countdown -->
    <?php require_once __DIR__ . '/includes/components/flash_sale.php'; ?>

    <!-- All Products Catalog -->
    <?php require_once __DIR__ . '/includes/components/product_grid.php'; ?>

    <!-- Trust Badges & App Install Strip -->
    <?php require_once __DIR__ . '/includes/components/trust_and_app.php'; ?>
  </main>

  <!-- Footer Component -->
  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>

  <!-- Slide-In Cart Drawer & Express Checkout -->
  <?php require_once __DIR__ . '/includes/components/cart_drawer.php'; ?>

  <!-- Mobile Bottom Navigation Bar -->
  <?php require_once __DIR__ . '/includes/components/mobile_nav.php'; ?>

  <!-- Gamified Spin-Wheel Lucky Draw Funnel -->
  <?php require_once __DIR__ . '/includes/components/spin_wheel_modal.php'; ?>

  <!-- Multimodal Bengali Voice Note Order Component -->
  <?php require_once __DIR__ . '/includes/components/voice_order_mic.php'; ?>

  <!-- Interactive Storefront Script -->
  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"<?= ($isMistyHome || $isJskidsHome) ? ' defer' : '' ?>></script>

  <!-- Real-Time Abandoned Cart Phone Auto-Capture Beacon -->
  <script src="assets/js/abandoned_cart_beacon.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/abandoned_cart_beacon.js') ?: time()) ?>" defer></script>

  <!-- Tracking Footer Scripts if configured -->
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
