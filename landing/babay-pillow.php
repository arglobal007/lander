<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Baby Katha | ট্রায়াঙ্গুলার স্লোপ বেবি স্লিপিং পিলো</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config (New Theme Colors) -->
  <script>tailwind.config={theme:{extend:{colors:{brand:{DEFAULT:'#4DB6AC',light:'#E0F2F1',dark:'#00796B'},accent:{orange:'#FFA726',green:'#66BB6A'},base:{bg:'#FDFBF6',text:'#424242'}},boxShadow:{soft:'0 20px 60px rgba(77,182,172,0.2)'}}}}</script>

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

  <!-- GLightbox (for Image Lightbox) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #FDFBF6; color: #424242; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    .float-soft { animation: floaty 6s ease-in-out infinite; } @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-12px) } }
    .pulse { position: relative; } .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,167,38,.4); animation:ring 1.8s ease-out infinite; }
    @keyframes ring { 0%{transform:scale(.9);opacity:.8} 80%{transform:scale(1.25);opacity:0} 100%{opacity:0} }
    .sticky-call { position: fixed; inset-inline: 0; bottom: 12px; z-index: 50; }
  </style>

</head>

<body class="text-base-text overflow-x-hidden">

  <!-- Top Notice Bar -->
  <div class="w-full bg-brand-dark text-white text-base md:text-lg">
    <div class="max-w-7xl mx-auto px-4 py-2.5 flex items-center justify-center gap-4">
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> সারাদেশে ক্যাশ অন ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart"></i> ১০০% নিরাপদ ও আরামদায়ক</span>
    </div>
  </div>

  <!-- HERO: Baby Sleeping Pillow -->
  <header class="relative overflow-hidden bg-white">
    <div class="absolute inset-0 bg-gradient-to-b from-brand/5 to-base-bg pointer-events-none"></div>

    <section class="relative max-w-7xl mx-auto px-4 lg:px-8 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <!-- Left: Pillow Details -->
      <div class="reveal text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-amber-100 backdrop-blur px-4 py-2 rounded-full shadow border border-amber-300 mb-5">
          <span class="text-accent-orange text-base pulse font-semibold">🌙 শান্তির ঘুমের জন্য</span>
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-brand-dark">
          ট্রায়াঙ্গুলার স্লোপ বেবি স্লিপিং পিলো
        </h1>
        <p class="mt-4 text-xl text-base-text/90">
            আপনার শিশুর নিরাপদ ও আরামদায়ক ঘুমের জন্য ডিজাইন করা হয়েছে, যা শ্বাসপ্রশ্বাস আরও নিরাপদ করে এবং সঠিক পজিশন বজায় রাখে।
        </p>

        <div class="mt-4 flex items-center justify-center lg:justify-start gap-4"><span class="text-2xl font-bold line-through text-red-500">১৮৯০ টাকা</span><span class="text-4xl font-bold text-accent-green animate-pulse">৭৯০ টাকা</span></div>
        <div class="mt-5"><a href="#checkout" class="inline-flex items-center justify-center gap-2 bg-brand text-white text-xl font-bold px-10 py-3.5 rounded-full shadow-soft hover:bg-brand-dark transition"><i class="fa-solid fa-cart-plus"></i> অর্ডার করতে ক্লিক করুন</a>
          <div class="mt-3 flex justify-center lg:justify-start items-center gap-4 text-sm text-base-text/80"><span class="flex items-center gap-1.5"><i class="fa-solid fa-hand-holding-dollar text-accent-green"></i>ক্যাশ অন ডেলিভারি</span><span class="flex items-center gap-1.5"><i class="fa-solid fa-truck text-accent-green"></i>দ্রুত ডেলিভারি</span></div>
        </div>

      <!-- Right: Pillow Image -->
      <div class="relative reveal flex items-center justify-center">
        <div class="absolute w-full h-full bg-brand-light rounded-full blur-3xl opacity-50"></div>
        <!-- **গুরুত্বপূর্ণ:** এখানে আপনার পিলোর প্রধান ছবিটি দিন -->
        <a href="storage/uploads/pillows/4-238.jpg" class="glightbox z-10" data-gallery="hero-gallery">
            <div class="p-3 bg-white rounded-3xl shadow-soft float-soft">
                <img src="storage/uploads/pillows/4-238.jpg" alt="ট্রায়াঙ্গুলার স্লোপ বেবি স্লিপিং পিলো" class="relative w-full max-w-lg mx-auto rounded-2xl"/>
            </div>
        </a>
      </div>
    </section>
  </header>

