<?php
/**
 * Canonical Iqra Intelligence Book Landing Page
 * Designed in authentic Misty Rani Shop Diaper High-Converting Style
 * Strictly Rule 3 Compliant (< 300 lines limit).
 *
 * @version 3.599.0
 */

ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Checkout Profile Resolution (Profile 62: Misty Rani Iqra Intelligence Book)
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = (int)($config_stmt->fetchColumn() ?: 62);

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.id, p.name, p.price, p.image_url 
            FROM products p 
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id 
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL 
            ORDER BY p.price ASC
        ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pkg32Id = 211; // 32 Page Combo (999 Tk)
$pkg64Id = 212; // 64 Page Combo (1199 Tk)
if (!empty($checkoutProfile['products'])) {
    foreach ($checkoutProfile['products'] as $p) {
        $pr = (int)round((float)$p['price']);
        if ($pr === 999) $pkg32Id = (int)$p['id'];
        if ($pr === 1199) $pkg64Id = (int)$p['id'];
    }
}

$t2Settings = baby_katha_general_settings(2);
$supportPhone = !empty($t2Settings['support_phone']) ? $t2Settings['support_phone'] : '01836-291136';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);

function img_url(string $name): string {
    return '/storage/uploads/media/' . $name;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>🎁 ইকরা ইন্টেলিজেন্স বুকস ফুল কম্বো অফার - মিষ্টি রানী শপ</title>
  
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>

  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    body { 
      font-family: 'Hind Siliguri', sans-serif; 
      background-color: #F0F4F8; 
      color: #37474F; 
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.04'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41-1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); 
    }
    .font-anek { font-family: 'Anek Bangla', sans-serif; }
    #stickyBar.hide { transform: translateY(120%); }
    .reveal { opacity: 0; transform: translateY(20px); transition: 0.6s ease-out; }
    .reveal.active { opacity: 1; transform: translateY(0); }
  </style>
</head>

<body class="overflow-x-hidden pb-20 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Notice Bar (Misty Diaper Style) -->
  <div class="w-full bg-green-600 text-white text-sm sm:text-base py-2.5 px-4 text-center shadow-xs">
    <div class="max-w-6xl mx-auto flex items-center justify-center gap-3 sm:gap-6 flex-wrap font-semibold">
      <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-truck-fast"></i> ডেলিভারি: ঢাকা ৬০৳ | বাইরে ১০০৳</span>
      <span class="hidden sm:inline">|</span>
      <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-shield-heart"></i> ১০০% ক্যাশ অন ডেলিভারি (অগ্রিম ০ টাকা)</span>
      <span class="hidden sm:inline">|</span>
      <a href="tel:<?php echo $supportPhoneRaw; ?>" class="hover:underline inline-flex items-center gap-1.5"><i class="fa-solid fa-phone"></i> <?php echo $supportPhone; ?></a>
    </div>
  </div>

  <!-- HERO SECTION (Clean #fefcf7 Style with Both Packages) -->
  <header class="relative bg-[#fefcf7] py-10 sm:py-16 border-b border-gray-100">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center space-y-5">
      
      <div class="inline-flex items-center gap-2 bg-yellow-100 px-5 py-1.5 rounded-full shadow-xs border border-yellow-300 animate-pulse">
        <span class="text-yellow-800 text-xs sm:text-sm font-bold">⚡ দ্রুত হোম ডেলিভারি পাবেন !✅ · উপযুক্ত বয়স: ২ থেকে ৮ বছর</span>
      </div>

      <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold text-gray-900 leading-tight">
        ইকরা ইন্টেলিজেন্স বুকস · <span class="text-green-600 animate-pulse">ফুল কম্বো অফার</span>
      </h1>

      <div class="space-y-1">
        <p class="text-base sm:text-xl text-gray-600 font-anek">
          স্পর্শ করলেই কথা বলে ওঠে · বাংলা, ইংরেজি, আরবি ও সাধারণ জ্ঞানের ১০০% রিচার্জেবল স্মার্ট বুক
        </p>
        <p class="text-emerald-700 font-bold text-sm sm:text-base font-anek">
          🎁 প্রতিটি সেটের সাথে পাচ্ছেন ৮টি চমৎকার উপহার সামগ্রী! (অগ্রিম একটাকাও দিতে হবে না)
        </p>
      </div>

      <!-- Both Packages Side-by-Side (Desktop) / Stacked (Mobile) -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto pt-4 text-left">
        
        <!-- Package 1: 32 Page Combo (999 Tk) -->
        <div class="bg-white rounded-3xl shadow-xl p-5 sm:p-6 border-2 border-emerald-100 hover:border-green-400 hover:shadow-2xl transition-all duration-300 flex flex-col justify-between">
          <div>
            <div class="inline-block bg-emerald-50 text-emerald-800 border border-emerald-200 px-3.5 py-1 rounded-full text-xs font-bold mb-3">
              📘 ৩২ পৃষ্ঠা কম্বো প্যাক
            </div>
            
            <div class="rounded-2xl overflow-hidden aspect-[4/3] bg-gray-50 mb-3 border border-gray-200 shadow-xs relative">
              <img src="<?php echo img_url('media_20261023_092651_d694f930.jpeg'); ?>" alt="৩২ পৃষ্ঠা কম্বো" class="w-full h-full object-cover">
              <span class="absolute bottom-2 left-2 bg-gray-900/80 text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                🎁 ৮টি কিটের ফুল সেট
              </span>
            </div>

            <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mb-1">৩২ পৃষ্ঠার ইন্টেলিজেন্স বুক কম্বো</h3>
            <p class="text-xs sm:text-sm text-gray-600 font-anek mb-3">
              বুক + ৮.৫" LCD ট্যাব + ম্যাজিক খাতা + ওয়াটার পেন + মার্কার + চার্জিং কেবল + ম্যাগনেটিক পেন + ২৫টি ফ্লাশ কার্ড
            </p>

            <div class="flex items-center gap-3 mb-4">
              <span class="text-base sm:text-lg text-gray-400 line-through font-semibold">পূর্বের মূল্য ১৪৫০৳</span>
              <span class="text-2xl sm:text-3xl font-extrabold text-green-600 animate-pulse">৳ ৯৯৯ টাকা</span>
            </div>
          </div>

          <a href="#checkout" onclick="selectIqraPackage(0)" class="w-full py-3.5 bg-green-600 hover:bg-green-700 text-white text-base sm:text-lg font-bold rounded-2xl shadow-lg hover:scale-103 transition-transform duration-300 flex items-center justify-center gap-2">
            <i class="fa-solid fa-bag-shopping"></i> ৩২ পৃষ্ঠা অর্ডার করুন (৳৯৯৯)
          </a>
        </div>

        <!-- Package 2: 64 Page Combo (1199 Tk) [BEST VALUE] -->
        <div class="bg-white rounded-3xl shadow-xl p-5 sm:p-6 border-2 border-green-500 hover:border-green-600 hover:shadow-2xl transition-all duration-300 flex flex-col justify-between relative ring-4 ring-green-500/10">
          <span class="absolute -top-3.5 right-6 bg-orange-500 text-white text-xs font-bold px-3.5 py-1 rounded-full shadow-md animate-pulse">
            🔥 ৬৪ পৃষ্ঠা মেগা কম্বো (সেরা অফার)
          </span>
          <div>
            <div class="inline-block bg-orange-50 text-orange-800 border border-orange-200 px-3.5 py-1 rounded-full text-xs font-bold mb-3">
              👑 ডাবল পৃষ্ঠা + ৮টি কিট
            </div>

            <div class="rounded-2xl overflow-hidden aspect-[4/3] bg-gray-50 mb-3 border border-gray-200 shadow-xs relative">
              <img src="<?php echo img_url('media_20261023_092652_4f8b807f.jpeg'); ?>" alt="৬৪ পৃষ্ঠা কম্বো" class="w-full h-full object-cover">
              <span class="absolute bottom-2 left-2 bg-green-600 text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                ⭐ সবচেয়ে জনপ্রিয় মেগা সেট
              </span>
            </div>

            <h3 class="text-xl sm:text-2xl font-extrabold text-gray-900 mb-1">৬৪ পৃষ্ঠার ইন্টেলিজেন্স বুক কম্বো</h3>
            <p class="text-xs sm:text-sm text-gray-600 font-anek mb-3">
              ডাবল পাতা বুক + ৮.৫" LCD ট্যাব + ম্যাজিক খাতা + ওয়াটার পেন + মার্কার + চার্জিং কেবল + ম্যাগনেটিক পেন + ২৫টি ফ্লাশ কার্ড
            </p>

            <div class="flex items-center gap-3 mb-4">
              <span class="text-base sm:text-lg text-gray-400 line-through font-semibold">পূর্বের মূল্য ১৭৫০৳</span>
              <span class="text-2xl sm:text-3xl font-extrabold text-green-600 animate-pulse">৳ ১,১৯৯ টাকা</span>
            </div>
          </div>

          <a href="#checkout" onclick="selectIqraPackage(1)" class="w-full py-3.5 bg-green-600 hover:bg-green-700 text-white text-base sm:text-lg font-bold rounded-2xl shadow-xl hover:scale-103 transition-transform duration-300 flex items-center justify-center gap-2">
            <i class="fa-solid fa-bag-shopping"></i> ৬৪ পৃষ্ঠা অর্ডার করুন (৳১১৯৯)
          </a>
        </div>

      </div>

    </div>
  </header>

  <!-- DIAPER STYLE STORY STEPS & INTERSPERSED OFFER BLOCKS -->
  <?php require __DIR__ . '/components/iqra_book_specs_section.php'; ?>

  <!-- WHY BUY FROM US (BENEFITS GRID - REVIEWS & FAQ REMOVED) -->
  <?php require __DIR__ . '/components/iqra_book_trust_faq_reviews.php'; ?>

  <!-- CHECKOUT SECTION (Misty Diaper Style) -->
  <section id="checkout" class="py-10 bg-[#fefcf7] border-t border-gray-200">
    <div class="max-w-4xl mx-auto px-4 sm:px-6">
      <div class="text-center mb-8 reveal">
        <span class="inline-block text-xs sm:text-sm font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-4 py-1 rounded-full mb-2">
          🛒 ১০০% ক্যাশ অন ডেলিভারি | মিষ্টি রাণী শপ
        </span>
        <h2 class="text-3xl sm:text-5xl font-extrabold text-gray-900 mb-2">
          অর্ডার করতে নিচের ফর্মে আপনার তথ্য দিন
        </h2>
        <p class="text-gray-600 font-anek text-sm sm:text-base">প্যাকেজ সিলেক্ট করে নাম, মোবাইল নম্বর ও ঠিকানা লিখুন। ১ টাকাও অগ্রিম দেওয়া লাগবে না!</p>
      </div>

      <div class="bg-white p-4 sm:p-8 rounded-3xl shadow-xl border border-gray-200">
        <?php 
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { 
            require __DIR__ . '/../includes/sections/checkout_section.php'; 
        } else { 
            echo '<div class="text-center p-8 bg-amber-50 text-amber-800 rounded-2xl font-bold">
                    অর্ডারের প্যাকেজ লোড হচ্ছে... অনুগ্রহ করে একটু পর রিফ্রেশ করুন।
                  </div>'; 
        } 
        ?>
      </div>

      <div class="mt-8 text-center">
        <p class="text-gray-600 font-bold mb-2 font-anek">যেকোনো তথ্যের জন্য সরাসরি কল করুন:</p>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-3 bg-gray-900 hover:bg-black text-white px-8 py-3.5 rounded-2xl text-lg sm:text-xl font-bold shadow-lg transition">
          <i class="fa-solid fa-phone-volume text-green-400 animate-pulse"></i> <?php echo $supportPhone; ?>
        </a>
      </div>
    </div>
  </section>

  <!-- STICKY BOTTOM BAR (Mobile Only - Diaper Style) -->
  <div id="stickyBar" class="fixed bottom-3 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300">
    <div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-4 py-2">
      <div class="flex flex-col">
        <span class="text-[10px] text-gray-500 font-bold uppercase">মিষ্টি রাণী শপ</span>
        <span class="text-base font-extrabold text-green-600 leading-tight">৳ ৯৯৯ / ১১৯৯</span>
      </div>
      <div class="flex items-center gap-2">
        <a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-1.5 bg-green-600 text-white text-xs px-4 py-2 rounded-full font-bold shadow-sm">
          <i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন
        </a>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="p-2 text-gray-700 hover:text-green-600 text-sm">
          <i class="fa-solid fa-phone text-green-600"></i>
        </a>
      </div>
    </div>
  </div>

  <footer class="bg-gray-900 text-gray-400 py-8 text-center text-xs sm:text-sm">
    <div class="max-w-4xl mx-auto px-4">
      <p class="mb-1 font-medium">&copy; <?php echo date('Y'); ?> মিষ্টি রাণী শপ (Misty Rani Shop). সর্বস্বত্ব সংরক্ষিত।</p>
      <p class="text-gray-500">ইকরা ইন্টেলিজেন্স বুকস (Iqra Intelligence Books)</p>
    </div>
  </footer>

  <script>
    function selectIqraPackage(idx) {
      const inputs = document.querySelectorAll('.package-radio-input');
      if (inputs && inputs[idx]) {
        inputs[idx].checked = true;
        inputs[idx].click();
        inputs[idx].dispatchEvent(new Event('change', { bubbles: true }));
        const checkoutSec = document.getElementById('checkout');
        if (checkoutSec) checkoutSec.scrollIntoView({ behavior: 'smooth' });
      }
    }
    const observer = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) { e.target.classList.add('active'); observer.unobserve(e.target); }
      });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('stickyBar');
    const checkoutEl = document.getElementById('checkout');
    if (stickyBar && checkoutEl) {
      window.addEventListener('scroll', () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle('hide', rect.top < window.innerHeight && rect.bottom > 0);
      });
    }
  </script>
</body>
</html>
