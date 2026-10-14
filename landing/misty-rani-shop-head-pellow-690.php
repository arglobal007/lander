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
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
            ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁Fast Home Delivery পাচ্ছেন! 🎁 প্রাকৃতিক সরিষার দানা (mustard seeds) দিয়ে তৈরি Head Guard Newborn Pillow</title>
<meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <!-- Tracking Codes (Head) -->
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">
  <link rel="preconnect" href="https://cdn.jsdelivr.net">

  <!-- Precompiled Production Tailwind CSS -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
<style>
:root {
  --brand-color: #29B6F6;
}
.text-brand { color: #29B6F6; }
.bg-brand { background-color: #29B6F6; }
.border-brand { border-color: #29B6F6; }
.bg-brand-light { background-color: #E1F5FE; }
.text-brand-dark { color: #0288D1; }
.text-base-text { color: #37474F; }
.bg-base-bg { background-color: #F0F4F8; }
.w-\[45\%\] { width: 45%; }
.shadow-\[0_8px_20px_rgba\(16\,185\,129\,0\.35\)\] { box-shadow: 0 8px 20px rgba(16, 185, 129, 0.35); }
@keyframes blob {
  0%, 100% { transform: translate(0px, 0px) scale(1); }
  33% { transform: translate(30px, -50px) scale(1.1); }
  66% { transform: translate(-20px, 20px) scale(0.9); }
}
.animate-blob { animation: blob 7s infinite; }
.animation-delay-2000 { animation-delay: 2s; }
.shadow-soft { box-shadow: 0 20px 60px rgba(41, 182, 246, 0.2); }
#stickyBar.hide {
    transform: translateY(120%);
}
/* hide top-left overlays (title, channel name) */
.yt-clean iframe {
    pointer-events: auto;
}

.yt-clean iframe::-webkit-media-controls-panel {
    display: none !important;
}

/* OVERLAY HIDE */
.yt-clean iframe {
    position: relative;
}

.yt-clean::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 48px; /* top overlay area */
    background: #0000; /* transparent */
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    z-index: 99;
    pointer-events: none;
}

/* Hide bottom overlay (subscribe, shorts label) */
.yt-clean::before {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 48px;
    background: #0000;
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    z-index: 99;
    pointer-events: none;
}

/* WhatsApp Floating Button */
.wa-float {
    position: fixed;
    bottom: 100px;
    right: 20px;
    background-color: #25d366;
    color: #FFF;
    border-radius: 50px;
    padding: 10px 18px;
    box-shadow: 2px 5px 15px rgba(0,0,0,0.2);
    z-index: 100;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: bold;
    text-decoration: none;
    transition: transform 0.3s ease;
}
.wa-float:hover { transform: scale(1.05); }
@media screen and (max-width: 767px) {
    .wa-float { bottom: 85px; right: 15px; padding: 8px 14px; }
    .wa-float span { display: none; } /* On mobile show only icon to save space */
}
</style>

  <!-- Google Font - Anek Bangla -->
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet" />


  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

  <!-- GLightbox -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body {
      font-family: 'Anek Bangla', sans-serif;
      background-color: #F0F4F8;
      color: #37474F;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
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
  <!-- Tracking Codes (Body) -->
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- WhatsApp Floating Button -->
  <a href="https://wa.me/8801836291136" target="_blank" class="wa-float">
      <i class="fa-brands fa-whatsapp text-3xl"></i>
      <span>চ্যাট করুনঃ 01836-291136</span>
  </a>

  <!-- STICKY OFFER TOPBAR -->
<div id="offerTopbar" class="sticky top-0 z-[9999] w-full bg-gradient-to-r from-green-600 via-green-500 to-green-600 shadow-md">
  <div class="mx-auto flex max-w-md items-center justify-between gap-3 px-3 py-2">
    
    <!-- Text -->
    <p class="text-[18px] font-extrabold leading-snug text-white">
      🔥 অফার শেষ হতে সময় বাকি
    </p>

    <!-- Countdown -->
    <div class="flex items-center gap-1.5">
      <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow">
        <div id="dd" class="text-[18px] font-extrabold leading-none text-white">০০</div>
        <div class="text-[10px] font-bold text-neutral-200">DAY</div>
      </div>
      <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow">
        <div id="hh" class="text-[18px] font-extrabold leading-none text-white">০০</div>
        <div class="text-[10px] font-bold text-neutral-200">HRS</div>
      </div>
      <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow">
        <div id="mm" class="text-[18px] font-extrabold leading-none text-white">০০</div>
        <div class="text-[10px] font-bold text-neutral-200">MIN</div>
      </div>
      <div class="rounded-md bg-neutral-900 px-2 py-1 text-center shadow">
        <div id="ss" class="text-[18px] font-extrabold leading-none text-white">০০</div>
        <div class="text-[10px] font-bold text-neutral-200">SEC</div>
      </div>
    </div>

  </div>
</div>

<!-- COUNTDOWN SCRIPT -->
<script>
(function () {
  // offer duration (hours)
  const OFFER_HOURS = 6;

  let endTime = localStorage.getItem("offer_end_time");
  if (!endTime) {
    endTime = Date.now() + OFFER_HOURS * 60 * 60 * 1000;
    localStorage.setItem("offer_end_time", endTime);
  }

  function tick() {
    const now = Date.now();
    let diff = endTime - now;

    if (diff <= 0) {
      diff = 0;
      localStorage.removeItem("offer_end_time");
    }

    const d = Math.floor(diff / (1000 * 60 * 60 * 24));
    const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
    const m = Math.floor((diff / (1000 * 60)) % 60);
    const s = Math.floor((diff / 1000) % 60);

    document.getElementById("dd").innerText = String(d).padStart(2, "0");
    document.getElementById("hh").innerText = String(h).padStart(2, "0");
    document.getElementById("mm").innerText = String(m).padStart(2, "0");
    document.getElementById("ss").innerText = String(s).padStart(2, "0");
  }

  tick();
  setInterval(tick, 1000);
})();
</script>

<!-- HERO SECTION WITH VIDEO POPUP -->
<header class="relative overflow-hidden bg-[#fefcf7]">
  
  <!-- Background Decorations -->
  <div class="absolute top-0 right-0 -mt-20 -mr-20 w-80 h-80 bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
  <div class="absolute bottom-0 left-0 -mb-20 -ml-20 w-80 h-80 bg-yellow-100 rounded-full blur-3xl opacity-50"></div>

  <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center">

      <!-- COLUMN 1: TEXT & OFFER (Left Side) -->
      <div class="order-2 lg:order-1 text-center lg:text-left space-y-6">
        
        <!-- Trust Badge -->
        <div class="inline-flex items-center gap-2 bg-yellow-50 border border-yellow-200 px-4 py-2 rounded-full mb-2">
            <span class="flex text-yellow-500 text-sm">⭐⭐⭐⭐⭐</span>
            <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">১০০% কটন কাভার</span>
        </div>

        <!-- Headline -->
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-tight">
          সোনামণির মাথা চ্যাপ্টা হয়ে যাওয়া নিয়ে চিন্তিত? <br class="hidden lg:block" />
          <span class="text-green-600">প্রাকৃতিক সরিষা দানার পিলো</span> ব্যবহার করুন
        </h1>
       <!-- Guarantee Badge -->
<div class="flex justify-center lg:justify-start mb-3">
  <img 
    src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20260206_020407_44f08d55.jpeg"
    alt="Guarantee Card"
    width="160"
    height="160"
    class="w-[45%] max-w-[160px] aspect-square object-contain drop-shadow-md rounded-lg"
    loading="eager"
    fetchpriority="high"
  />
</div>
        <!-- Benefits List -->
        <ul class="space-y-3 text-lg text-gray-600">
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> বাচ্চার মাথার সুন্দর গোল শেপ করে
            </li>
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ঘাম শুষে নেয় ও শান্ত ঘুম নিশ্চিত করে
            </li>
            <li class="flex items-center gap-3 justify-center lg:justify-start">
                <i class="fa-solid fa-check-circle text-green-500 text-xl"></i> ১০০% কেমিক্যাল মুক্ত ও নিরাপদ
            </li>
        </ul>

        <!-- Pricing Block (690 TK) -->
        <div class="bg-white border-2 border-green-50 rounded-xl p-5 shadow-sm inline-block w-full lg:w-auto">
            <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                <div class="text-center sm:text-left">
                    <span class="text-gray-400 line-through text-lg block">১৩৫০ টাকা</span>
                    <span class="text-3xl font-extrabold text-gray-900">৬৯০টাকা</span>
                </div>
                <div class="h-10 w-px bg-gray-200 hidden sm:block"></div>
                <div class="text-center sm:text-left">
                    <p class="text-green-700 font-bold text-sm">✅ ক্যাশ অন ডেলিভারি সুবিধা । পন্য হাতে পেয়ে টাকা পরিশোধ করবেন </p>
                </div>
            </div>
        </div>

        <!-- CTA Button -->
        <div class="pt-2">
            <a href="#checkout" 
               class="relative inline-flex items-center justify-center w-full sm:w-auto gap-3 bg-green-600 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg hover:bg-green-700 hover:-translate-y-1 transition-all duration-300 overflow-hidden group">
               <span class="absolute w-0 h-0 transition-all duration-500 ease-out bg-white rounded-full group-hover:w-56 group-hover:h-56 opacity-10"></span>
               <i class="fa-solid fa-cart-shopping animate-bounce"></i> অর্ডার করতে চাই
            </a>
        </div>
      </div>

<!-- COLUMN 2: VIDEO THUMBNAIL -->
<div class="order-1 lg:order-2 flex justify-center">
    <div class="relative w-full max-w-md mx-auto aspect-[9/16] lg:aspect-square group">

        <div class="absolute -top-4 -right-4 w-24 h-24 bg-yellow-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob"></div>
        <div class="absolute -bottom-4 -left-4 w-24 h-24 bg-green-300 rounded-full mix-blend-multiply filter blur-xl opacity-70 animate-blob animation-delay-2000"></div>

        <div class="relative w-full h-full rounded-3xl overflow-hidden shadow-2xl border-4 border-white">
            
            <img id="videoThumb" 
                 src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20260702_004954_5dc92712.jpeg"
                 class="w-full h-full object-cover brightness-90 group-hover:brightness-75 transition-all duration-300 cursor-pointer"
                 alt="Video Thumbnail">

            <div id="playButton" 
                 class="absolute inset-0 flex flex-col items-center justify-center z-20 cursor-pointer">

                 <span class="relative flex h-20 w-20">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-20 w-20 bg-white items-center justify-center shadow-lg">
                      <i class="fa-solid fa-play text-green-600 text-3xl ml-1"></i>
                    </span>
                 </span>

                 <span class="mt-4 text-white font-bold text-lg drop-shadow-md bg-black/30 px-4 py-1 rounded-full backdrop-blur-sm border border-white/30">
                    ভিডিওটি দেখুন <i class="fa-solid fa-arrow-right ml-1 text-sm"></i>
                 </span>
            </div>

            <div class="absolute top-4 left-4 z-20 bg-red-600 text-white text-xs font-bold px-3 py-1 rounded shadow-md animate-pulse">
                LIVE DEMO
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const playButton = document.getElementById("playButton");
    if (!playButton) return;

    playButton.addEventListener("click", function () {
        const card = this.parentElement; 

        card.innerHTML = `
            <iframe 
                class="w-full h-full rounded-3xl"
                src="https://www.youtube.com/embed/p5mj7wrJZ3Y?autoplay=1&mute=0&controls=1&playsinline=1&modestbranding=1&rel=0"
                title="Customer review video"
                frameborder="0"
                allow="autoplay; encrypted-media; picture-in-picture"
                allowfullscreen>
            </iframe>
        `;
    });
});
</script>

    </div>
  </section>

  <!-- Gallery Section -->
<div class="max-w-7xl mx-auto px-4 pb-10">
    <p class="text-center text-gray-500 text-sm mb-4">প্রোডাক্টের আরো ছবি</p>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
        <?php
            $galleryImages = [
              $assetBase . '/storage/uploads/media/media_20260702_004954_5dc92712.jpeg',
              $assetBase . '/storage/uploads/media/media_20260702_004947_08c50636.jpeg',
              $assetBase . '/storage/uploads/media/media_20260702_004942_413878d3.jpeg',
              $assetBase . '/storage/uploads/media/media_20260702_004935_9a1a0429.jpeg',
              $assetBase . '/storage/uploads/media/media_20260702_004912_600045c7.jpeg',
            ];
            foreach ($galleryImages as $img):
        ?>
        <a href="<?php echo htmlspecialchars($img); ?>" 
           class="glightbox block rounded-xl overflow-hidden bg-white border border-gray-200 shadow-md hover:shadow-lg transition-all duration-300">
           
            <div class="w-full aspect-[3/4] overflow-hidden bg-slate-50 flex items-center justify-center">
                <img src="<?php echo htmlspecialchars($img); ?>" 
                     alt="Misty Rani Head Guard Pillow"
                     class="w-full h-full object-cover transform hover:scale-105 transition-transform duration-300">
            </div>

            <div class="px-3 py-2 text-center text-xs text-gray-500">
                আরও দেখুন
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>


</header>

<!-- Messenger Review Section -->
<section class="py-12 bg-base-bg">
  <div class="max-w-6xl mx-auto px-6">
    
    <!-- Section Header -->
    <div class="text-center mb-12">
      <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2>
      <p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p>
    </div>

    <!-- Swiper Slider -->
    <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
      <div class="swiper-wrapper">
        <?php
          $reviewImages = [
            $assetBase . "/storage/uploads/media/review_misty_1.png",
            $assetBase . "/storage/uploads/media/review_misty_2.png",
            $assetBase . "/storage/uploads/media/review_misty_3.png",
            $assetBase . "/storage/uploads/media/review_misty_4.png",
            $assetBase . "/storage/uploads/media/review_misty_5.png",
          ];
          $idx = 1;
          foreach ($reviewImages as $img): ?>
        <div class="swiper-slide">
          <div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300">
            
            <div class="flex items-center gap-3 px-4 pt-3 pb-2">
              <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?php echo $idx; ?></span>
              <span class="text-gray-900 font-semibold">রিভিউ <?php echo $idx; ?></span>
            </div>
            
           <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review">
  <div class="w-full aspect-[9/16] overflow-hidden rounded-b-2xl bg-slate-50 flex items-center justify-center">
    <img src="<?php echo htmlspecialchars($img); ?>" 
         alt="রিভিউ <?php echo $idx; ?>" 
         class="w-full h-full object-cover object-top" />
  </div>
</a>

          </div>
        </div>
        <?php $idx++; endforeach; ?>
      </div>

      <div class="swiper-pagination mt-4"></div>
    </div>

  </div>
</section>

 <!-- NEW BENEFITS SECTION -->
<section class="bg-[#fefcf7] py-16">
  <div class="max-w-6xl mx-auto px-6">

    <div class="text-center mb-12">
      <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের সরিষা দানার হেড গার্ড পিলো বেছে নেবেন?</h2>
      <p class="text-lg text-gray-600">আপনার শিশুর মাথা ও ঘাড়ের সঠিক সাপোর্টের সবচেয়ে নিরাপদ ও প্রাকৃতিক সমাধান।</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php
        $benefits = [
          'প্রাকৃতিক সরিষার দানা · মাথার শেপ ঠিক রাখতে সাহায্য করে',
          'ফ্ল্যাট হেড হওয়া রোধে কার্যকর (Head Shape Correction)',
          '১০০% নরম ও স্কিন–ফ্রেন্ডলি কটন ফেব্রিক · র‍্যাশ ফ্রি',
          'ঘাম শোষণ করে শিশুকে রাখে ঠান্ডা ও আরামদায়ক',
          'ম্যানুয়ালি তৈরি হওয়ায় কোয়ালিটি ও কমফোর্ট নিশ্চিত',
          'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি '
        ];
        foreach ($benefits as $benefit):
      ?>
      <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl hover:-translate-y-1 transition-all duration-300">
        <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl animate-pulse">
          <i class="fa-solid fa-circle-check"></i>
        </span>
        <p class="text-gray-900 font-extrabold text-lg leading-snug"><?php echo htmlspecialchars($benefit); ?></p>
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


<!-- NEW OFFER & SIZES SECTION (690 TK) -->
<section class="bg-[#fefcf7] py-16">
  <div class="max-w-6xl mx-auto px-6 grid lg:grid-cols-3 gap-10">

    <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300">
      <div>
        <div class="inline-block bg-yellow-100 text-yellow-800 px-4 py-2 rounded-full font-extrabold mb-6 text-lg">🔥 সীমিত সময়ের অফার</div>

        <h2 class="text-4xl font-extrabold text-gray-900 mb-4">
          ১ পিস মাত্র <span class="text-green-600 animate-pulse">৬৯০টাকা</span>
        </h2>

        <p class="text-gray-500 text-lg line-through mb-2 font-extrabold">পূর্বের মূল্য ১৩৫০ টাকা</p>
        <p class="text-gray-600 text-base mb-4 font-extrabold">দ্রুত ডেলিভারি | ক্যাশ অন ডেলিভারি</p>

        <div class="flex flex-wrap gap-3 mb-6">
          <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">০–৬ মাস</button>
          <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">৬–১২ মাস</button>
          <button class="px-5 py-2 rounded-full bg-green-50 text-green-700 font-extrabold hover:bg-green-100 transition">১২+ মাস</button>
        </div>

        <p class="text-gray-700 text-base mb-4 font-extrabold">অর্ডার বা তথ্যের জন্য: 
          <a href="tel:+8801836291136" class="text-green-600 font-extrabold hover:underline">01836-291136</a>
        </p>
      </div>

      <a href="#checkout" class="mt-4 inline-block bg-green-600 text-white font-bold text-xl px-10 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300 text-center">
        🛒 এখনই অর্ডার করুন
      </a>
    </div>

  </div>
</section>


<!-- Hotline & CTA -->
<section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
  <div class="max-w-4xl mx-auto px-6 text-center space-y-6">

    <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">
      এখনই অর্ডার করুন – দ্রুত ডেলিভারি পাচ্ছেন!
    </h2>

    <p class="text-lg text-gray-600 max-w-2xl mx-auto font-extrabold">
      নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।
    </p>

    <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">

      <a href="#checkout"
         class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105">
        <i class="fa-solid fa-bag-shopping"></i>
        এখনই অর্ডার করুন
      </a>

      <a href="tel:+8801836291136"
         class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-extrabold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition">
        <i class="fa-solid fa-phone-volume"></i>
        01836-291136
      </a>

    </div>

    <p class="text-sm text-gray-500 font-extrabold">
      সারা দেশে  ক্যাশ অন ডেলিভারি · অগ্রিম লাগবে না · 
    </p>

  </div>


  <!-- Checkout Section -->
  <div id="checkout">
    <?php
      if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
          require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
          echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                  <h2 class="text-2xl font-extrabold">Checkout Not Available</h2>
                  <p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p>
                </div>';
      }
    ?>
  </div>
  </section>

<!-- Sticky Call Bar (Mobile Only) -->
<div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
  <div class="max-w-7xl mx-auto">
    <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">

      <a id="orderNowBtn" href="#checkout"
         class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-extrabold hover:bg-green-700 transition">
        <i class="fa-solid fa-bag-shopping"></i>
        এখনই অর্ডার
      </a>

      <a href="https://wa.me/8801836291136"
         class="inline-flex items-center gap-2 bg-[#25d366] text-white px-4 py-2.5 rounded-full font-extrabold transition">
        <i class="fa-brands fa-whatsapp"></i>
        WhatsApp
      </a>

    </div>
  </div>
</div>



  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    // Reveal on scroll
    const io = new IntersectionObserver((entries)=>{
      entries.forEach(e=>{
        if(e.isIntersecting){ e.target.classList.add('show'); io.unobserve(e.target); }
      })
    }, {threshold: .1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));

    // Review slider
    new Swiper('.reviewSlider', {
      loop: true,
      autoplay: { delay: 3000, disableOnInteraction: false },
      spaceBetween: 14,
      slidesPerView: 1.1,
      centeredSlides: true,
      breakpoints: {
        640: { slidesPerView: 2, spaceBetween: 16 },
        1024: { slidesPerView: 3, spaceBetween: 18 }
      },
      pagination: { el: '.reviewSlider .swiper-pagination', clickable: true }
    });

    // Initialize GLightbox
    const lightbox = GLightbox({
      touchNavigation: true,
      loop: true,
      autoplayVideos: true
    });
  </script>
  <script>
// Elements
const stickyBar = document.getElementById("stickyBar");
const orderBtn = document.getElementById("orderNowBtn");
const checkout = document.getElementById("checkout");

// Smooth scroll when clicking "Order Now"
orderBtn.addEventListener("click", function (e) {
    e.preventDefault();
    checkout.scrollIntoView({ behavior: "smooth" });

    setTimeout(() => stickyBar.classList.add("hide"), 600);
});

// Auto hide when checkout section is visible
window.addEventListener("scroll", function () {
    const rect = checkout.getBoundingClientRect();

    if (rect.top < window.innerHeight && rect.bottom > 0) {
        stickyBar.classList.add("hide"); 
    } else {
        stickyBar.classList.remove("hide"); 
    }
});
</script>

</body>
</html>