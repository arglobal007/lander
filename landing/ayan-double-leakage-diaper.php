<?php
declare(strict_types=1);
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
header("Pragma: no-cache");
header("Expires: 0");
/**
 * Ayan Shop - Premium Double Leakage Guard Button Diaper Landing Page (1 Diaper : 3 Pads)
 * Free Delivery All Bangladesh Campaign (৳750, ৳850, ৳950)
 * FAANG-Grade Modular Architecture (< 200 lines, Rule 3 Compliant)
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

// 1. Enforce Tenant 6 (Ayan Shop) context
if (class_exists('TenantResolverService') || file_exists(__DIR__ . '/../includes/services/tenant_resolver_service.php')) {
    require_once __DIR__ . '/../includes/services/tenant_resolver_service.php';
    $t6 = TenantService::getTenantById($pdo, 6);
    if ($t6) {
        TenantResolverService::setOverride($t6);
    }
}

// 2. Resolve or Self-Heal Checkout Profile for Tenant 6
$profile_stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE tenant_id = 6 AND slug = 'ayan-double-leakage-offer' LIMIT 1");
$profile_stmt->execute();
$checkoutProfile = $profile_stmt->fetch(PDO::FETCH_ASSOC);

if (!$checkoutProfile) {
    try {
        $insProf = $pdo->prepare("INSERT INTO checkout_profiles (tenant_id, slug, profile_name, delivery_type, free_delivery_message, delivery_charge_inside, delivery_charge_outside, is_free_delivery) 
                                  VALUES (6, 'ayan-double-leakage-offer', 'আয়ান ব্র্যান্ড ডাবল লিকেজ গার্ড ডায়াপার অফার (ফ্রি ডেলিভারি)', 'free', 'সারা বাংলাদেশে ফ্রি ডেলিভারি', 0.00, 0.00, 1)");
        $insProf->execute();
        $newProfId = (int)$pdo->lastInsertId();
        $checkoutProfile = [
            'id' => $newProfId,
            'tenant_id' => 6,
            'slug' => 'ayan-double-leakage-offer',
            'profile_name' => 'আয়ান ব্র্যান্ড ডাবল লিকেজ গার্ড ডায়াপার অফার (ফ্রি ডেলিভারি)',
            'delivery_type' => 'free',
            'free_delivery_message' => 'সারা বাংলাদেশে ফ্রি ডেলিভারি',
            'delivery_charge_inside' => 0,
            'delivery_charge_outside' => 0,
            'is_free_delivery' => 1
        ];
    } catch (\Throwable $e) {}
}

// 3. Hydrate 3 Double Leakage Guard Packages (1 Diaper : 3 Pads) for Tenant 6
$packages = [
    ['name' => '৩ ডায়পার + ৯ প্যাড (ফ্রি ডেলিভারি)', 'price' => 750, 'compare_price' => 1150, 'img' => $assetBase . '/assets/images/button_diaper/bundle_3doubleguard_9pads.jpg'],
    ['name' => '৪ ডায়পার + ১২ প্যাড (ফ্রি ডেলিভারি)', 'price' => 850, 'compare_price' => 1450, 'img' => $assetBase . '/assets/images/button_diaper/bundle_4doubleguard_12pads.jpg'],
    ['name' => '৫ ডায়পার + ১৫ প্যাড (ফ্রি ডেলিভারি)', 'price' => 950, 'compare_price' => 1750, 'img' => $assetBase . '/assets/images/button_diaper/bundle_5doubleguard_15pads.jpg'],
];

$resolvedProducts = [];
foreach ($packages as $pkg) {
    $pStmt = $pdo->prepare("SELECT id, name, price, image_url, size_options FROM products WHERE tenant_id = 6 AND name = ? AND deleted_at IS NULL LIMIT 1");
    $pStmt->execute([$pkg['name']]);
    $prodRow = $pStmt->fetch(PDO::FETCH_ASSOC);
    if (!$prodRow) {
        try {
            $insP = $pdo->prepare("INSERT INTO products (tenant_id, name, price, image_url, size_options, sku, stock_quantity) VALUES (6, ?, ?, ?, 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)', ?, 999)");
            $sku = 'AYAN-BD-DLG-' . substr(md5($pkg['name']), 0, 6);
            $insP->execute([$pkg['name'], $pkg['price'], $pkg['img'], $sku]);
            $newId = (int)$pdo->lastInsertId();
            $prodRow = ['id' => $newId, 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)'];
        } catch (\Throwable $e) {
            $prodRow = ['id' => 99611 + count($resolvedProducts), 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ'];
        }
    } else {
        if ($prodRow['image_url'] !== $pkg['img'] || (float)$prodRow['price'] !== (float)$pkg['price']) {
            try {
                $updP = $pdo->prepare("UPDATE products SET image_url = ?, price = ?, size_options = 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)' WHERE id = ?");
                $updP->execute([$pkg['img'], $pkg['price'], $prodRow['id']]);
                $prodRow['image_url'] = $pkg['img'];
                $prodRow['price'] = $pkg['price'];
            } catch (\Throwable $e) {}
        }
    }
    $prodRow['compare_price'] = $pkg['compare_price'];
    if (!empty($checkoutProfile['id']) && !empty($prodRow['id'])) {
        try {
            $cppCheck = $pdo->prepare("SELECT id FROM checkout_profile_products WHERE checkout_profile_id = ? AND product_id = ? LIMIT 1");
            $cppCheck->execute([$checkoutProfile['id'], $prodRow['id']]);
            if (!$cppCheck->fetchColumn()) {
                $cppIns = $pdo->prepare("INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (?, ?)");
                $cppIns->execute([$checkoutProfile['id'], $prodRow['id']]);
            }
        } catch (\Throwable $e) {}
    }
    $resolvedProducts[] = $prodRow;
}
$checkoutProfile['products'] = $resolvedProducts;
$checkoutProfile['source_filename'] = $current_page_filename;
$checkoutProfile['page_filename'] = $current_page_filename;

// 4. Register with landing_page_configs & landing_pages for Tenant 6
try {
    $lpcStmt = $pdo->prepare("SELECT id FROM landing_page_configs WHERE page_filename = ? LIMIT 1");
    $lpcStmt->execute([$current_page_filename]);
    if (!$lpcStmt->fetchColumn() && !empty($checkoutProfile['id'])) {
        $insLpc = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?)");
        $insLpc->execute([$current_page_filename, (int)$checkoutProfile['id']]);
    }
    $lpCheck = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND tenant_id = 6 LIMIT 1");
    $lpCheck->execute([$current_page_filename]);
    if (!$lpCheck->fetchColumn()) {
        $insLp = $pdo->prepare("INSERT INTO landing_pages (filename, title, tenant_id) VALUES (?, ?, 6)");
        $insLp->execute([$current_page_filename, '👑 ডাবল লিকেজ গার্ড ওয়াশেবল ক্লথ ডায়পার (ফ্রি ডেলিভারি) - আয়ান ব্র্যান্ড']);
    }
} catch (\Throwable $e) {}

$t6Settings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(6) : [];
$supportPhone = !empty($t6Settings['support_phone']) ? $t6Settings['support_phone'] : '01763181123';
$supportPhoneRaw = preg_replace('/[^0-9]/', '', $supportPhone);
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>👑 ডাবল লিকেজ গার্ড ওয়াশেবল ক্লথ ডায়পার (ফ্রি ডেলিভারি) - আয়ান ব্র্যান্ড</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" />
  <meta name="page-build-time" content="<?php echo (string)(filemtime(__FILE__) ?: time()); ?>" data-page-slug="ayan-double-leakage-diaper" />
  <!-- TikTok Pixel for Ayan Shop -->
  <script>
  if (!window.TiktokAnalyticsObject) {
    !function (w, d, t) {
      w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
      ttq.setAndDefer(ttq, ttq.methods);
      ttq.load('DBB865RC77UF47DK10IG');
      ttq.page();
    }(window, document, 'ttq');
  }
  </script>
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(@filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700;800&family=Anek+Bangla:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #fcfaff; color: #1e1b4b; }
    .font-anek { font-family: 'Anek Bangla', sans-serif; }
    #stickyBar.hide { transform: translateY(150%); }
  </style>
  <script>
    if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }
    if (window.location.hash === '#checkout') {
      history.replaceState(null, document.title, window.location.pathname + window.location.search);
    }
    window.scrollTo(0, 0);
    document.addEventListener('DOMContentLoaded', function() { window.scrollTo(0, 0); });
  </script>
</head>
<body class="overflow-x-hidden pb-16 md:pb-0 selection:bg-purple-600 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- DOUBLE LEAKAGE HERO & PACKAGES COMPONENT -->
  <?php require __DIR__ . '/components/diaper/double_leakage_hero_offers.php'; ?>

  <!-- 3D BARRIER & COMPARISON COMPONENT -->
  <?php require __DIR__ . '/components/diaper/button_diaper_comparison.php'; ?>

  <!-- BENEFITS, GUIDE & HOTLINE COMPONENT -->
  <?php require __DIR__ . '/components/diaper/button_diaper_benefits_guide.php'; ?>

  <!-- ONE-PAGE CHECKOUT FORM -->
  <div id="checkout" class="py-10 bg-purple-50/50 border-t border-purple-200">
    <div class="max-w-4xl mx-auto px-4 mb-4 text-center">
      <div class="inline-flex items-center gap-2 bg-purple-100 text-purple-900 text-xs font-black px-4 py-1 rounded-full uppercase">
        <i class="fa-solid fa-lock text-purple-600"></i> ১০০% নিরাপদ চেকআউট
      </div>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন</h2>
      <p class="text-xs sm:text-sm text-purple-900 mt-1 font-bold">🚚 সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সম্পূর্ণ ফ্রি! প্রতি ডায়াপারে পাচ্ছেন ৩টি করে সুপার থিক প্যাড।</p>
    </div>
    <?php 
    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { 
        $hideQuantityControls = true; 
        require __DIR__ . '/../includes/sections/checkout_section.php'; 
    } else { 
        echo '<div class="max-w-2xl mx-auto my-6 text-center p-6 bg-red-100 text-red-800 rounded-xl font-bold">চেকআউট ফর্ম লোড হচ্ছে না। অনুগ্রহ করে পেইজটি রিফ্রেশ করুন।</div>'; 
    } 
    ?>
  </div>

  <!-- CLIENT SCRIPTS -->
  <script>
    function selectButtonPackage(index, price, name) {
      const radios = document.querySelectorAll('input[name="package"]');
      if (radios && radios[index]) {
        radios[index].checked = true;
        radios[index].dispatchEvent(new Event('change', { bubbles: true }));
      }
      const checkoutEl = document.getElementById('checkout') || document.getElementById('checkout-form');
      if (checkoutEl) {
        checkoutEl.scrollIntoView({ behavior: 'smooth' });
      }
    }

    const stickyBar = document.getElementById("stickyBar");
    const checkoutEl = document.getElementById("checkout");
    if (checkoutEl && stickyBar) {
      window.addEventListener("scroll", () => {
        const rect = checkoutEl.getBoundingClientRect();
        stickyBar.classList.toggle("hide", rect.top < window.innerHeight && rect.bottom > 0);
      });
    }
  </script>
  <script src="<?php echo $assetBase; ?>/assets/js/instant_live_sync.js?v=<?php echo (string)(@filemtime(__DIR__ . '/../assets/js/instant_live_sync.js') ?: time()); ?>" defer></script>
</body>
</html>
