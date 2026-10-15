<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$variants = [
    'media_20260925_190338_d25264c3.jpeg', 'media_20260925_190347_b873c688.jpeg',
    'media_20260925_190352_20c6dcfd.jpeg', 'media_20260925_190359_568e0d3b.jpeg',
    'media_20260925_190403_b269b220.jpeg', 'media_20260925_190408_729097e0.jpeg',
    'media_20260925_190412_3b81c3aa.jpeg', 'media_20260925_190416_d84c8d2b.jpeg',
    'media_20260925_190420_20347db4.jpeg'
];

$reviewImages = [
    'media_20260928_023849_459494fe.jpeg', 'media_20260928_023856_c91c86d5.jpeg',
    'media_20260928_023909_4db3a976.jpeg', 'media_20260928_023914_41848deb.jpeg',
    'media_20260928_023922_05a96e3b.jpeg', 'media_20260928_023929_9a783ec9.jpeg',
];

$benefits = [
    'প্রাকৃতিক সরিষার দানা · মাথার শেপ ঠিক রাখতে সাহায্য করে',
    'ফ্ল্যাট হেড হওয়া রোধে কার্যকর (Head Shape Correction)',
    '১০০% নরম ও স্কিন–ফ্রেন্ডলি কটন ফেব্রিক · র‍্যাশ ফ্রি',
    'ঘাম শোষণ করে শিশুকে রাখে ঠান্ডা ও আরামদায়ক',
    'ম্যানুয়ালি তৈরি হওয়ায় কোয়ালিটি ও কমফোর্ট নিশ্চিত',
    'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি '
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>🎁Fast Home Delivery পাচ্ছেন! 🎁 প্রাকৃতিক সরিষার দানা (mustard seeds) দিয়ে তৈরি Head Guard Newborn Pillow</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    :root { --brand-color: #29B6F6; }
    body { font-family: 'Anek Bangla', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    h1, h2, h3, p, span, li, a, button { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    #stickyBar.hide { transform: translateY(120%); }
  </style>
</head>
<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Sticky Offer Countdown Bar -->
  <div id="offerTopbar" class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-green-600 via-green-500 to-green-600 shadow-md">
    <div class="mx-auto flex max-w-md items-center justify-between gap-3 px-3 py-2">
      <p class="text-[18px] font-extrabold leading-snug text-white">🔥 অফার শেষ হতে সময় বাকি</p>
      <div class="flex items-center gap-1.5">
        <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="dd" class="text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">DAY</div></div> <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="hh" class="text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">HRS</div></div> <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="mm" class="text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">MIN</div></div> <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow"><div id="ss" class="text-[18px] font-extrabold leading-none text-white">০০</div><div class="text-[10px] font-bold text-neutral-200">SEC</div></div>
      </div>
    </div>
  </div>

  <!-- Hero Section -->
  <header class="relative overflow-hidden bg-[#fefcf7]">
    <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
    <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-yellow-100 rounded-full blur-3xl opacity-50"></div>
    <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">
        <!-- Col 1: Text & Variants -->
        <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
          <div class="inline-flex items-center gap-2 bg-yellow-50 border border-yellow-200 px-4 py-2 rounded-full mb-2">
              <span class="flex text-yellow-500 text-sm">⭐⭐⭐⭐⭐</span> <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">১০০% কটন কাভার</span>
          </div>
          <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">
            সোনামণির মাথা চ্যাপ্টা হয়ে যাওয়া নিয়ে চিন্তিত? <br class="hidden lg:block" />
            <span class="text-green-600">প্রাকৃতিক সরিষা দানার পিলো</span> ব্যবহার করুন
          </h1>
          <div class="flex justify-center lg:justify-start mb-3">
            <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20260206_020407_44f08d55.jpeg" alt="Guarantee Card" class="w-[45%] max-w-[160px] h-auto drop-shadow-md rounded-lg" loading="lazy" />
          </div>
          <ul class="space-y-3 text-lg text-gray-600">
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> বাচ্চার মাথার সুন্দর গোল শেপ করে</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ঘাম শুষে নেয় ও শান্ত ঘুম নিশ্চিত করে</li>
              <li class="flex items-center gap-3 justify-center lg:justify-start"><i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ১০০% কেমিক্যাল মুক্ত ও নিরাপদ</li>
          </ul>
          <!-- Color Variants -->
          <div class="mt-6 border-t border-gray-200 pt-6">
              <p class="text-sm font-bold text-gray-700 mb-3 uppercase tracking-wide">১০০% অর্গানিক - আপনার পছন্দের কালারটি নির্বাচন করুন</p>
              <div class="flex flex-wrap justify-center lg:justify-start gap-4" id="colorVariantContainer">
                  <?php foreach ($variants as $index => $var):
                      $activeClass = ($index === 0) ? 'ring-4 ring-green-500 scale-110' : 'ring-2 ring-gray-200 hover:ring-green-300 hover:scale-105';
                  ?><img src="<?= htmlspecialchars($assetBase . '/storage/uploads/media/' . $var); ?>" onclick="changeVariant(this)" class="color-variant w-12 h-12 rounded-full <?= $activeClass; ?> object-cover cursor-pointer transition-all duration-300 shadow-md bg-white"><?php endforeach; ?>
              </div>
              <p class="text-xs text-green-700 font-bold mt-2">অর্ডার কনফার্ম করার সময় আপনার পছন্দের কালারটি জানিয়ে দিবেন</p>
          </div>
          <!-- Price Block -->
          <div class="bg-white border-2 border-green-50 rounded-xl p-5 shadow-sm inline-block w-full lg:w-auto mt-4">
              <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                  <div class="text-center sm:text-left"><span class="text-gray-400 line-through text-lg block">১৩৫০ টাকা</span><span class="text-3xl font-extrabold text-gray-900">৬৯০টাকা</span></div>
                  <div class="h-10 w-px bg-gray-200 hidden sm:block"></div>
                  <div class="text-center sm:text-left"><p class="text-green-700 font-bold text-sm">✅ ক্যাশ অন ডেলিভারি সুবিধা । পন্য হাতে পেয়ে টাকা পরিশোধ করবেন </p></div>
              </div>
          </div>
          <div class="pt-2">
              <a href="#checkout" class="relative inline-flex items-center justify-center w-full sm:w-auto gap-3 bg-green-600 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:bg-green-700 hover:-translate-y-1 transition-all duration-300 overflow-hidden group">
                 <span class="absolute w-0 h-0 transition-all duration-500 ease-out bg-white rounded-full group-hover:w-56 group-hover:h-56 opacity-10"></span>
                 <i class="fa-solid fa-cart-shopping animate-bounce"></i> অর্ডার করতে চাই
              </a>
          </div>
        </div>

        <!-- Col 2: Main Hero Image -->
        <div class="order-1 lg:order-2 flex justify-center">
            <div class="relative w-full max-w-md mx-auto aspect-[9/16] lg:aspect-square group">
                <div class="absolute -top-4 -right-4 w-24 h-24 bg-yellow-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
                <div class="absolute -bottom-4 -left-4 w-24 h-24 bg-green-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>
                <div class="relative w-full h-full rounded-3xl overflow-hidden shadow-2xl border-4 border-white bg-white">
                    <img id="mainHeroImage" src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/<?= $variants[0] ?>" class="w-full h-full object-cover transition-all duration-300" alt="Mustard Seed Pillow">
                    <div class="absolute top-4 left-4 z-20 bg-green-600 text-white text-xs font-bold px-3 py-1 rounded-full shadow-md animate-pulse">New Colors 🔥</div>
                </div>
            </div>
        </div>
      </div>
    </section>

    <!-- Product Gallery -->
    <div class="max-w-7xl mx-auto px-4 pb-10">
      <p class="text-center text-gray-500 text-sm mb-4">প্রোডাক্টের আরো আকর্ষণীয় কালার দেখুন</p>
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
          <?php foreach ($variants as $var): $img = $assetBase . '/storage/uploads/media/' . $var; ?>
          <a href="<?= htmlspecialchars($img); ?>" class="glightbox block rounded-xl overflow-hidden bg-white border border-gray-200 shadow-md hover:shadow-lg transition-all duration-300">
              <div class="w-full h-36 sm:h-44 overflow-hidden bg-white flex items-center justify-center"><img src="<?= htmlspecialchars($img); ?>" class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-300"></div>
              <div class="px-3 py-2 text-center text-xs text-gray-500 font-bold">আরও দেখুন</div>
          </a>
          <?php endforeach; ?>
      </div>
    </div>
  </header>

  <!-- Customer Review Swiper -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2>
        <p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $imgName): $img = $assetBase . "/storage/uploads/media/" . $imgName; ?>
          <div class="swiper-slide">
            <div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300">
              <div class="flex items-center gap-3 px-4 pt-3 pb-2"><span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?= $idx; ?></span><span class="text-gray-900 font-semibold">রিভিউ <?= $idx; ?></span></div>
              <a href="<?= htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review">
                <div class="w-full h-[400px] overflow-hidden rounded-b-2xl"><img src="<?= htmlspecialchars($img); ?>" alt="রিভিউ <?= $idx; ?>" class="w-full h-full object-cover object-center" /></div>
              </a>
            </div>
          </div>
          <?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- Benefits Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের সরিষা দানার হেড গার্ড পিলো বেছে নেবেন?</h2>
        <p class="text-lg text-gray-600">আপনার শিশুর মাথা ও ঘাড়ের সঠিক সাপোর্টের সবচেয়ে নিরাপদ ও প্রাকৃতিক সমাধান।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl animate-pulse"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-extrabold text-lg leading-snug"><?= htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping animate-bounce"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>
    </div>
  </section>

  <!-- Offer & Pricing Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300 max-w-lg mx-auto">
        <div>
          <div class="inline-block bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full font-extrabold mb-6 text-lg">🔥 সীমিত সময়ের অফার</div>
          <h2 class="text-4xl font-extrabold text-gray-900 mb-4">১ পিস মাত্র <span class="text-green-600 animate-pulse">৬৯০টাকা</span></h2>
          <p class="text-gray-500 text-lg line-through mb-2 font-extrabold">পূর্বের মূল্য ১৩৫০ টাকা</p>
          <p class="text-gray-600 text-base mb-4 font-extrabold">দ্রুত ডেলিভারি | ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-wrap gap-3 mb-6">
            <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">০–৬ মাস</button> <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">৬–১২ মাস</button> <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">১২+ মাস</button>
          </div>
          <p class="text-gray-700 text-base mb-4 font-extrabold">অর্ডার বা তথ্যের জন্য: <a href="tel:+8801344054883" class="text-green-600 font-extrabold hover:underline">01344-054883</a></p>
        </div>
        <a href="#checkout" class="mt-4 inline-block bg-green-600 text-white font-bold text-xl px-10 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300 text-center">🛒 এখনই অর্ডার করুন</a>
      </div>
    </div>
  </section>

  <!-- Hotline & Checkout Section -->
  <section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">এখনই অর্ডার করুন – দ্রুত ডেলিভারি পাচ্ছেন!</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto font-extrabold">নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।</p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন</a> <a href="tel:+8801344054883" class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-extrabold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition"><i class="fa-solid fa-phone-volume"></i> 01344-054883</a>
      </div>
      <p class="text-sm text-gray-500 font-extrabold">সারা দেশে ক্যাশ অন ডেলিভারি · অগ্রিম লাগবে না</p>
    </div>
    <div id="checkout" class="mt-12">
      <?php
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg"><h2 class="text-2xl font-extrabold">Checkout Not Available</h2><p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p></div>';
        }
      ?>
    </div>
  </section>

  <!-- Sticky Bottom Bar for Mobile -->
  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-extrabold hover:bg-green-700 transition"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a>
        <a href="tel:+8801344054883" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-extrabold text-gray-800 hover:bg-gray-100 transition"><i class="fa-solid fa-phone text-green-600"></i> 01344-054883</a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    (function () {
      const OFFER_HOURS = 6;
      let endTime = localStorage.getItem("offer_end_time");
      if (!endTime) { endTime = Date.now() + OFFER_HOURS * 3600000; localStorage.setItem("offer_end_time", endTime); }
      function tick() {
        const now = Date.now();
        let diff = Math.max(0, endTime - now);
        if (diff === 0) localStorage.removeItem("offer_end_time");
        const d = Math.floor(diff / 86400000), h = Math.floor((diff / 3600000) % 24), m = Math.floor((diff / 60000) % 60), s = Math.floor((diff / 1000) % 60);
        const dd = document.getElementById("dd"), hh = document.getElementById("hh"), mm = document.getElementById("mm"), ss = document.getElementById("ss");
        if (dd) dd.innerText = String(d).padStart(2, "0");
        if (hh) hh.innerText = String(h).padStart(2, "0");
        if (mm) mm.innerText = String(m).padStart(2, "0");
        if (ss) ss.innerText = String(s).padStart(2, "0");
      }
      tick(); setInterval(tick, 1000);
    })();
    function changeVariant(element) {
        document.getElementById('mainHeroImage').src = element.src;
        document.querySelectorAll('.color-variant').forEach(el => { el.classList.remove('ring-4', 'ring-green-500', 'scale-110'); el.classList.add('ring-2', 'ring-gray-200'); });
        element.classList.remove('ring-2', 'ring-gray-200'); element.classList.add('ring-4', 'ring-green-500', 'scale-110');
    }
    const io = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('show'); io.unobserve(e.target); } }), { threshold: .1 });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
    new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3000, disableOnInteraction: false }, spaceBetween: 14, slidesPerView: 1.1, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2, spaceBetween: 16 }, 1024: { slidesPerView: 3, spaceBetween: 18 } }, pagination: { el: '.reviewSlider .swiper-pagination', clickable: true } });
    GLightbox({ touchNavigation: true, loop: true, autoplayVideos: true });
    const sb = document.getElementById("stickyBar"), ob = document.getElementById("orderNowBtn"), co = document.getElementById("checkout");
    if (ob && co && sb) {
      ob.addEventListener("click", e => { e.preventDefault(); co.scrollIntoView({ behavior: "smooth" }); setTimeout(() => sb.classList.add("hide"), 600); });
      window.addEventListener("scroll", () => { const r = co.getBoundingClientRect(); if (r.top < window.innerHeight && r.bottom > 0) sb.classList.add("hide"); else sb.classList.remove("hide"); });
    }
  </script>
</body>
</html>
<?php ob_end_flush(); ?>