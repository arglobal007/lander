<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/jskids_image_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn() ?: 44;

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

$phoneDisplay = "01344-054883"; $phoneRaw = "+8801344054883";

$galleryImages = [
    'media_20260531_033248_6d35a2ec.jpg', 'media_20260531_033252_498903b5.jpg', 'media_20260531_033245_e272025b.jpg',
    'media_20260531_033238_01679bc2.jpg', 'media_20260531_033235_c1c8f301.jpg'
];

$reviewImages = [
    'media_20260928_023849_459494fe.jpeg', 'media_20260928_023856_c91c86d5.jpeg', 'media_20260928_023909_4db3a976.jpeg',
    'media_20260928_023914_41848deb.jpeg', 'media_20260928_023922_05a96e3b.jpeg', 'media_20260928_023929_9a783ec9.jpeg'
];

$benefits = [
    'প্রাকৃতিক সরিষার দানা · মাথার শেপ ঠিক রাখতে সাহায্য করে', 'মাথার নিচে নরম সাপোর্ট দেয়', 'নরম কটন ফেব্রিক',
    'ঘাম শোষণ করে শিশুকে রাখে ঠান্ডা ও আরামদায়ক', 'যত্নে তৈরি, নরম ও আরামদায়ক', 'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি '
];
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
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁Fast Home Delivery পাচ্ছেন! 🎁 প্রাকৃতিক সরিষার দানা (mustard seeds) দিয়ে তৈরি Head Guard Newborn Pillow</title>
  <meta name="description" content="JS Kids Mart — প্রাকৃতিক সরিষা দানার বেবি হেড শেপিং পিলো মাত্র ৬৯০ টাকা। সারা দেশে ক্যাশ অন ডেলিভারি।">
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <?php $jskidsHeroSrcset = jskids_img_srcset('storage/uploads/media/media_20260531_033248_6d35a2ec.jpg', [480, 640, 800]); ?><link rel="preload" as="image" href="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/media_20260531_033248_6d35a2ec.jpg', 640)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> imagesrcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" imagesizes="(max-width: 1023px) 100vw, 448px"<?php endif; ?> fetchpriority="high" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" media="print" onload="this.media='all'" /><noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" /></noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" media="print" onload="this.media='all'" /><noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" /></noscript>
  <style>
    :root { --brand-color: #29B6F6; } body { font-family: 'Anek Bangla', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    h1, h2, h3, p, span, li, a, button { font-family: 'Anek Bangla', sans-serif; font-weight: 600; } .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); } #stickyBar { will-change: transform; -webkit-backface-visibility: hidden; backface-visibility: hidden; } #stickyBar.hide { transform: translateY(120%); pointer-events: none; }
  </style>
</head>
<body class="text-base-text overflow-x-hidden pb-24 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <div class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-green-600 via-green-500 to-green-600 shadow-md">
    <p style="text-align:center;padding:10px 16px;font-size:17px;font-weight:800;color:#fff;">JS Kids Mart — সারাদেশে ক্যাশ অন ডেলিভারি</p>
  </div>

  <!-- Hero Section -->
  <header class="relative overflow-hidden bg-[#fefcf7]">
    <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
    <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-yellow-100 rounded-full blur-3xl opacity-50"></div>
    <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">
        <!-- Col 1: Text & Price -->
        <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
          <div class="inline-flex items-center gap-2 bg-yellow-50 border border-yellow-200 px-4 py-2 rounded-full mb-2">
              <span class="flex text-yellow-500 text-sm">⭐⭐⭐⭐⭐</span> <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">১০০% কটন কাভার</span>
          </div>
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">
            সোনামণির মাথা চ্যাপ্টা হয়ে যাওয়া নিয়ে চিন্তিত? <br class="hidden lg:block" />
            <span class="text-green-600">প্রাকৃতিক সরিষা দানার পিলো</span> ব্যবহার করুন
          </h1>
          <div class="flex justify-center lg:justify-start mb-3"><img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/media_20260206_020407_44f08d55.jpeg', 320)) ?>" alt="গ্যারান্টি কার্ড" width="320" height="320" class="w-[45%] max-w-[160px] h-auto aspect-square object-cover drop-shadow-md rounded-lg" loading="lazy" decoding="async" fetchpriority="low" /></div>
          <ul class="space-y-3 text-lg text-gray-600"><li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> বাচ্চার মাথার নিচে নরম সাপোর্ট দেয়</li><li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ঘাম শুষে নিতে ও আরামদায়ক ঘুমে সাহায্য করতে পারে</li><li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> নরম ও আরামদায়ক ফেব্রিক</li></ul>
          <div class="bg-white border-2 border-green-50 rounded-xl p-5 shadow-sm inline-block w-full lg:w-auto">
              <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4"><div class="text-center sm:text-left"><span class="text-gray-400 line-through text-lg block">১৩৫০ টাকা</span><span class="text-3xl font-extrabold text-gray-900">৬৯০টাকা</span></div><div class="h-10 w-px bg-gray-200 hidden sm:block"></div><div class="text-center sm:text-left"><p class="text-green-700 font-bold text-sm">✅ ক্যাশ অন ডেলিভারি সুবিধা । পন্য হাতে পেয়ে টাকা পরিশোধ করবেন </p></div></div>
          </div>
          <div class="pt-2">
              <a href="#checkout" class="relative inline-flex items-center justify-center w-full sm:w-auto gap-3 bg-green-600 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:bg-green-700 hover:-translate-y-1 transition-all duration-300 overflow-hidden group">
                 <span class="absolute w-0 h-0 transition-all duration-500 ease-out bg-white rounded-full group-hover:w-56 group-hover:h-56 opacity-10"></span>
                 <i class="fa-solid fa-cart-shopping animate-bounce"></i> অর্ডার করতে চাই
              </a>
          </div>
        </div>

        <!-- Col 2: Video Thumbnail -->
        <div class="order-1 lg:order-2 flex justify-center">
            <div class="relative w-full max-w-md mx-auto aspect-[9/16] lg:aspect-square group">
                <div class="absolute -top-4 -right-4 w-24 h-24 bg-yellow-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
                <div class="absolute -bottom-4 -left-4 w-24 h-24 bg-green-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
                <div class="relative w-full h-full rounded-3xl overflow-hidden shadow-2xl border-4 border-white">
                    <img id="videoThumb" src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/media_20260531_033248_6d35a2ec.jpg', 640)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> srcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" sizes="(max-width: 1023px) 100vw, 448px"<?php endif; ?> width="720" height="1280" fetchpriority="high" decoding="async" class="w-full h-full object-cover brightness-90 group-hover:brightness-75 transition-all duration-300 cursor-pointer" alt="সরিষা বালিশের ভিডিও">
                    <div id="playButton" class="absolute inset-0 flex flex-col items-center justify-center z-20 cursor-pointer">
                         <span class="relative flex h-20 w-20">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-20 w-20 bg-white items-center justify-center shadow-lg"><i class="fa-solid fa-play text-green-600 text-3xl ml-1"></i></span>
                         </span>
                         <span class="mt-4 text-white font-bold text-lg drop-shadow-md bg-black/30 px-4 py-1 rounded-full backdrop-blur-sm border border-white/30">ভিডিওটি দেখুন <i class="fa-solid fa-arrow-right ml-1 text-sm"></i></span>
                    </div>
                    <div class="absolute top-4 left-4 z-20 bg-red-600 text-white text-xs font-bold px-3 py-1 rounded shadow-md animate-pulse">LIVE DEMO</div>
                </div>
            </div>
        </div>
      </div>
    </section>

    <!-- Product Gallery -->
    <div class="max-w-7xl mx-auto px-4 pb-10">
      <p class="text-center text-gray-500 text-sm mb-4">প্রোডাক্টের আরো ছবি</p>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
          <?php foreach ($galleryImages as $var): $img = $assetBase . '/storage/uploads/media/' . $var; ?><a href="<?= htmlspecialchars($img); ?>" class="glightbox block rounded-xl overflow-hidden bg-white border border-gray-200 shadow-md hover:shadow-lg transition-all duration-300"><div class="w-full h-36 sm:h-44 overflow-hidden bg-white flex items-center justify-center"><img src="<?= htmlspecialchars(jskids_img_url($img, 400)); ?>" alt="সরিষা বালিশের ছবি" width="400" height="400" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-300"></div><div class="px-3 py-2 text-center text-xs text-gray-500 font-bold">আরও দেখুন</div></a><?php endforeach; ?>
      </div>
    </div>
  </header>

  <?php require_once __DIR__ . '/components/head_pillow_reviews_section.php'; ?>

  <!-- Hotline & Checkout Section -->
  <section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">এখনই অর্ডার করুন – দ্রুত ডেলিভারি পাচ্ছেন!</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto font-extrabold">নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।</p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন</a> <a href="tel:<?= htmlspecialchars($phoneRaw); ?>" class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-extrabold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition"><i class="fa-solid fa-phone-volume"></i> <?= htmlspecialchars($phoneDisplay); ?></a>
      </div>
      <p class="text-sm text-gray-500 font-extrabold">সারা দেশে ক্যাশ অন ডেলিভারি · অগ্রিম লাগবে না</p>
    </div>
    <div id="checkout" class="mt-12 scroll-mt-20">
      <?php if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])): require __DIR__ . '/../includes/sections/checkout_section.php'; else: echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg"><h2 class="text-2xl font-extrabold">অর্ডার করতে কল করুন</h2><p class="mt-2">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</p></div>'; endif; ?>
    </div>
  </section>

  <!-- Sticky Bottom Bar for Mobile -->
  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto"><div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3"><a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-extrabold hover:bg-green-700 transition"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a><a href="tel:+8801344054883" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-extrabold text-gray-800 hover:bg-gray-100 transition"><i class="fa-solid fa-phone text-green-600"></i> 01344-054883</a></div></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script><script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js" defer></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const pb = document.getElementById("playButton");
      if (pb) pb.addEventListener("click", function () { this.parentElement.innerHTML = `<iframe class="w-full h-full rounded-3xl" src="https://www.youtube.com/embed/p5mj7wrJZ3Y?autoplay=1&mute=0&controls=1&playsinline=1&modestbranding=1&rel=0" title="Customer review video" frameborder="0" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`; });
      const io = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('show'); io.unobserve(e.target); } }), { threshold: .1 });
      document.querySelectorAll('.reveal').forEach(el => io.observe(el));
      if (window.Swiper) new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3000, disableOnInteraction: false }, spaceBetween: 14, slidesPerView: 1.1, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2, spaceBetween: 16 }, 1024: { slidesPerView: 3, spaceBetween: 18 } }, pagination: { el: '.reviewSlider .swiper-pagination', clickable: true } });
      window.GLightbox && GLightbox({ touchNavigation: true, loop: true, autoplayVideos: true });
      const sb = document.getElementById("stickyBar"), co = document.getElementById("checkout");
    if (sb && co) {
      const checkoutObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => sb.classList.toggle("hide", entry.isIntersecting));
      }, { rootMargin: "0px 0px -40px 0px", threshold: 0.05 });
      checkoutObserver.observe(co);
    }
    document.querySelectorAll('a[href="#checkout"]').forEach(btn => {
      btn.addEventListener("click", e => {
        if (co) {
          e.preventDefault();
          if (sb) sb.classList.add("hide");
          co.scrollIntoView({ behavior: "smooth", block: "start" });
        }
      });
    });
    });
  </script>
<footer style="text-align:center;padding:20px 16px 96px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></footer>
</body>
</html>
<?php ob_end_flush(); ?>