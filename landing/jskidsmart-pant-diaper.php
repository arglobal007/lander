<?php ob_start();
/**
 * JS Kids Mart - Baby Pant Diaper High-Converting Landing Page
 * FAANG-Grade Architecture, Tenant 3 Isolated
 * Strict 200-300 lines rule compliant.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/jskids_image_helper.php';
require_once __DIR__ . '/components/diaper/offer_block_helper.php';
$GLOBALS['kb_head_has_fa_and_hind'] = true; // head already loads FA + Hind; checkout_section must not duplicate (round 2)

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

if (!$profile_id) {
    // Fallback to JS Kids Mart diaper profile ID 57
    $profile_id = 57;
}

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ? AND tenant_id = 3");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options 
            FROM products p 
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id 
            WHERE cpp.checkout_profile_id = ? AND p.tenant_id = 3 AND p.deleted_at IS NULL
        ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $fetched = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
        $pants = []; $skirt = []; $others = [];
        foreach ($fetched as $fp) {
            $fn = $fp['name'] ?? '';
            if (strpos($fn, 'স্কার্ট') !== false || strpos($fn, 'skirt') !== false) {
                $skirt[] = $fp;
            } elseif (strpos($fn, 'প্যান্ট') !== false || strpos($fn, 'pant') !== false) {
                $pants[] = $fp;
            } else {
                $others[] = $fp;
            }
        }
        usort($pants, fn($a, $b) => (float)($a['price'] ?? 0) <=> (float)($b['price'] ?? 0)); // smallest advertised pack is the default
        $checkoutProfile['products'] = array_merge($pants, $others, $skirt);
    }
}

$diaperStoreName = 'JS Kids Mart';
$t3Settings = baby_katha_general_settings(3);
$supportPhone = !empty($t3Settings['support_phone']) ? $t3Settings['support_phone'] : '01344054883';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$altPhone = !empty($t3Settings['support_phone_alt']) ? $t3Settings['support_phone_alt'] : (!empty($t3Settings['whatsapp']) ? $t3Settings['whatsapp'] : $supportPhone);
$altPhoneRaw = preg_replace('/[^0-9]/', '', $altPhone);

$pkg3Id = 189; $pkg4Id = 190; $pkg5Id = 191; $pkg6Id = 192; $pkgSkirtId = 235;
if (!empty($checkoutProfile['products'])) {
    foreach ($checkoutProfile['products'] as $p) {
        $pr = (int)round((float)$p['price']);
        if ($pr === 499) $pkg3Id = $p['id'];
        if ($pr === 650) $pkg4Id = $p['id'];
        if ($pr === 799) $pkg5Id = $p['id'];
        if ($pr === 899) $pkg6Id = $p['id'];
        if ($pr === 999) $pkgSkirtId = $p['id'];
    }
}
?>
<?php
// JS Kids Mart (tenant 3): fail-closed gate. A profile/product from another
// tenant must never render a checkout form here; show the call numbers instead.
if (!empty($checkoutProfile) && (int)($checkoutProfile['tenant_id'] ?? 0) !== 3) { $checkoutProfile = null; }
if (!empty($checkoutProfile['products'])) {
    $checkoutProfile['products'] = array_values(array_filter($checkoutProfile['products'], static function ($p) { return !isset($p['tenant_id']) || (int)$p['tenant_id'] === 3; }));
    if (empty($checkoutProfile['products'])) { $checkoutProfile = null; }
}
if (!empty($checkoutProfile)) {
    $checkoutProfile['source_filename'] = $checkoutProfile['source_filename'] ?? $current_page_filename;
    $checkoutProfile['page_filename'] = $checkoutProfile['page_filename'] ?? $current_page_filename;
}
$t3CheckoutReady = !empty($checkoutProfile) && !empty($checkoutProfile['products']);
$t3DeliveryInside = $t3CheckoutReady ? (int)round((float)($checkoutProfile['delivery_charge_inside'] ?? 0)) : 0;
$t3DeliveryOutside = $t3CheckoutReady ? (int)round((float)($checkoutProfile['delivery_charge_outside'] ?? 0)) : 0;
$t3FreeDelivery = $t3CheckoutReady && (!empty($checkoutProfile['is_free_delivery']) || ($t3DeliveryInside === 0 && $t3DeliveryOutside === 0));
// Delivery wording always comes from the checkout profile, so page text and form charge match.
$t3DeliveryText = !$t3CheckoutReady
    ? 'ডেলিভারি চার্জ জানতে কল করুন 01344054883, 01341004204'
    : ($t3FreeDelivery ? 'সারাদেশে সম্পূর্ণ ফ্রি ডেলিভারি' : 'ডেলিভারি চার্জ: ঢাকা ' . $t3DeliveryInside . '৳ | ঢাকার বাইরে ' . $t3DeliveryOutside . '৳');
$t3DeliveryShort = !$t3CheckoutReady
    ? 'ডেলিভারি চার্জ অর্ডার ফর্মে দেখুন'
    : ($t3FreeDelivery ? 'ফ্রি ডেলিভারি' : 'ডেলিভারি ঢাকা ' . $t3DeliveryInside . '৳ | বাইরে ' . $t3DeliveryOutside . '৳');
// JS Kids Mart hotlines are fixed: both numbers shown, WhatsApp on the first.
if (isset($supportPhone)) { $supportPhone = '01344054883'; $supportPhoneRaw = '01344054883'; }
if (isset($supportWhatsApp)) { $supportWhatsApp = '01344054883'; $supportWhatsAppRaw = '8801344054883'; }
if (isset($altPhone)) { $altPhone = '01341004204'; $altPhoneRaw = '01341004204'; }
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁 প্রিমিয়াম বেবি প্যান্ট ডায়াপার - JS Kids Mart | TikTok স্পেশাল অফার</title>
  <meta name="description" content="JS Kids Mart — ধোয়া যায় এমন বেবি প্যান্ট ডায়াপার, ৩ পিস মাত্র ৪৯৯ টাকা। সারা দেশে ক্যাশ অন ডেলিভারি।">
  <?php $jskidsHeroSrcset = jskids_img_srcset('storage/uploads/media/media_20251119_013140_bfeade39.jpg', [400, 480, 640]); ?><link rel="preload" as="image" href="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/media_20251119_013140_bfeade39.jpg', 480)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> imagesrcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" imagesizes="(max-width: 639px) calc(100vw - 56px), 448px"<?php endif; ?> fetchpriority="high" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer fetchpriority="low"></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin><link rel="preconnect" href="https://connect.facebook.net" crossorigin><link rel="preconnect" href="https://www.googletagmanager.com"><?php /* Round 3: tenant-3 Tailwind subset (36KB vs 219KB), fallback to full */ $t3TwCss = is_file(__DIR__ . '/../assets/css/tailwind.jskids.t3.css') ? 'tailwind.jskids.t3.css' : 'tailwind.prod.css'; ?><link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/<?php echo $t3TwCss; ?>?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/' . $t3TwCss) ?: time()); ?>" /><link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=optional" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" media="print" onload="this.media='all'"/><noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/></noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" media="print" onload="this.media='all'" /><noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" /></noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" media="print" onload="this.media='all'" /><noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" /></noscript>
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.04'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    .font-anek { font-family: 'Hind Siliguri', sans-serif; } /* Round 3: Anek dropped, one family = one swap */
    #stickyBar.hide { transform: translateY(120%); }
    /* Round 2 CLS: reserve icon width before async Font Awesome lands */
    .fa-solid,.fa-brands{display:inline-block;width:1.25em;height:1em;line-height:1;text-align:center}
    /* Round 2 CLS: Swiper pre-init layout — slides must not stack full-width
       then collapse when swiper CSS/JS arrives (was CLS 0.151) */
    .diaperReviewSlider{overflow:hidden;position:relative;padding:12px 12px 36px}
    .diaperReviewSlider .swiper-wrapper{display:flex}
    .diaperReviewSlider .swiper-slide{flex:0 0 82%;min-width:0}
    @media(min-width:640px){.diaperReviewSlider .swiper-slide{flex-basis:48%}}
    @media(min-width:1024px){.diaperReviewSlider .swiper-slide{flex-basis:32%}}
    .diaperReviewSlider .swiper-pagination{position:absolute;left:0;bottom:8px;width:100%;min-height:20px;text-align:center}
    /* Round 3 CLS: font swap was the culprit (display=optional above);
       reserve wrap-prone hero blocks on mobile so line-count changes
       cannot move content below */
    @media(max-width:639px){
      .t3-topbar{min-height:76px}
      .t3-hero-h1{min-height:135px}
      .t3-price-row{min-height:88px}
    }
  </style>
