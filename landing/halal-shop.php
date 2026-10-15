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

$galleryImages = [
    $assetBase . '/storage/uploads/media/media_20251119_013114_23a5a6a4.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013134_3935eb5e.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013145_ca5d5179.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013114_010444b0.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013115_0a74ebba.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013115_d088485c.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_013114_4961e3ad.jpg',
    $assetBase . '/storage/uploads/media/media_20251119_035805_d91a1967.jpg',
];

$reviewImages = [
    $assetBase . "/storage/uploads/media/media_20251119_031818_3a93d8fc.jpg",
    $assetBase . "/storage/uploads/media/media_20251119_031818_fdde0e1f.jpg",
    $assetBase . "/storage/uploads/media/media_20251119_031818_17d46f82.jpg",
    $assetBase . "/storage/uploads/media/media_20251119_031818_25f8d20d.jpg",
    $assetBase . "/storage/uploads/media/media_20251119_031818_fdde0e1f.jpg",
];

$benefits = [
    '100% রঙ ও কোয়ালিটি গ্যারান্টি',
    '100% কটন ফ্যাব্রিক্স · কেমিকেল ফ্রি',
    'সম্পূর্ণ ওয়াটার প্রুফ · পানি লিক করবে না',
    'অগ্রিম টাকা নয় · ক্যাশ অন ডেলিভারি',
    'সারা দেশে ফ্রি হোম ডেলিভারি',
    'অন্যান্য ডায়াপারের মত বারবার কিনতে ঝামেলা নেই',
];

$offers = [
    [
        'badge' => '🔥 সীমিত সময়ের অফার', 'badge_bg' => 'bg-yellow-100 text-yellow-800',
        'title' => '৩ পিস মাত্র', 'price' => '৫৫০ টাকা', 'prev_price' => 'পূর্বের মূল্য ৬৫০ টাকা',
        'btn_class' => 'bg-green-600 hover:bg-green-700 text-white', 'age_color' => 'bg-green-50 text-green-700 hover:bg-green-100',
    ],
    [
        'badge' => '⭐ বেস্ট ভ্যালু', 'badge_bg' => 'bg-orange-100 text-orange-800',
        'title' => '৪ পিস মাত্র', 'price' => '৭০০ টাকা', 'prev_price' => 'পূর্বের মূল্য ৮০০ টাকা',
        'btn_class' => 'bg-orange-600 hover:bg-orange-700 text-white', 'age_color' => 'bg-orange-50 text-orange-700 hover:bg-orange-100',
    ],
    [
        'badge' => '💎 প্রিমিয়াম সেভিংস', 'badge_bg' => 'bg-green-100 text-green-800',
        'title' => '৫ পিস মাত্র', 'price' => '৮৫০ টাকা', 'prev_price' => 'পূর্বের মূল্য ৯৫০ টাকা',
        'btn_class' => 'bg-blue-600 hover:bg-blue-700 text-white', 'age_color' => 'bg-blue-50 text-blue-700 hover:bg-blue-100',
    ]
];
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁 প্রিমিয়াম বেবি প্যান্ট ডায়াপার</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
  <link rel="alternate icon" href="/favicon.ico" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { DEFAULT: '#29B6F6', light: '#E1F5FE', dark: '#0288D1' }, accent: { orange: '#FF9F1C', green: '#388E3C' }, base: { bg: '#F0F4F8', text: '#37474F' } }, boxShadow: { soft: '0 20px 60px rgba(41, 182, 246, 0.2)' } } } };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600&family=Noto+Sans+Bengali:wght@600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.05'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    p, #anek { font-family: 'Anek Bangla', sans-serif; font-weight: 600; }
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity .8s ease, transform .8s ease; } .reveal.show { opacity: 1; transform: translateY(0); }
    #stickyBar.hide { transform: translateY(120%); }
  </style>
