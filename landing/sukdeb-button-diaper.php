<?php
declare(strict_types=1);
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
header("Pragma: no-cache");
header("Expires: 0");
/**
 * JS Kids Mart (Sukdeb) - Regular Washable Button Diaper Landing Page (1 Diaper : 2 Pads)
 * Free Delivery All Bangladesh Campaign (৳550 - ৳990)
 * FAANG-Grade Modular Architecture (< 190 lines, Rule 3 Compliant)
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

// 1. Enforce Tenant 3 (JS Kids Mart) context
if (class_exists('TenantResolverService') || file_exists(__DIR__ . '/../includes/services/tenant_resolver_service.php')) {
    require_once __DIR__ . '/../includes/services/tenant_resolver_service.php';
    if (class_exists('TenantService')) {
        $t3 = TenantService::getTenantById($pdo, 3);
        if ($t3) {
            TenantResolverService::setOverride($t3);
        }
    }
}

// 2. Resolve Checkout Profile for Tenant 3 (Free Delivery)
$profile_stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE tenant_id = 3 AND slug = 'sukdeb-button-diaper-offer' LIMIT 1");
$profile_stmt->execute();
$checkoutProfile = $profile_stmt->fetch(PDO::FETCH_ASSOC);

if (!$checkoutProfile) {
    try {
        $insProf = $pdo->prepare("INSERT INTO checkout_profiles (tenant_id, slug, profile_name, delivery_type, free_delivery_message, delivery_charge_inside, delivery_charge_outside, is_free_delivery) 
                                  VALUES (3, 'sukdeb-button-diaper-offer', 'JS Kids Mart - সুকদেব বাটন ডায়াপার অফার (ফ্রি ডেলিভারি)', 'free', 'সারা বাংলাদেশে ফ্রি ডেলিভারি', 0.00, 0.00, 1)");
        $insProf->execute();
        $newProfId = (int)$pdo->lastInsertId();
        $checkoutProfile = [
            'id' => $newProfId,
            'tenant_id' => 3,
            'slug' => 'sukdeb-button-diaper-offer',
            'profile_name' => 'JS Kids Mart - সুকদেব বাটন ডায়াপার অফার (ফ্রি ডেলিভারি)',
            'delivery_type' => 'free',
            'free_delivery_message' => 'সারা বাংলাদেশে ফ্রি ডেলিভারি',
            'delivery_charge_inside' => 0.00,
            'delivery_charge_outside' => 0.00,
            'is_free_delivery' => 1
        ];
    } catch (\Throwable $e) {}
}

// 3. Hydrate 4 Packages (1 Diaper : 2 Pads)
$packages = [
    ['name' => '৩ পিস বাটন ডায়পার + ৬টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 550, 'compare_price' => 800, 'img' => $assetBase . '/assets/images/button_diaper/bundle_3diapers_6pads.jpg'],
    ['name' => '৪ পিস বাটন ডায়পার + ৮টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 700, 'compare_price' => 1050, 'img' => $assetBase . '/assets/images/button_diaper/bundle_4diapers_8pads.jpg'],
    ['name' => '৫ পিস বাটন ডায়পার + ১০টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 850, 'compare_price' => 1300, 'img' => $assetBase . '/assets/images/button_diaper/bundle_5diapers_10pads.jpg'],
    ['name' => '৬ পিস বাটন ডায়পার + ১২টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 990, 'compare_price' => 1600, 'img' => $assetBase . '/assets/images/button_diaper/bundle_6diapers_12pads.jpg'],
];

$resolvedProducts = [];
foreach ($packages as $pkg) {
    $pStmt = $pdo->prepare("SELECT id, name, price, image_url, size_options FROM products WHERE tenant_id = 3 AND name = ? AND deleted_at IS NULL LIMIT 1");
    $pStmt->execute([$pkg['name']]);
    $prodRow = $pStmt->fetch(PDO::FETCH_ASSOC);
    if (!$prodRow) {
        try {
            $insP = $pdo->prepare("INSERT INTO products (tenant_id, name, price, image_url, size_options, sku, stock_quantity, status) VALUES (3, ?, ?, ?, 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)', ?, 999, 'Published')");
            $sku = 'JSK-BD-REG-' . substr(md5($pkg['name']), 0, 6);
            $insP->execute([$pkg['name'], $pkg['price'], $pkg['img'], $sku]);
            $newId = (int)$pdo->lastInsertId();
            $prodRow = ['id' => $newId, 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)'];
        } catch (\Throwable $e) {
            $prodRow = ['id' => 99301 + count($resolvedProducts), 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ'];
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

$supportPhone = '01344-054883';
$supportPhoneRaw = '01344054883';
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>👶 ওয়াশেবল বাটন ডায়াপার (সারা বাংলাদেশে ফ্রি ডেলিভারি) - JS Kids Mart</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" />
  <meta name="page-build-time" content="<?php echo (string)(filemtime(__FILE__) ?: time()); ?>" data-page-slug="sukdeb-button-diaper" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(@filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700;800&family=Anek+Bangla:wght@600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #f8fafc; color: #1e293b; }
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
<body class="overflow-x-hidden pb-16 md:pb-0 selection:bg-emerald-500 selection:text-white">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- REGULAR HERO & PACKAGES COMPONENT -->
  <?php require __DIR__ . '/components/diaper/regular_button_diaper_hero_offers.php'; ?>

  <!-- BENEFITS, GUIDE & HOTLINE COMPONENT -->
  <?php require __DIR__ . '/components/diaper/button_diaper_benefits_guide.php'; ?>

  <!-- ONE-PAGE CHECKOUT FORM -->
  <div id="checkout" class="py-10 bg-slate-100 border-t border-gray-200">
    <div class="max-w-4xl mx-auto px-4 mb-4 text-center">
      <div class="inline-flex items-center gap-2 bg-emerald-100 text-emerald-800 text-xs font-black px-4 py-1 rounded-full uppercase">
        <i class="fa-solid fa-lock"></i> ১০০% নিরাপদ চেকআউট
      </div>
      <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন</h2>
      <p class="text-xs sm:text-sm text-emerald-800 mt-1 font-bold">🚚 সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সম্পূর্ণ ফ্রি! পণ্য হাতে পেয়ে চেক করে মূল্য পরিশোধ করবেন।</p>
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
