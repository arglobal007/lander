<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php'; // Include tracking helper

$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ? AND tenant_id = 3");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.tenant_id = 3 AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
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
    if (!empty($checkoutProfile['products'])) {
        // Smallest / advertised pack first, so it is the pre-selected default.
        usort($checkoutProfile['products'], static function ($a, $b) { return (float)($a['price'] ?? 0) <=> (float)($b['price'] ?? 0); });
    }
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>🎁Fast Home Delivery পাচ্ছেন! 🎁 প্রাকৃতিক সরিষার দানা (mustard seeds) দিয়ে তৈরি Head Guard Newborn Pillow</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
<meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>

  <script>tailwind.config = { theme: { extend: { colors: { brand: { DEFAULT: '#29B6F6', light: '#E1F5FE', dark: '#0288D1' }, accent: { orange: '#FF9F1C', green: '#388E3C' }, base: { bg: '#F0F4F8', text: '#37474F' } }, boxShadow: { soft: '0 20px 60px rgba(41, 182, 246, 0.2)' } } } };</script>
<style>#stickyBar.hide { transform: translateY(120%); } .yt-clean iframe { pointer-events: auto; position: relative; } .yt-clean iframe::-webkit-media-controls-panel { display: none !important; } .yt-clean::after { content: ""; position: absolute; top: 0; left: 0; right: 0; height: 48px; background: #0000; backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); z-index: 99; pointer-events: none; } .yt-clean::before { content: ""; position: absolute; bottom: 0; left: 0; right: 0; height: 48px; background: #0000; backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); z-index: 99; pointer-events: none; }</style>

  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body {
      font-family: 'Anek Bangla', sans-serif;
      background-color: #F0F4F8;
      color: #37474F;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    html {
      scroll-behavior: smooth;
    }
    h1, h2, h3, p, span, li, a, button {
      font-family: 'Anek Bangla', sans-serif;
      font-weight: 600;
    }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; }
    .reveal.show { opacity: 1; transform: translateY(0); }
    .float-soft { animation: floaty 6s ease-in-out infinite; }
    @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-12px) } }
    .pulse { position: relative; }
    .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,159,28,.4); animation:ring 1.8s ease-out infinite; }
    @keyframes ring { 0%{transform:scale(.9);opacity:.8} 80%{transform:scale(1.25);opacity:0} 100%{opacity:0} }
    .sticky-call { position: fixed; inset-inline: 0; bottom: 12px; z-index: 50; }
  </style>
</head>

<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  
<div class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-green-600 via-green-500 to-green-600 shadow-md">
    <p style="text-align:center;padding:10px 16px;font-size:17px;font-weight:800;color:#fff;">JS Kids Mart — সারাদেশে ক্যাশ অন ডেলিভারি</p>
  </div>

<header class="relative overflow-hidden bg-[#fefcf7]">
  <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
  <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-yellow-100 rounded-full blur-3xl opacity-50"></div>

  <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">

      <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
        
        <div class="inline-flex items-center gap-2 bg-yellow-50 border border-yellow-200 px-4 py-2 rounded-full mb-2">
            <span class="flex text-yellow-500 text-sm">⭐⭐⭐⭐⭐</span>
            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">১০০% কটন কাভার</span>
        </div>

        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">
          সোনামণির মাথা চ্যাপ্টা হয়ে যাওয়া নিয়ে চিন্তিত? <br class="hidden lg:block" />
          <span class="text-green-600">প্রাকৃতিক সরিষা দানার পিলো</span> ব্যবহার করুন
        </h1>
        
        <div class="flex justify-center lg:justify-start mb-3">
          <img 
            src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20260206_020407_44f08d55.jpeg"
            alt="Guarantee Card"
            class="w-[45%] max-w-[160px] h-auto drop-shadow-md rounded-lg"
            loading="lazy"
          />
        </div>
        
        <ul class="space-y-3 text-lg text-gray-600">
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> বাচ্চার মাথার নিচে নরম সাপোর্ট দেয়
            </li>
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ঘাম শুষে নিতে ও আরামদায়ক ঘুমে সাহায্য করতে পারে
            </li>
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> নরম ও আরামদায়ক ফেব্রিক
            </li>
        </ul>

        <!-- NEW: Dynamic Color Variants Section with updated .jpeg images -->
        <div class="mt-6 border-t border-gray-200 pt-6">
            <p class="text-sm font-bold text-gray-700 mb-3 uppercase tracking-wide">১০০% অর্গানিক - আপনার পছন্দের কালারটি নির্বাচন করুন</p>
            <div class="flex flex-wrap justify-center lg:justify-start gap-3" id="colorVariantContainer">
                <a href="#checkout" class="px-4 py-2 rounded-xl bg-orange-100 text-orange-800 text-xs font-extrabold border border-orange-300 hover:bg-orange-200 transition">🌸 পিংক (Pink)</a>
                <a href="#checkout" class="px-4 py-2 rounded-xl bg-sky-100 text-sky-800 text-xs font-extrabold border border-sky-300 hover:bg-sky-200 transition">🌊 স্কাই ব্লু (Sky Blue)</a>
                <a href="#checkout" class="px-4 py-2 rounded-xl bg-amber-100 text-amber-800 text-xs font-extrabold border border-amber-300 hover:bg-amber-200 transition">🤍 সাদা / ক্রিম (White)</a>
            </div>
        </div>
      </div>
    </div>
  </section>
</header>

<div id="checkout" class="py-12 bg-white">
<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
        if (function_exists('baby_katha_detect_landing_theme_colors')) { $theme_colors = baby_katha_detect_landing_theme_colors(__FILE__); }
        require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
        echo '<div style="text-align:center;padding:32px 16px;font-weight:700;">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>';
      }
?>
</div>
<footer style="text-align:center;padding:20px 16px 96px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></footer>
</body>
</html>
