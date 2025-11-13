<?php
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);
$pageTracking = baby_katha_fetch_landing_page($pdo, $current_page_filename);
$pageTrackingOverrides = baby_katha_landing_tracking_overrides($pageTracking);
if ($pageTrackingOverrides !== []) {
    baby_katha_set_tracking_override($pageTrackingOverrides);
}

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
            WHERE cpp.checkout_profile_id = ?");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Baby Katha | ট্রায়াঙ্গুলার স্লোপ বেবি স্লিপিং পিলো</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config (New Theme Colors) -->
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: { DEFAULT: '#4DB6AC', light: '#E0F2F1', dark: '#00796B' }, // Soft Teal Tones
            accent: { orange: '#FFA726', green: '#66BB6A' },
            base: { bg: '#FDFBF6', text: '#424242' } // Warm Off-White BG, Dark Grey Text
          },
          boxShadow: {
            soft: '0 20px 60px rgba(77, 182, 172, 0.2)'
          }
        }
      }
    }
  </script>

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>

  <!-- GLightbox (for Image Lightbox) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body { 
      font-family: 'Hind Siliguri', sans-serif; 
      background-color: #FDFBF6; /* Changed BG Color */
      color: #424242; 
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%234DB6AC' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    /* Reveal on scroll */
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; }
    .reveal.show { opacity: 1; transform: translateY(0); }
    /* Floating hero */
    .float-soft { animation: floaty 6s ease-in-out infinite; }
    @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-12px) } }
    /* Pulse badge */
    .pulse { position: relative; }
    .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,167,38,.4); animation:ring 1.8s ease-out infinite; }
    @keyframes ring { 0%{transform:scale(.9);opacity:.8} 80%{transform:scale(1.25);opacity:0} 100%{opacity:0} }
    /* Sticky Call */
    .sticky-call { position: fixed; inset-inline: 0; bottom: 12px; z-index: 50; }
  </style>
  <?php baby_katha_render_tracking_head_assets(); ?>
</head>

<body class="text-base-text overflow-x-hidden">
<?php baby_katha_render_tracking_body_assets(); ?>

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
        
        <div class="mt-6">
            <p class="text-lg text-base-text/80">বিশেষ মূল্যছাড়ে এখন পাচ্ছেন মাত্র</p>
            <div class="flex items-center justify-center lg:justify-start gap-4 mt-2">
                <span class="text-3xl lg:text-4xl font-bold line-through text-red-500">১৮৯০ টাকা</span>
                <span class="text-5xl lg:text-6xl font-bold text-accent-green animate-pulse">৭৯০ টাকা</span>
            </div>
        </div>

        <div class="mt-8">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-2xl font-bold px-12 py-5 rounded-full shadow-soft hover:bg-brand-dark transition-transform transform hover:scale-105">
            <i class="fa-solid fa-cart-plus"></i> অর্ডার করতে ক্লিক করুন
          </a>
          <div class="mt-4 flex justify-center lg:justify-start items-center gap-4 text-base-text/80">
            <span class="flex items-center gap-2"><i class="fa-solid fa-hand-holding-dollar text-accent-green"></i>ক্যাশ অন ডেলিভারি</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-truck text-accent-green"></i>দ্রুত ডেলিভারি</span>
          </div>
        </div>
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
      <div class="reveal grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
        <!-- ফিচার কার্ড ১ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-lungs"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">ট্রায়াঙ্গুলার স্লোপ ডিজাইন</h3>
          <p>বিশেষ স্লোপ ডিজাইন শিশুর মাথা, ঘাড় ও শরীরকে সঠিকভাবে সাপোর্ট দিয়ে শ্বাস নেওয়া আরও সহজ ও নিরাপদ করে তোলে।</p>
        </div>
        <!-- ফিচার কার্ড ২ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-shield-halved"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">অ্যান্টি-রোল ডিজাইন</h3>
          <p>এই পিলোর অ্যান্টি-রোল ডিজাইন শিশুকে ঘুমের মধ্যে গড়িয়ে পড়া থেকে রক্ষা করে এবং রাতভর শান্তিপূর্ণ ঘুম নিশ্চিত করে।</p>
        </div>
        <!-- ফিচার কার্ড ৩ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition sm:col-span-2 lg:col-span-1">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-cotton-boll"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">আরামদায়ক কুশন</h3>
          <p>নরম কটন ফ্যাব্রিক ও প্রিমিয়াম ফোম শিশুর কোমল ত্বকের জন্য সম্পূর্ণ আরামদায়ক, নিরাপদ এবং অ্যালার্জি-ফ্রি।</p>
        </div>
      </div>

      <!-- CTA -->
      <div class="text-center mt-16">
        <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-2xl font-bold px-12 py-5 rounded-full shadow-soft hover:bg-brand-dark transition-transform transform hover:scale-105">
          <i class="fa-solid fa-gift"></i> আমার সোনামণির জন্য অর্ডার করুন
        </a>
      </div>
    </div>
