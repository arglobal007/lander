<?php
ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

if (!empty($_GET['ttclid'])) {
    $cleanTtclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['ttclid']);
    if ($cleanTtclid !== '') {
        setcookie('ttclid', $cleanTtclid, time() + (30 * 86400), '/', '', true, false);
        $_COOKIE['ttclid'] = $cleanTtclid;
    }
}

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

if (!$profile_id) {
    $profile_id = 58; // Fallback to Ayan Shop diaper profile ID 58
}

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Resilient self-healing for new database instances or remote sync
if (empty($checkoutProfile) || empty($checkoutProfile['products'])) {
    $slugStmt = $pdo->prepare("SELECT id FROM checkout_profiles WHERE tenant_id = 6 AND slug = 'ayan-pant-diaper-offer'");
    $slugStmt->execute();
    $profile_id = (int)$slugStmt->fetchColumn();
    if (!$profile_id) {
        $ins = $pdo->prepare("INSERT INTO checkout_profiles (tenant_id, profile_name, slug, delivery_type, delivery_charge_inside, delivery_charge_outside, allow_notes) VALUES (6, 'আয়ান শপ প্যান্ট ডায়াপার অফার', 'ayan-pant-diaper-offer', 'free', 0.00, 0.00, 1)");
        $ins->execute();
        $profile_id = (int)$pdo->lastInsertId();
    }
    $bundleDefs = [
        ['name' => '৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'sku' => 'AYAN-DIAPER-3PCS', 'price' => 499.00, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_3pcs.webp'],
        ['name' => '৪ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'sku' => 'AYAN-DIAPER-4PCS', 'price' => 650.00, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_4pcs.webp'],
        ['name' => '৫ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'sku' => 'AYAN-DIAPER-5PCS', 'price' => 799.00, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_5pcs.webp'],
        ['name' => '৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (ফ্রি ডেলিভারি)', 'sku' => 'AYAN-DIAPER-6PCS', 'price' => 899.00, 'img' => $assetBase . '/storage/uploads/media/diaper_bundle_6pcs.webp']
    ];
    foreach ($bundleDefs as $b) {
        $checkP = $pdo->prepare("SELECT id FROM products WHERE tenant_id = 6 AND sku = ?");
        $checkP->execute([$b['sku']]);
        $prodId = (int)$checkP->fetchColumn();
        if (!$prodId) {
            $insP = $pdo->prepare("INSERT INTO products (tenant_id, name, sku, price, stock_quantity, image_url, status) VALUES (6, ?, ?, ?, 1000, ?, 'Published')");
            $insP->execute([$b['name'], $b['sku'], $b['price'], $b['img']]);
            $prodId = (int)$pdo->lastInsertId();
        }
        $checkL = $pdo->prepare("SELECT id FROM checkout_profile_products WHERE checkout_profile_id = ? AND product_id = ?");
        $checkL->execute([$profile_id, $prodId]);
        if (!$checkL->fetchColumn()) {
            $insL = $pdo->prepare("INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (?, ?)");
            $insL->execute([$profile_id, $prodId]);
        }
    }
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.price ASC");
    $prod_stmt->execute([$profile_id]);
    $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Resilient self-healing for TikTok tracking profile & landing pages
try {
    $tpStmt = $pdo->prepare("SELECT id FROM tracking_profiles WHERE tenant_id = 6 AND platform_config LIKE '%DBB865RC77UF47DK10IG%' LIMIT 1");
    $tpStmt->execute();
    $tkProfileId = (int)$tpStmt->fetchColumn();
    if (!$tkProfileId) {
        $insTp = $pdo->prepare("INSERT INTO tracking_profiles (tenant_id, profile_name, platform_config, is_active) VALUES (6, 'Ayan Shop TikTok Official Pixel', ?, 1)");
        $insTp->execute([json_encode(['tiktok' => ['enabled' => true, 'data' => ['pixel_id' => 'DBB865RC77UF47DK10IG']]])]);
        $tkProfileId = (int)$pdo->lastInsertId();
    }
    foreach (['ayan-baby-shop-pant-diaper.php', 'ayan-pant-diaper.php'] as $lpFile) {
        $lpStmt = $pdo->prepare("SELECT id, tracking_profile_id FROM landing_pages WHERE filename = ? AND tenant_id = 6 LIMIT 1");
        $lpStmt->execute([$lpFile]);
        $lpRow = $lpStmt->fetch(PDO::FETCH_ASSOC);
        if (!$lpRow) {
            $insLp = $pdo->prepare("INSERT INTO landing_pages (tenant_id, filename, title, tracking_profile_id, disable_tracking) VALUES (6, ?, 'আয়ান শপ প্যান্ট ডায়াপার', ?, 0)");
            $insLp->execute([$lpFile, $tkProfileId]);
        } elseif (empty($lpRow['tracking_profile_id'])) {
            $updLp = $pdo->prepare("UPDATE landing_pages SET tracking_profile_id = ?, disable_tracking = 0 WHERE id = ?");
            $updLp->execute([$tkProfileId, $lpRow['id']]);
        }
        $lpcStmt = $pdo->prepare("SELECT id FROM landing_page_configs WHERE page_filename = ? LIMIT 1");
        $lpcStmt->execute([$lpFile]);
        if (!$lpcStmt->fetchColumn() && !empty($profile_id)) {
            $insLpc = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?)");
            $insLpc->execute([$lpFile, (int)$profile_id]);
        }
    }
} catch (\Throwable $e) {}

