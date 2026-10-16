<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Baby Katha | বেস্ট সেলার শীতকালীন কম্বো প্যাকেজ</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config (Theme colors) -->
  <script>tailwind.config={theme:{extend:{colors:{brand:{DEFAULT:'#D32F2F',light:'#FFCDD2',dark:'#B71C1C'},accent:{orange:'#FF9F1C',green:'#388E3C'},base:{bg:'#FEF5E7',text:'#5D4037'}},boxShadow:{soft:'0 20px 60px rgba(211,47,47,0.2)'}}}}</script>

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

  <!-- GLightbox (for Image Lightbox) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #FEF5E7; color: #5D4037; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    .float-soft { animation: floaty 6s ease-in-out infinite; } @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-12px) } }
    .pulse { position: relative; } .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,159,28,.4); animation:ring 1.8s ease-out infinite; }
    @keyframes ring { 0%{transform:scale(.9);opacity:.8} 80%{transform:scale(1.25);opacity:0} 100%{opacity:0} }
    .sticky-call { position: fixed; inset-inline: 0; bottom: 12px; z-index: 50; }
  </style>

</head>

<body class="text-base-text overflow-x-hidden">

  <!-- Top Notice Bar -->
  <div class="w-full bg-brand-dark text-white text-sm py-2 px-4 flex items-center justify-center gap-4"><span class="flex items-center gap-1.5"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span><span>|</span><span class="flex items-center gap-1.5"><i class="fa-solid fa-badge-check"></i> হাতে সেলাই করা</span></div>

  <!-- HERO: Best Seller Combo Package -->
  <header class="relative overflow-hidden bg-white">
    <div class="absolute inset-0 bg-gradient-to-b from-brand/5 to-base-bg pointer-events-none"></div>

    <section class="relative max-w-7xl mx-auto px-4 lg:px-8 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <!-- Left: Combo Details -->
      <div class="reveal text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-amber-100 backdrop-blur px-4 py-2 rounded-full shadow border border-amber-300 mb-5">
          <span class="text-accent-orange text-base pulse font-semibold">🔥 বেস্ট সেলার প্যাকেজ</span>
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-brand-dark">
          শীতকালীন কম্বো প্যাকেজ
        </h1>

        <ul class="mt-5 text-lg text-base-text font-medium space-y-1.5 text-left inline-block">
          <?php foreach(['🌺 ৫ পিস সুতি কাথা (১ পিস ওয়েলকাম বেবি কাথা)', '🥀 ৫ পিস ন্যাপি', '🌹 ৫ পিসের টুপি সেট', '💥 ইউরিন ম্যাট ১টি', '💫 বেবি ব্লাংকেট', '🍀 ৮ পিসের রোমাল সেট'] as $item): ?>
            <li class="flex items-start gap-2"><?php echo $item; ?></li>
          <?php endforeach; ?>
        </ul>

        <div class="mt-4 flex items-center justify-center lg:justify-start gap-4"><span class="text-2xl font-bold line-through text-red-500">১৯৫০ টাকা</span><span class="text-4xl font-bold text-accent-green animate-pulse">১৬৫০ টাকা</span></div>
        <div class="mt-5"><a href="#checkout" class="inline-flex items-center justify-center gap-2 bg-brand text-white text-xl font-bold px-10 py-3.5 rounded-full shadow-soft hover:bg-brand-dark transition"><i class="fa-solid fa-bag-shopping"></i> প্যাকেজটি অর্ডার করুন</a>
          <div class="mt-3 flex justify-center lg:justify-start items-center gap-4 text-sm text-base-text/80"><span class="flex items-center gap-1.5"><i class="fa-solid fa-hand-holding-dollar text-accent-green"></i>ক্যাশ অন ডেলিভারি</span><span class="flex items-center gap-1.5"><i class="fa-solid fa-truck text-accent-green"></i>ফ্রি ডেলিভারি</span></div>
        </div>
      </div>

      <!-- Right: Combo Image -->
      <div class="relative reveal flex items-center justify-center">
        <div class="absolute w-full h-full bg-brand-light rounded-full blur-3xl opacity-50"></div>
        <a href="storage/uploads/media/1-7a9961.jpg" class="glightbox z-10" data-gallery="hero-gallery">
            <div class="p-3 bg-white rounded-3xl shadow-soft float-soft">
                <img src="storage/uploads/media/1-7a9961.jpg" alt="শীতকালীন কম্বো প্যাকেজ" class="relative w-full max-w-lg mx-auto rounded-2xl"/>
            </div>
        </a>
      </div>
    </section>
  </header>