<!-- পণ্যের বিশেষ বৈশিষ্ট্য সেকশন শুরু -->
<section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">

      <!-- সেকশনের শিরোনাম -->
      <div class="reveal text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark leading-tight">
          ✨ <span class="text-accent-green">পণ্যের বিশেষ</span> বৈশিষ্ট্য
        </h2>
        <p class="mt-4 text-xl text-base-text/90">
          যা আপনার শিশুর ঘুমকে করবে আরও নিরাপদ ও আরামদায়ক।
        </p>
      </div>

      <!-- ফিচার গ্রিড -->
      <div class="reveal grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach([
          ['fa-moon', 'শান্তিপূর্ণ ঘুম', 'সঠিক স্লোপ শিশুর মাথা ও পিঠকে নিখুঁত ভারসাম্যে রেখে ঘুম গভীর করে।'],
          ['fa-wind', 'সহজ শ্বাস-প্রশ্বাস', 'উঁচু কোণ শিশুর শ্বাস নেওয়া সহজ করে এবং সর্দি বা কাশির সময় আরাম দেয়।'],
          ['fa-baby', 'রিফ্লাক্স ও বমি প্রতিরোধ', 'খাওয়ানোর পর মাথা সামান্য উঁচু রাখলে দুধ উঠে আসার সম্ভাবনা কমে।'],
          ['fa-shield-halved', 'অ্যান্টি-রোল সেফটি', 'দুপাশের সাপোর্ট শিশুকে ঘুমের মধ্যে উল্টে যাওয়া থেকে রক্ষা করে।'],
          ['fa-feather', 'কোমল ও নরম ফ্যাব্রিক', 'শিশুর সংবেদনশীল ত্বকের উপযোগী ১০০% নিরাপদ সুতি কাপড়।'],
          ['fa-soap', 'সহজে ধোয়া যায়', 'খুলে সহজে ওয়াশ করা যায় এমন জিপার কভার, সবসময় ফ্রেশ।']
        ] as $f): ?>
        <div class="bg-base-bg p-5 rounded-2xl shadow hover:shadow-lg transition">
          <div class="text-3xl text-brand mb-2"><i class="fa-solid <?php echo $f[0]; ?>"></i></div>
          <h3 class="text-lg font-bold text-brand-dark mb-1"><?php echo $f[1]; ?></h3>
          <p class="text-xs text-base-text/80"><?php echo $f[2]; ?></p>
        </div>
        <?php endforeach; ?>
      </div></div></section>
<!-- পণ্যের বিশেষ বৈশিষ্ট্য সেকশন শেষ -->

  <!-- About Pillow Section -->
  <section class="py-14 lg:py-20 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <!-- Left Image -->
      <div class="relative reveal">
        <!-- **গুরুত্বপূর্ণ:** এখানে একটি হাসিখুশি শিশুর বা পিলোর উপাদানের ছবি দিন -->
        <a href="storage/uploads/pillows/lifestyle-1.jpg" class="glightbox" data-gallery="about-gallery">
            <div class="p-3 bg-white rounded-3xl shadow-soft">
                <img src="storage/uploads/pillows/lifestyle-1.jpg" alt="শান্তিতে ঘুমাচ্ছে শিশু" class="relative w-full max-w-xl mx-auto rounded-2xl" loading="lazy"/>
            </div>
        </a>
      </div>
      <!-- Right Content -->
      <div class="reveal text-center lg:text-left">
        <h2 class="text-4xl sm:text-5xl font-extrabold leading-tight text-brand-dark">
          আপনার শিশুর জন্য <span class="text-brand">সেরা পছন্দ</span>
        </h2>
        <p class="mt-5 text-xl text-base-text/90">
            শিশুর ঘুমের সময় সঠিক পজিশন রাখা অত্যন্ত জরুরি, বিশেষ করে নবজাতকদের জন্য। এই পিলোটি নরম কটন ফ্যাব্রিক ও প্রিমিয়াম ফোম দিয়ে তৈরি যা শিশুর কোমল ত্বকের জন্য আরামদায়ক এবং অ্যালার্জি-ফ্রি। এটি নবজাতক থেকে ১২ মাস বয়সী শিশুদের জন্য উপযোগী এবং দেখতে যেমন সুন্দর, তেমনি কার্যকরও।
        </p>
        <div class="mt-6">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-lg font-semibold px-8 py-3 rounded-full shadow-soft hover:bg-brand-dark transition">
            <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
          </a>
        </div>
      </div>
    </section>
  </section>

  <?php require __DIR__ . '/components/triangular_pillow_details_section.php'; ?>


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
