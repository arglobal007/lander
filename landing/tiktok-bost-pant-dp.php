<?php ob_start();
// 1. TikTok Click ID (ttclid) 30-Day Resilient Cookie Capture
if (!empty($_GET['ttclid'])) {
    $cleanTtclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['ttclid']);
    if ($cleanTtclid !== '') {
        setcookie('ttclid', $cleanTtclid, time() + (86400 * 30), '/');
        $_COOKIE['ttclid'] = $cleanTtclid;
    }
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/components/diaper/offer_block_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Multi-tenant resolution
$currentTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 2;
$rawHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
if (str_contains($rawHost, 'jskidsmart') || $currentTenantId === 3) {
    $currentTenantId = 3;
    $diaperStoreName = 'JS Kids Mart';
    $tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(3) : [];
    $supportPhone = !empty($tSettings['support_phone']) ? $tSettings['support_phone'] : '01344054883';
    $profile_id = 57; // JS Kids Mart diaper checkout profile
} else {
    $currentTenantId = 2;
    $diaperStoreName = 'মিষ্টি রানী শপ';
    $tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(2) : [];
    $supportPhone = !empty($tSettings['support_phone']) ? $tSettings['support_phone'] : '01836-291136';
    $profile_id = 51; // Misty Rani diaper profile
}

$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$altPhone = !empty($tSettings['support_phone_alt']) ? $tSettings['support_phone_alt'] : (!empty($tSettings['whatsapp']) ? $tSettings['whatsapp'] : $supportPhone);
$altPhoneRaw = preg_replace('/[^0-9]/', '', $altPhone);

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.id, p.name, p.price, p.image_url, p.size_options 
            FROM products p 
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id 
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL 
            ORDER BY p.price ASC
        ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pkg3Id = ($currentTenantId === 3) ? 189 : 127;
