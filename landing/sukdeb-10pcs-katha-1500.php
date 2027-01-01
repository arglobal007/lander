<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/jskids_image_helper.php';
$GLOBALS['kb_head_has_fa_and_hind'] = true; // head already loads FA + Hind; checkout_section must not duplicate (round 2)
$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$t3Settings = baby_katha_general_settings(3);
$supportPhone = !empty($t3Settings['support_phone']) ? $t3Settings['support_phone'] : '01344054883';
$supportWhatsApp = !empty($t3Settings['support_whatsapp']) ? $t3Settings['support_whatsapp'] : $supportPhone;
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
$supportWhatsAppRaw = preg_replace('/[^0-9]/', '', $supportWhatsApp);
?>
<?php

// JS Kids Mart (tenant 3) checkout profile: tenant-gated, fail-closed.
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();
$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ? AND tenant_id = 3");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.tenant_id = 3 AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<?php
// JS Kids Mart (tenant 3): fail-closed gate. A profile/product from another
// tenant must never render a checkout form here; show the call numbers instead.
if (!empty($checkoutProfile) && (int)($checkoutProfile['tenant_id'] ?? 0) !== 3) { $checkoutProfile = null; }
if (!empty($checkoutProfile['products'])) {
    $checkoutProfile['products'] = array_values(array_filter($checkoutProfile['products'], static function ($p) { return !isset($p['tenant_id']) || (int)$p['tenant_id'] === 3; }));
    if (empty($checkoutProfile['products'])) { $checkoutProfile = null; }
}
if (!empty($checkoutProfile)) {
    $checkoutProfile['source_filename'] = $checkoutProfile['source_filename'] ?? $current_page_filename;
    $checkoutProfile['page_filename'] = $checkoutProfile['page_filename'] ?? $current_page_filename;
    if (!empty($checkoutProfile['products'])) {
        // Smallest / advertised pack first, so it is the pre-selected default.
        usort($checkoutProfile['products'], static function ($a, $b) { return (float)($a['price'] ?? 0) <=> (float)($b['price'] ?? 0); });
    }
}
$t3CheckoutReady = !empty($checkoutProfile) && !empty($checkoutProfile['products']);
$t3DeliveryInside = $t3CheckoutReady ? (int)round((float)($checkoutProfile['delivery_charge_inside'] ?? 0)) : 0;
$t3DeliveryOutside = $t3CheckoutReady ? (int)round((float)($checkoutProfile['delivery_charge_outside'] ?? 0)) : 0;
$t3FreeDelivery = $t3CheckoutReady && (!empty($checkoutProfile['is_free_delivery']) || ($t3DeliveryInside === 0 && $t3DeliveryOutside === 0));
// Delivery wording always comes from the checkout profile, so page text and form charge match.
$t3DeliveryText = !$t3CheckoutReady
    ? 'ডেলিভারি চার্জ জানতে কল করুন 01344054883, 01341004204'
    : ($t3FreeDelivery ? 'সারাদেশে সম্পূর্ণ ফ্রি ডেলিভারি' : 'ডেলিভারি চার্জ: ঢাকা ' . $t3DeliveryInside . '৳ | ঢাকার বাইরে ' . $t3DeliveryOutside . '৳');
$t3DeliveryShort = !$t3CheckoutReady
    ? 'ডেলিভারি চার্জ অর্ডার ফর্মে দেখুন'
    : ($t3FreeDelivery ? 'ফ্রি ডেলিভারি' : 'ডেলিভারি ঢাকা ' . $t3DeliveryInside . '৳ | বাইরে ' . $t3DeliveryOutside . '৳');
