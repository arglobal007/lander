<?php ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';


$pdo = baby_katha_db(); 
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');
// Checkout profile is resolved below with a tenant 3 gate (fail-closed).

function img_url($name) {
    return '/../storage/uploads/media/' . $name;
}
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
  <title>১৫ পিসের নবজাতক কম্বো - অবিশ্বাস্য অফার ১৬০০৳</title>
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
    .border-primary\/20 { border-color: rgba(8, 145, 178, 0.2); } .bg-primary\/10 { background-color: rgba(8, 145, 178, 0.1); } .bg-primary\/20 { background-color: rgba(8, 145, 178, 0.2); }
    .from-primary\/20 { --tw-gradient-from: rgba(8, 145, 178, 0.2) var(--tw-gradient-from-position); --tw-gradient-to: rgba(8, 145, 178, 0) var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .text-primaryDark { color: var(--primary-dark); } .bg-primaryDark { background-color: var(--primary-dark); } .text-accent { color: var(--accent); } .bg-accent { background-color: var(--accent); } .border-accent { border-color: var(--accent); } .hover\:bg-accentHover:hover { background-color: var(--accent-hover); } .bg-highlight { background-color: var(--highlight); } .text-highlight { color: var(--highlight); } .text-dark { color: var(--dark); } .bg-dark { background-color: var(--dark); }
    .pop-card { background: white; border-radius: 24px; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); border: 2px solid transparent; box-shadow: 0 10px 25px rgba(8, 145, 178, 0.08); }
    .pop-card:hover { transform: translateY(-8px) scale(1.02); border-color: #E11D48; box-shadow: 0 20px 40px rgba(225, 29, 72, 0.2); }
    .btn-pulse { background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%); box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.5); animation: pulse-glow 2s infinite; }
    .btn-pulse:hover { background: linear-gradient(135deg, #E11D48 0%, #BE185D 100%); }
    @keyframes pulse-glow { 0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.5); } 70% { box-shadow: 0 0 0 15px rgba(225, 29, 72, 0); } 100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); } }
    .hero-bg { background: linear-gradient(135deg, #ECFEFF 0%, #FDF2F8 100%); position: relative; }
    .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s ease-out; } .reveal.active { opacity: 1; transform: translateY(0); }
  </style>
</head>
<body class="text-dark antialiased selection:bg-rose-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>
  <div class="bg-dark text-white text-center py-2 px-4 text-xs md:text-sm font-bold flex items-center justify-center gap-2">
    <span class="inline-block w-2 h-2 rounded-full bg-accent animate-ping"></span>
    <span>🔥 ধামাকা অফার: আজকের অর্ডারে <?= htmlspecialchars($t3DeliveryText) ?>! স্টক সীমিত।</span>
  </div>
  <header class="hero-bg pt-12 pb-20 border-b border-cyan-100/50">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="flex flex-col lg:flex-row items-center gap-12">
        <div class="w-full lg:w-3/5 text-center lg:text-left">
          <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white text-primary font-black text-xs md:text-sm mb-6 shadow-sm border border-cyan-100">
              <i class="fa-solid fa-crown text-highlight"></i> প্রিমিয়াম মেগা বেবি কম্বো প্যাকেজ
          </div>
          
          <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-dark leading-tight mb-6 font-heading">
            নবজাতক সোনামণির জন্য <br/>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-accent">১৫ পিসের সেরা রাজকীয় সেট!</span>
          </h1>
          
          <p class="text-base md:text-lg text-slate-600 mb-8 font-medium leading-relaxed">
            ১০০% প্রিমিয়াম কটন, নরম ও আরামদায়ক। বাচ্চার ত্বকে কোনো র‍্যাশ বা অস্বস্তি হবে না। এক প্যাকেজেই বাচ্চার প্রয়োজনীয় সব কিছু!
          </p>
          
          <div class="bg-white p-6 rounded-3xl shadow-xl inline-flex flex-col sm:flex-row items-center gap-8 border border-cyan-50">
             <div class="text-center sm:text-left">
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl md:text-4xl font-black text-accent font-heading">১৬০০৳</span>
                    <span class="text-slate-400 line-through text-lg font-bold">২৪০০৳</span>
                </div>
                <div class="text-xs font-black text-primary uppercase tracking-wider mt-1 bg-cyan-50 px-2.5 py-1 rounded-md inline-block">
                    ৮০০৳ সেভ + <?= htmlspecialchars($t3DeliveryShort) ?>!
                </div>
             </div>
             
             <a href="#checkout" class="btn-pulse text-white text-lg font-black px-8 py-4 rounded-2xl flex items-center gap-3 w-full sm:w-auto justify-center">
               অর্ডার করুন <i class="fa-solid fa-cart-shopping"></i>
             </a>
          </div>
        </div>
        
        <div class="w-full lg:w-2/5">
           <div class="relative group">
               <div class="p-3 bg-white rounded-3xl shadow-2xl border-4 border-white transform lg:rotate-1 hover:rotate-0 transition duration-500">
                   <img src="<?php echo img_url('media_20260725_172126_4f8522ae.jpeg'); ?>" class="w-full h-auto rounded-2xl">
               </div>
               <div class="absolute -top-4 -right-4 bg-accent text-white h-20 w-20 rounded-full flex flex-col items-center justify-center font-black shadow-lg border-2 border-white animate-bounce">
                   <span class="text-[10px] uppercase">সেভ</span>
                   <span class="text-lg">৮০০৳</span>
               </div>
           </div>
        </div>
      </div>
    </div>
  </header>

  <?php require __DIR__ . '/components/sukdeb_katha_package_section.php'; ?>


  <section id="checkout" class="py-16 bg-white relative">
      <div class="container mx-auto px-4 max-w-4xl">
          <div class="text-center mb-10 reveal">
              <span class="text-primary font-black text-sm uppercase tracking-wider">অর্ডার ফর্ম</span>
              <h2 class="text-3xl md:text-4xl font-heading font-black text-dark mt-2 mb-4">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন</h2>
              <p class="text-slate-500 text-sm font-semibold">ডেলিভারি ম্যানের সামনে দেখে চেক করে মূল্য পরিশোধ করবেন।</p>
          </div>
          
          <div class="bg-white p-6 md:p-10 rounded-3xl shadow-2xl border border-cyan-100">
            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-2xl font-black">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>';
              }
            ?>
          </div>
          
          <div class="mt-8 text-center">
              <p class="text-slate-500 font-bold mb-3 text-sm">সরাসরি ফোনে অর্ডার করতে কল করুন:</p>
              <a href="tel:01341004204" class="inline-flex items-center gap-3 bg-dark text-white px-8 py-3.5 rounded-full text-lg font-black shadow-xl hover:bg-black transition">
                  <i class="fa-solid fa-phone-volume text-accent animate-pulse"></i> 01341-004204
              </a>
          </div>
      </div>
  </section>

  <a href="https://wa.me/8801344054883" target="_blank" class="fixed bottom-20 md:bottom-8 right-5 z-40">
      <div class="w-14 h-14 bg-[#25D366] rounded-full shadow-2xl flex items-center justify-center text-white text-3xl hover:scale-110 transition">
          <i class="fa-brands fa-whatsapp"></i>
      </div>
  </a>

  <div id="sticky-bar" class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-3 md:hidden flex items-center justify-between z-50 shadow-2xl transition-transform duration-300">
      <div>
          <div class="text-xl font-black text-accent font-heading leading-tight">১৬০০৳</div>
          <p class="text-xs font-black text-highlight animate-pulse"><i class="fa-solid fa-truck-fast"></i> <?= htmlspecialchars($t3DeliveryShort) ?>!</p>
      </div>
      <a href="#checkout" class="btn-pulse text-white px-8 py-3.5 rounded-2xl font-black text-sm shadow-xl flex items-center gap-2">
          অর্ডার করুন <i class="fa-solid fa-arrow-right"></i>
      </a>
  </div>

  <footer class="bg-slate-900 text-slate-400 py-12 text-center">
      <p class="text-sm font-medium">&copy; <?= date('Y') ?> JS Kids Mart. All rights reserved.</p>
  <p style="text-align:center;padding:8px 16px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></p>
</footer>

  <script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('active'); });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

    const stickyBar = document.getElementById('sticky-bar');
    const checkoutSec = document.getElementById('checkout');
    window.addEventListener('scroll', () => {
        if (!stickyBar || !checkoutSec) return;
        if (window.scrollY > 300) {
            const rect = checkoutSec.getBoundingClientRect();
            stickyBar.style.transform = (rect.top <= window.innerHeight && rect.bottom >= 0) ? 'translateY(100%)' : 'translateY(0)';
        } else {
            stickyBar.style.transform = 'translateY(100%)';
        }
    });
  </script>
</body>
</html>