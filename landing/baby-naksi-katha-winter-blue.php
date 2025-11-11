<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);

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
  <title> ✅শীতকালীন কম্ব প্যাকেজ | এক টাকাও অগ্রিম দিতে হবে না  </title>
<link rel="icon" type="image/png" href="http://offers.buybestbd.com/storage/uploads/media/whatsapp-image-2025-10-18-at-12-11-32-2def208d-276357.webp">

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: { DEFAULT: '#1E88E5', light: '#E3F2FD', dark: '#1565C0' }, // Winter Blue
            accent: { green: '#2E7D32', orange: '#FFB300' },
            base: { bg: '#F7FAFC', text: '#243B53' }
          },
          boxShadow: {
            soft: '0 20px 60px rgba(21, 101, 192, 0.18)'
          },
          borderRadius: {
            '3xl': '1.5rem'
          }
        }
      }
    }
  </script>
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1347952299696144');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1347952299696144&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
  <!-- Font -->
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <!-- Swiper + GLightbox -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />

  <style>
    body{font-family:'Hind Siliguri',sans-serif;background:#F7FAFC;color:#243B53}
    .reveal{opacity:0;transform:translateY(16px);transition:opacity .6s ease,transform .6s ease}
    .reveal.show{opacity:1;transform:translateY(0)}
    .pulse{position:relative}
    .pulse::after{content:'';position:absolute;inset:-6px;border-radius:9999px;border:2px solid rgba(30,136,229,.25);animation:ring 2s ease-out infinite}
    @keyframes ring{0%{transform:scale(.9);opacity:.8}80%{transform:scale(1.25);opacity:0}100%{opacity:0}}
    .sticky-cta{position:fixed;left:0;right:0;bottom:12px;z-index:50}
    .glass{background:rgba(255,255,255,.75);backdrop-filter:blur(8px)}
  </style>
</head>

<body class="overflow-x-hidden">

  <!-- Top Notice Bar -->
  <div class="w-full bg-brand-dark text-white text-base">
    <div class="max-w-7xl mx-auto px-4 py-2.5 flex items-center justify-center gap-5">
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart"></i> হাতে সেলাই করা, কটন পপলিন</span>
    </div>
  </div>

  <!-- ====== HEADER (Keep layout as provided) ====== -->
  <header class="bg-slate-100 flex items-center justify-center min-h-screen p-4 sm:p-6 lg:p-8">
    <!-- Main Container Start -->
    <section class="container mx-auto max-w-6xl bg-#2E7D32 rounded-3xl shadow-1xl overflow-hidden my-6">
      <div class="flex flex-col lg:flex-row">

        <!-- 1. Image Section -->
        <div class="w-full lg:w-1/2">
          <a href="/../storage/uploads/media/14-24a39d.jpg" class="glightbox" data-gallery="hero">
            <img src="http://offers.buybestbd.com/storage/uploads/media/14-24a39d.jpg"
                 alt="Winter Combo Package for Babies"
                 class="w-full h-64 lg:h-full object-cover">
          </a>
        </div>

        <!-- 2. Offer Card Section -->
        <div class="w-full lg:w-1/2">
          <div class="flex flex-col h-full">

            <!-- Header Section -->
            <div class="bg-brand text-white p-6 text-center relative">
              <div class="absolute top-4 left-4 bg-accent-orange text-slate-900 text-sm font-bold uppercase px-3 py-1.5 rounded-full flex items-center gap-2 shadow-lg pulse">
                <i class="fas fa-star"></i>
                <span>বেস্ট সেলার প্যাকেজ</span>
              </div>
              <h2 class="text-3xl font-bold mt-8">২৫ পিসের শীতকালীন কম্ব প্যাকেজ</h2>
              <p class="text-blue-100 mt-2">আপনার সোনামণির জন্য সম্পূর্ণ শীতের প্রস্তুতি</p>
            </div>

            <!-- Price and Delivery Section -->
            <div class="p-6 bg-slate-50 flex flex-col sm:flex-row justify-around items-center text-center gap-4">
              <div>
                <p class="text-sm font-medium text-slate-500">অফার মূল্য</p>
                <p class="text-4xl font-extrabold text-brand">১৬৫০৳</p>
                <p class="text-md text-red-500 font-bold line-through mt-1">রেগুলার ১৯৫০৳</p>
              </div>
              <div class="w-full sm:w-px h-px sm:h-20 bg-slate-200"></div>
<div class="flex flex-col items-center justify-center">
                            <div class="text-green-500"><i class="fas fa-truck-fast fa-3x"></i></div>
                            <p class="text-xl font-bold text-green-600 mt-2">ফ্রী হোম ডেলিভারি!</p>
                            <p class="text-sm text-gray-500">সারা বাংলাদেশে</p>
                        </div>
            </div>

            <!-- Package Points -->
            <div class="p-6 flex-grow">
                        <ul class="space-y-4">
                            <!-- Item 1 -->
                            <li class="flex items-start gap-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-blue-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">৫ পিস সুতি কাথা (ওয়েলকাম বেবি কাথা সহ)</span>
                                    <p class="text-sm text-gray-600 mt-1">নরম ও আরামদায়ক, আপনার সোনামণির কোমল ত্বকের জন্য সেরা।</p>
                                </div>
                            </li>
                            <!-- Item 2 -->
                            <li class="flex items-start gap-4 p-4 bg-pink-50 border-l-4 border-pink-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-pink-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">৫ পিস ন্যাপি</span>
                                    <p class="text-sm text-gray-600 mt-1">শোষণ ক্ষমতা সম্পন্ন এবং শিশুর ত্বকের জন্য ১০০% নিরাপদ।</p>
                                </div>
                            </li>
                            <!-- Item 3 -->
                            <li class="flex items-start gap-4 p-4 bg-purple-50 border-l-4 border-purple-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-purple-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">৫ পিসের টুপি সেট</span>
                                    <p class="text-sm text-gray-600 mt-1">কান ও মাথা ঠান্ডা থেকে সুরক্ষিত রাখতে খুবই প্রয়োজনীয়।</p>
                                </div>
                            </li>
                            <!-- Item 4 -->
                            <li class="flex items-start gap-4 p-4 bg-teal-50 border-l-4 border-teal-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-teal-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">১টি ইউরিন ম্যাট</span>
                                    <p class="text-sm text-gray-600 mt-1">ওয়াটারপ্রুফ ও সহজে পরিষ্কারযোগ্য, বিছানা রাখে সুরক্ষিত।</p>
                                </div>
                            </li>
                            <!-- Item 5 -->
                            <li class="flex items-start gap-4 p-4 bg-orange-50 border-l-4 border-orange-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-orange-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">১টি বেবি ব্লাংকেট</span>
                                    <p class="text-sm text-gray-600 mt-1">প্রিমিয়াম মানের নরম ব্লাংকেট, শিশুকে উষ্ণ রাখবে সবসময়।</p>
                                </div>
                            </li>
                            <!-- Item 6 -->
                            <li class="flex items-start gap-4 p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg">
                                <span class="mt-1.5 w-3 h-3 bg-green-500 rounded-full flex-shrink-0"></span>
                                <div>
                                    <span class="text-lg font-bold text-gray-800">৮ পিসের রোমাল সেট</span>
                                    <p class="text-sm text-gray-600 mt-1">নরম কাপড়ের রোমাল, যা বিভিন্ন প্রয়োজনীয় কাজে ব্যবহার করা যাবে।</p>
                                </div>
                            </li>
                        </ul>
                    </div>

            <!-- CTA -->
            <div class="p-6 bg-slate-50 border-t mt-auto">
              <a href="#checkout" class="block w-full text-center bg-brand text-white font-bold text-lg py-3 rounded-lg hover:bg-brand-dark transition-all duration-300 shadow-md hover:shadow-lg">
                <i class="fas fa-shopping-cart mr-2"></i>
                অর্ডার করতে এখানে ক্লিক করুন
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </header>

  <!-- About / Story -->
  <section class="py-14 lg:py-20">
    <div class="max-w-7xl mx-auto px-4 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <div class="reveal">
        <a href="/../storage/uploads/media/10-130fac.jpg" class="glightbox" data-gallery="about">
          <div class="p-3 bg-white rounded-3xl shadow-soft">
            <img src="http://offers.buybestbd.com/storage/uploads/media/14-24a39d.jpg" alt="বেবি নকশি কাঁথা"
                 class="relative w-full max-w-xl mx-auto rounded-2xl" loading="lazy"/>
          </div>
        </a>
      </div>
      <div class="reveal text-center lg:text-left">
        <h2 class="text-4xl sm:text-5xl font-extrabold leading-tight text-brand-dark">
          মায়ের হাতের ছোঁয়ায় তৈরি <span class="text-brand">নকশি কাঁথা</span>
        </h2>
        <p class="mt-5 text-xl text-slate-600">
          সম্পূর্ণ হাতে সেলাই করা, নরম সুতি কাপড়ে তৈরি—সোনামণির জন্য উষ্ণ আরাম ও নিরাপত্তা। প্রতিটি কাঁথা যত্নের সাথে তৈরি, ঐতিহ্যবাহী কারুকার্যের ছোঁয়ায়।
        </p>
        <div class="mt-6">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-brand text-white text-lg font-semibold px-8 py-3 rounded-full shadow-soft hover:bg-brand-dark transition">
            <i class="fa-solid fa-bag-shopping"></i> একটি কাঁথা অর্ডার করুন
          </a>
        </div>
      </div>
    </div>
  </section>


<!-- 🎬 নতুন ভিডিও সেকশন শুরু (মোবাইল-ফ্রেন্ডলি রেশিও সহ) -->
<section class="py-16 lg:py-20 bg-gradient-to-b from-white to-amber-50">
  <div class="max-w-5xl mx-auto px-4 text-center space-y-8">

    <!-- শিরোনাম -->
    <div data-aos="fade-up">
      <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark">
        প্যাকেজের সম্পূর্ণ ভিডিও দেখুন
      </h2>
      <p class="text-lg text-base-text/80 mt-3">
        সরাসরি ভিডিওতে প্রতিটি পণ্যের কোয়ালিটি এবং বিস্তারিত দেখে নিন
      </p>
    </div>

    <!-- 🔻 পরিবর্তনগুলো এখানে করা হয়েছে 🔻 -->
    <!-- ভিডিও কন্টেইনার (মোবাইলে 9:16, ডেস্কটপে 16:9) -->
    <div class="video-embed-container relative mx-auto max-w-sm md:max-w-md lg:max-w-2xl rounded-2xl overflow-hidden shadow-2xl border-4 border-white aspect-[9/16] lg:aspect-video cursor-pointer"
         data-aos="zoom-in" data-aos-delay="150"
         data-youtube-id="OgfbLy9y9Ws">
      
      <!-- কাস্টম থাম্বনেইল এবং প্লে বাটন -->
      <img src="../storage/uploads/media/1-7a9961.jpg" 
           class="w-full h-full object-cover"
           alt="বেবি নকশি কাঁথা প্যাকেজ ভিডিও" loading="lazy">
      <div class="absolute inset-0 flex items-center justify-center bg-black/40 transition-opacity duration-300 opacity-100">
        <div class="w-20 h-20 bg-white/90 rounded-full flex items-center justify-center shadow-xl transform transition-transform hover:scale-110">
          <i class="fa-solid fa-play text-4xl text-brand-dark ml-1"></i>
        </div>
      </div>
    </div>
    <!-- 🔺 পরিবর্তন এখানেই শেষ 🔺 -->

    <!-- অর্ডার বাটন -->
    <div data-aos="fade-up" data-aos-delay="250">
      <a href="#checkout" 
        class="inline-flex items-center gap-3 bg-brand text-white text-lg md:text-xl font-semibold px-10 py-4 rounded-full shadow-soft hover:bg-brand-dark transition-transform transform hover:scale-105">
        <i class="fa-solid fa-cart-shopping"></i> অর্ডার করতে চাই
      </a>
    </div>

  </div>
</section>
<!-- 🎬 নতুন ভিডিও সেকশন শেষ -->

  <!-- Package Details Section (requested structure) -->
  <section class="py-14 lg:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 lg:px-8">
      <div class="reveal text-center mb-10">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-brand-dark leading-tight">
          <span class="text-brand">মাত্র ১৬৫০৳</span>—২৫টি আইটেমের ছবি ও বিবরণ
        </h2>
        <p class="mt-3 text-lg text-slate-600">সবগুলো একসাথে—শীতের সম্পূর্ণ প্রস্তুতি</p>
      </div>

      <!-- Katha Carousel (2 cols on phone) -->
      <div class="reveal mb-10">
        <h3 class="text-2xl md:text-3xl font-bold text-slate-800 mb-5">🌺 ৫ পিস সুতি কাঁথা (১ পিস ওয়েলকাম বেবি)</h3>
        <div class="swiper kathaSlider rounded-2xl overflow-hidden border border-slate-200">
          <div class="swiper-wrapper">
            <?php
              $katha = [
                ['/../storage/uploads/media/2-8848f8.jpg','ওয়েলকাম বেবি কাঁথা'],
                ['/../storage/uploads/media/6-ff70c8.jpg','ডিজাইন ১'],
                ['/../storage/uploads/media/5-1e449d.jpg','ডিজাইন ২'],
                ['/../storage/uploads/media/4-4af45e.jpg','ডিজাইন ৩'],
                ['/../storage/uploads/media/3-45153e.jpg','ডিজাইন ৪']
              ];
              foreach($katha as $it){
                echo '<div class="swiper-slide p-3">
                        <a href="'.htmlspecialchars($it[0]).'" class="glightbox block" data-gallery="katha">
                          <img src="'.htmlspecialchars($it[0]).'" class="w-full aspect-square object-cover rounded-xl shadow" alt="'.htmlspecialchars($it[1]).'">
                        </a>
                        <p class="mt-2 text-center text-sm font-semibold">'.htmlspecialchars($it[1]).'</p>
                      </div>';
              }
            ?>
          </div>
          <div class="swiper-pagination"></div>
        </div>
      </div>

      <!-- Grid items (2 col on phone) -->
      <div class="reveal grid grid-cols-2 md:grid-cols-4 gap-5">
        <div class="text-center">
          <h4 class="text-lg font-bold text-slate-800 mb-3">🥀 ৫ পিস ন্যাপি</h4>
          <a href="/../storage/uploads/media/8-c55db1.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/8-c55db1.jpg" class="w-full rounded-xl shadow" alt="ন্যাপি" loading="lazy">
          </a>
        </div>
        <div class="text-center">
          <h4 class="text-lg font-bold text-slate-800 mb-3">🌹 ৫ পিসের টুপি সেট</h4>
          <a href="/../storage/uploads/media/10-130fac.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/10-130fac.jpg" class="w-full rounded-xl shadow" alt="টুপি সেট" loading="lazy">
          </a>
        </div>
        <div class="text-center">
          <h4 class="text-lg font-bold text-slate-800 mb-3">💥 ইউরিন ম্যাট</h4>
          <a href="/../storage/uploads/media/7-4a4272.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/7-4a4272.jpg" class="w-full rounded-xl shadow" alt="ইউরিন ম্যাট" loading="lazy">
          </a>
        </div>
        <div class="text-center">
          <h4 class="text-lg font-bold text-slate-800 mb-3">💫 বেবি ব্লাংকেট</h4>
          <a href="/../storage/uploads/media/9-676563.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/9-676563.jpg" class="w-full rounded-xl shadow" alt="বেবি ব্লাংকেট" loading="lazy">
          </a>
        </div>
      </div>

      <!-- Single centered card -->
      <div class="reveal flex justify-center mt-8">
        <div class="w-full max-w-md text-center">
          <h4 class="text-xl font-bold text-slate-800 mb-3">🍀 ৮ পিসের রোমাল সেট</h4>
          <a href="/../storage/uploads/media/8-36eb0d.jpg" class="glightbox block" data-gallery="pkg">
            <img src="/../storage/uploads/media/8-36eb0d.jpg" class="w-full rounded-xl shadow" alt="রোমাল সেট" loading="lazy">
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Messenger Reviews -->
  <section class="py-14 bg-white">
    <div class="max-w-6xl mx-auto px-4">
      <div class="reveal text-center mb-8">
        <h2 class="text-4xl lg:text-5xl font-bold text-brand-dark">গ্রাহকের ভরসা — মেসেঞ্জার রিভিউ</h2>
        <p class="text-lg text-slate-600 mt-2">আগের অর্ডারের বাস্তব স্ক্রিনশট</p>
      </div>
      <div class="reveal swiper reviewSlider rounded-2xl border border-slate-200 p-2">
        <div class="swiper-wrapper">
          <?php
            $reviews = [
              '/../storage/uploads/media/IMG-20251101-WA0004.jpg',
              '/../storage/uploads/media/IMG-20251101-WA0003.jpg',
              '/../storage/uploads/media/IMG-20251101-WA0002.jpg',
              '/../storage/uploads/media/IMG-20251101-WA0006.jpg',
              '/../storage/uploads/media/IMG-20251101-WA0005.jpg',
              '/../storage/uploads/media/IMG-20251101-WA0007.jpg'
            ];
            foreach($reviews as $r){
              echo '<div class="swiper-slide p-2">
                      <a href="'.htmlspecialchars($r).'" class="glightbox block" data-gallery="reviews">
                        <img src="'.htmlspecialchars($r).'" class="w-full rounded-xl shadow" alt="Messenger Review" loading="lazy">
                      </a>
                    </div>';
            }
          ?>
        </div>
        <div class="swiper-pagination"></div>
      </div>
    </div>
  </section>

  <!-- Delivery Times -->
  <section class="py-14 bg-brand-light/50">
    <div class="max-w-4xl mx-auto px-4 text-center">
      <h2 class="reveal text-4xl font-bold text-brand-dark">⏲ ডেলিভারি সময়</h2>
      <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="reveal bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
          <i class="fa-solid fa-city text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">ঢাকার ভিতরে</p>
          <p class="text-lg text-slate-600">১–২ দিন</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
          <i class="fa-solid fa-route text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">ঢাকার বাইরে</p>
          <p class="text-lg text-slate-600">২–৩ দিন</p>
        </div>
        <div class="reveal bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
          <i class="fa-solid fa-calendar-day text-brand text-3xl"></i>
          <p class="mt-3 text-xl font-semibold">শুরু হবে</p>
          <p class="text-lg text-slate-600">অর্ডারের পরবর্তী দিন থেকে</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Hotline -->
  <section class="py-10 bg-white">
    <div class="max-w-3xl mx-auto px-4 text-center space-y-5">
      <h2 class="reveal text-3xl md:text-4xl font-bold text-brand-dark">
        <a href="tel:01826427868" class="hover:text-brand transition">প্রয়োজনে কল করুন: 01826427868</a>
      </h2>
      <div>
        <a href="tel:01826427868" class="reveal inline-flex items-center gap-3 bg-brand text-white text-xl font-semibold px-8 py-3 rounded-lg shadow-soft hover:bg-brand-dark transition">
          <i class="fa-solid fa-phone text-2xl"></i> 01826-427868
        </a>
      </div>
    </div>
  </section>
<!-- Checkout Section -->
<section id="checkout" class="py-16 bg-base-bg">
    
    <!-- 🔻🔻 সতর্কবার্তা সেকশন শুরু 🔻🔻 -->
    <div class="max-w-4xl mx-auto px-4 mb-10">
        <div class="reveal bg-amber-100 border-l-4 border-amber-500 text-amber-900 p-6 rounded-lg shadow-md flex items-start gap-4">
            
            <!-- Icon -->
            <div class="text-3xl mt-1">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            
            <!-- Content -->
            <div>
                <h3 class="text-xl font-bold mb-2">⚠️ দয়া করে মজা করে বা নিশ্চিত না হয়ে কেউ অর্ডার করবেন না।  
                অর্ডার কনফার্ম করে পার্সেল রিসিভ না করলে ১৫০ টাকা জরিমানা প্রযোজ্য হবে। </h3>
            </div>

        </div>
    </div>
    <!-- 🔺🔺 সতর্কবার্তা সেকশন শেষ 🔺🔺 -->
    
    <?php
    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
        require __DIR__ . '/../includes/sections/checkout_section.php';
    } else {
        echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                <h2 class="text-3xl font-semibold">অর্ডার ফর্ম এখন недоступен</h2>
                <p class="mt-2 text-lg">এই পেজের জন্য এখনো কোনো চেকআউট প্রোফাইল সেট করা হয়নি।</p>
              </div>';
    }
    ?>