<!-- প্যাকেজের বিস্তারিত বিবরণ সেকশন শুরু -->
<section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">

      <!-- সেকশনের শিরোনাম -->
      <div class="reveal text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark leading-tight">
          <span class="text-accent-green">মাত্র ১৬৫০ টাকায়</span> পাচ্ছেন সোনামণির জন্য শীতের সেরা উপহার!
        </h2>
        <p class="mt-4 text-xl text-base-text/90">
          এই প্যাকেজের ২৫টি আইটেমের ছবি ও বিবরণ বিস্তারিত দেখে নিন
        </p>
      </div>

      <!-- আইটেম ২, ৩, ৪, ৫ (গ্রিড কার্ড) -->
      <div class="reveal grid grid-cols-2 md:grid-cols-4 gap-6 md:gap-8 mb-16">
        <!-- ন্যাপি -->
        <div class="text-center">
          <h4 class="text-2xl font-bold text-brand mb-4">🥀 ৫ পিস ন্যাপি</h4>
          <div class="bg-base-bg/60 rounded-2xl p-3 shadow">
            <a href="/../storage/uploads/media/8-c55db1.jpg" class="glightbox" data-gallery="package-items">
              <img src="/../storage/uploads/media/8-c55db1.jpg" class="w-full rounded-xl" alt="ন্যাপি" loading="lazy">
            </a>
          </div>
        </div>

        <!-- টুপি সেট -->
        <div class="text-center">
          <h4 class="text-2xl font-bold text-brand mb-4">🌹 ৫ পিসের টুপি সেট</h4>
          <div class="bg-base-bg/60 rounded-2xl p-3 shadow">
            <a href="/../storage/uploads/media/10-130fac.jpg" class="glightbox" data-gallery="package-items">
              <img src="/../storage/uploads/media/10-130fac.jpg" class="w-full rounded-xl" alt="টুপি সেট" loading="lazy">
            </a>
          </div>
        </div>

        <!-- ইউরিন ম্যাট -->
        <div class="text-center">
          <h4 class="text-2xl font-bold text-brand mb-4">💥 ইউরিন ম্যাট</h4>
          <div class="bg-base-bg/60 rounded-2xl p-3 shadow">
            <a href="/../storage/uploads/media/7-4a4272.jpg" class="glightbox" data-gallery="package-items">
              <img src="/../storage/uploads/media/7-4a4272.jpg" class="w-full rounded-xl" alt="ইউরিন ম্যাট" loading="lazy">
            </a>
          </div>
        </div>

        <!-- বেবি ব্লাংকেট -->
        <div class="text-center">
          <h4 class="text-2xl font-bold text-brand mb-4">💫 বেবি ব্লাংকেট</h4>
          <div class="bg-base-bg/60 rounded-2xl p-3 shadow">
            <a href="/../storage/uploads/media/9-676563.jpg" class="glightbox" data-gallery="package-items">
              <img src="/../storage/uploads/media/9-676563.jpg" class="w-full rounded-xl" alt="বেবি ব্ল্যাংকেট" loading="lazy">
            </a>
          </div>
        </div>
      </div>

      <!-- রোমাল সেট -->
      <div class="reveal flex justify-center">
        <div class="w-full max-w-md text-center">
          <h4 class="text-2xl font-bold text-brand mb-4">🍀 ৮ পিসের রোমাল সেট</h4>
          <div class="bg-base-bg/60 rounded-2xl p-3 shadow">
            <a href="/../storage/uploads/media/8-36eb0d.jpg" class="glightbox" data-gallery="package-items">
              <img src="/../storage/uploads/media/8-36eb0d.jpg" class="w-full rounded-xl" alt="রোমাল সেট" loading="lazy">
            </a>
          </div>
        </div>
      </div>

      <!-- CTA -->
      <div class="text-center mt-16">
        <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-2xl font-bold px-12 py-5 rounded-full shadow-soft hover:bg-brand-dark transition-transform transform hover:scale-105">
          <i class="fa-solid fa-gift"></i> সম্পূর্ণ প্যাকেজটি অর্ডার করুন
        </a>
      </div>

    </div>
