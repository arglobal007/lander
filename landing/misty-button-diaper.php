<?php
declare(strict_types=1);
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
header("Pragma: no-cache");
header("Expires: 0");
/**
 * Misty Rani Shop - Regular Washable Button Diaper Landing Page (1 Diaper : 2 Pads)
 * Free Delivery All Bangladesh Campaign (৳550 - ৳990)
 * FAANG-Grade Modular Architecture (< 185 lines, Rule 3 Compliant)
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

// 1. Resolve or Self-Heal Checkout Profile (Profile ID 78: Free Delivery)
$profile_stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = 78 OR slug = 'misty-button-diaper-offer' LIMIT 1");
$profile_stmt->execute();
$checkoutProfile = $profile_stmt->fetch(PDO::FETCH_ASSOC);

if (!$checkoutProfile) {
    $checkoutProfile = [
        'id' => 78,
        'tenant_id' => 2,
        'slug' => 'misty-button-diaper-offer',
        'profile_name' => 'মিষ্টি রানী বাটন ডায়াপার অফার (ফ্রি ডেলিভারি)',
        'delivery_type' => 'free',
        'free_delivery_message' => 'সারা বাংলাদেশে ফ্রি ডেলিভারি',
        'delivery_charge_inside' => 0,
        'delivery_charge_outside' => 0,
        'is_free_delivery' => 1
    ];
} else {
    // Enforce 100% Free Delivery (৳0 Inside & Outside)
    if ((float)($checkoutProfile['delivery_charge_inside'] ?? 0) != 0.0 || (float)($checkoutProfile['delivery_charge_outside'] ?? 0) != 0.0 || empty($checkoutProfile['is_free_delivery'])) {
        try {
            $updProf = $pdo->prepare("UPDATE checkout_profiles SET profile_name = 'মিষ্টি রানী বাটন ডায়াপার অফার (ফ্রি ডেলিভারি)', delivery_type = 'free', delivery_charge_inside = 0.00, delivery_charge_outside = 0.00, is_free_delivery = 1, free_delivery_message = 'সারা বাংলাদেশে ফ্রি ডেলিভারি' WHERE id = ?");
            $updProf->execute([$checkoutProfile['id']]);
        } catch (\Throwable $e) {}
        $checkoutProfile['delivery_type'] = 'free';
        $checkoutProfile['delivery_charge_inside'] = 0.00;
        $checkoutProfile['delivery_charge_outside'] = 0.00;
        $checkoutProfile['is_free_delivery'] = 1;
        $checkoutProfile['free_delivery_message'] = 'সারা বাংলাদেশে ফ্রি ডেলিভারি';
    }
}

// 2. Hydrate 4 User-Specified Packages (1 Diaper : 2 Pads)
$packages = [
    ['name' => '৩ পিস বাটন ডায়পার + ৬টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 550, 'compare_price' => 800, 'img' => $assetBase . '/assets/images/button_diaper/bundle_3diapers_6pads.jpg'],
    ['name' => '৪ পিস বাটন ডায়পার + ৮টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 700, 'compare_price' => 1050, 'img' => $assetBase . '/assets/images/button_diaper/bundle_4diapers_8pads.jpg'],
    ['name' => '৫ পিস বাটন ডায়পার + ১০টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 850, 'compare_price' => 1300, 'img' => $assetBase . '/assets/images/button_diaper/bundle_5diapers_10pads.jpg'],
    ['name' => '৬ পিস বাটন ডায়পার + ১২টা প্যাড (ফ্রি ডেলিভারি)', 'price' => 990, 'compare_price' => 1600, 'img' => $assetBase . '/assets/images/button_diaper/bundle_6diapers_12pads.jpg'],
];

// Speed round 3 (tenant-2 page): one IN query for all 4 packages instead of
// one query per package. Self-heal below (insert/update per package) is
// unchanged. First row per name wins, matching the old per-name LIMIT 1.
$existingProductsByName = [];
$pkgNames = array_column($packages, 'name');
$pkgPlaceholders = implode(',', array_fill(0, count($pkgNames), '?'));
$pStmt = $pdo->prepare("SELECT id, name, price, image_url, size_options FROM products WHERE name IN ({$pkgPlaceholders}) AND deleted_at IS NULL");
$pStmt->execute($pkgNames);
foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $existingRow) {
    if (!isset($existingProductsByName[$existingRow['name']])) {
        $existingProductsByName[$existingRow['name']] = $existingRow;
    }
}

$resolvedProducts = [];
foreach ($packages as $pkg) {
    $prodRow = $existingProductsByName[$pkg['name']] ?? null;
    if (!$prodRow) {
        try {
            $insP = $pdo->prepare("INSERT INTO products (tenant_id, name, price, image_url, size_options, sku, stock_quantity) VALUES (2, ?, ?, ?, 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)', ?, 999)");
            $sku = 'BD-REG-' . substr(md5($pkg['name']), 0, 6);
            $insP->execute([$pkg['name'], $pkg['price'], $pkg['img'], $sku]);
            $newId = (int)$pdo->lastInsertId();
            $prodRow = ['id' => $newId, 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)'];
        } catch (\Throwable $e) {
            $prodRow = ['id' => 99901 + count($resolvedProducts), 'name' => $pkg['name'], 'price' => $pkg['price'], 'image_url' => $pkg['img'], 'size_options' => 'ফ্রি সাইজ'];
        }
    } else {
        if ($prodRow['image_url'] !== $pkg['img'] || (float)$prodRow['price'] !== (float)$pkg['price']) {
            try {
                $updP = $pdo->prepare("UPDATE products SET image_url = ?, price = ?, size_options = 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)' WHERE id = ?");
                $updP->execute([$pkg['img'], $pkg['price'], $prodRow['id']]);
                $prodRow['image_url'] = $pkg['img'];
                $prodRow['price'] = $pkg['price'];
                $prodRow['size_options'] = 'ফ্রি সাইজ (০–৩ বছর বাটনে ছোট-বড়)';
            } catch (\Throwable $e) {}
        }
    }
    $prodRow['compare_price'] = $pkg['compare_price'];
    $resolvedProducts[] = $prodRow;
}

// Speed round 3: one IN query for all checkout_profile_products links
// instead of one check per package. Missing links are still inserted in
// package order, each in its own try/catch, exactly as before.
if (!empty($checkoutProfile['id'])) {
    $cppProductIds = [];
    foreach ($resolvedProducts as $resolvedProduct) {
        if (!empty($resolvedProduct['id'])) {
            $cppProductIds[] = $resolvedProduct['id'];
        }
    }
    if ($cppProductIds !== []) {
        try {
            $cppPlaceholders = implode(',', array_fill(0, count($cppProductIds), '?'));
            $cppCheck = $pdo->prepare("SELECT product_id FROM checkout_profile_products WHERE checkout_profile_id = ? AND product_id IN ({$cppPlaceholders})");
            $cppCheck->execute(array_merge([$checkoutProfile['id']], $cppProductIds));
            $linkedProductIds = [];
            foreach ($cppCheck->fetchAll(PDO::FETCH_COLUMN) as $linkedId) {
                $linkedProductIds[(string)$linkedId] = true;
            }
            foreach ($cppProductIds as $cppProductId) {
                if (!isset($linkedProductIds[(string)$cppProductId])) {
                    try {
                        $cppIns = $pdo->prepare("INSERT INTO checkout_profile_products (checkout_profile_id, product_id) VALUES (?, ?)");
                        $cppIns->execute([$checkoutProfile['id'], $cppProductId]);
                        // Mirror the old per-package check: a duplicate id
                        // later in the list would have seen this insert.
                        $linkedProductIds[(string)$cppProductId] = true;
                    } catch (\Throwable $e) {}
                }
            }
        } catch (\Throwable $e) {}
    }
}
$checkoutProfile['products'] = $resolvedProducts;
$checkoutProfile['source_filename'] = $current_page_filename;
$checkoutProfile['page_filename'] = $current_page_filename;

// 3. Register with landing_page_configs & landing_pages
try {
    $lpcStmt = $pdo->prepare("SELECT id FROM landing_page_configs WHERE page_filename = ? LIMIT 1");
    $lpcStmt->execute([$current_page_filename]);
    if (!$lpcStmt->fetchColumn() && !empty($checkoutProfile['id'])) {
        $insLpc = $pdo->prepare("INSERT INTO landing_page_configs (page_filename, checkout_profile_id) VALUES (?, ?)");
        $insLpc->execute([$current_page_filename, (int)$checkoutProfile['id']]);
    }
} catch (\Throwable $e) {}

$supportPhone = '01836-291136';
$supportPhoneRaw = '01836291136';
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>👶 ওয়াশেবল বাটন ডায়াপার (সারা বাংলাদেশে ফ্রি ডেলিভারি) - মিষ্টি রানী শপ</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3.708.0" /><link rel="alternate icon" href="/favicon.ico?v=3.708.0" />
  <meta name="facebook-domain-verification" content="wx7schlkg4q5vvgi80uc5f62evwwjj" />
  <meta name="page-build-time" content="<?php echo (string)(filemtime(__FILE__) ?: time()); ?>" data-page-slug="button-diaper" />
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
