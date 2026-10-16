<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Baby Katha | Landing Page</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config (Theme colors) -->
  <script>tailwind.config={theme:{extend:{colors:{brand:{DEFAULT:'#FF6FA5',light:'#FFC8DD',dark:'#E2568D'},accent:{orange:'#FF9F1C',green:'#35B36B'},base:{bg:'#FFF8FB',text:'#2B2B2B'}},boxShadow:{soft:'0 20px 60px rgba(255,111,165,0.25)'}}}}</script>

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background: #FFF8FB; color:#2B2B2B; }
    .reveal { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    .float-soft { animation: floaty 6s ease-in-out infinite; } @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-10px) } }
    .pulse { position: relative; } .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,159,28,.35); animation:ring 1.8s ease-out infinite; }
    @keyframes ring { 0%{transform:scale(.9);opacity:.8} 80%{transform:scale(1.25);opacity:0} 100%{opacity:0} }
    .sticky-call { position: fixed; inset-inline: 0; bottom: 12px; z-index: 50; }
  </style>

</head>

<body class="text-base-text overflow-x-hidden">

  <!-- Top Notice Bar -->
  <div class="w-full bg-brand text-white text-sm md:text-base">
    <div class="max-w-7xl mx-auto px-4 py-2 flex items-center justify-center gap-3">
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-badge-check"></i> হাতে সেলাই করা নকশি কাঁথা</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-rotate-left"></i> কোয়ালিটি গ্যারান্টি</span>
    </div>
  </div>

  <!-- HERO -->
  <header class="relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-b from-brand/15 via-white to-base-bg pointer-events-none"></div>

    <section class="relative max-w-7xl mx-auto px-4 lg:px-8 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
      <!-- Left: copy -->
      <div class="reveal">
        <div class="inline-flex items-center gap-2 bg-white/80 backdrop-blur px-3 py-1.5 rounded-full shadow border border-brand/20 mb-4">
          <span class="text-accent-orange text-sm pulse font-semibold">🔥 সীমিত সময়ের অফার</span>
          <span class="text-sm text-base-text/70">আজ অর্ডার করুন, দ্রুত ডেলিভারি</span>
        </div>

        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">
          বেবি <span class="text-brand">নকশি কাঁথা</span> — আপনার সোনামনির আরাম ও নিরাপত্তার জন্য
        </h1>

        <p class="mt-4 text-lg text-base-text/80">
          হাতে সেলাই করা, পপলিন সুতি, অ্যান্টি-অ্যালার্জেনিক ও ডাবল লেয়ারড। শীতেও থাকবে নরম, উষ্ণ আরাম।
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-4">
          <div class="bg-white rounded-2xl shadow-soft border border-brand/20 px-5 py-4">
            <p class="text-sm text-base-text/60">অফার শেষ হবে</p>
            <div id="countdown" class="mt-1 text-2xl font-bold tracking-wider">00:00:00</div>
          </div>

          <a href="#checkout" class="inline-flex items-center justify-center gap-2 bg-brand text-white text-lg font-semibold px-6 py-3 rounded-xl shadow hover:bg-brand-dark transition">
            <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
          </a>

          <a href="tel:01826427868" class="inline-flex items-center justify-center gap-2 bg-white text-base-text text-lg font-semibold px-6 py-3 rounded-xl shadow hover:shadow-lg border border-brand/20 transition">
            <i class="fa-solid fa-phone-volume text-brand"></i> 01826-427868
          </a>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-4 text-sm text-base-text/70">
          <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart text-accent-green"></i> ১০০% রঙের গ্যারান্টি</span>
          <span class="inline-flex items-center gap-2"><i class="fa-solid fa-droplet text-brand"></i> নরম ও মসৃণ</span>
          <span class="inline-flex items-center gap-2"><i class="fa-solid fa-swatchbook text-accent-orange"></i> নকশা ও রঙের ভ্যারাইটি</span>
        </div>
      </div>

      <!-- Right: hero image -->
      <div class="relative reveal">
        <div class="absolute -top-6 -right-8 w-56 h-56 bg-brand/15 blur-3xl rounded-full"></div>
        <img
          src="storage/uploads/media/1-815e7e.jpg"
          alt="বেবি নকশি কাঁথা"
          class="relative w-full max-w-xl mx-auto rounded-3xl shadow-soft float-soft"
          loading="lazy"
        />
        <div class="absolute -left-2 top-6 bg-white rounded-xl shadow border border-brand/20 px-3 py-2 flex items-center gap-2">
          <i class="fa-solid fa-star text-accent-orange"></i>
          <span class="text-sm font-semibold">বেস্ট সেলার</span>
        </div>
      </div>
    </section>

    <div class="relative">
      <svg class="w-full text-white" viewBox="0 0 1440 100" preserveAspectRatio="none">
        <path fill="currentColor" d="M0,0 C240,120 480,120 720,60 C960,0 1200,0 1440,60 L1440,100 L0,100 Z"></path>
      </svg>
    </div>
  </header>

  <!-- Combo Package (card + list + badge) -->
  <section class="py-14 lg:py-16 bg-base-bg">
    <div class="max-w-5xl mx-auto px-4">
      <div class="reveal relative rounded-3xl border border-brand/15 bg-white p-6 md:p-10 shadow-soft">
        <div class="absolute -top-3 -left-3 bg-accent-orange text-white text-sm font-bold px-4 py-1.5 rounded-full shadow pulse">
          ২৫ পিস কম্বো 🔥
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
          <div>
            <h2 class="text-3xl lg:text-4xl font-bold">২৫ পিসের কম্ব প্যাকেজ</h2>
            <ul class="mt-4 text-base text-base-text font-medium space-y-1.5">
              <?php foreach(['🌺 (৪ পিস সুতি কাঁথা + ১ পিস ওয়েলকাম বেবি কাঁথা)', '🥀 ৫ পিস নিমা', '🌹 ৫ পিস ন্যাপি', '💥 ইউরিন ম্যাট ১টি', '💫 ক্যাপ টাওয়াল ১ টি', '🍀 ৮ পিসের রোমাল সেট'] as $item): ?>
                <li><?php echo $item; ?></li>
              <?php endforeach; ?>
            </ul>

            <div class="mt-5 text-2xl lg:text-3xl font-bold">
              রেগুলার: <span class="line-through text-red-500">১৮৫০</span> টাকা <br />
              <span class="text-accent-green">অফার: ১৬০০ টাকা</span>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
              <a href="#checkout" class="bg-brand text-white px-6 py-3 rounded-xl font-semibold shadow hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
              <a href="tel:01826427868" class="bg-white border border-brand/25 text-base-text px-6 py-3 rounded-xl font-semibold hover:shadow transition">
                <i class="fa-solid fa-phone-volume text-brand"></i> কল করুন
              </a>
            </div>
          </div>

          <div class="reveal">
            <img src="storage/uploads/media/12-09201e.jpg" alt="কম্ব প্যাকেজ" class="w-full rounded-2xl shadow-lg" loading="lazy" />
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Trust + Specs (Right side slider uses product images) -->
  <section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
      <div class="reveal space-y-4">
        <h3 class="text-3xl font-bold">আমাদের উপর কেন আস্থা রাখবেন?</h3>
        <ul class="space-y-2 text-base text-base-text font-medium">
          <?php foreach(['সম্পূর্ণ হাতে সেলাই করা, মেশিনের ছোঁয়া ছাড়া', 'পপলিন সুতি কাপড় ও মানসম্পন্ন সুতা', 'টেকসই, আরামদায়ক ও মসৃণ কাপড়', 'বিভিন্ন আকর্ষণীয় রঙে পাওয়া যায়', 'ডাবল লেয়ারড উভয় পাশে নকশা', 'ইউনিক ও আকর্ষণীয় ডিজাইন', 'রঙের ১০০% গ্যারান্টি', 'অ্যান্টি-অ্যালার্জেনিক ও সহজে ধোয়া যায়'] as $t): ?>
            <li class="flex gap-2.5"><i class="fa-solid fa-circle-check text-accent-green text-lg mt-0.5"></i> <?php echo $t; ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="reveal space-y-4">
        <h3 class="text-3xl font-bold">প্রোডাক্ট বিবরণঃ</h3>
        <div class="swiper specGallery rounded-xl overflow-hidden shadow-lg">
          <div class="swiper-wrapper">
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/14-24a39d.jpg" alt=""></div>
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/3-1c7368.jpg" alt=""></div>
            <div class="swiper-slide"><img class="w-full" src="storage/uploads/media/6-cce698.jpg" alt=""></div>
          </div>
          <div class="swiper-button-prev text-brand"></div>
          <div class="swiper-button-next text-brand"></div>
          <div class="swiper-pagination"></div>
        </div>

        <div class="flex flex-wrap gap-3">
          <a href="#checkout" class="bg-brand text-white px-6 py-3 rounded-xl font-semibold shadow hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
          <a href="tel:01826427868" class="bg-white border border-brand/25 text-base-text px-6 py-3 rounded-xl font-semibold hover:shadow transition">📞 কল করুন</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Delivery Timeline -->
  <section class="py-14 bg-white">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-3xl lg:text-4xl font-bold">⏲ ডেলিভারি সময়</h2>
      <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-city text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">ঢাকার ভিতরে</p>
          <p class="text-base-text/70">১–২ দিন</p>
        </div>
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-route text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">ঢাকার বাইরে</p>
          <p class="text-base-text/70">২–৩ দিন</p>
        </div>
        <div class="reveal bg-base-bg rounded-2xl p-6 border border-brand/10 shadow">
          <i class="fa-solid fa-calendar-day text-brand text-2xl"></i>
          <p class="mt-2 font-semibold">শুরু হবে</p>
          <p class="text-base-text/70">অর্ডারের পরের দিন থেকেই</p>
        </div>
      </div>
      <a href="#checkout" class="reveal inline-block mt-6 bg-brand text-white text-lg font-semibold px-8 py-3 rounded-xl shadow hover:bg-brand-dark transition">এখনই অর্ডার করুন</a>
    </div>
  </section>

  <!-- Hotline Section -->
  <section class="py-8 bg-base-bg text-center"><div class="max-w-3xl mx-auto px-4 space-y-3">
    <h2 class="reveal text-2xl font-bold"><a href="tel:01826427868">প্রয়োজনে কল করুন: 01826427868</a></h2>
    <a href="tel:01826427868" class="reveal inline-flex items-center gap-2 bg-brand text-white font-semibold px-6 py-2.5 rounded-lg shadow hover:bg-brand-dark"><i class="fa-solid fa-phone"></i> 01826-427868</a>
  </div></section>
  <section id="checkout" class="py-12 bg-white"></section>
  <footer class="py-6 bg-gray-900 text-white text-center text-sm"><p>&copy; <?= date('Y') ?> Baby Katha. All rights reserved.</p></footer>
  <div class="sticky-call px-3"><div class="max-w-7xl mx-auto"><div class="bg-white/95 backdrop-blur border border-brand/20 rounded-full shadow flex items-center justify-between px-4 py-2">
    <a href="#checkout" class="inline-flex items-center gap-2 bg-brand text-white px-4 py-2 rounded-full font-semibold hover:bg-brand-dark text-sm"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a>
    <a href="tel:01826427868" class="inline-flex items-center gap-2 px-3 py-2 font-semibold text-base-text text-sm"><i class="fa-solid fa-phone text-brand"></i> 01826-427868</a>
  </div></div></div>
  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script>
    const io = new IntersectionObserver((es)=>{ es.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('show'); io.unobserve(e.target); } }) }, {threshold:.1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
    new Swiper('.specGallery', { loop: true, autoplay: { delay: 3500 }, slidesPerView: 1, pagination: { el: '.specGallery .swiper-pagination', clickable: true }, navigation: { nextEl: '.specGallery .swiper-button-next', prevEl: '.specGallery .swiper-button-prev' } });
  </script>
<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
baby_katha_render_landing_checkout(__FILE__);
?>
</body>
</html>
