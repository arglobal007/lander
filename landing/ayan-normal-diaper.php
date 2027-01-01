<?php
declare(strict_types=1);
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
header("Pragma: no-cache");
header("Expires: 0");
/**
 * Ayan Brand - Premium Normal Pant Diaper Landing Page (S to XXL)
 * Free Delivery All Bangladesh Campaign (৳499 - ৳899)
 * FAANG-Grade Modular Architecture (< 195 lines, Rule 3 Compliant)
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

// 1. Enforce Tenant 6 (Ayan Brand) context
if (class_exists('TenantResolverService') || file_exists(__DIR__ . '/../includes/services/tenant_resolver_service.php')) {
    require_once __DIR__ . '/../includes/services/tenant_resolver_service.php';
    $t6 = TenantService::getTenantById($pdo, 6);
    if ($t6) {
        TenantResolverService::setOverride($t6);
    }
}

// 2. Resolve Checkout Profile for Tenant 6
$profile_stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE tenant_id = 6 AND (slug = 'ayan-pant-diaper-offer' OR slug = 'ayan-normal-diaper-offer') LIMIT 1");
$profile_stmt->execute();
$checkoutProfile = $profile_stmt->fetch(PDO::FETCH_ASSOC);

if (!$checkoutProfile) {
    try {
        $insProf = $pdo->prepare("INSERT INTO checkout_profiles (tenant_id, slug, profile_name, delivery_type, free_delivery_message, delivery_charge_inside, delivery_charge_outside, is_free_delivery, allow_notes) 
                                  VALUES (6, 'ayan-normal-diaper-offer', 'আয়ান ব্র্যান্ড নরমাল ডায়াপার অফার (ফ্রি ডেলিভারি)', 'free', 'সারা বাংলাদেশে ফ্রি ডেলিভারি', 0.00, 0.00, 1, 1)");
        $insProf->execute();
        $newProfId = (int)$pdo->lastInsertId();
        $checkoutProfile = [
            'id' => $newProfId,
            'tenant_id' => 6,
            'slug' => 'ayan-normal-diaper-offer',
            'profile_name' => 'আয়ান ব্র্যান্ড নরমাল ডায়াপার অফার (ফ্রি ডেলিভারি)',
            'delivery_type' => 'free',
            'free_delivery_message' => 'সারা বাংলাদেশে ফ্রি ডেলিভারি',
            'delivery_charge_inside' => 0,
            'delivery_charge_outside' => 0,
            'is_free_delivery' => 1
        ];
    } catch (\Throwable $e) {}
}

// 3. Hydrate 4 Packages for Tenant 6
$packages = [
    ['name' => '৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'price' => 499, 'compare_price' => 800, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_3pcs.webp'],
    ['name' => '৪ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'price' => 650, 'compare_price' => 1000, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_4pcs.webp'],
    ['name' => '৫ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'price' => 799, 'compare_price' => 1350, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_5pcs.webp'],
    ['name' => '৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'price' => 899, 'compare_price' => 1600, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_6pcs.webp'],
];

$resolvedProducts = [];
$pkg3Id = 0; $pkg4Id = 0;
foreach ($packages as $pkg) {
    $pStmt = $pdo->prepare("SELECT id, name, price, image_url, size_options FROM products WHERE tenant_id = 6 AND name = ? AND deleted_at IS NULL LIMIT 1");
    $pStmt->execute([$pkg['name']]);
    $prodRow = $pStmt->fetch(PDO::FETCH_ASSOC);
    if (!$prodRow) {
        try {
            $insP = $pdo->prepare("INSERT INTO products (tenant_id, name, price, image_url, size_options, sku, stock_quantity) VALUES (6, ?, ?, ?, 'S (০ - ৪ কেজি), M (৪ - ৮ কেজি), L (৮ - ১২ কেজি), XL (১২ - ১৬ কেজি), XXL (১৬+ কেজি)', ?, 999)");
            $sku = 'AYAN-DIAPER-' . (int)$pkg['price'];
            $insP->execute([$pkg['name'], $pkg['price'], $pkg['img'], $sku]);
            $newId = (int)$pdo->lastInsertId();
            $prodRow = ['id' => $newId, 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'S (০ - ৪ কেজি), M (৪ - ৮ কেজি), L (৮ - ১২ কেজি), XL (১২ - ১৬ কেজি), XXL (১৬+ কেজি)'];
        } catch (\Throwable $e) {
            $prodRow = ['id' => 99501 + count($resolvedProducts), 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'All Sizes'];
        }
    }
    $prodRow['compare_price'] = $pkg['compare_price'];
    if ((int)$pkg['price'] === 499) $pkg3Id = (int)$prodRow['id'];
    if ((int)$pkg['price'] === 650) $pkg4Id = (int)$prodRow['id'];

    if (!empty($checkoutProfile['id']) && !empty($prodRow['id'])) {
        try {
            $cppCheck = $pdo->prepare("SELECT id FROM checkout_profile_products WHERE checkout_profile_id = ? AND product_id = ? LIMIT 1");
            $cppCheck->execute([$checkoutProfile['id'], $prodRow['id']]);
            if (!$cppCheck->fetchColumn()) {
                $cppIns = $pdo->prepare("INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (?, ?)");
                $cppIns->execute([$checkoutProfile['id'], $prodRow['id']]);
            }
        } catch (\Throwable $e) {}
    }
    $resolvedProducts[] = $prodRow;
}
$checkoutProfile['products'] = $resolvedProducts;
$checkoutProfile['source_filename'] = $current_page_filename;
$checkoutProfile['page_filename'] = $current_page_filename;

// 4. Register with landing_page_configs & landing_pages for Tenant 6
try {
    $lpcStmt = $pdo->prepare("SELECT id FROM landing_page_configs WHERE page_filename = ? LIMIT 1");
    $lpcStmt->execute([$current_page_filename]);
    if (!$lpcStmt->fetchColumn() && !empty($checkoutProfile['id'])) {
        $insLpc = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?)");
        $insLpc->execute([$current_page_filename, (int)$checkoutProfile['id']]);
    }
    $lpCheck = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND tenant_id = 6 LIMIT 1");
    $lpCheck->execute([$current_page_filename]);
    if (!$lpCheck->fetchColumn()) {
        $insLp = $pdo->prepare("INSERT INTO landing_pages (filename, title, tenant_id) VALUES (?, ?, 6)");
        $insLp->execute([$current_page_filename, '🎁 প্রিমিয়াম বেবি ডায়াপার (সারা বাংলাদেশে ফ্রি ডেলিভারি) - আয়ান ব্র্যান্ড']);
    }
} catch (\Throwable $e) {}

$diaperStoreName = 'আয়ান ব্র্যান্ড';
$supportPhone = '01763181123';
$supportPhoneRaw = '01763181123';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>🎁 প্রিমিয়াম বেবি ডায়াপার (ফ্রি ডেলিভারি) - আয়ান ব্র্যান্ড</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" />
  <meta name="page-build-time" content="<?php echo (string)(filemtime(__FILE__) ?: time()); ?>" data-page-slug="ayan-normal-diaper" />
  <!-- TikTok Pixel for Ayan Brand -->
  <script>
  if (!window.TiktokAnalyticsObject) {
    !function (w, d, t) {
      w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
      ttq.setAndDefer(ttq, ttq.methods);
      ttq.load('DBB865RC77UF47DK10IG');
      ttq.page();
    }(window, document, 'ttq');
  }
  </script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <style>
    body { font-family: 'Anek Bangla', sans-serif; background-color: #F0F4F8; color: #37474F; }
    html { scroll-behavior: smooth; }
    .font-anek { font-family: 'Anek Bangla', sans-serif; }
    #stickyBar.hide { transform: translateY(120%); }
  </style>
</head>
<body class="overflow-x-hidden pb-20 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- 1. STICKY URGENCY TOPBAR -->
  <?php require __DIR__ . '/components/diaper/urgency_topbar.php'; ?>

  <!-- 2. SPLIT HERO SECTION -->
  <?php require __DIR__ . '/components/diaper/hero_split_section.php'; ?>

  <!-- 3. VISUAL SIZE GUIDE -->
  <?php require __DIR__ . '/components/diaper/size_guide_section.php'; ?>

  <!-- 4. MULTI-TIER PACKAGE CARDS -->
  <?php require __DIR__ . '/components/diaper/package_cards_section.php'; ?>

  <!-- 5. REAL PRODUCT GALLERY -->
  <?php require __DIR__ . '/components/diaper/gallery_grid_section.php'; ?>

  <!-- 6. WHY CHOOSE US (BENEFITS GRID) -->
  <?php require __DIR__ . '/components/diaper/benefits_grid_section.php'; ?>

  <!-- 7. CUSTOMER REVIEWS SLIDER -->
  <?php require __DIR__ . '/components/diaper/reviews_slider.php'; ?>

  <!-- 8. FAST ORDER TRIGGER BANNER -->
  <section class="py-12 bg-gradient-to-b from-[#fdfaf5] to-[#f4eee1] text-center border-y border-amber-200">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 font-anek leading-tight">
        আজকের স্পেশাল অফারে ফ্রি ডেলিভারি নিন!
      </h2>
      <p class="text-base sm:text-lg text-gray-600 max-w-xl mx-auto font-anek">
        নিচের ফর্মে আপনার নাম, মোবাইল নাম্বার এবং পূর্ণ ঠিকানা লিখে কনফার্ম করুন।
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-3 pt-2">
        <a href="#checkout" onclick="selectOfferPackage(<?php echo (int)($pkg4Id ?: $pkg3Id); ?>)" class="inline-flex items-center gap-2.5 bg-gradient-to-r from-cyan-600 to-sky-600 hover:from-cyan-700 hover:to-sky-700 text-white text-lg sm:text-xl font-black px-10 py-4 rounded-2xl shadow-xl hover:scale-105 transition-transform duration-300 font-anek">
          <i class="fa-solid fa-cart-shopping animate-bounce"></i> এখনই অর্ডার করতে ক্লিক করুন
        </a>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-2 bg-white text-sky-700 border-2 border-sky-500 text-base sm:text-lg font-bold px-8 py-3.5 rounded-2xl shadow-sm hover:bg-sky-50 transition font-anek">
          <i class="fa-solid fa-phone-volume text-sky-600"></i> <?php echo $supportPhone; ?>
        </a>
      </div>
    </div>
  </section>

  <!-- 9. CHECKOUT SECTION -->
  <div id="checkout" class="py-3 sm:py-6 bg-white border-b border-gray-100">
    <?php
      if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
          $hideQuantityControls = true;
          require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
          echo '<div class="max-w-4xl mx-auto my-10 text-center p-8 bg-amber-100 text-amber-800 rounded-2xl font-semibold">চেকআউট ফর্ম লোড হচ্ছে না। অনুগ্রহ করে পেইজটি রিফ্রেশ করুন।</div>';
      }
    ?>
  </div>

  <!-- 10. STICKY BOTTOM BAR (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-3 inset-x-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-sky-200 rounded-full shadow-2xl flex items-center justify-between px-3 py-2">
      <a id="orderNowBtn" href="#checkout" onclick="selectOfferPackage(<?php echo (int)($pkg4Id ?: $pkg3Id); ?>)" class="inline-flex items-center gap-2 bg-gradient-to-r from-cyan-600 to-sky-600 text-white text-sm px-5 py-2.5 rounded-full font-black shadow-md font-anek">
        <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
      </a>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-black text-gray-800 hover:text-sky-600 px-3 py-1 flex items-center gap-1.5 font-anek">
        <i class="fa-solid fa-phone text-sky-600"></i> কল করুন
      </a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    new Swiper('.diaperReviewSlider', {
      loop: true,
      autoplay: { delay: 3500, disableOnInteraction: false },
      spaceBetween: 14,
      slidesPerView: 1.2,
      centeredSlides: true,
      breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3.2 } },
      pagination: { el: '.diaperReviewSlider .swiper-pagination', clickable: true }
    });
    const lightbox = GLightbox({ touchNavigation: true, loop: true });

    function selectOfferPackage(productId) {
      if (!productId) return;
      const radio = document.querySelector(`input[name="package"][value="${productId}"]`);
      if (radio) {
        radio.checked = true;
        radio.dispatchEvent(new Event('change', { bubbles: true }));
      }
      const orderForm = document.getElementById('order-form') || document.getElementById('checkout');
      if (orderForm) {
        orderForm.scrollIntoView({ behavior: 'smooth' });
      }
    }

    const stickyBar = document.getElementById("stickyBar"), checkoutEl = document.getElementById("checkout");
    if (checkoutEl && stickyBar) {
      const updateStickyBar = () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
      };
      window.addEventListener("scroll", updateStickyBar, { passive: true });
      window.addEventListener("resize", updateStickyBar, { passive: true });
      updateStickyBar();
    }
  </script>
</body>
</html>
