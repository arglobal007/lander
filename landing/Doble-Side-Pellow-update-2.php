<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/jskids_image_helper.php';

$pdo = baby_katha_db(); 
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();
if (!$profile_id) {
    $baseName = preg_replace('/-2(?=\.php$)/', '', $current_page_filename);
    $config_stmt->execute([$baseName]);
    $profile_id = $config_stmt->fetchColumn() ?: 37;
}

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ? AND tenant_id = 3");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.tenant_id = 3 AND p.deleted_at IS NULL ORDER BY p.price ASC");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function img_url($name) {
    global $assetBase;
    return $assetBase . '/storage/uploads/media/' . $name;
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
  <meta name="description" content="JS Kids Mart — প্রিমিয়াম বেবি ডাবল হেড শেপিং কোলবালিশ মাত্র ৮৯০ টাকা, ফ্রি ডেলিভারি। ক্যাশ অন ডেলিভারি।">
  <title>প্রিমিয়াম বেবি ডাবল হেড শেপিং কোলবালিশ | নিশ্চিন্ত ঘুম</title>
  
  <?php $jskidsHeroSrcset = jskids_img_srcset(img_url('media_20260928_021145_6c1c5bc1.jpeg'), [480, 800, 1024]); ?><link rel="preload" as="image" href="<?= htmlspecialchars(jskids_img_url(img_url('media_20260928_021145_6c1c5bc1.jpeg'), 800)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> imagesrcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" imagesizes="(max-width: 767px) 100vw, 736px"<?php endif; ?> fetchpriority="high" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" /><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" /><script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

  <!-- Precompiled Production Tailwind CSS (Zero-Runtime Compilation) -->
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" /><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

  <style>
    :root {
      --brand: #16A34A; --brand-dark: #15803D; --brand-light: #DCFCE7;
      --accent: #F43F5E; --gold: #F59E0B; --dark: #1E293B; --surface: #F8FAFC;
    }
    body { font-family: 'Noto Sans Bengali', sans-serif; background-color: #FFFFFF; color: var(--dark); overflow-x: hidden; }
    .text-brand { color: var(--brand); } .bg-brand { background-color: var(--brand); } .border-brand { border-color: var(--brand); }
    .text-brandDark { color: var(--brand-dark); } .bg-brandDark { background-color: var(--brand-dark); }
    .text-brandLight { color: var(--brand-light); } .bg-brandLight { background-color: var(--brand-light); }
    .bg-brandLight\/50 { background-color: rgba(220, 252, 231, 0.5); }
    .text-accent { color: var(--accent); } .bg-accent { background-color: var(--accent); }
    .text-gold { color: var(--gold); } .text-dark { color: var(--dark); } .bg-dark { background-color: var(--dark); }
    .soft-shadow { box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.05); }
    .btn-cta { background: linear-gradient(135deg, #16A34A 0%, #15803D 100%); box-shadow: 0 10px 25px -5px rgba(22, 163, 74, 0.4); transition: all 0.3s ease; }
    .btn-cta:hover { transform: translateY(-3px); box-shadow: 0 15px 30px -5px rgba(22, 163, 74, 0.5); }
    .image-frame { border-radius: 2rem; box-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.1); border: 4px solid #ffffff; overflow: hidden; background-color: #f8fafc; }
    .section-bg-soft { background-color: #F8FAFC; }
    .section-bg-rose { background-color: #FFF1F2; }
    .check-list li { position: relative; padding-left: 2rem; margin-bottom: 0.75rem; color: #334155; font-weight: 500; }
    .check-list li::before { content: '\f058'; font-family: 'Font Awesome 6 Free'; font-weight: 900; position: absolute; left: 0; top: 2px; color: #16A34A; font-size: 1.2rem; }
  </style>
</head>

<body class="text-dark antialiased">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Top Alert Bar -->
  <div class="bg-dark text-white text-center py-2.5 px-4 text-xs md:text-sm font-bold z-50 shadow-md"><span class="flex items-center justify-center gap-2"><i class="fa-solid fa-gift text-gold animate-bounce"></i> ধামাকা অফার: <?= htmlspecialchars($t3DeliveryText) ?>!</span></div>

  <!-- SECTION 1: HERO -->
  <section class="pt-6 pb-12 bg-white">
      <div class="max-w-3xl mx-auto px-4 sm:px-6">
          <div class="image-frame mb-8 relative">
              <img src="<?php echo htmlspecialchars(jskids_img_url(img_url('media_20260928_021145_6c1c5bc1.jpeg'), 800)); ?>"<?php if ($jskidsHeroSrcset !== ''): ?> srcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" sizes="(max-width: 767px) 100vw, 736px"<?php endif; ?> alt="প্রিমিয়াম বেবি ডাবল হেড শেপিং কোলবালিশ" width="1000" height="1000" fetchpriority="high" decoding="async" class="w-full aspect-square object-cover">
              <div class="absolute top-4 right-4 bg-accent text-white px-4 py-1.5 rounded-full text-sm font-black shadow-lg animate-pulse">
                  ৪৬% ডিসকাউন্ট
              </div>
          </div>

          <div class="text-center mb-8">
              <div class="inline-block bg-brandLight text-brandDark px-4 py-1 rounded-full text-xs font-extrabold mb-4 border border-green-200">
                  <i class="fa-solid fa-feather"></i> ১০০% নরম তুলতুলে কটন ফাইবার
              </div>
              <h1 class="text-3xl md:text-4xl lg:text-5xl font-black text-dark leading-snug mb-4">
                  সোনামণির নিশ্চিন্ত ঘুম ও ডাবল সাইড সুরক্ষায় <br/> 
                  <span class="text-brand">নরম তুলতুলে ডাবল হেড শেপিং কোলবালিশ!</span>
              </h1>
              <p class="text-slate-500 text-lg md:text-xl font-medium mb-6">
                  দুই পাশে নরম কোলবালিশের সাপোর্ট, বাচ্চার মাথার নিচে নরম সাপোর্ট, আরামদায়ক ঘুমে সাহায্য করতে পারে।
              </p>

              <div class="bg-slate-50 border border-slate-100 rounded-[2rem] p-6 max-w-sm mx-auto mb-8"><p class="text-slate-400 line-through text-lg font-bold mb-1">রেগুলার মূল্য: ১৬৫০৳</p><div class="text-5xl font-black text-accent mb-2">৮৯০৳</div><p class="text-xs font-bold text-slate-500 uppercase tracking-widest">ক্যাশ অন ডেলিভারি</p></div>

              <a href="#checkout" class="btn-cta inline-flex items-center justify-center gap-3 w-full sm:w-auto text-white text-xl md:text-2xl font-black px-12 py-5 rounded-full">
                  <i class="fa-solid fa-cart-shopping"></i> এখনই অর্ডার করুন
              </a>
          </div>
      </div>
  </section>

  <?php require __DIR__ . '/components/mustard_pillow_benefits_section.php'; ?>


  <!-- SECTION 4: COLOR VARIANTS & CHECKOUT -->
  <section id="checkout" class="py-16 bg-white border-t border-slate-100 relative">
      <div class="max-w-3xl mx-auto px-4 sm:px-6">
          <div class="image-frame mb-12 max-w-lg mx-auto">
              <img src="<?php echo htmlspecialchars(jskids_img_url(img_url('media_20260928_021157_8d909c1c.jpeg'), 640)); ?>" width="1000" height="1000" loading="lazy" decoding="async" fetchpriority="low" class="w-full aspect-square object-cover" alt="ডাবল হেড শেপিং কোলবালিশ">
          </div>

          <div class="text-center mb-10">
              <h2 class="text-3xl md:text-4xl font-black text-dark mb-3">অর্ডার কনফার্ম করুন</h2>
              <p class="text-slate-500 font-medium">আপনার পছন্দের কালার সিলেক্ট করে নিচের ফর্মটি পূরণ করুন।</p>
          </div>

          <!-- Color Variants Selector Before Form -->
          <div class="bg-slate-50 p-6 rounded-[2rem] mb-10 border border-slate-100 text-center">
              <p class="text-sm font-bold text-slate-600 mb-4">সবগুলো কালার ডিজাইন দেখুন:</p>
              <div class="flex flex-wrap justify-center gap-3">
                  <?php
                  $variants = [
                      'media_20260928_021145_6c1c5bc1.jpeg',
                      'media_20260928_021151_8e956725.jpeg',
                      'media_20260928_021201_3e1e0197.jpeg'
                  ];
                  foreach ($variants as $var):
                  ?>
                  <div class="w-14 h-14 rounded-full border-2 border-slate-200 overflow-hidden bg-white">
                      <img src="<?php echo htmlspecialchars(jskids_img_url(img_url($var), 240)); ?>" alt="কালার ভ্যারিয়েন্ট" width="240" height="240" loading="lazy" decoding="async" fetchpriority="low" class="w-full h-full object-cover">
                  </div>
                  <?php endforeach; ?>
              </div>
          </div>
          
          <!-- Checkout Form -->
          <div class="bg-white p-6 md:p-10 rounded-[2rem] soft-shadow border border-slate-100 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-brandLight/50 rounded-full blur-3xl -z-10 transform translate-x-1/2 -translate-y-1/2"></div>
            
            <div class="text-center mb-6">
                <span class="bg-brandLight text-brandDark px-4 py-1 rounded-full text-sm font-bold flex items-center justify-center gap-2 w-max mx-auto border border-green-200">
                    <i class="fa-solid fa-truck-fast"></i> ক্যাশ অন ডেলিভারি
                </span>
            </div>

            <?php
              if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                  require __DIR__ . '/../includes/sections/checkout_section.php';
              } else {
                  echo '<div class="text-center p-8 bg-red-50 text-red-600 rounded-xl font-bold border border-red-100">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>';
              }
            ?>
          </div>
          
          <div class="mt-12 text-center">
              <p class="text-slate-500 font-bold mb-4 uppercase tracking-widest text-sm">যেকোনো প্রয়োজনে কল করুন</p>
              <a href="tel:01341004204" class="inline-flex items-center gap-3 bg-slate-100 text-dark px-8 py-3 rounded-full text-xl font-black hover:bg-slate-200 transition">
                  <i class="fa-solid fa-phone-volume text-brand"></i> 01341-004204
              </a>
          </div>
      </div>
  </section>

  <!-- Mobile Sticky Bottom Bar -->
  <div class="fixed bottom-0 left-0 w-full bg-white/95 backdrop-blur-md border-t border-slate-200 p-3 md:hidden flex items-center justify-between z-[100] shadow-[0_-10px_20px_rgba(0,0,0,0.05)] pb-safe">
      <div class="pl-2">
          <div class="text-2xl font-black text-accent leading-none">৮৯০৳</div>
          <div class="text-[10px] font-bold text-slate-500 mt-1 uppercase tracking-widest">ক্যাশ অন ডেলিভারি</div>
      </div>
      <a href="#checkout" class="btn-cta text-white px-8 py-3 rounded-xl font-black text-sm">
          অর্ডার করুন
      </a>
  </div>

  <footer class="bg-dark text-slate-400 py-12 text-center text-sm mb-16 md:mb-0">
      <div class="container mx-auto px-6">
          <p class="font-medium">© <?= date('Y') ?> JS Kids Mart - All Rights Reserved.</p>
          <p class="text-xs text-slate-500 mt-2">আপনার সোনামণির হাসিতেই আমাদের আনন্দ।</p>
      </div>
  <p style="text-align:center;padding:8px 16px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></p>
</footer>
</body>
</html>
<?php ob_end_flush(); ?>