</head>
<body class="text-base-text overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Notice Bar -->
  <div class="w-full bg-green-600 text-white text-base md:text-lg">
    <div class="max-w-7xl mx-auto px-4 py-2.5 flex items-center justify-center gap-6">
      <span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden md:inline">|</span>
      <span class="inline-flex items-center gap-2 font-semibold"><i class="fa-solid fa-shield-heart"></i> র‍্যাশ-ফ্রি সুরক্ষা</span>
    </div>
  </div>

  <!-- HERO SECTION -->
  <header class="relative overflow-hidden bg-[#fefcf7]">
    <div class="absolute inset-0 bg-gradient-to-b from-green-50 to-transparent pointer-events-none"></div>
    <section class="relative max-w-7xl mx-auto px-6 lg:px-8 py-20 lg:py-28 grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
      <div class="text-center lg:text-left space-y-6">
        <div class="inline-flex items-center gap-3 bg-yellow-100 px-6 py-3 rounded-full shadow-md border border-yellow-300 animate-pulse">
          <span class="text-yellow-800 text-lg font-semibold">দ্রুত ডেলিভারি পাবেন !✅</span>
        </div>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight text-gray-900">
          ৩ পিস <span class="text-green-600 animate-pulse">৫৫০ টাকা</span> · <span class="text-green-600 font-bold">ফ্রি ডেলিভারি</span>
        </h1>
        <div class="mt-6 space-y-3">
          <p class="text-lg text-gray-600">অগ্রিম একটাকাও দিতে হবে না · ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-col sm:flex-row items-center sm:items-baseline gap-4">
            <span class="text-2xl sm:text-3xl font-semibold line-through text-red-500">পূর্বের মূল্য ৮০০ টাকা</span>
            <span class="text-4xl sm:text-5xl font-extrabold text-green-600 animate-pulse">অফার: ৪ পিস ৭০০ টাকা</span>
          </div>
        </div>
        <div class="mt-8 flex flex-col sm:flex-row items-center gap-4">
          <a href="#checkout" class="inline-flex items-center justify-center gap-3 bg-green-600 text-white text-2xl font-bold px-14 py-5 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
            <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
          </a>
        </div>
      </div>

      <!-- Hero Image & Gallery -->
      <div class="space-y-8">
        <div class="relative flex items-center justify-center">
          <div class="absolute w-full h-full bg-green-100 rounded-full blur-3xl opacity-50 animate-pulse"></div>
          <a href="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/hero.jpg" class="block z-10 glightbox" data-gallery="hero-gallery">
            <div class="p-4 bg-white rounded-3xl shadow-xl hover:scale-105 transition-transform duration-300">
              <img src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/media_20251119_013140_bfeade39.jpg" alt="প্রিমিয়াম বেবি প্যান্ট ডায়াপার" class="w-full max-w-lg mx-auto rounded-2xl cursor-pointer"/>
            </div>
          </a>
        </div>
        <div class="bg-white rounded-3xl shadow-xl p-6 hover:shadow-2xl transition-shadow duration-300">
          <h3 class="text-3xl font-bold text-gray-900 mb-6 text-center">ডায়াপারের ছবি</h3>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4" id="customGallery">
            <?php foreach ($galleryImages as $img): ?>
            <div class="overflow-hidden rounded-2xl bg-gray-100">
              <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox block group" data-gallery="product-gallery">
                <img src="<?php echo htmlspecialchars($img); ?>" class="w-full h-32 sm:h-36 object-cover object-center rounded-2xl transform group-hover:scale-105 transition duration-300 cursor-pointer" alt="ওয়াশেবল ডায়াপার">
              </a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>
  </header>

  <!-- Messenger Review Section -->
  <section class="py-12 bg-base-bg">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl lg:text-5xl font-extrabold text-gray-900 mb-2">আমাদের কাস্টমার রিভিউ</h2>
        <p class="text-lg text-gray-600">রিভিউ স্ক্রিনশট স্ক্রল করে দেখুন, ট্যাপ করলে বড় হবে।</p>
      </div>
      <div class="swiper reviewSlider p-4 rounded-3xl shadow-xl bg-white border border-gray-200">
        <div class="swiper-wrapper">
          <?php $idx = 1; foreach ($reviewImages as $img): ?>
          <div class="swiper-slide">
            <div class="rounded-2xl bg-white border border-gray-100 shadow-md hover:shadow-2xl overflow-hidden transform hover:scale-105 transition duration-300">
              <div class="flex items-center gap-3 px-4 pt-3 pb-2">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-600 text-white font-semibold"><?php echo $idx; ?></span>
                <span class="text-gray-900 font-semibold">রিভিউ <?php echo $idx; ?></span>
              </div>
              <a href="<?php echo htmlspecialchars($img); ?>" class="glightbox" data-gallery="messenger-review">
                <div class="w-full h-[400px] overflow-hidden rounded-b-2xl"><img src="<?php echo htmlspecialchars($img); ?>" alt="রিভিউ <?php echo $idx; ?>" class="w-full h-full object-cover object-center" /></div>
              </a>
            </div>
          </div>
          <?php $idx++; endforeach; ?>
        </div>
        <div class="swiper-pagination mt-4"></div>
      </div>
    </div>
  </section>

  <!-- BENEFITS SECTION -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6">
      <div class="text-center mb-12">
        <h2 class="text-4xl font-extrabold text-gray-900 mb-3">কেন আমাদের থেকে কিনবেন?</h2>
        <p class="text-lg text-gray-600">প্রতিবারের জন্য সেফ আর লং-লাস্টিং সমাধান।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($benefits as $benefit): ?>
        <div class="bg-white rounded-3xl shadow-lg p-6 flex items-start gap-4 hover:shadow-2xl transition-shadow duration-300">
          <span class="flex-shrink-0 w-12 h-12 flex items-center justify-center bg-green-100 text-green-600 rounded-full text-2xl"><i class="fa-solid fa-circle-check"></i></span>
          <p class="text-gray-900 font-semibold text-lg"><?php echo htmlspecialchars($benefit); ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-12">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 text-white text-xl font-bold px-12 py-4 rounded-2xl shadow-lg hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>
    </div>
  </section>

  <!-- OFFER & SIZES SECTION -->
  <section class="bg-[#fefcf7] py-16">
    <div class="max-w-6xl mx-auto px-6 grid lg:grid-cols-3 gap-10">
      <?php foreach ($offers as $offer): ?>
      <div class="bg-white rounded-3xl shadow-xl p-10 flex flex-col justify-between hover:scale-105 transition-transform duration-300">
        <div>
          <div class="inline-block <?= $offer['badge_bg'] ?> px-4 py-2 rounded-full font-semibold mb-6 text-lg"><?= $offer['badge'] ?></div>
          <h2 class="text-4xl font-extrabold text-gray-900 mb-4"><?= $offer['title'] ?> <span class="text-green-600 animate-pulse"><?= $offer['price'] ?></span></h2>
          <p class="text-gray-500 text-lg line-through mb-2"><?= $offer['prev_price'] ?></p>
          <p class="text-gray-600 text-base mb-4">ফ্রি ডেলিভারি | ক্যাশ অন ডেলিভারি</p>
          <div class="flex flex-wrap gap-3 mb-6" id="anek">
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">০–১ বছর</button>
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">১–২ বছর</button>
            <button class="px-5 py-2 rounded-full <?= $offer['age_color'] ?> font-semibold transition">২–৩ বছর</button>
          </div>
          <p class="text-gray-700 text-base mb-4">অর্ডার বা তথ্যের জন্য: <a href="tel:01342911508" class="text-green-600 font-bold hover:underline">01342-911508</a></p>
        </div>
        <a href="#checkout" class="mt-4 inline-block <?= $offer['btn_class'] ?> font-bold text-xl px-10 py-4 rounded-2xl shadow-lg hover:scale-105 transition-transform duration-300 text-center">🛒 এখনই অর্ডার করুন</a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Hotline & Checkout Section -->
  <section class="py-16 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef]">
    <div class="max-w-4xl mx-auto px-6 text-center space-y-6">
      <h2 class="text-4xl md:text-5xl font-extrabold text-gray-900 leading-snug">এখনই অর্ডার করুন – ফ্রি ডেলিভারি পাচ্ছেন!</h2>
      <p class="text-lg text-gray-600 max-w-2xl mx-auto">নিচের বাটনে ক্লিক করে আপনার নাম, ঠিকানা এবং মোবাইল নম্বর লিখে অর্ডার সাবমিট করুন।</p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-4 mt-6">
        <a href="#checkout" class="inline-flex items-center gap-3 bg-green-600 hover:bg-green-700 text-white text-2xl font-bold px-12 py-4 rounded-full shadow-[0_8px_20px_rgba(16,185,129,0.35)] transition transform hover:scale-105"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন</a>
        <a href="tel:01836291136" class="inline-flex items-center gap-3 bg-white text-green-700 border-2 border-green-300 text-xl font-semibold px-10 py-4 rounded-full shadow-md hover:bg-green-50 transition"><i class="fa-solid fa-phone-volume"></i> 01836-291136</a>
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

  <!-- Sticky Call Bar (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-4 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-7xl mx-auto">
      <div class="w-full bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-3 py-2 sm:px-4 sm:py-3">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-2 bg-green-600 text-white px-5 py-2.5 rounded-full font-semibold hover:bg-green-700 transition"><i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার</a>
        <a href="tel:01836291136" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full font-semibold text-gray-800 hover:bg-gray-100 transition"><i class="fa-solid fa-phone text-green-600"></i> 01836-291136</a>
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