// JS Kids Mart hotlines are fixed: both numbers shown, WhatsApp on the first.
if (isset($supportPhone)) { $supportPhone = '01344054883'; $supportPhoneRaw = '01344054883'; }
if (isset($supportWhatsApp)) { $supportWhatsApp = '01344054883'; $supportWhatsAppRaw = '8801344054883'; }
if (isset($altPhone)) { $altPhone = '01341004204'; $altPhoneRaw = '01341004204'; }
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="JS Kids Mart — ১০ পিস বেবি নকশী কাঁথা ও ১টি ক্যাপ টাওয়েল ফ্রি, মাত্র ১৫০০ টাকা। সারা দেশে ক্যাশ অন ডেলিভারি।">
  <title>১০ পিস বেবি নকশী কাঁথা (ক্যাপ টাওয়েল ফ্রী) মাত্র ১৫০০৳ | JS Kids Mart</title>
  
  <?php $jskidsHeroSrcset = jskids_img_srcset('storage/uploads/media/katha_10pcs_hero_banner.jpg', [480, 640, 800]); ?><link rel="preload" as="image" href="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/katha_10pcs_hero_banner.jpg', 640)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> imagesrcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" imagesizes="(max-width: 1023px) calc(100vw - 32px), 560px"<?php endif; ?> fetchpriority="high" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer fetchpriority="low"></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" /><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin><link rel="preconnect" href="https://connect.facebook.net" crossorigin><link rel="preconnect" href="https://www.googletagmanager.com"><link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" media="print" onload="this.media='all'"/><noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/></noscript>

  <style>
    :root {
      --brand: #16A34A; --brand-dark: #15803D; --brand-light: #DCFCE7; 
      --text-main: #111827; --text-muted: #4B5563;
    }
    html, body { width: 100%; margin: 0; padding: 0; }
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F3F4F6; color: var(--text-main); -webkit-font-smoothing: antialiased; }
    .main-wrapper { overflow-x: hidden; width: 100%; position: relative; }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s all cubic-bezier(0.5, 0, 1); }
    .reveal.active { opacity: 1; transform: translateY(0); }
    .btn-main {
      background-color: var(--brand); color: white; transition: all 0.3s ease;
      box-shadow: 0 4px 6px -1px rgba(22, 163, 74, 0.3), 0 2px 4px -1px rgba(22, 163, 74, 0.06);
    }
    .btn-main:hover {
      background-color: var(--brand-dark); transform: translateY(-2px);
      box-shadow: 0 10px 15px -3px rgba(22, 163, 74, 0.4), 0 4px 6px -2px rgba(22, 163, 74, 0.1);
    }
    .feature-box {
      background: white; border-radius: 12px; padding: 14px 18px; display: flex;
      align-items: center; gap: 14px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);
      transition: all 0.3s; border: 1px solid #F3F4F6;
    }
    .feature-box:hover { border-color: var(--brand-light); box-shadow: 0 4px 12px rgba(22, 163, 74, 0.1); transform: translateY(-2px); }
    /* Round 2: animate.css subset inline (only these two used) — late CDN
       sheet used to restart the hero animation and shift content */
    .animate__animated{animation-duration:1s;animation-fill-mode:both}@keyframes kbFadeInLeft{from{opacity:0;transform:translate3d(-100%,0,0)}to{opacity:1;transform:none}}@keyframes kbFadeInRight{from{opacity:0;transform:translate3d(100%,0,0)}to{opacity:1;transform:none}}.animate__fadeInLeft{animation-name:kbFadeInLeft}.animate__fadeInRight{animation-name:kbFadeInRight}
    /* Round 2 CLS: reserve icon width before async Font Awesome lands */
    .fa-solid,.fa-brands{display:inline-block;width:1.25em;text-align:center}
  </style>
</head>