</head>
<body class="overflow-x-hidden pb-20 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Notice Bar -->
  <div class="w-full bg-green-600 text-white text-sm sm:text-base py-2.5 px-4 text-center">
    <div class="t3-topbar max-w-6xl mx-auto flex items-center justify-center gap-4 sm:gap-6 flex-wrap font-semibold">
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> <?= htmlspecialchars($t3DeliveryShort) ?></span>
      <span class="hidden sm:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart"></i> ১০০% র‍্যাশ-ফ্রি সুরক্ষা</span>
      <span class="hidden sm:inline">|</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="hover:underline"><i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?></a>
    </div>
  </div>

  <!-- HERO SECTION -->
  <header class="relative bg-[#fefcf7] py-12 sm:py-16 border-b border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-5">
      <div class="inline-flex items-center gap-2 bg-yellow-100 px-6 py-2 rounded-full shadow-xs border border-yellow-300 animate-pulse">
        <span class="text-yellow-800 text-sm sm:text-base font-bold">⚡ TikTok স্পেশাল অফার · দ্রুত ডেলিভারি! ✅</span>
      </div>

      <h1 class="t3-hero-h1 text-4xl sm:text-6xl font-extrabold text-gray-900 leading-tight">
        ৩ পিস মাত্র <span class="text-green-600 animate-pulse">৪৯৯ টাকা</span> · <span class="text-green-600 font-bold"><?= htmlspecialchars($t3DeliveryShort) ?></span>
      </h1>

      <div class="space-y-2">
        <p class="text-base sm:text-xl text-gray-600 font-anek">আগে ১ টাকাও দেওয়া লাগবে না · পণ্য হাতে পেয়ে চেক করে টাকা দেবেন</p>
        <div class="t3-price-row flex items-center justify-center gap-4 flex-wrap">
          <span class="text-xl sm:text-2xl font-semibold line-through text-red-500">পূর্বের মূল্য ৮০০ টাকা</span>
          <span class="text-2xl sm:text-3xl font-extrabold text-green-600 animate-pulse">অফার: ৩ পিস ৪৯৯ টাকা</span>
        </div>
      </div>

      <div class="pt-2">
        <a href="#checkout" onclick="selectOfferPackage(<?php echo $pkg3Id; ?>)" class="inline-flex items-center justify-center gap-3 bg-green-600 text-white text-xl sm:text-2xl font-bold px-10 sm:px-14 py-4 rounded-2xl shadow-xl hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>

      <!-- Hero Image -->
      <div class="pt-4 max-w-sm sm:max-w-md mx-auto relative">
        <div class="absolute inset-0 bg-green-100 rounded-full blur-3xl opacity-40 animate-pulse"></div>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'); ?>" class="glightbox block relative z-10" data-gallery="story-gallery">
          <div class="p-3 bg-white rounded-3xl shadow-xl border border-amber-100 hover:scale-105 transition-transform duration-300">
            <img src="<?php echo htmlspecialchars(jskids_img_url('storage/uploads/media/media_20251119_013140_bfeade39.jpg', 480)); ?>"<?php if ($jskidsHeroSrcset !== ''): ?> srcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" sizes="(max-width: 639px) calc(100vw - 56px), 448px"<?php endif; ?> alt="বেবি ডায়াপার প্যাক" width="800" height="800" fetchpriority="high" decoding="async" class="w-full aspect-square rounded-2xl object-cover"/>
            <p class="text-center text-xs text-gray-400 mt-2 font-medium">🔍 ট্যাপ করে ফুল স্ক্রিনে দেখুন</p>
          </div>
        </a>
      </div>
    </div>
  </header>

  <!-- DIAPER STORY STEPS & OFFER CARDS -->
  <?php require __DIR__ . '/components/misty_diaper_details_section.php'; ?>

  <!-- CUSTOMER REVIEWS SLIDER -->
  <?php require __DIR__ . '/components/diaper/reviews_slider.php'; ?>

  <!-- কেন আমাদের থেকে কিনবেন? (BENEFITS GRID) -->
  <?php render_diaper_benefits_grid('JS Kids Mart'); ?>

  <!-- HOTLINE & CALL TO ACTION -->
  <?php require __DIR__ . '/components/misty_diaper_hotline_cta.php'; ?>

  <!-- SKIRT DIAPER (2-10 YEARS) SPECIAL OFFER FOR JS KIDS MART -->
  <?php require __DIR__ . '/components/jskidsmart_skirt_diaper_section.php'; ?>

  <!-- CHECKOUT SECTION -->
  <div id="checkout" class="py-6">
    <?php if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { $hideQuantityControls = true; require __DIR__ . '/../includes/sections/checkout_section.php'; } else { echo '<div class="max-w-4xl mx-auto my-10 text-center p-8 bg-amber-100 text-amber-800 rounded-2xl font-semibold">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>'; } ?>
  </div>

  <!-- STICKY BOTTOM BAR (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-3 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300"><div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-4 py-2"><a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-1.5 bg-green-600 text-white text-xs px-4 py-2 rounded-full font-bold"><i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন</a><a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-bold text-gray-800 hover:text-green-600"><i class="fa-solid fa-phone text-green-600"></i> <?php echo $supportPhone; ?></a></div></div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js" defer></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (window.Swiper) new Swiper('.diaperReviewSlider', { loop: true, autoplay: { delay: 3500, disableOnInteraction: false }, spaceBetween: 10, slidesPerView: 1.2, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } }, pagination: { el: '.diaperReviewSlider .swiper-pagination', clickable: true } });
      if (window.GLightbox) GLightbox({ touchNavigation: true, loop: true });
    });
    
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

    const stickyBar = document.getElementById("stickyBar"), orderBtn = document.getElementById("orderNowBtn"), checkoutEl = document.getElementById("checkout");
    if (orderBtn && checkoutEl) {
      orderBtn.addEventListener("click", (e) => {
        e.preventDefault();
        checkoutEl.scrollIntoView({ behavior: "smooth" });
      });
    }
    if (checkoutEl && stickyBar) {
      window.addEventListener("scroll", () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
      });
    }
  </script>
<footer style="text-align:center;padding:20px 16px 96px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></footer>
</body></html>
