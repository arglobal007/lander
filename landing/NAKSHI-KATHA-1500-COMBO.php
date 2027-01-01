<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db(); 
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ? AND tenant_id = 3");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.tenant_id = 3 AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
        $checkoutProfile['source_filename'] = $current_page_filename;
        $checkoutProfile['page_filename'] = $current_page_filename;
    }
}

if (!function_exists('katha_combo_img_url')) {
    function katha_combo_img_url($name) {
        global $assetBase;
        return $assetBase . '/storage/uploads/media/' . $name;
    }
}
function img_url($name) { return katha_combo_img_url($name); }

$reviewImages = [
    'media_20260928_023936_d32e26b2.jpeg', 'media_20260928_023941_a2234c86.jpeg',
    'media_20260928_023945_f8dae11c.jpeg', 'media_20260928_023949_de3c189f.jpeg',
    'media_20260928_023954_2f7c3084.jpeg'
];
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>১০ পিস প্রিমিয়াম সুতি কাঁথা কম্বো - <?= htmlspecialchars($t3DeliveryShort) ?>!</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
  <script>
    tailwind.config = { theme: { extend: { fontFamily: { sans: ['Noto Sans Bengali', 'sans-serif'] }, colors: { brand: '#16A34A', brandDark: '#15803D', brandLight: '#DCFCE7', accent: '#F43F5E', dark: '#1E293B', surface: '#F8FAFC' } } } };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" />
  <style>
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; overflow-x: hidden; }
    .soft-shadow { box-shadow: 0 15px 40px -10px rgba(0, 0, 0, 0.05); }
    .btn-cta { background: linear-gradient(135deg, #16A34A 0%, #15803D 100%); box-shadow: 0 10px 25px -5px rgba(22, 163, 74, 0.4); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
    .btn-cta:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 15px 35px -5px rgba(22, 163, 74, 0.5); }
    .img-natural { border-radius: 1.5rem; padding: 0.5rem; background-color: #ffffff; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.08); border: 1px solid #f1f5f9; display: block; }
    .img-natural img { width: 100%; height: auto; border-radius: 1rem; display: block; object-fit: contain; }
    .check-list li { position: relative; padding-left: 2.5rem; margin-bottom: 1rem; color: #334155; font-weight: 600; font-size: 1.1rem; line-height: 1.6; }
    .check-list li::before { content: '\f058'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; left: 0; top: 2px; color: #16A34A; font-size: 1.4rem; background: #DCFCE7; border-radius: 50%; }
  </style>
</head>
<body class="text-dark antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Alert Bar -->
  <div class="bg-brandDark text-white text-center py-3 px-4 text-sm font-bold z-50 shadow-md sticky top-0"><span class="flex items-center justify-center gap-2 tracking-widest"><i class="fa-solid fa-gift text-yellow-300 animate-pulse"></i> ধামাকা অফার: ১০ পিসের প্যাকেজে <?= htmlspecialchars($t3DeliveryText) ?>!</span></div>

  <!-- SECTION 1: HERO -->
  <section class="pt-8 pb-16 bg-white relative">
      <div class="absolute top-0 right-0 w-96 h-96 bg-brandLight/40 rounded-full blur-3xl -z-10 transform translate-x-1/2 -translate-y-1/2"></div>
      <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
          <div class="img-natural max-w-2xl mx-auto mb-10 relative group">
              <img src="<?= img_url('media_20260925_194123_53f25355.jpeg'); ?>" alt="10 Pcs Kantha Package">
              <div class="absolute top-4 right-4 bg-accent text-white px-4 py-1.5 rounded-full text-sm font-black shadow-lg animate-pulse">১০ পিসের প্যাকেজ</div>
          </div>
          <div class="inline-flex items-center gap-2 bg-brandLight text-brandDark px-5 py-2 rounded-full text-xs font-bold mb-6 border border-green-200 shadow-sm">
              <i class="fa-solid fa-baby"></i> ১০০% সফট ও আরামদায়ক সুতি কাপড়
          </div>
          <h1 class="text-3xl md:text-5xl font-black text-dark leading-tight mb-6">
              বারবার কাঁথা ধোয়া ও শুকানোর ঝামেলা থেকে <span class="text-brand">চিরতরে মুক্তি!</span>
          </h1>
          <p class="text-slate-600 text-lg md:text-xl font-medium mb-8 leading-relaxed max-w-2xl mx-auto">
              নবজাতকের প্রশান্তির ঘুমের জন্য নিয়ে এলাম ১০ পিস প্রিমিয়াম সুতি নকশী কাঁথার বিশাল প্যাকেজ। সাইজ: ৩২/২২ ইঞ্চি।
          </p>
          <div class="bg-surface border border-slate-200 rounded-[2rem] p-6 max-w-sm mx-auto mb-10 shadow-sm">
              <p class="text-slate-400 line-through text-lg font-bold mb-1">রেগুলার মূল্য: ২৫০০৳</p>
              <div class="text-5xl font-black text-brand mb-2">১৫০০৳</div>
              <p class="text-sm font-bold text-slate-500 uppercase tracking-widest flex justify-center items-center gap-2">
                  <i class="fa-solid fa-truck"></i> <?= htmlspecialchars($t3DeliveryShort) ?>
              </p>
          </div>
          <a href="#checkout" class="btn-cta inline-flex items-center justify-center gap-3 w-full sm:w-auto text-white text-xl md:text-2xl font-black px-12 py-5 rounded-full">
              <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
          </a>
      </div>
  </section>

  <!-- SECTION 2 & 3: BENEFITS & DURABILITY SHOWCASE -->
  <?php require __DIR__ . '/components/nakshi_combo_features_section.php'; ?>

  <!-- SECTION 4: REVIEWS -->
  <section class="py-20 bg-brandLight/20 border-t border-green-100 relative overflow-hidden">
      <div class="absolute top-1/2 left-0 w-[30rem] h-[30rem] bg-white rounded-full blur-[80px] pointer-events-none transform -translate-y-1/2 -translate-x-1/2"></div>
      <div class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10">
          <div class="text-center mb-12 max-w-3xl mx-auto">
              <span class="text-brandDark tracking-widest uppercase font-black text-sm mb-2 block">Customer Satisfaction</span>
              <h2 class="text-3xl md:text-5xl font-black mb-4 text-dark">আমাদের কাস্টমার রিভিউ</h2>
              <p class="text-lg text-slate-600 font-medium">হাজারো মায়ের আস্থার প্রতীক আমাদের এই কাঁথা প্যাকেজ। যারা কিনেছেন, তারা কতটা সন্তুষ্ট তা নিজেরাই দেখে নিন।</p>
          </div>
          <div class="swiper reviewSlider px-4 pb-12">
              <div class="swiper-wrapper">
                  <?php foreach ($reviewImages as $idx => $imgName): $imgUrl = img_url($imgName); ?>
                  <div class="swiper-slide"><div class="bg-white rounded-[2rem] p-4 soft-shadow border border-slate-100 group"><a href="<?= htmlspecialchars($imgUrl); ?>" class="glightbox block relative overflow-hidden rounded-[1.5rem] bg-slate-50" data-gallery="reviews"><img src="<?= htmlspecialchars($imgUrl); ?>" alt="Customer Review <?= $idx + 1; ?>" class="w-full h-[400px] object-contain transform group-hover:scale-105 transition duration-500"><div class="absolute inset-0 bg-brand/10 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center backdrop-blur-[2px]"><div class="bg-white text-brand w-14 h-14 rounded-full flex items-center justify-center text-xl shadow-lg"><i class="fa-solid fa-magnifying-glass-plus"></i></div></div></a><div class="mt-5 text-center pb-2"><div class="flex justify-center gap-1 text-gold text-lg mb-2 text-amber-400"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></div><p class="font-bold text-dark text-lg">ভেরিফায়েড কাস্টমার</p><p class="text-sm text-slate-500">ফেইসবুক রিভিউ</p></div></div></div>
                  <?php endforeach; ?>
              </div>
              <div class="swiper-pagination mt-4"></div>
          </div>
      </div>
  </section>

  <!-- SECTION 5: CHECKOUT -->
  <section id="checkout" class="py-20 bg-white relative border-t border-slate-100">
      <div class="max-w-4xl mx-auto px-4 sm:px-6">
          <div class="grid grid-cols-2 gap-4 md:gap-6 mb-16">
              <div class="img-natural"><img src="<?= img_url('media_20260925_194150_69781a46.jpeg'); ?>" alt="Baby Kantha Final 1"></div>
              <div class="img-natural"><img src="<?= img_url('media_20260925_194128_75d7a9af.jpeg'); ?>" alt="Baby Kantha Final 2"></div>
          </div>
          <div class="text-center mb-10">
              <h2 class="text-3xl md:text-5xl font-black text-dark mb-4">অর্ডার কনফার্ম করুন</h2>
              <p class="text-lg text-slate-500 font-medium">নিচের ফর্মে আপনার নাম, ঠিকানা ও মোবাইল নাম্বার লিখে অর্ডার সাবমিট করুন।</p>
          </div>
          <div class="bg-white p-6 md:p-12 rounded-[2.5rem] soft-shadow border border-slate-100 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-80 h-80 bg-brandLight/40 rounded-full blur-3xl -z-10 transform translate-x-1/3 -translate-y-1/3"></div>
            <div class="text-center mb-8">
                <div class="bg-brand text-white px-8 py-3 rounded-full text-base md:text-lg font-black inline-flex items-center justify-center gap-3 shadow-lg">
                    <i class="fa-solid fa-gift text-xl text-yellow-300 animate-pulse"></i> স্পেশাল মেগা অফার: <?= htmlspecialchars($t3DeliveryText) ?>!
                </div>
            </div>
            <?php if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])): require __DIR__ . '/../includes/sections/checkout_section.php'; else: echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-2xl font-black border border-red-100 text-xl">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>'; endif; ?>
          </div>
          <div class="mt-16 text-center">
              <p class="text-slate-500 font-bold mb-4 uppercase tracking-widest text-sm">যেকোনো প্রয়োজনে সরাসরি কল করুন</p>
              <a href="tel:01344054883" class="inline-flex items-center gap-4 bg-surface border border-slate-200 text-dark px-10 py-5 rounded-full text-2xl font-black hover:bg-slate-100 transition shadow-sm"><i class="fa-solid fa-phone-volume text-brand animate-pulse"></i> 01344-054883</a>
          </div>
      </div>
  </section>

  <!-- Mobile Sticky Bottom Bar -->
  <div class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-3 md:hidden flex items-center justify-between z-[100] shadow-[0_-10px_20px_rgba(0,0,0,0.05)] pb-safe">
      <div class="pl-2"><div class="text-[11px] font-black text-brand uppercase tracking-widest"><?= htmlspecialchars($t3DeliveryShort) ?></div><div class="text-2xl font-black text-dark leading-none mt-0.5">১৫০০৳</div></div>
      <a href="#checkout" class="btn-cta text-white px-8 py-3.5 rounded-xl font-black text-sm shadow-md flex items-center gap-2">অর্ডার করুন <i class="fa-solid fa-arrow-right"></i></a>
  </div>

  <!-- Footer -->
  <footer class="bg-slate-50 text-slate-500 py-12 text-center text-sm mb-16 md:mb-0 border-t border-slate-200">
      <div class="container mx-auto px-6">
          <h2 class="text-xl md:text-2xl font-black mb-6 text-dark">সোনামণির জন্য সেরা জিনিসটাই বেছে নিন! 🥰</h2>
          <div class="flex flex-wrap items-center justify-center gap-4 mb-8"><span class="bg-white px-5 py-2.5 rounded-xl font-bold text-dark border border-slate-200 shadow-sm flex items-center gap-2"><i class="fa-solid fa-money-bill-wave text-brand"></i> ক্যাশ অন ডেলিভারি</span> <span class="bg-white px-5 py-2.5 rounded-xl font-bold text-dark border border-slate-200 shadow-sm flex items-center gap-2"><i class="fa-solid fa-shield-halved text-brand"></i> ১০০% নিরাপদ শপিং</span></div>
          <p class="font-bold pt-6 border-t border-slate-200 max-w-md mx-auto text-slate-400">© <?= date('Y') ?> JS Kids Mart - All Rights Reserved.</p>
      </div>
  <p style="text-align:center;padding:8px 16px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></p>
</footer>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
  <script>
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) { e.preventDefault(); const target = document.querySelector(this.getAttribute('href')); if (target) target.scrollIntoView({ behavior: 'smooth' }); });
    });
    new Swiper('.reviewSlider', { loop: true, autoplay: { delay: 3000, disableOnInteraction: false }, spaceBetween: 16, slidesPerView: 1.1, centeredSlides: true, breakpoints: { 640: { slidesPerView: 2.2, spaceBetween: 24, centeredSlides: false }, 1024: { slidesPerView: 3.2, spaceBetween: 30, centeredSlides: false } }, pagination: { el: '.swiper-pagination', clickable: true, dynamicBullets: true } });
    const lightbox = GLightbox({ touchNavigation: true, loop: true, autoplayVideos: true, zoomable: true });
  </script>
</body>
</html>
<?php ob_end_flush(); ?>