<body class="antialiased selection:bg-green-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
<div class="main-wrapper">

  <!-- Countdown / Top Bar -->
  <div class="bg-[#16A34A] text-white py-2 px-4 sticky top-0 z-50 shadow-md">
    <div class="container mx-auto flex flex-col sm:flex-row items-center justify-center gap-3 md:gap-6">
        <div class="flex items-center gap-2 text-sm font-bold text-yellow-300">
            <i class="fa-solid fa-fire animate-pulse"></i> স্পেশাল মেগা অফার চলছে!
        </div>
    </div>
  </div>

  <!-- SECTION 1: Header / Main Hero -->
  <header class="bg-white pt-8 pb-14">
    <div class="container mx-auto px-4 max-w-6xl">
        <div class="flex flex-col lg:flex-row items-center gap-10">
            <div class="w-full lg:w-1/2 order-2 lg:order-1">
                <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.08)] border border-gray-100 p-6 md:p-8 animate__animated animate__fadeInLeft">
                    <div class="inline-block bg-[#FFFBEB] text-[#D97706] font-bold px-4 py-1.5 rounded-full text-xs mb-3 border border-[#FEF3C7]">
                        <i class="fa-solid fa-gift mr-1"></i> ১০ পিস মেগা কম্বো কালেকশন
                    </div>
                    <h1 class="text-3xl md:text-4xl font-black text-gray-900 mb-2 leading-tight">১০ পিস বেবি নকশী কাঁথা <br><span class="text-[#16A34A]">+ ১টি ক্যাপ টাওয়েল ফ্রী!</span></h1>
                    <p class="text-gray-500 font-medium mb-5">০ থেকে ২ বছর বয়সী সোনামণির সম্পূর্ণ আরাম ও সুরক্ষায়</p>
                    <div class="bg-gray-50 border border-gray-100 p-5 rounded-xl mb-6 text-center">
                        <p class="text-gray-400 font-medium text-sm line-through">রেগুলার মূল্য ২,২০০ টাকা</p>
                        <h2 class="text-4xl md:text-5xl font-black text-gray-800 my-1">অফার মূল্য: <span class="text-[#16A34A]">১৫০০৳</span></h2>
                        <div class="flex items-center justify-center gap-2 text-xs font-bold text-gray-600 mt-2 bg-emerald-50 py-1.5 px-3 rounded-lg border border-emerald-100">
                            <span><i class="fa-solid fa-truck text-[#16A34A]"></i> ঢাকা সিটি: ৮০৳</span>
                            <span>•</span>
                            <span>সারাদেশ: ১২০৳</span>
                        </div>
                    </div>
                    <a href="#checkout" class="btn-main w-full py-4 rounded-xl text-lg font-bold flex items-center justify-center gap-2 mb-4">
                        <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
                    </a>
                    <p class="text-center text-sm font-bold text-gray-600">অর্ডার বা তথ্যের জন্য কল করুন: <a href="tel:<?= htmlspecialchars($supportPhoneRaw); ?>" class="text-[#16A34A]"><?= htmlspecialchars($supportPhone); ?></a></p>
                </div>
            </div>
            <div class="w-full lg:w-1/2 order-1 lg:order-2">
                <div class="animate__animated animate__fadeInRight">
                    <img src="<?= htmlspecialchars(jskids_img_url('storage/uploads/media/katha_10pcs_hero_banner.jpg', 640)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> srcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" sizes="(max-width: 1023px) calc(100vw - 32px), 560px"<?php endif; ?> alt="১০ পিস বেবি নকশী কাঁথা" width="1024" height="768" fetchpriority="high" decoding="async" class="w-full aspect-[4/3] rounded-2xl shadow-xl object-cover border-4 border-white">
                </div>
            </div>
        </div>
    </div>
  </header>

  <!-- SECTION 2 & 3: PACKAGE DETAILS, PACKAGING & MODEL SHOWCASE -->
  <?php require __DIR__ . '/components/sukdeb_10pcs_katha_details_section.php'; ?>

  <!-- SECTION 4: Checkout Target Header -->
  <section class="pt-14 pb-6 bg-[#F9FAFB] border-t border-gray-200">
      <div class="container mx-auto px-4 max-w-4xl text-center reveal">
          <h2 class="text-2xl md:text-4xl font-heading font-black text-gray-900 mb-3">অর্ডার করতে নিচের ফর্মে তথ্য দিন</h2>
          <p class="text-gray-500 font-medium mb-6">আপনার নাম, সম্পূর্ণ ঠিকানা ও মোবাইল নম্বর লিখে 'অর্ডার কনফার্ম করুন' বাটনে ক্লিক করুন।</p>
          <div class="inline-flex items-center gap-2 bg-white px-5 py-2 rounded-full border border-gray-200 text-xs font-bold text-gray-600 shadow-sm mb-4">
              <i class="fa-solid fa-shield-heart text-[#16A34A]"></i> ১০০% ক্যাশ অন ডেলিভারি — পণ্য হাতে পেয়ে টাকা দিন
          </div>
      </div>
  </section>

  <!-- CHECKOUT TARGET ANCHOR -->
  <div id="checkout" class="w-full bg-[#F9FAFB] pb-20">
      <?php
      require_once __DIR__ . '/../includes/landing_checkout_helper.php';
      if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
        if (function_exists('baby_katha_detect_landing_theme_colors')) { $theme_colors = baby_katha_detect_landing_theme_colors(__FILE__); }
        require __DIR__ . '/../includes/sections/checkout_section.php';
      } else {
        echo '<div style="text-align:center;padding:32px 16px;font-weight:700;">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>';
      }
      ?>
  </div>

  <!-- WhatsApp Floating Button -->
  <a href="https://wa.me/8801344054883" target="_blank" class="fixed bottom-6 right-6 bg-[#25D366] text-white px-5 py-3 rounded-full shadow-lg font-bold flex items-center gap-2 hover:bg-[#128C7E] transition-colors z-50" aria-label="WhatsApp Chat">
      <i class="fa-brands fa-whatsapp text-xl"></i> চ্যাট করুন
  </a>

  <!-- Sticky Bottom CTA for Mobile -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white shadow-[0_-5px_15px_rgba(0,0,0,0.1)] z-40 px-4 py-3 md:hidden flex items-center justify-between transition-transform duration-300 translate-y-full border-t border-gray-200">
      <div class="flex flex-col">
          <span class="text-[10px] text-gray-500 font-bold">১০ পিস কাঁথা + টাওয়েল ফ্রি</span>
          <div class="flex items-center gap-1">
              <span class="text-xl font-black text-[#16A34A] leading-none">১৫০০৳</span>
              <span class="text-[10px] text-gray-400 font-medium">(+ডেলিভারি)</span>
          </div>
      </div>
      <a href="#checkout" class="btn-main px-6 py-2.5 rounded-lg font-bold text-sm flex items-center gap-2">অর্ডার করুন <i class="fa-solid fa-arrow-right"></i></a>
  </div>

</div>

<script>
  const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => { 
          if (entry.isIntersecting) entry.target.classList.add('active'); 
      });
  }, { threshold: 0.1 });
  document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

  const stickyBar = document.getElementById('sticky-bar');
  const checkoutTarget = document.getElementById('checkout');
  
  window.addEventListener('scroll', () => {
      if (!stickyBar || !checkoutTarget) return;
      const rect = checkoutTarget.getBoundingClientRect();
      const hasScrolled = window.scrollY > 300; 
      if (rect.top <= window.innerHeight || !hasScrolled) {
          stickyBar.classList.add('translate-y-full');
      } else {
          stickyBar.classList.remove('translate-y-full');
      }
  });
  window.dispatchEvent(new Event('scroll'));
</script>

<footer style="text-align:center;padding:20px 16px 96px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></footer>
</body>
</html>
