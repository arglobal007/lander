<?php ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db(); $current_page_filename = basename(__FILE__); $assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?"); $stmt->execute([$profile_id]); $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
        $prod_stmt->execute([$checkoutProfile['id']]); $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$phoneDisplay = "01836-291136"; $phoneRaw = "+8801836291136";
$reviewImages = ['media_20251201_165312_1c32b8fd.jpg', 'media_20251201_165311_a42cf2a1.jpg', 'media_20251201_165315_db8fdf07.jpg', 'media_20251201_165312_1c32b8fd.jpg', 'media_20251201_165311_a42cf2a1.jpg', 'media_20251201_165315_db8fdf07.jpg'];
$benefits = [
    'রক্ত পরিষ্কার করে এবং শরীরকে সতেজ রাখে।', 'যে কোন ধরনের চুলকানি ও অ্যালার্জি দূর করে।',
    'র‍্যাশ বা চাকা হয়ে ফুলে ওঠা সমস্যা দূর করে।', 'কোল্ড এলার্জি এবং ডাস্ট এলার্জি দূর করতে কার্যকরী।',
    'হাঁচি, কাশি, নাক দিয়ে পানি পড়া ও শ্বাসকষ্ট শতভাগ নির্মূল করে।', 'সরিয়াসিস, দাউদ, একজিমা সহ সকল চর্মরোগে ম্যাজিকের মত কাজ করে।'
];
$features = [
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/20241105_081425-1024x1024-1.jpg', 'desc' => 'এতে রয়েছে অপরাজিতা, কালো মেঘের মতো উপাদান যা দীর্ঘদিনের যেকোনো ধরনের এলার্জি দূর করতে ১০০% কার্যকরী ভেষজ।'],
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/20241105_085600-1024x1024-2.jpg', 'desc' => 'নিম পাতা এবং বরই পাতার গুড়া থাকাই শরীরের ভেতর নতুন করে ফাংগাল ইনফেকশন তৈরি হতে বাধা প্রদান করে।'],
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/20241105_080236-1024x1024-1.jpg', 'desc' => 'এতে রয়েছে একাঙ্গী এবং হলুদ যা আমাদের ব্রণ দূর করতে এবং রক্ত বিশুদ্ধ করতে গুরুত্বপূর্ণ ভূমিকা পালন করে।'],
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/c8192d81-8f09-47fc-b75d-9a4e42cda26a-1024x1024-1.jpg', 'desc' => 'চোখ লাল হওয়া, চোখ দিয়ে পানি পড়া, চোখ ফুলে যাওয়ার মত সমস্যা দূর করে।'],
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/20241105_084502-1024x1024-2.jpg', 'desc' => 'হঠাৎ করে অতিরিক্ত হাঁচি, কাশি, শ্বাসকষ্টের মত যন্ত্রণাদায়ক এলার্জি দূর করে।'],
    ['img' => 'https://hmnaturalcarbd.com/wp-content/uploads/2025/09/20241105_090114-1024x1024-1.jpg', 'desc' => 'আমাদের প্রোডাক্ট সম্পূর্ণ কেমিক্যাল মুক্ত এবং ন্যাচারাল ভেষজ দিয়ে তৈরী তাই কোন প্রকার পার্শ্বপ্রতিক্রিয়া নেই।']
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>এলার্জি জম - ১০০% প্রাকৃতিক উপায়ে এলার্জি ও চর্মরোগ থেকে মুক্তি | ল্যাব টেস্টেড ও নিরাপদ</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" /><link rel="alternate icon" href="/favicon.ico" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Hind Siliguri', 'Anek Bangla', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    h1, h2, h3, p, span, li, a, button { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    #stickyBar.hide { transform: translateY(120%); }
  </style>
</head>
<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Notice Bar -->
  <div class="w-full bg-green-600 text-white text-base md:text-lg py-2.5">
    <div class="max-w-7xl mx-auto px-4 flex items-center justify-center gap-6">
      <span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-truck-fast animate-pulse"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-shield-heart"></i> 100% অথেনটিক ✅</span>
    </div>
  </div>

  <!-- Header Banner Section -->
  <section class="relative pt-16 pb-16 lg:pt-20 lg:pb-32 overflow-hidden bg-[#054a23]">
    <div class="relative z-10 max-w-4xl mx-auto px-4">
      <div class="bg-[#136906] border-[3px] border-white rounded-[2.5rem] p-6 md:p-12 text-center shadow-2xl relative">
        <div class="absolute -top-12 left-1/2 transform -translate-x-1/2">
          <div class="bg-white p-1.5 rounded-full shadow-lg w-24 h-24 flex items-center justify-center border-4 border-[#136906]">
            <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20251210_021658_432e9e78.png" alt="Logo" class="w-full h-full object-contain rounded-full" />
          </div>
        </div>
        <div class="mt-8"></div>
        <h1 class="text-3xl md:text-5xl font-bold text-white mb-4 leading-tight drop-shadow-md">“১০০% অরজিনাল এলার্জি জম”</h1>
        <p class="text-white text-lg md:text-2xl leading-relaxed font-medium">শতভাগ পরীক্ষিত এবং সম্পূর্ণ প্রাকৃতিক উপায়ে <span class="text-yellow-300 font-bold">এলার্জি, চুলকানি, হাঁচি, কাশি, হাপানি, শ্বাসকষ্ট ও চর্মরোগ</span> থেকে মুক্তি লাভের শতভাগ কার্যকরী সমাধান এলার্জি জম এবং ল্যাব টেস্টেট”</p>
      </div>
    </div>
  </section>

  <!-- Product Showcase & Pricing Section -->
  <section class="bg-[#fefcf7] pb-16 pt-8 lg:py-20 relative overflow-hidden">
    <div class="text-center mb-10 relative z-10">
      <h2 class="text-3xl md:text-4xl font-extrabold text-[#054a23] mb-2 inline-flex items-center gap-2"><i class="fa-solid fa-fire-flame-curved text-red-600 animate-pulse"></i> শেষ অফার</h2>
      <div class="h-1 w-24 bg-red-500 mx-auto rounded-full"></div>
    </div>
    <div class="max-w-6xl mx-auto px-4 md:px-6 relative z-10">
      <div class="bg-white rounded-[1.5rem] shadow-2xl overflow-hidden border border-gray-100 grid grid-cols-1 lg:grid-cols-2">
        <div class="bg-gradient-to-br from-[#e8f5e9] to-[#ffffff] p-8 md:p-12 flex flex-col items-center justify-center">
          <div class="relative w-full max-w-sm mx-auto transform hover:scale-105 transition duration-500">
            <img src="<?= htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20251210_021135_5a3d345b.png" alt="Allergy Jom Product" class="relative z-10 w-full h-auto object-contain rounded-2xl shadow-lg" />
          </div>
          <div class="mt-8 text-center bg-white/90 backdrop-blur border border-green-200 rounded-xl p-4 shadow-sm w-full max-w-sm">
            <h3 class="text-xl font-bold text-[#054a23] leading-snug"><i class="fa-solid fa-flask text-green-600 mr-2"></i> BCSIR দ্বারা ল্যাব টেস্টে উত্তীর্ণ <br /><span class="text-green-600">যা সম্পূর্ণ নিরাপদ</span></h3>
          </div>
        </div>
        <div class="p-8 md:p-12 flex flex-col justify-center text-center lg:text-left space-y-6 bg-white">
          <div><span class="inline-block bg-[#ff0000] text-white px-6 py-2 rounded-full font-bold text-sm md:text-base animate-pulse shadow-red-200 shadow-lg">🔥 সীমিত সময়ের ধামাকা অফার</span></div>
          <h2 class="text-3xl md:text-4xl font-extrabold text-[#054a23] leading-tight">এলার্জি এবং স্কিন কেয়ার কম্বো - ১ মাস কার্যকরী সমাধান</h2>
          <div class="bg-green-50 border-2 border-dashed border-[#136906] rounded-2xl p-6">
            <p class="text-gray-500 text-lg md:text-xl font-medium">রেগুলার মূল্য: <span class="line-through decoration-red-500 decoration-2 font-bold">১৮০০ টাকা</span></p>
            <div class="flex flex-col md:flex-row items-center justify-center lg:justify-start gap-2 mt-1">
              <span class="text-xl md:text-2xl font-bold text-[#054a23]">অফার মূল্য:</span>
              <span class="text-4xl md:text-5xl font-black text-[#ff0000]">৫৯০ টাকা</span>
            </div>
          </div>
          <div class="flex items-center justify-center lg:justify-start gap-3 text-yellow-700 font-bold text-lg"><div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center"><i class="fa-solid fa-truck-fast"></i></div> সারাদেশে ডেলিভারি চার্জ ফ্রি</div>
          <div class="flex flex-col gap-4 pt-2 max-w-md mx-auto lg:mx-0 w-full">
            <a href="#checkout" class="w-full bg-[#FF9E28] hover:bg-red-700 text-white text-xl md:text-2xl font-bold py-4 px-6 rounded-full shadow-lg shadow-red-500/30 text-center transition-all duration-300 animate-bounce">অর্ডার করতে ক্লিক করুন</a>
            <a href="tel:<?= htmlspecialchars($phoneRaw); ?>" class="w-full bg-[#136906] hover:bg-[#0f5205] text-white text-xl md:text-2xl font-bold py-3 px-6 rounded-full shadow-md text-center transition-all duration-300 flex items-center justify-center gap-3"><i class="fa-solid fa-phone-volume"></i> <?= htmlspecialchars($phoneDisplay); ?></a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Messenger Review Section -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-10"><h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2><p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p></div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $imgName): $img = $assetBase . "/storage/uploads/media/" . $imgName; ?>
          <div class="swiper-slide">
            <div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300">
              <div class="flex items-center gap-3 px-4 pt-3 pb-2"><span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?= $idx; ?></span><span class="text-gray-900 font-semibold">রিভিউ <?= $idx; ?></span></div>
              <a href="<?= htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review"><div class="w-full h-[400px] overflow-hidden rounded-b-2xl"><img src="<?= htmlspecialchars($img); ?>" alt="রিভিউ <?= $idx; ?>" class="w-full h-full object-cover object-center" loading="lazy" /></div></a>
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
        <h2 class="text-4xl font-extrabold text-[#054a23] mb-3"><i class="fa-solid fa-leaf text-green-500 mr-2"></i>উপকারিতা</h2>
        <p class="text-lg text-gray-600">কেন এলার্জি জম আপনার জন্য সেরা সমাধান?</p>
        <div class="h-1.5 w-24 bg-yellow-400 mx-auto mt-4 rounded-full"></div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 border border-gray-100">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-[#136906] rounded-full text-2xl animate-pulse"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-semibold text-lg leading-snug"><?= htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-[#136906] hover:bg-[#0f5205] text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300"><i class="fa-solid fa-cart-plus animate-bounce"></i> অর্ডার করতে ক্লিক করুন</a>
      </div>
    </div>
  </section>

  <!-- Ingredients Section -->
  <section class="relative bg-[#054a23] py-16 overflow-hidden">
    <div class="relative z-10 max-w-5xl mx-auto px-6 text-center">
      <div class="mb-8"><h2 class="text-3xl md:text-4xl font-bold text-white inline-block border-b-4 border-yellow-400 pb-2">শতভাগ কার্যকরী ভেষজ উপাদান সমূহ:</h2></div>
      <div class="bg-[#136906]/90 border-2 border-yellow-400/50 rounded-3xl p-8 md:p-12 shadow-2xl backdrop-blur-sm">
        <div class="mb-4"><span class="inline-block bg-white text-[#136906] rounded-full p-4 shadow-lg text-3xl"><i class="fa-solid fa-mortar-pestle"></i></span></div>
        <p class="text-white text-xl md:text-2xl font-medium leading-loose">রেউচিনি • কাল কাসুন্দি • তেউরিমুল • মুন্ডারিফুল • নীলকন্ঠী • খেতপাপড়া • চিরতা • অপরাজিতা • নাগদানা • শিশু পাতা • একাংঙ • রক্তকাঞ্চন • কালোমেঘ • নিম • হরতকী • গুলঞ্চ • হলুদ • সোনাপাতা • তুলসি • গোলাপ • শাপলা</p>
      </div>
      <p class="mt-4 text-green-200 text-sm font-light italic">* প্রতিটি উপাদান ল্যাব টেস্টেড এবং সম্পূর্ণ প্রাকৃতিক।</p>
    </div>
  </section>

  <!-- Usage Instructions Section -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-4xl mx-auto px-6">
      <div class="bg-white border-2 border-[#136906] rounded-3xl p-8 md:p-12 shadow-lg relative overflow-hidden">
        <div class="flex items-center gap-4 mb-4"><span class="bg-[#136906] text-white w-12 h-12 flex items-center justify-center rounded-full text-xl shadow-md"><i class="fa-solid fa-clipboard-list"></i></span><h2 class="text-3xl md:text-4xl font-bold text-[#054a23]">সেবন বিধিঃ</h2></div>
        <p class="text-xl md:text-2xl text-gray-800 font-medium leading-relaxed border-l-4 border-yellow-400 pl-6 bg-green-50/50 py-4 rounded-r-lg">১ ফাইলে <span class="text-[#136906] font-bold">৬০ পিস</span> করে বড়ি থাকবে, যা এক মাস পর্যন্ত যাবে। প্রতিদিন <span class="text-red-600 font-bold">সকালে খাবারের পর ১ টি</span> এবং <span class="text-red-600 font-bold">রাতে খাবারের পর ১ টি</span> খেতে হবে।</p>
      </div>
    </div>
  </section>

  <!-- Features & Ingredients Visual Grid -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-10"><h2 class="text-3xl md:text-4xl font-bold text-[#054a23]">কেন এটি এত কার্যকরী?</h2><div class="h-1.5 w-24 bg-yellow-400 mx-auto mt-2 rounded-full"></div></div>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php foreach ($features as $item): ?>
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl hover:-translate-y-2 transition-all duration-300 border border-gray-100 group">
          <div class="h-64 overflow-hidden relative"><img src="<?= htmlspecialchars($item['img']); ?>" alt="Feature Image" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-500" loading="lazy"></div>
          <div class="p-6 text-center"><h3 class="text-gray-800 font-semibold text-lg leading-snug"><?= htmlspecialchars($item['desc']); ?></h3></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-12"><a href="#checkout" class="inline-block bg-[#FF9E28] hover:bg-red-700 text-white text-xl md:text-2xl font-bold py-3 px-12 rounded-full shadow-lg shadow-red-500/30 animate-pulse transition-all duration-300">অর্ডার করতে ক্লিক করুন</a></div>
    </div>
  </section>

  <!-- Hotline & Checkout Section -->
  <section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">এখনই অর্ডার করুন – ফ্রি ডেলিভারি পাচ্ছেন!</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।</p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 animate-pulse rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন</a>
        <a href="tel:<?= htmlspecialchars($phoneRaw); ?>" class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-semibold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition"><i class="fa-solid fa-phone-volume"></i> <?= htmlspecialchars($phoneDisplay); ?></a>
      </div>
      <p class="text-sm text-gray-500">ক্যাশ অন ডেলিভারি · অগ্রিম লাগবে না · সারা দেশে ফ্রি ডেলিভারি</p>
    </div>
    <div id="checkout" class="mt-12">
      <?php
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg"><h2 class="text-2xl font-semibold">Checkout Not Available</h2><p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p></div>';
        }
      ?>
    </div>
  </section>

  <!-- Sticky Bottom Bar for Mobile -->
  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-semibold hover:bg-green-700 transition"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a>
        <a href="tel:<?= htmlspecialchars($phoneRaw); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-gray-800 hover:bg-gray-100 transition"><i class="fa-solid fa-phone text-green-600"></i> <?= htmlspecialchars($phoneDisplay); ?></a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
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