$t6Settings = baby_katha_general_settings(6);
$supportPhone = !empty($t6Settings['support_phone']) ? $t6Settings['support_phone'] : '01763181123';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);

$pkg3Id = 237; $pkg4Id = 238; $pkg5Id = 239; $pkg6Id = 240;
if (!empty($checkoutProfile['products'])) {
    $diaperBundleImages = [
        499 => $assetBase . '/storage/uploads/media/diaper_bundle_3pcs.webp',
        650 => $assetBase . '/storage/uploads/media/diaper_bundle_4pcs.webp',
        799 => $assetBase . '/storage/uploads/media/diaper_bundle_5pcs.webp',
        899 => $assetBase . '/storage/uploads/media/diaper_bundle_6pcs.webp',
    ];
    foreach ($checkoutProfile['products'] as &$p) {
        $pr = (int)round((float)$p['price']);
        if (isset($diaperBundleImages[$pr])) {
            $p['image_url'] = $diaperBundleImages[$pr];
        }
        if ($pr === 499) $pkg3Id = $p['id'];
        if ($pr === 650) $pkg4Id = $p['id'];
        if ($pr === 799) $pkg5Id = $p['id'];
        if ($pr === 899) $pkg6Id = $p['id'];
    }
    unset($p);
}
$diaperStoreName = 'আয়ান শপ';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>🎁 প্রিমিয়াম বেবি প্যান্ট ডায়াপার - আয়ান শপ</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <!-- TikTok Pixel Base & ViewContent for Ayan Shop (Pixel ID: DBB865RC77UF47DK10IG) -->
  <script>
  !function (w, d, t) {
    w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
    ttq.setAndDefer(ttq, ttq.methods);
    ttq.load('DBB865RC77UF47DK10IG');
    ttq.page();
    ttq.track('ViewContent', { content_id: 'AYAN-DIAPER-3PCS', content_name: 'আয়ান শপ প্রিমিয়াম বেবি প্যান্ট ডায়াপার', content_type: 'product', currency: 'BDT', value: 499 });
  }(window, document, 'ttq');
  </script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <style>
    body { font-family: 'Anek Bangla', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.04'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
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
        <a href="#checkout" onclick="selectOfferPackage(<?php echo (int)$pkg3Id; ?>)" class="inline-flex items-center gap-2.5 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white text-lg sm:text-xl font-black px-10 py-4 rounded-2xl shadow-xl hover:scale-105 transition-transform duration-300 font-anek">
          <i class="fa-solid fa-cart-shopping animate-bounce"></i> এখনই অর্ডার করতে ক্লিক করুন
        </a>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-2 bg-white text-green-700 border-2 border-green-500 text-base sm:text-lg font-bold px-8 py-3.5 rounded-2xl shadow-sm hover:bg-green-50 transition font-anek">
          <i class="fa-solid fa-phone-volume text-green-600"></i> <?php echo $supportPhone; ?>
        </a>
      </div>
    </div>
  </section>

  <!-- 9. PRESERVED CHECKOUT SECTION (FAANG Compact Polish) -->
  <div id="checkout" class="py-3 sm:py-6 bg-white border-b border-gray-100">
    <?php require __DIR__ . '/components/diaper/checkout_trust_badges.php'; ?>
    <?php
      if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
          $hideQuantityControls = true;
          require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
          echo '<div class="max-w-4xl mx-auto my-10 text-center p-8 bg-amber-100 text-amber-800 rounded-2xl font-semibold">চেকআউট ফর্ম লোড হচ্ছে না। দয়া করে অ্যাডমিন প্যানেল থেকে প্রোফাইল অ্যাসাইন করুন।</div>';
      }
    ?>
  </div>

  <!-- 10. STICKY BOTTOM BAR (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-3 inset-x-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-green-200 rounded-full shadow-2xl flex items-center justify-between px-3 py-2">
      <a id="orderNowBtn" href="#checkout" onclick="selectOfferPackage(<?php echo (int)$pkg3Id; ?>)" class="inline-flex items-center gap-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white text-sm px-5 py-2.5 rounded-full font-black shadow-md font-anek">
        <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
      </a>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-black text-gray-800 hover:text-green-600 px-3 py-1 flex items-center gap-1.5 font-anek">
        <i class="fa-solid fa-phone text-green-600"></i> কল করুন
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
      if (window.ttq && typeof window.ttq.track === 'function') {
        window.ttq.track('InitiateCheckout', { content_id: String(productId), content_type: 'product', currency: 'BDT' });
      }
      if (window.fbq && typeof window.fbq === 'function') {
        window.fbq('track', 'InitiateCheckout', { content_ids: [String(productId)], content_type: 'product', currency: 'BDT' });
      }
      const orderForm = document.getElementById('order-form') || document.getElementById('checkout');
      if (orderForm) {
        orderForm.scrollIntoView({ behavior: 'smooth' });
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('input[name="package"]').forEach(function(el) {
        el.addEventListener('change', function() {
          if (window.ttq && typeof window.ttq.track === 'function') {
            window.ttq.track('InitiateCheckout', { content_id: String(el.value), content_type: 'product', currency: 'BDT' });
          }
          if (window.fbq && typeof window.fbq === 'function') {
            window.fbq('track', 'InitiateCheckout', { content_ids: [String(el.value)], content_type: 'product', currency: 'BDT' });
          }
        });
      });
    });

    const stickyBar = document.getElementById("stickyBar"), checkoutEl = document.getElementById("checkout");
    if (checkoutEl && stickyBar) {
      window.addEventListener("scroll", () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
      });
    }
  </script>
</body>
</html>