</section>
<!-- প্যাকেজের বিস্তারিত বিবরণ সেকশন শেষ -->

  <!-- About Katha Section -->
  <section class="py-12 bg-base-bg"><div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
      <div class="reveal"><div class="p-2 bg-white rounded-2xl shadow-soft"><img src="storage/uploads/media/14-24a39d.jpg" alt="নকশি কাঁথা" class="w-full rounded-xl" loading="lazy"/></div></div>
      <div class="reveal text-center lg:text-left"><h2 class="text-3xl font-extrabold text-brand-dark">মায়ের হাতের ছোঁয়ায় তৈরি <span class="text-brand">নকশি কাঁথা</span></h2><p class="mt-3 text-base text-base-text/90">সম্পূর্ণ হাতে সেলাই করা নরম সুতি কাপড় যা দেবে উষ্ণ আরাম।</p>
        <div class="mt-4"><a href="#checkout" class="inline-flex items-center gap-2 bg-brand text-white font-semibold px-6 py-2.5 rounded-full shadow hover:bg-brand-dark"><i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন</a></div>
      </div>
    </div></section>

  <!-- Trust + Specs -->
  <section class="py-16 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">আমাদের উপর কেন আস্থা রাখবেন?</h3>
        <ul class="space-y-2 text-base text-base-text font-medium">
          <?php foreach(['১০০% সুতি কাপড় যা নবজাতকের ত্বকের জন্য সুরক্ষিত', 'শতভাগ হাতে সেলাই করা ও কালার গ্যারান্টি', 'মায়ের স্নেহে তৈরি আরামদায়ক ও নরম ফেব্রিক', 'ধোয়ার পর রঙ নষ্ট হয় না বা ছোট হয়ে যায় না', 'এক প্যাকেজেই শীতের সম্পূর্ণ প্রস্তুতি'] as $t): ?>
            <li class="flex gap-2.5"><i class="fa-solid fa-circle-check text-accent-green text-lg mt-0.5"></i> <?php echo $t; ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">প্রোডাক্ট বিবরণঃ</h3>
        <a href="#checkout" class="inline-block bg-brand text-white text-xl px-8 py-3 rounded-xl font-semibold shadow-soft hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
      </div>
    </div>
  </section>

  <!-- Delivery Timeline -->
  <section class="py-14 bg-base-bg">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">⏲ ডেলিভারি সময়</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach([['fa-city', 'ঢাকার ভিতরে', '১–২ দিন'], ['fa-route', 'ঢাকার বাইরে', '২–৩ দিন'], ['fa-calendar-day', 'ডেলিভারি শুরু', 'অর্ডারের পরদিন']] as $d): ?>
        <div class="reveal bg-white rounded-2xl p-5 border border-brand/10 shadow-sm text-center">
          <i class="fa-solid <?php echo $d[0]; ?> text-brand text-2xl"></i>
          <p class="mt-2 text-lg font-semibold"><?php echo $d[1]; ?></p>
          <p class="text-sm text-base-text/70"><?php echo $d[2]; ?></p>
        </div>
        <?php endforeach; ?>
      </div></div></section>

  <!-- Hotline Section -->
  <section class="py-8 bg-white text-center"><div class="max-w-3xl mx-auto px-4 space-y-3">
    <h2 class="reveal text-2xl font-bold text-brand-dark"><a href="tel:01826427868">প্রয়োজনে কল করুন: 01826427868</a></h2>
    <a href="tel:01826427868" class="reveal inline-flex items-center gap-2 bg-brand text-white font-semibold px-6 py-2.5 rounded-lg shadow hover:bg-brand-dark"><i class="fa-solid fa-phone"></i> 01826-427868</a>
  </div></section>
  <section id="checkout" class="py-12 bg-base-bg"></section>
  <footer class="py-6 bg-gray-900 text-white text-center text-sm"><p>&copy; <?= date('Y') ?> Baby Katha. All rights reserved.</p></footer>
  <!-- Sticky Call -->
  <div class="sticky-call px-3"><div class="max-w-7xl mx-auto"><div class="bg-white/95 backdrop-blur border border-brand/20 rounded-full shadow flex items-center justify-between px-4 py-2">
    <a href="#checkout" class="inline-flex items-center gap-2 bg-brand text-white px-4 py-2 rounded-full font-semibold hover:bg-brand-dark text-sm"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a>
    <a href="tel:01826427868" class="inline-flex items-center gap-2 px-3 py-2 font-semibold text-base-text text-sm"><i class="fa-solid fa-phone text-brand"></i> 01826-427868</a>
  </div></div></div>
  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    const io = new IntersectionObserver((entries)=>{ entries.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('show'); io.unobserve(e.target); } }) }, {threshold: .1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
    const lightbox = GLightbox({ touchNavigation: true, loop: true });
  </script>
<?php
require_once __DIR__ . '/../includes/landing_checkout_helper.php';
baby_katha_render_landing_checkout(__FILE__);
?>
</body>
</html>