</section>

  <!-- Footer -->
  <footer class="py-8 bg-slate-900 text-white text-center">
    <p>&copy; <?= date('Y') ?> আল গিফারী. All rights reserved.</p>
  </footer>

  <!-- Sticky CTA -->
  <div class="sticky-cta px-3">
    <div class="max-w-7xl mx-auto">
      <div class="w-full md:w-auto md:mx-auto glass border border-slate-200 rounded-full shadow-soft flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a href="#checkout" class="inline-flex items-center gap-2 bg-brand text-white px-5 py-2.5 rounded-full font-semibold hover:bg-brand-dark transition">
          <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার
        </a>
        <a href="tel:01826427868" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-slate-700 hover:bg-slate-100 transition">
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
    const io = new IntersectionObserver((es)=>{
      es.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('show'); io.unobserve(e.target);} })
    },{threshold:.1});
    document.querySelectorAll('.reveal').forEach(el=>io.observe(el));

    // Katha slider (2 columns on phone with dots)
    new Swiper('.kathaSlider', {
      loop: true,
      spaceBetween: 12,
      autoplay: { delay: 3000, disableOnInteraction: false },
      slidesPerView: 2,
      breakpoints: {
        640: { slidesPerView: 3 },
        1024: { slidesPerView: 4 }
      },
      pagination: { el: '.kathaSlider .swiper-pagination', clickable: true }
    });

    // Review slider (2-col phone pagination feel)
    new Swiper('.reviewSlider', {
      loop: true,
      spaceBetween: 14,
      autoplay: { delay: 3200, disableOnInteraction: false },
      slidesPerView: 1.2,
      centeredSlides: true,
      breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } },
      pagination: { el: '.reviewSlider .swiper-pagination', clickable: true }
    });

    // Lightboxes (images & video)
    GLightbox({ selector: '.glightbox', touchNavigation: true, loop: true });
    GLightbox({ selector: '.glightbox-video', plyr: { css: '', js: '' } });


// === ভিডিও এম্বেড করার জন্য কোড ===
const videoContainers = document.querySelectorAll('.video-embed-container');

videoContainers.forEach(container => {
    container.addEventListener('click', function() {
        const videoId = this.dataset.youtubeId;
        if (!videoId) return;

        const iframe = document.createElement('iframe');
        
        iframe.setAttribute('src', `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0&modestbranding=1&playsinline=1`);
        iframe.setAttribute('frameborder', '0');
        iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
        iframe.setAttribute('allowfullscreen', '');
        iframe.setAttribute('class', 'w-full h-full');
        
        this.innerHTML = '';
        this.appendChild(iframe);
        this.classList.remove('cursor-pointer');
    }, { once: true });
});
// === ভিডিও এম্বেড করার কোড শেষ ===
  </script>
</body>
</html>
