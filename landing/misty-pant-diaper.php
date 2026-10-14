<?php ob_start();
$rawHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
if (str_contains($rawHost, 'mayamoni')) {
    require __DIR__ . '/mayamoni-pant-diaper.php';
    return;
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/components/diaper/offer_block_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

if (!$profile_id) {
    // Fallback to Misty Rani diaper profile ID 51
    $profile_id = 51;
}

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$diaperStoreName = 'মিষ্টি রানী শপ';
$t2Settings = baby_katha_general_settings(2);
$supportPhone = !empty($t2Settings['support_phone']) ? $t2Settings['support_phone'] : '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$altPhone = !empty($t2Settings['support_phone_alt']) ? $t2Settings['support_phone_alt'] : (!empty($t2Settings['whatsapp']) ? $t2Settings['whatsapp'] : '01836-291136');
$altPhoneRaw = preg_replace('/[^0-9]/', '', $altPhone);

$pkg3Id = 127; $pkg4Id = 125; $pkg5Id = 123; $pkg6Id = 124;
if (!empty($checkoutProfile['products'])) {
    foreach ($checkoutProfile['products'] as $p) {
        $pr = (int)round((float)$p['price']);
        if ($pr === 499) $pkg3Id = $p['id'];
        if ($pr === 650) $pkg4Id = $p['id'];
        if ($pr === 799) $pkg5Id = $p['id'];
        if ($pr === 899) $pkg6Id = $p['id'];
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁 প্রিমিয়াম বেবি প্যান্ট ডায়াপার - মিষ্টি রানী শপ</title>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com"><link rel="preconnect" href="https://cdn.jsdelivr.net">
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.04'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    .font-anek { font-family: 'Anek Bangla', sans-serif; }
    #stickyBar.hide { transform: translateY(120%); }
  </style>
</head>
<body class="overflow-x-hidden pb-20 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Notice Bar -->
  <div class="w-full bg-green-600 text-white text-sm sm:text-base py-2.5 px-4 text-center">
    <div class="max-w-6xl mx-auto flex items-center justify-center gap-4 sm:gap-6 flex-wrap font-semibold">
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-truck-fast"></i> ফ্রি হোম ডেলিভারি</span>
      <span class="hidden sm:inline">|</span>
      <span class="inline-flex items-center gap-2"><i class="fa-solid fa-shield-heart"></i> ১০০% র‍্যাশ-ফ্রি সুরক্ষা</span>
      <span class="hidden sm:inline">|</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="hover:underline"><i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?></a>
    </div>
  </div>

  <!-- HERO SECTION -->
  <header class="relative bg-[#fefcf7] py-12 sm:py-16 border-b border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-5">
      <div class="inline-flex items-center gap-2 bg-yellow-100 px-6 py-2 rounded-full shadow-xs border border-yellow-300 animate-pulse">
        <span class="text-yellow-800 text-sm sm:text-base font-bold">⚡ দ্রুত ডেলিভারি পাবেন !✅</span>
      </div>

      <h1 class="text-4xl sm:text-6xl font-extrabold text-gray-900 leading-tight">
        ৩ পিস মাত্র <span class="text-green-600 animate-pulse">৪৯৯ টাকা</span> · <span class="text-green-600 font-bold">ফ্রি ডেলিভারি</span>
      </h1>

      <div class="space-y-2">
        <p class="text-base sm:text-xl text-gray-600 font-anek">অগ্রিম একটাকাও দিতে হবে না · ক্যাশ অন ডেলিভারি</p>
        <div class="flex items-center justify-center gap-4 flex-wrap">
          <span class="text-xl sm:text-2xl font-semibold line-through text-red-500">পূর্বের মূল্য ৮০০ টাকা</span>
          <span class="text-2xl sm:text-3xl font-extrabold text-green-600 animate-pulse">অফার: ৩ পিস ৪৯৯ টাকা</span>
        </div>
      </div>

      <div class="pt-2">
        <a href="#checkout" onclick="selectOfferPackage(<?php echo $pkg3Id; ?>)" class="inline-flex items-center justify-center gap-3 bg-green-600 text-white text-xl sm:text-2xl font-bold px-10 sm:px-14 py-4 rounded-2xl shadow-xl hover:bg-green-700 hover:scale-105 transition-transform duration-300">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করতে ক্লিক করুন
        </a>
      </div>

      <!-- Hero Image -->
      <div class="pt-4 max-w-sm sm:max-w-md mx-auto relative">
        <div class="absolute inset-0 bg-green-100 rounded-full blur-3xl opacity-40 animate-pulse"></div>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'); ?>" class="glightbox block relative z-10" data-gallery="story-gallery">
          <div class="p-3 bg-white rounded-3xl shadow-xl border border-amber-100 hover:scale-105 transition-transform duration-300">
            <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/media_20251119_013140_bfeade39.jpg'); ?>" alt="মিষ্টি রানী ডায়াপার প্যাক" class="w-full rounded-2xl object-cover"/>
            <p class="text-center text-xs text-gray-400 mt-2 font-medium">🔍 ট্যাপ করে ফুল স্ক্রিনে দেখুন</p>
          </div>
        </a>
      </div>
    </div>
  </header>

  <!-- STEP 1: নরম ও র‍্যাশ-ফ্রি ফেব্রিক + ২টি ছবি -->
  <section class="py-10 bg-white border-b border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
      <div class="text-center mb-6">
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mb-2">সোনামণির ত্বকের জন্য ১০০% নরম ও র‍্যাশ-ফ্রি</h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base">১০০% সফট কটন ফেব্রিক ও ওয়াটারপ্রুফ ব্যারিয়ার থাকায় প্রস্রাব বা পানি বাইরে লিক করে না এবং বাচ্চার ত্বক থাকে শুষ্ক ও কোমল।</p>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-6 text-center text-xs sm:text-sm font-semibold">
        <div class="p-2.5 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-100">🌿 কেমিক্যাল ফ্রি</div>
        <div class="p-2.5 bg-blue-50 text-blue-800 rounded-xl border border-blue-100">💧 সম্পূর্ণ ওয়াটারপ্রুফ</div>
        <div class="p-2.5 bg-amber-50 text-amber-800 rounded-xl border border-amber-100">🧼 সহজে ওয়াশযোগ্য</div>
        <div class="p-2.5 bg-purple-50 text-purple-800 rounded-xl border border-purple-100">👶 ০–৩ বছর ফিট</div>
      </div>
      <div class="grid grid-cols-2 gap-3 sm:gap-4">
        <?php foreach (['media_20251119_013114_23a5a6a4.jpg', 'media_20251119_013134_3935eb5e.jpg'] as $img): ?>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" class="glightbox block rounded-2xl overflow-hidden bg-white shadow-xs border border-gray-200 hover:shadow-md transition" data-gallery="story-gallery">
          <div class="aspect-square w-full overflow-hidden bg-gray-50">
            <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" alt="ডায়াপার ফিচার" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy"/>
          </div>
          <p class="text-center text-[11px] sm:text-xs text-gray-500 py-1.5 font-medium bg-gray-50">ট্যাপ করে বড় দেখুন</p>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- খন্ড ১: ৪ পিস অফার ব্লক -->
  <?php render_diaper_offer_card('৪ পিস', 650, 1000, '⭐ বেস্ট ভ্যালু অফার', 'bg-orange-100 text-orange-800', 'bg-orange-600 hover:bg-orange-700', $pkg4Id, $supportPhone, $supportPhoneRaw); ?>

  <!-- STEP 2: সাশ্রয় ও ওয়াশেবল স্থায়িত্ব + ২টি ছবি -->
  <section class="py-10 bg-[#fefcf7] border-y border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
      <div class="text-center mb-6">
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mb-2">প্রতি মাসে হাজার টাকার সাশ্রয় · বারবার ব্যবহারযোগ্য</h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base">ওয়ান-টাইম ডায়াপারের পেছনে প্রতি মাসে হাজার হাজার টাকা অপচয় না করে, এই ওয়াশেবল ডায়াপার বারবার ধুয়ে শুকিয়ে মাসের পর মাস ব্যবহার করতে পারবেন।</p>
      </div>
      <div class="grid grid-cols-2 gap-3 sm:gap-4">
        <?php foreach (['media_20251119_013145_ca5d5179.jpg', 'media_20251119_013114_010444b0.jpg'] as $img): ?>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" class="glightbox block rounded-2xl overflow-hidden bg-white shadow-xs border border-gray-200 hover:shadow-md transition" data-gallery="story-gallery">
          <div class="aspect-square w-full overflow-hidden bg-gray-50">
            <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" alt="ডায়াপার সাশ্রয়" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy"/>
          </div>
          <p class="text-center text-[11px] sm:text-xs text-gray-500 py-1.5 font-medium bg-gray-50">ট্যাপ করে বড় দেখুন</p>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- খন্ড ২: ৫ পিস অফার ব্লক -->
  <?php render_diaper_offer_card('৫ পিস', 799, 1350, '💎 মেগা সেভিংস অফার', 'bg-blue-100 text-blue-800', 'bg-blue-600 hover:bg-blue-700', $pkg5Id, $supportPhone, $supportPhoneRaw); ?>

  <!-- STEP 3: ক্যাশ অন ডেলিভারি ও শতভাগ নিশ্চিন্তে কেনাকাটা + ২টি ছবি -->
  <section class="py-10 bg-white border-y border-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
      <div class="text-center mb-6">
        <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 mb-2">মিষ্টি রানী শপ থেকে শতভাগ নিশ্চিন্তে কিনুন</h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base">অগ্রিম কোনো টাকা দিতে হবে না। পার্সেল হাতে পেয়ে কোয়ালিটি দেখে তারপর মূল্য পরিশোধ করবেন।</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6 text-left">
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-truck-ramp-box text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">ক্যাশ অন ডেলিভারি</p><p class="text-xs text-gray-500">পণ্য দেখে মূল্য পরিশোধ</p></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-truck-fast text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">ফ্রি ডেলিভারি</p><p class="text-xs text-gray-500">সারা বাংলাদেশে ডেলিভারি ফ্রি</p></div>
        </div>
        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex items-center gap-3">
          <i class="fa-solid fa-rotate-left text-2xl text-green-600"></i>
          <div><p class="font-bold text-gray-900 text-sm">সহজ এক্সচেঞ্জ</p><p class="text-xs text-gray-500">ত্রুটি থাকলে দ্রুত পরিবর্তন</p></div>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3 sm:gap-4">
        <?php foreach (['media_20251119_013115_0a74ebba.jpg', 'media_20251119_013115_d088485c.jpg'] as $img): ?>
        <a href="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" class="glightbox block rounded-2xl overflow-hidden bg-white shadow-xs border border-gray-200 hover:shadow-md transition" data-gallery="story-gallery">
          <div class="aspect-square w-full overflow-hidden bg-gray-50">
            <img src="<?php echo htmlspecialchars($assetBase . '/storage/uploads/media/' . $img); ?>" alt="ডায়াপার গ্যারান্টি" class="w-full h-full object-cover hover:scale-105 transition duration-300" loading="lazy"/>
          </div>
          <p class="text-center text-[11px] sm:text-xs text-gray-500 py-1.5 font-medium bg-gray-50">ট্যাপ করে বড় দেখুন</p>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- খন্ড ৩: ৬ পিস অফার ব্লক -->
  <?php render_diaper_offer_card('৬ পিস', 899, 1600, '👑 সুপার কম্বো অফার', 'bg-purple-100 text-purple-800', 'bg-purple-600 hover:bg-purple-700', $pkg6Id, $supportPhone, $supportPhoneRaw); ?>

  <!-- CUSTOMER REVIEWS SLIDER -->
  <?php require __DIR__ . '/components/diaper/reviews_slider.php'; ?>

  <!-- কেন আমাদের থেকে কিনবেন? (BENEFITS GRID) -->
  <?php render_diaper_benefits_grid('মিষ্টি রানী শপ'); ?>

  <!-- HOTLINE & CALL TO ACTION -->
  <section class="py-12 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef] text-center border-b border-gray-200">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
      <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 leading-tight">
        এখনই অর্ডার করুন – ফ্রি ডেলিভারি পাচ্ছেন!
      </h2>
      <p class="text-base sm:text-lg text-gray-600 max-w-xl mx-auto font-anek">
        নিচের ফর্মে আপনার নাম, মোবাইল নাম্বার এবং পূর্ণ ঠিকানা লিখে অর্ডার সম্পন্ন করুন।
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-3 pt-2">
        <a href="#checkout" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-xl font-bold px-10 py-4 rounded-full shadow-lg transition transform hover:scale-105">
          <i class="fa-solid fa-bag-shopping"></i> এখনই অর্ডার করুন
        </a>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-2 bg-white text-green-700 border-2 border-green-400 text-lg font-bold px-8 py-3.5 rounded-full shadow-sm hover:bg-green-50 transition">
          <i class="fa-solid fa-phone-volume text-green-600"></i> <?php echo $supportPhone; ?>
        </a>
      </div>
    </div>
  </section>

  <!-- CHECKOUT SECTION -->
  <div id="checkout" class="py-6">
    <?php
      if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
          $hideQuantityControls = true;
          require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
          echo '<div class="max-w-4xl mx-auto my-10 text-center p-8 bg-amber-100 text-amber-800 rounded-2xl font-semibold">চেকআউট ফর্ম লোড হচ্ছে না। দয়া করে অ্যাডমিন প্যানেল থেকে প্রোফাইল অ্যাসাইন করুন।</div>';
      }
    ?>
  </div>

  <!-- STICKY BOTTOM BAR (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-3 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-4 py-2">
      <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-1.5 bg-green-600 text-white text-xs px-4 py-2 rounded-full font-bold">
        <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
      </a>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-bold text-gray-800 hover:text-green-600">
        <i class="fa-solid fa-phone text-green-600"></i> <?php echo $supportPhone; ?>
      </a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3500, disableOnInteraction: false }, spaceBetween: 10, slidesPerView: 1.2, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } }, pagination: { el: '.reviewSlider .swiper-pagination', clickable: true } });
    const lightbox = GLightbox({ touchNavigation: true, loop: true });
    
    function selectOfferPackage(productId) {
      if (!productId) return;
      const radio = document.querySelector(`input[name="package"][value="${productId}"]`);
      if (radio) {
        radio.checked = true;
        radio.dispatchEvent(new Event('change', { bubbles: true }));
      }
      const orderForm = document.getElementById('order-form') || document.getElementById('checkout');
      if (orderForm) {
        orderForm.scrollIntoView({ behavior: 'smooth' });
      }
    }

    const stickyBar = document.getElementById("stickyBar"), orderBtn = document.getElementById("orderNowBtn"), checkoutEl = document.getElementById("checkout");
    if (orderBtn && checkoutEl) {
      orderBtn.addEventListener("click", (e) => {
        e.preventDefault();
        checkoutEl.scrollIntoView({ behavior: "smooth" });
      });
    }
    if (checkoutEl && stickyBar) {
      window.addEventListener("scroll", () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
      });
    }
  </script>
</body></html>
