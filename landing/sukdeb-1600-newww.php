<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';


$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');
// Checkout profile is resolved below with a tenant 3 gate (fail-closed).
function img_url($name) { return '/../storage/uploads/media/' . $name; }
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
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>নবজাতক এক্সক্লুসিভ কম্বো - অবিশ্বাস্য অফার ১৬০০৳</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800;900&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>
    :root { --primary: #0891B2; --primary-dark: #164E63; --accent: #E11D48; --accent-hover: #BE185D; --highlight: #F59E0B; --dark: #0F172A; }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #F8FAFC; color: var(--dark); } .font-heading { font-family: 'Anek Bangla', sans-serif; }
    .text-primary { color: var(--primary); } .bg-primary { background-color: var(--primary); } .border-primary { border-color: var(--primary); }
    .text-accent { color: var(--accent); } .bg-accent { background-color: var(--accent); } .text-highlight { color: var(--highlight); } .bg-highlight { background-color: var(--highlight); }
    .btn-pulse { background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%); box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.5); animation: pulse-glow 2s infinite; }
    @keyframes pulse-glow { 0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.5); } 70% { box-shadow: 0 0 0 15px rgba(225, 29, 72, 0); } 100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); } }
    .hero-bg { background: linear-gradient(135deg, #ECFEFF 0%, #FDF2F8 100%); position: relative; }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s ease-out; } .reveal.active { opacity: 1; transform: translateY(0); }
    .img-zoom { transition: transform 0.5s ease; } .img-zoom:hover { transform: scale(1.05); }
  </style>
</head>
<body class="text-dark antialiased overflow-x-hidden">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  <a href="https://wa.me/8801344054883" target="_blank" class="fixed bottom-24 md:bottom-10 right-4 z-[9999] hover:scale-110 transition-transform duration-300" aria-label="WhatsApp Contact"><div class="w-16 h-16 bg-[#25D366] rounded-full shadow-[0_10px_30px_rgba(37,211,102,0.4)] flex items-center justify-center text-white text-4xl animate-bounce"><i class="fa-brands fa-whatsapp"></i></div></a>
  <div class="bg-primaryDark text-white text-center py-3 px-4 text-sm md:text-base font-bold flex items-center justify-center gap-3 shadow-md"><span class="flex h-3 w-3 rounded-full bg-highlight animate-ping"></span><span class="text-highlight"><i class="fa-solid fa-gift"></i></span> ধামাকা অফার: <?= htmlspecialchars($t3DeliveryText) ?>!</div>
  <header class="hero-bg pt-12 pb-24 overflow-hidden">
    <div class="absolute top-0 right-0 w-64 h-64 bg-pink-300 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-pulse"></div>
    <div class="absolute bottom-0 left-0 w-72 h-72 bg-cyan-300 rounded-full mix-blend-multiply filter blur-3xl opacity-50 animate-pulse"></div>
    <div class="container mx-auto px-6 relative z-10">
      <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-3/5 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-accent/10 text-accent font-extrabold text-sm uppercase mb-6 border-2 border-accent/20 tracking-wide">🔥 হট সেলিং আইটেম</div>
          <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-dark leading-[1.2] mb-6 font-heading">আপনার সোনামণির জন্য <br/><span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-cyan-500">স্পেশাল</span> <span class="text-accent">এক্সক্লুসিভ কম্বো!</span></h1>
          <p class="text-lg md:text-xl text-slate-700 mb-10 leading-relaxed max-w-xl mx-auto lg:mx-0 font-medium">১০০% সুতি কাপড়ের তৈরি, যা আপনার বাচ্চার কোমল ত্বকের জন্য সম্পূর্ণ নিরাপদ। আলাদা কেনার ঝামেলা বাদ দিন, এক প্যাকেজেই সব!</p>
          <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-8 bg-white/60 p-4 rounded-3xl backdrop-blur-sm border border-white shadow-xl inline-flex w-full sm:w-auto">
             <div class="text-center sm:text-left">
                <p class="text-slate-500 font-bold line-through text-xl">২৪০০৳</p>
                <p class="text-4xl font-black text-accent tracking-tight drop-shadow-md">১৬০০৳</p>
                <p class="text-sm font-black text-primary bg-primary/10 px-2 py-1 rounded mt-1 inline-block"><?= htmlspecialchars($t3DeliveryShort) ?></p>
             </div>
             <a href="#checkout" class="btn-pulse text-white text-xl font-black px-10 py-5 rounded-[20px] flex items-center gap-3 w-full sm:w-auto justify-center group">অর্ডার করুন <i class="fa-solid fa-cart-shopping group-hover:translate-x-1 transition-transform"></i></a>
          </div>
        </div>
        <div class="w-full lg:w-2/5 relative">
           <div class="relative rounded-[32px] p-2 bg-gradient-to-tr from-accent to-primary shadow-[0_20px_50px_rgba(8,145,178,0.3)] animate__animated animate__zoomIn">
               <img src="<?php echo img_url('media_20260725_172126_4f8522ae.jpeg'); ?>" alt="Hero Package" class="w-full h-auto rounded-[24px] border-4 border-white">
           </div>
        </div>
      </div>
    </div>
  </header>

  <?php require __DIR__ . '/components/sukdeb_combo_features_section.php'; ?>

  <!-- Testimonial Section -->
  <section class="py-20 bg-accent text-white relative overflow-hidden">
      <i class="fa-solid fa-quote-left absolute top-10 left-10 text-9xl text-white/10"></i>
      <div class="container mx-auto px-6 text-center relative z-10 reveal">
          <div class="flex justify-center gap-2 text-highlight text-3xl mb-6">
              <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
          </div>
          <h3 class="text-3xl md:text-5xl font-black mb-8 font-heading leading-tight max-w-4xl mx-auto">"এক প্যাকেজেই আমার বাচ্চার সব প্রয়োজন মিটে গেছে! কাপড়গুলো অবিশ্বাস্য নরম।"</h3>
          <p class="text-xl font-bold bg-white/20 inline-block px-6 py-2 rounded-full border border-white/30 backdrop-blur-sm">
              ✅ ১০০% ভেরিফাইড কাস্টমার রিভিউ
          </p>
      </div>
  </section>

  <!-- Checkout Section -->
  <section id="checkout" class="py-24 bg-slate-50">
      <div class="container mx-auto px-6">
          <div class="max-w-4xl mx-auto">
              <div class="text-center mb-12 reveal">
                  <span class="bg-primary/10 text-primary font-black px-4 py-1 rounded-full text-sm mb-4 inline-block">ফাইনাল স্টেপ</span>
                  <h2 class="text-3xl md:text-5xl font-heading font-black text-dark mb-4">অর্ডার কনফার্ম করুন</h2>
                  <p class="text-slate-500 font-medium text-lg">নিচের ফর্মে আপনার সঠিক তথ্য দিন, আমরাই কল করে কনফার্ম করবো.</p>
              </div>
              <div class="bg-white p-6 md:p-12 rounded-[40px] shadow-[0_20px_50px_rgba(0,0,0,0.1)] border border-slate-200 relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-primary to-accent"></div>
                <?php
                  if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                      require __DIR__ . '/../includes/sections/checkout_section.php';
                  } else {
                      echo '<div class="text-center p-12 bg-red-50 text-red-600 rounded-3xl">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>';
                  }
                ?>
              </div>
              <div class="mt-12 text-center">
                  <p class="text-slate-500 font-bold mb-4">যেকোনো প্রয়োজনে সরাসরি কল করুন:</p>
                  <a href="tel:01344054883" class="inline-flex items-center gap-4 bg-primary text-white border-4 border-primary/20 px-10 py-5 rounded-full shadow-2xl font-black text-xl hover:bg-primaryDark transition-colors group">
                      <i class="fa-solid fa-phone-volume group-hover:animate-shake"></i> 01344-054883
                  </a>
              </div>
          </div>
      </div>
  </section>

  <!-- Sticky Mobile Bottom Bar -->
  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-dark text-white shadow-[0_-10px_30px_rgba(0,0,0,0.2)] z-50 px-6 py-4 md:hidden flex items-center justify-between transition-transform duration-300 transform translate-y-full border-t border-slate-800">
      <div>
          <p class="text-2xl font-black text-white">১৬০০৳ <span class="text-sm text-slate-400 line-through ml-1 font-normal">২৪০০৳</span></p>
          <p class="text-xs font-black text-highlight animate-pulse"><i class="fa-solid fa-truck-fast"></i> <?= htmlspecialchars($t3DeliveryShort) ?>!</p>
      </div>
      <a href="#checkout" class="btn-pulse text-white px-8 py-3.5 rounded-2xl font-black text-sm shadow-xl flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <footer class="bg-slate-900 text-slate-400 py-8 text-center"><p class="text-sm font-medium">&copy; <?= date('Y') ?> JS Kids Mart. All rights reserved.</p><p style="text-align:center;padding:8px 16px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></p>
</footer>
  <script>
    const observer = new IntersectionObserver((es)=>{ es.forEach(e=>{ if(e.isIntersecting) e.target.classList.add('active'); }); }, {threshold: 0.1});
    document.querySelectorAll('.reveal').forEach(el=>observer.observe(el));
    const sb = document.getElementById('sticky-bar'), cs = document.getElementById('checkout');
    window.addEventListener('scroll', ()=>{ if(sb && cs) { const r = cs.getBoundingClientRect(); sb.style.transform = (window.scrollY > 300 && !(r.top <= window.innerHeight && r.bottom >= 0)) ? 'translateY(0)' : 'translateY(100%)'; } });
  </script>
</body>
</html>