$pkg4Id = ($currentTenantId === 3) ? 190 : 125;
$pkg5Id = ($currentTenantId === 3) ? 191 : 123;
$pkg6Id = ($currentTenantId === 3) ? 192 : 124;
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>🎁 প্রিমিয়াম বেবি প্যান্ট ডায়াপার - <?php echo htmlspecialchars($diaperStoreName); ?> | TikTok স্পেশাল অফার</title>
  <?php if ($currentTenantId === 2): ?>
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <?php if ($currentTenantId === 2): ?>
  <!-- TikTok Direct Pixel & Funnel Events Engine (DB7V34JC77UC7FTGKMK0) -->
  <script>
    if (!window.ttq) {
      !function (w, d, t) {
        w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
        ttq.setAndDefer(ttq, ttq.methods);
        ttq.load('DB7V34JC77UC7FTGKMK0');
        ttq.page();
      }(window, document, 'ttq');
    } else if (!window.ttq._i || !window.ttq._i['DB7V34JC77UC7FTGKMK0']) {
      window.ttq.load('DB7V34JC77UC7FTGKMK0');
      window.ttq.page();
    }
    if (window.ttq && typeof window.ttq.track === 'function') {
      window.ttq.track('ViewContent', { content_id: '<?php echo $pkg3Id; ?>', content_type: 'product', content_name: 'Premium Baby Pant Diaper - <?php echo htmlspecialchars($diaperStoreName); ?>', value: 499, currency: 'BDT' });
    }
  </script>
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" /><link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;700&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F0F4F8; color: #37474F; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%2329B6F6' fill-opacity='0.04'%3E%3Cpath d='M0 38.59l2.83-2.83 1.41 1.41L1.41 40H0v-1.41zM0 1.4l2.83 2.83 1.41-1.41L1.41 0H0v1.41zM38.59 40l-2.83-2.83 1.41-1.41L40 38.59V40h-1.41zM40 1.41l-2.83 2.83-1.41-1.41L38.59 0H40v1.41zM20 18.6l2.83-2.83 1.41 1.41L21.41 20l2.83 2.83-1.41 1.41L20 21.41l-2.83 2.83-1.41-1.41L18.59 20l-2.83-2.83 1.41-1.41L20 18.59z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"); }
    .font-anek { font-family: 'Anek Bangla', sans-serif; } #stickyBar.hide { transform: translateY(120%); }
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
  <?php require __DIR__ . '/components/diaper/tiktok_hero_section.php'; ?>

  <!-- DIRECT HIGH-CONVERTING HERO CHECKOUT SECTION -->
  <div id="checkout" class="py-4 sm:py-6 bg-white border-y border-amber-200/70 shadow-xs">
    <div class="max-w-4xl mx-auto px-4 mb-2 text-center">
      <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold shadow-xs">
        <i class="fa-solid fa-circle-check text-emerald-600"></i> কোনো অগ্রিম টাকা লাগবে না · পণ্য হাতে পেয়ে চেক করে ডেলিভারিম্যানকে টাকা দিন
      </div>
    </div>
    <?php if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { $hideQuantityControls = true; require __DIR__ . '/../includes/sections/checkout_section.php'; } else { echo '<div class="max-w-4xl mx-auto my-10 text-center p-8 bg-amber-100 text-amber-800 rounded-2xl font-semibold">চেকআউট ফর্ম লোড হচ্ছে না। দয়া করে অ্যাডমিন প্যানেল থেকে প্রোফাইল অ্যাসাইন করুন।</div>'; } ?>
  </div>

  <?php require __DIR__ . '/components/misty_diaper_details_section.php'; ?>
  <!-- CUSTOMER REVIEWS SLIDER -->
  <?php require __DIR__ . '/components/diaper/reviews_slider.php'; ?>

  <!-- কেন আমাদের থেকে কিনবেন? (BENEFITS GRID) -->
  <?php render_diaper_benefits_grid($diaperStoreName); ?>

  <!-- HOTLINE & CALL TO ACTION -->
  <section class="py-10 bg-gradient-to-b from-[#fdfaf5] to-[#faf7ef] text-center border-b border-gray-200">
    <div class="max-w-4xl mx-auto px-4 space-y-4">
      <h2 class="text-2xl sm:text-4xl font-extrabold text-gray-900 leading-tight">
        এখনই অর্ডার করুন – ফ্রি হোম ডেলিভারি!
      </h2>
      <p class="text-sm sm:text-base text-gray-600 max-w-xl mx-auto font-anek">
        উপরের ফর্মটিতে নাম ও মোবাইল লিখে অর্ডার সম্পন্ন করুন অথবা সরাসরি ফোনে কথা বলুন।
      </p>
      <div class="flex flex-col sm:flex-row justify-center items-center gap-3 pt-2">
        <a href="#checkout" class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-lg font-bold px-8 py-3.5 rounded-full shadow-lg transition transform hover:scale-105">
          <i class="fa-solid fa-arrow-up"></i> উপরে ফর্ম পূরণ করুন
        </a>
        <a href="tel:<?php echo $supportPhoneRaw; ?>" class="inline-flex items-center gap-2 bg-white text-green-700 border-2 border-green-400 text-base font-bold px-6 py-3 rounded-full shadow-sm hover:bg-green-50 transition">
          <i class="fa-solid fa-phone-volume text-green-600"></i> <?php echo $supportPhone; ?>
        </a>
      </div>
    </div>
  </section>

  <!-- STICKY BOTTOM BAR (Mobile Only) -->
  <div id="stickyBar" class="fixed bottom-3 left-0 w-full px-3 z-50 md:hidden transition-transform duration-300"><div class="max-w-md mx-auto bg-white/95 backdrop-blur border border-gray-200 rounded-full shadow-lg flex items-center justify-between px-4 py-2"><a id="orderNowBtn" href="#checkout" class="inline-flex items-center gap-1.5 bg-green-600 text-white text-xs px-4 py-2 rounded-full font-bold"><i class="fa-solid fa-bag-shopping"></i> অর্ডার করুন</a><a href="tel:<?php echo $supportPhoneRaw; ?>" class="text-xs font-bold text-gray-800 hover:text-green-600"><i class="fa-solid fa-phone text-green-600"></i> <?php echo $supportPhone; ?></a></div></div>

  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3500, disableOnInteraction: false }, spaceBetween: 10, slidesPerView: 1.2, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } }, pagination: { el: '.reviewSlider .swiper-pagination', clickable: true } });
    const lightbox = GLightbox({ touchNavigation: true, loop: true });
    function selectOfferPackage(pid) {
      if (!pid) return; const r = document.querySelector(`input[name="package"][value="${pid}"]`);
      if (r) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
      if (window.ttq && typeof window.ttq.track === 'function') {
        window.ttq.track('InitiateCheckout', { content_id: String(pid), content_type: 'product', currency: 'BDT' });
      }
      const f = document.getElementById('order-form') || document.getElementById('checkout');
      if (f) f.scrollIntoView({ behavior: 'smooth' });
    }
    const sBar = document.getElementById("stickyBar"), oBtn = document.getElementById("orderNowBtn"), chkEl = document.getElementById("checkout");
    if (oBtn && chkEl) oBtn.addEventListener("click", (e) => { e.preventDefault(); chkEl.scrollIntoView({ behavior: "smooth" }); });
    if (chkEl && sBar) window.addEventListener("scroll", () => { const rect = chkEl.getBoundingClientRect(); sBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0); });
  </script>
</body>
</html>
