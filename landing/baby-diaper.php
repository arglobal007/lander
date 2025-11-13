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
  <title>Baby Katha | প্রিমিয়াম বেবি প্যান্ট ডায়াপার</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config (Theme colors) -->
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: { DEFAULT: '#29B6F6', light: '#E1F5FE', dark: '#0288D1' }, // Baby Blue Tones
            accent: { orange: '#FF9F1C', green: '#388E3C' },
            base: { bg: '#F0F4F8', text: '#37474F' } // Light Grey-Blue BG, Dark Slate Text
          },
          boxShadow: {
            soft: '0 20px 60px rgba(41, 182, 246, 0.2)'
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
      background-color: #F0F4F8; /* Changed BG Color */
      color: #37474F; 
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    /* Reveal on scroll */
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; }
    .reveal.show { opacity: 1; transform: translateY(0); }
    /* Floating hero */
    .float-soft { animation: floaty 6s ease-in-out infinite; }
    @keyframes floaty { 0%,100% { transform: translateY(0px) } 50% { transform: translateY(-12px) } }
    /* Pulse badge */
    .pulse { position: relative; }
    .pulse::after { content:''; position:absolute; inset:-6px; border-radius:9999px; border:2px solid rgba(255,159,28,.4); animation:ring 1.8s ease-out infinite; }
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
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart"></i> র‍্যাশ-ফ্রি সুরক্ষা</span>
    </div>
  </div>

  <!-- HERO: Premium Baby Pant Diaper -->
  <header class="relative overflow-hidden bg-white">
    <div class="absolute inset-0 bg-gradient-to-b from-brand/5 to-base-bg pointer-events-none"></div>

    <section class="relative max-w-7xl mx-auto px-4 lg:px-8 py-12 lg:py-20 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <!-- Left: Diaper Details -->
      <div class="reveal text-center lg:text-left">
        <div class="inline-flex items-center gap-2 bg-amber-100 backdrop-blur px-4 py-2 rounded-full shadow border border-amber-300 mb-5">
          <span class="text-accent-orange text-base pulse font-semibold">👶 সোনামণির আরামের জন্য</span>
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-brand-dark">
          প্রিমিয়াম বেবি প্যান্ট ডায়াপার
        </h1>
        
        <ul class="mt-5 text-lg text-base-text font-medium space-y-2 text-left inline-block">
          <li class="flex items-start gap-2"><i class="fa-solid fa-check-double text-brand mt-1.5"></i> ১২ ঘন্টা পর্যন্ত শোষণ ক্ষমতা</li>
          <li class="flex items-start gap-2"><i class="fa-solid fa-check-double text-brand mt-1.5"></i> ৩৬০° নরম ও আরামদায়ক ইলাস্টিক</li>
          <li class="flex items-start gap-2"><i class="fa-solid fa-check-double text-brand mt-1.5"></i> বাতাস চলাচল উপযোগী, যা ত্বককে রাখে সতেজ</li>
          <li class="flex items-start gap-2"><i class="fa-solid fa-check-double text-brand mt-1.5"></i> ডাবল লিক-গার্ড যা লিক হওয়া আটকায়</li>
          <li class="flex items-start gap-2"><i class="fa-solid fa-check-double text-brand mt-1.5"></i> ওয়েটনেস ইন্ডিকেটর সুবিধা</li>
        </ul>
        
        <div class="mt-6">
            <p class="text-lg text-base-text/80">বিশেষ মূল্যছাড়ে এক প্যাকেজ পাচ্ছেন</p>
            <div class="flex items-center justify-center lg:justify-start gap-4 mt-2">
                <span class="text-3xl lg:text-4xl font-bold line-through text-red-500">৯০০ টাকা</span>
                <span class="text-5xl lg:text-6xl font-bold text-accent-green animate-pulse">৭৫০ টাকা</span>
            </div>
        </div>

        <div class="mt-8">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-2xl font-bold px-12 py-5 rounded-full shadow-soft hover:bg-brand-dark transition-transform transform hover:scale-105">
            <i class="fa-solid fa-bag-shopping"></i> ডায়াপার অর্ডার করুন
          </a>
          <div class="mt-4 flex justify-center lg:justify-start items-center gap-4 text-base-text/80">
            <span class="flex items-center gap-2"><i class="fa-solid fa-hand-holding-dollar text-accent-green"></i>ক্যাশ অন ডেলিভারি</span>
            <span class="flex items-center gap-2"><i class="fa-solid fa-truck text-accent-green"></i>ফ্রি ডেলিভারি</span>
          </div>
        </div>
      </div>
      
      <!-- Right: Diaper Image -->
      <div class="relative reveal flex items-center justify-center">
        <div class="absolute w-full h-full bg-brand-light rounded-full blur-3xl opacity-50"></div>
        <!-- **গুরুত্বপূর্ণ:** এখানে ডায়াপার প্যাকের একটি আকর্ষণীয় ছবি দিন -->
        <a href="storage/uploads/diapers/diaper-pack-hero.jpg" class="glightbox z-10" data-gallery="hero-gallery">
            <div class="p-3 bg-white rounded-3xl shadow-soft float-soft">
                <img src="storage/uploads/diapers/diaper-pack-hero.jpg" alt="প্রিমিয়াম বেবি প্যান্ট ডায়াপার" class="relative w-full max-w-lg mx-auto rounded-2xl"/>
            </div>
        </a>
      </div>
    </section>
  </header>