</section>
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

  <!-- Product Image Showcase -->
  <section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">
      <h2 class="reveal text-4xl lg:text-5xl font-bold text-center mb-10 text-brand-dark">পিলো গ্যালারি</h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
        <?php
         // **গুরুত্বপূর্ণ:** নিচের ছবিগুলোর পাথ আপনার পিলোর ছবি দিয়ে পরিবর্তন করুন
         $productImages = [
            'storage/uploads/pillows/gallery-1.jpg', 'storage/uploads/pillows/gallery-2.jpg', 'storage/uploads/pillows/gallery-3.jpg',
            'storage/uploads/pillows/gallery-4.jpg', 'storage/uploads/pillows/gallery-5.jpg', 'storage/uploads/pillows/gallery-6.jpg',
            'storage/uploads/pillows/4-238.jpg', 'storage/uploads/pillows/gallery-8.jpg'
        ];

          foreach ($productImages as $src) {
            echo '<a href="'.htmlspecialchars($src).'" class="glightbox reveal group block relative overflow-hidden rounded-2xl border-2 border-brand/10 bg-base-bg shadow-sm" data-gallery="product-gallery">
                    <img src="'.htmlspecialchars($src).'" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.05]" loading="lazy" alt="Pillow Gallery Image">
                  </a>';
          }
        ?>
      </div>
    </div>
  </section>
  
  <!-- Benefits + How to use -->
  <section class="py-16 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">আপনার শিশুর জন্য উপকারিতা</h3>
        <ul class="space-y-4 text-xl text-base-text font-medium">
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>শ্বাসপ্রশ্বাসে কোন বাধা সৃষ্টি হয় না।</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>মাথা ও ঘাড়ের সঠিক আকৃতি বজায় রাখে।</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>আরামদায়ক ও শান্তিপূর্ণ ঘুম নিশ্চিত করে।</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>দুর্ঘটনাজনিত শ্বাসরোধের ঝুঁকি কমায়।</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>ঘুমের সময় শিশুর নিরাপত্তা নিশ্চিত করে।</li>
        </ul>
        <a href="#checkout" class="mt-4 inline-block bg-brand text-white text-xl px-8 py-3 rounded-xl font-semibold shadow-soft hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
      </div>

      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">কিভাবে ব্যবহার করবেন?</h3>
        <div class="text-lg space-y-3 bg-white p-6 rounded-2xl shadow border border-brand/10">
            <p><strong class="text-brand">১.</strong> পিলোটি একটি সমতল ও নিরাপদ স্থানে বিছিয়ে রাখুন।</p>
            <p><strong class="text-brand">২.</strong> শিশুকে ধীরে ধীরে মাথা এবং শরীর সাপোর্ট দিয়ে পিলোর উপর শুইয়ে দিন।</p>
            <p><strong class="text-brand">৩.</strong> ব্যবহারের পর হালকা সাবান ও পানি দিয়ে পরিষ্কার করে শুকিয়ে নিন।</p>
        </div>
        <div>
          <img src="storage/uploads/pillows/how-to-use.jpg" alt="কিভাবে ব্যবহার করবেন" class="rounded-2xl shadow-lg">
        </div>
      </div>
    </div>
  </section>

  <!-- Messenger Review Section -->
  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4">
      <div class="reveal text-center mb-8">
        <h2 class="text-4xl lg:text-5xl font-bold text-brand-dark">গ্রাহকের সন্তুষ্টি ও রিভিউ</h2>
        <p class="text-xl text-base-text/80 mt-3">
          আমাদের সম্মানিত গ্রাহকদের অভিজ্ঞতা দেখুন।
        </p>
      </div>
      <div class="reveal swiper reviewSlider">
        <div class="swiper-wrapper py-4">
          <?php
            // **গুরুত্বপূর্ণ:** এখানে আপনার পিলো বিষয়ক কাস্টমার রিভিউ স্ক্রিনশট দিন
            $reviewShots = [
              'storage/uploads/media/IMG-20251101-WA0004.jpg', 'storage/uploads/media/IMG-20251101-WA0003.jpg',
              'storage/uploads/media/IMG-20251101-WA0002.jpg', 'storage/uploads/media/IMG-20251101-WA0006.jpg',
            ];
            foreach ($reviewShots as $src) {
              echo '<div class="swiper-slide">
                      <a href="'.htmlspecialchars($src).'" class="glightbox" data-gallery="reviews-gallery">
                        <div class="bg-white rounded-2xl border border-brand/10 shadow p-3">
                          <img src="'.htmlspecialchars($src).'" class="w-full rounded-xl" alt="Customer Review" loading="lazy" />
                        </div>
                      </a>
                    </div>';
            }
          ?>
        </div>
        <div class="swiper-pagination mt-4 !relative"></div>
      </div>
    </div>
  </section>
  
  <!-- Why Buy From Us Section -->
  <section class="py-14 bg-base-bg">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">আমাদের থেকে কেন নিবেন?</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-gem text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">প্রিমিয়াম কোয়ালিটি</p>
          <p class="text-lg text-base-text/70">আমরা পণ্যের গুণগত মানের সাথে আপোষ করি না।</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-face-smile text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">গ্রাহক সন্তুষ্টি</p>
          <p class="text-lg text-base-text/70">আমাদের মূল লক্ষ্য গ্রাহকের সর্বোচ্চ সন্তুষ্টি অর্জন।</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-shipping-fast text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">দ্রুত ডেলিভারি</p>
          <p class="text-lg text-base-text/70">সারা দেশে দ্রুততম সময়ে ডেলিভারি।</p>
        </div>
      </div>
    </div>
  </section>


  <!-- Hotline Section -->
  <section class="py-10 bg-white">
    <div class="max-w-3xl mx-auto px-4 text-center space-y-5">
      <h2 class="reveal text-3xl md:text-4xl font-bold text-brand-dark">
        <a href="tel:01826427868" class="hover:text-brand transition">যেকোনো প্রয়োজনে কল করুন: 01826427868</a>
      </h2>
      <div>
        <a href="tel:01826427868" class="reveal inline-flex items-center gap-3 bg-brand text-white text-xl font-semibold px-8 py-3 rounded-lg shadow-soft hover:bg-brand-dark transition">
          <i class="fa-solid fa-phone-square text-2xl"></i> 01826-427868
        </a>
      </div>
    </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-16 bg-base-bg">
    <div class="max-w-6xl mx-auto px-4 text-center mb-6">
        <h2 class="text-4xl font-bold text-brand-dark">অর্ডার করতে নিচের ফর্মটি পূরণ করুন</h2>
        <p class="mt-3 text-lg text-base-text/80">অর্ডার করতে এক টাকাও অগ্রিম দিতে হবে না। প্রোডাক্ট হাতে পেয়ে চেক করে টাকা পরিশোধ করবেন।</p>
    </div>
    <?php
    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
        require __DIR__ . '/../includes/sections/checkout_section.php';
    } else {
        echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                <h2 class="text-3xl font-semibold">অর্ডার ফর্ম এখন недоступেন</h2>
                <p class="mt-2 text-lg">এই পেজের জন্য এখনো কোনো চেকআউট প্রোফাইল সেট করা হয়নি।</p>
              </div>';
    }
    ?>
  </section>

  <!-- Footer -->
  <footer class="py-8 bg-gray-900 text-white text-center">
    <p>&copy; <?= date('Y') ?> Baby Katha. All rights reserved.</p>
  </footer>

  <!-- Sticky Call -->
  <div class="sticky-call px-3">
    <div class="max-w-7xl mx-auto">
      <div class="w-full md:w-auto md:mx-auto bg-white/95 backdrop-blur border-2 border-brand/20 rounded-full shadow-soft flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a href="#checkout" class="inline-flex items-center gap-2 bg-brand text-white px-5 py-2.5 rounded-full font-semibold hover:bg-brand-dark transition">
          <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
        </a>
        <a href="tel:01826427868" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-base-text hover:bg-base-bg transition">
          <i class="fa-solid fa-phone text-brand"></i> 01826-427868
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
      spaceBetween: 16,
      slidesPerView: 1.2,
      centeredSlides: true,
      breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } },
      pagination: { el: '.reviewSlider .swiper-pagination', clickable: true }
    });

    // Initialize GLightbox
    const lightbox = GLightbox({
        touchNavigation: true,
        loop: true,
        autoplayVideos: true
    });
  </script>
</body>
</html>