<!-- কেন আমাদের ডায়াপার সেরা? সেকশন শুরু -->
<section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">
      
      <!-- সেকশনের শিরোনাম -->
      <div class="reveal text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark leading-tight">
          কেন আমাদের ডায়াপার আপনার <span class="text-accent-green">সোনামণির জন্য সেরা?</span>
        </h2>
        <p class="mt-4 text-xl text-base-text/90">
          আপনার শিশুর কোমল ত্বকের কথা মাথায় রেখে বিশেষভাবে তৈরি।
        </p>
      </div>

      <!-- ফিচার গ্রিড -->
      <div class="reveal grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
        <!-- ফিচার কার্ড ১ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-droplet-slash"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">সর্বোচ্চ শোষণক্ষমতা</h3>
          <p>অত্যাধুনিক কোর টেকনোলজি ১২ ঘন্টা পর্যন্ত শুষ্কতা নিশ্চিত করে, যা আপনার শিশুকে সারারাত নিশ্চিন্তে ঘুমাতে সাহায্য করে।</p>
        </div>
        <!-- ফিচার কার্ড ২ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-person-running"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">৩৬০° কমফোর্ট ফিট</h3>
          <p>নরম ও প্রসারণযোগ্য ইলাস্টিক কোমরবন্ধনী শিশুর শরীরের সাথে পুরোপুরি ফিট হয় এবং চলাফেরায় স্বাচ্ছন্দ্য দেয়।</p>
        </div>
        <!-- ফিচার কার্ড ৩ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-wind"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">শ্বাসপ্রশ্বাসযোগ্য উপাদান</h3>
          <p>এর Breathable ফেব্রিক বাতাস চলাচলে সাহায্য করে, ফলে শিশুর ত্বক শুষ্ক ও র‍্যাশমুক্ত থাকে।</p>
        </div>
        <!-- ফিচার কার্ড ৪ -->
        <div class="bg-base-bg/60 p-6 rounded-2xl text-center shadow hover:shadow-lg transition">
          <div class="text-5xl text-brand mb-4"><i class="fa-solid fa-shield-halved"></i></div>
          <h3 class="text-2xl font-bold text-brand-dark mb-2">লিক-প্রুফ সুরক্ষা</h3>
          <p>ডাবল লেয়ারের সাইড লিক-গার্ড যেকোনো পাশ থেকে লিকেজ প্রতিরোধ করে, তাই এখন আর কোনো দুশ্চিন্তা নেই।</p>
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
<!-- কেন আমাদের ডায়াপার সেরা? সেকশন শেষ -->

  <!-- About Diaper Section -->
  <section class="py-14 lg:py-20 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <!-- Left Image -->
      <div class="relative reveal">
        <!-- **গুরুত্বপূর্ণ:** এখানে একটি হাসিখুশি শিশুর বা ডায়াপারের উপাদানের ছবি দিন -->
        <a href="storage/uploads/diapers/happy-baby.jpg" class="glightbox" data-gallery="about-gallery">
            <div class="p-3 bg-white rounded-3xl shadow-soft">
                <img src="storage/uploads/diapers/happy-baby.jpg" alt="হাসিখুশি শিশু" class="relative w-full max-w-xl mx-auto rounded-2xl" loading="lazy"/>
            </div>
        </a>
      </div>
      <!-- Right Content -->
      <div class="reveal text-center lg:text-left">
        <h2 class="text-4xl sm:text-5xl font-extrabold leading-tight text-brand-dark">
          আপনার সোনামণির স্বস্তির জন্য <span class="text-brand">আমাদের প্রতিশ্রুতি</span>
        </h2>
        <p class="mt-5 text-xl text-base-text/90">
          আমরা জানি আপনার শিশুর ত্বক কতটা সংবেদনশীল। তাই আমাদের প্রতিটি ডায়াপার অ্যালার্জি-টেস্টেড এবং ক্ষতিকর রাসায়নিক যেমন ক্লোরিন, পারফিউম ও প্যারাবেন মুক্ত। আমরা নিশ্চিত করি সর্বোচ্চ গুণমান, যা আপনার শিশুকে দেয় মায়ের মতোই কোমল স্পর্শ ও সুরক্ষা।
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
      <h2 class="reveal text-4xl lg:text-5xl font-bold text-center mb-10 text-brand-dark">ডায়াপার গ্যালারি</h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
        <?php
         // **গুরুত্বপূর্ণ:** নিচের ছবিগুলোর পাথ আপনার ডায়াপারের ছবি দিয়ে পরিবর্তন করুন
         $productImages = [
            'storage/uploads/diapers/gallery-1.jpg', 'storage/uploads/diapers/gallery-2.jpg', 'storage/uploads/diapers/gallery-3.jpg',
            'storage/uploads/diapers/gallery-4.jpg', 'storage/uploads/diapers/gallery-5.jpg', 'storage/uploads/diapers/gallery-6.jpg',
            'storage/uploads/diapers/gallery-7.jpg', 'storage/uploads/diapers/gallery-8.jpg'
        ];

          foreach ($productImages as $src) {
            echo '<a href="'.htmlspecialchars($src).'" class="glightbox reveal group block relative overflow-hidden rounded-2xl border-2 border-brand/10 bg-base-bg shadow-sm" data-gallery="product-gallery">
                    <img src="'.htmlspecialchars($src).'" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.05]" loading="lazy" alt="Diaper Gallery Image">
                  </a>';
          }
        ?>
      </div>
      <div class="text-center mt-10">
        <a href="#checkout" class="inline-block bg-brand text-white text-xl font-semibold px-8 py-3.5 rounded-xl shadow-soft hover:bg-brand-dark transition">
          এখনই অর্ডার করুন
        </a>
      </div>
    </div>
  </section>
  
  <!-- Trust + Specs -->
  <section class="py-16 bg-base-bg">
    <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">আমাদের উপর কেন আস্থা রাখবেন?</h3>
        <ul class="space-y-4 text-xl text-base-text font-medium">
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>আন্তর্জাতিক মানের কাঁচামাল দিয়ে তৈরি</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>ত্বকের জন্য নিরাপদ ও কোমল উপাদান (Hypoallergenic)</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>পাতলা ও হালকা, শিশুর চলাফেরায় কোনো বাধা নয়</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>উন্নত লিক-গার্ড প্রযুক্তি যা শতভাগ লিক-প্রুফ</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>ক্লোরিন, পারফিউম ও প্যারাবেন মুক্ত</li>
          <li class="flex gap-3"><i class="fa-solid fa-circle-check text-accent-green text-2xl mt-1"></i>র‍্যাশ হওয়ার সম্ভাবনা একেবারেই কমায়</li>
        </ul>
      </div>

      <div class="reveal space-y-5">
        <h3 class="text-4xl font-bold text-brand-dark">সাইজ চার্ট ও বিবরণ:</h3>
        <div class="swiper specGallery rounded-2xl overflow-hidden shadow-lg border-2 border-white">
          <div class="swiper-wrapper">
             <?php
                // **গুরুত্বপূর্ণ:** নিচের ছবিগুলোর পাথ আপনার ডায়াপারের সাইজ চার্ট বা বিস্তারিত ছবি দিয়ে পরিবর্তন করুন
                $specImages = ['storage/uploads/diapers/size-chart.jpg', 'storage/uploads/diapers/spec-1.jpg', 'storage/uploads/diapers/spec-2.jpg'];
                foreach($specImages as $src) {
                    echo '<div class="swiper-slide">
                            <a href="'.htmlspecialchars($src).'" class="glightbox" data-gallery="specs-gallery">
                                <img class="w-full" src="'.htmlspecialchars($src).'" alt="Product Detail">
                            </a>
                          </div>';
                }
            ?>
          </div>
          <div class="swiper-button-prev text-brand"></div>
          <div class="swiper-button-next text-brand"></div>
          <div class="swiper-pagination"></div>
        </div>
        <a href="#checkout" class="inline-block bg-brand text-white text-xl px-8 py-3 rounded-xl font-semibold shadow-soft hover:bg-brand-dark transition">অর্ডার করতে চাই</a>
      </div>
    </div>
  </section>

  <!-- Messenger Review Section -->
  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4">
      <div class="reveal text-center mb-8">
        <h2 class="text-4xl lg:text-5xl font-bold text-brand-dark">গ্রাহকের ভরসা — মেসেঞ্জার রিভিউ</h2>
        <p class="text-xl text-base-text/80 mt-3">
          যারা আগে অর্ডার করেছেন, তাদের বাস্তব অভিজ্ঞতার স্ক্রিনশট।
        </p>
      </div>
      <div class="reveal swiper reviewSlider">
        <div class="swiper-wrapper py-4">
          <?php
            // **গুরুত্বপূর্ণ:** এখানে আপনার ডায়াপার বিষয়ক কাস্টমার রিভিউ স্ক্রিনশট দিন
            $reviewShots = [
              'storage/uploads/media/IMG-20251101-WA0004.jpg', 'storage/uploads/media/IMG-20251101-WA0003.jpg',
              'storage/uploads/media/IMG-20251101-WA0002.jpg', 'storage/uploads/media/IMG-20251101-WA0006.jpg',
              'storage/uploads/media/IMG-20251101-WA0005.jpg', 'storage/uploads/media/IMG-20251101-WA0007.jpg',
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

  <!-- Delivery Timeline -->
  <section class="py-14 bg-base-bg">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">⏲ ডেলিভারি সময়</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-city text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">ঢাকার ভিতরে</p>
          <p class="text-lg text-base-text/70">১–২ দিন</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-route text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">ঢাকার বাইরে</p>
          <p class="text-lg text-base-text/70">২–৩ দিন</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-brand/10 shadow-sm">
          <i class="fa-solid fa-calendar-day text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">শুরু হবে</p>
          <p class="text-lg text-base-text/70">অর্ডারের পরের দিন থেকে</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Hotline Section -->
  <section class="py-10 bg-white">
    <div class="max-w-3xl mx-auto px-4 text-center space-y-5">
      <h2 class="reveal text-3xl md:text-4xl font-bold text-brand-dark">
        <a href="tel:01826427868" class="hover:text-brand transition">প্রয়োজনে কল করুন: 01826427868</a>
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
          <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার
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

    // Spec slider
    new Swiper('.specGallery', {
      loop: true,
      autoplay: { delay: 3500, disableOnInteraction: false },
      slidesPerView: 1,
      pagination: { el: '.specGallery .swiper-pagination', clickable: true },
      navigation: { nextEl: '.specGallery .swiper-button-next', prevEl: '.specGallery .swiper-button-prev' }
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

