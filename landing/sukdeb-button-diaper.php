<?php
declare(strict_types=1);
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0");
header("Pragma: no-cache");
header("Expires: 0");
/**
 * JS Kids Mart (Sukdeb) - Regular Washable Button Diaper Landing Page (1 Diaper : 2 Pads)
 * DLG button diaper: 3/4/5/6 pcs ৳590/690/790/850 + delivery Dhaka 60 / outside 110 (user decision 2027-01-01)
 * FAANG-Grade Modular Architecture (< 190 lines, Rule 3 Compliant)
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/jskids_image_helper.php';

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

// 2. Resolve Checkout Profile for Tenant 3 (delivery Dhaka 60 / outside 110)
$profile_stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE tenant_id = 3 AND slug = 'sukdeb-button-diaper-offer' LIMIT 1");
$profile_stmt->execute();
$checkoutProfile = $profile_stmt->fetch(PDO::FETCH_ASSOC);

// No page-load INSERT: if the tenant 3 profile is missing, checkout fails closed below.

// 3. Hydrate 4 Packages (1 Diaper : 2 Pads)
$packages = [
    ['name' => '৬ পিস বাটন ডায়পার + ১২টা প্যাড', 'price' => 850, 'compare_price' => 1600, 'img' => $assetBase . '/assets/images/button_diaper/bundle_6diapers_12pads.jpg'],
    ['name' => '৫ পিস বাটন ডায়পার + ১০টা প্যাড', 'price' => 790, 'compare_price' => 1300, 'img' => $assetBase . '/assets/images/button_diaper/bundle_5diapers_10pads.jpg'],
    ['name' => '৪ পিস বাটন ডায়পার + ৮টা প্যাড', 'price' => 690, 'compare_price' => 1050, 'img' => $assetBase . '/assets/images/button_diaper/bundle_4diapers_8pads.jpg'],
    ['name' => '৩ পিস বাটন ডায়পার + ৬টা প্যাড', 'price' => 590, 'compare_price' => 800, 'img' => $assetBase . '/assets/images/button_diaper/bundle_3diapers_6pads.jpg'],
];
$packages = array_reverse($packages); // smallest advertised pack first = pre-selected default

$resolvedProducts = [];
$t3MissingPackage = false;
foreach ($packages as $pkg) {
    // Accept the pre-2027-01-01 DB name (with "(ফ্রি ডেলিভারি)") too, so
    // code and DB renames can deploy in either order without failing closed.
    $pStmt = $pdo->prepare("SELECT id, tenant_id, name, price, image_url, size_options FROM products WHERE tenant_id = 3 AND name IN (?, ?) AND deleted_at IS NULL LIMIT 1");
    $pStmt->execute([$pkg['name'], $pkg['name'] . ' (ফ্রি ডেলিভারি)']);
    $prodRow = $pStmt->fetch(PDO::FETCH_ASSOC);
    if (!$prodRow) {
        // No page-load INSERT and no fake product ID: fail closed.
        $t3MissingPackage = true;
        continue;
    }
    $prodRow['compare_price'] = $pkg['compare_price'];
    $prodRow['price'] = $pkg['price']; // canonical user-set price, matches DB after the price update
    $prodRow['name'] = str_replace(' (ফ্রি ডেলিভারি)', '', (string)$prodRow['name']);
    $prodRow['name'] = str_replace(['ডায়পার', 'ডায়পার'], 'ডায়াপার', (string)$prodRow['name']); // display spelling; DB lookup name unchanged
    $resolvedProducts[] = $prodRow;
}
if (!empty($checkoutProfile) && !$t3MissingPackage && count($resolvedProducts) === count($packages)) {
    $checkoutProfile['products'] = $resolvedProducts;
} else {
    $checkoutProfile = null; // fail-closed: call-number message instead of the form
}
if (!empty($checkoutProfile)) {
    $checkoutProfile['source_filename'] = $current_page_filename;
    $checkoutProfile['page_filename'] = $current_page_filename;
}

$supportPhone = '01344-054883';
$supportPhoneRaw = '01344054883';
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
// DLG/button diaper delivery is fixed by user decision (2027-01-01):
// Dhaka 60 / outside 110, never free — enforced in code so page text,
// form charge and order total match even before the DB profile update.
if (!empty($checkoutProfile)) {
    $checkoutProfile['delivery_charge_inside'] = 60;
    $checkoutProfile['delivery_charge_outside'] = 110;
    $checkoutProfile['is_free_delivery'] = 0;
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
  <title>👶 ওয়াশেবল বাটন ডায়াপার (<?= htmlspecialchars($t3DeliveryShort) ?>) - JS Kids Mart</title>
  <meta name="description" content="JS Kids Mart — ধোয়া যায় এমন বাটন ডায়াপার ৳৫৯০ থেকে, ডেলিভারি ঢাকায় ৳৬০, বাইরে ৳১১০। ক্যাশ অন ডেলিভারি।">
  <?php $jskidsHeroSrcset = jskids_img_srcset('assets/images/button_diaper/button_diaper_yellow_hero.jpg', [480, 640, 800]); ?><link rel="preload" as="image" href="<?= htmlspecialchars(jskids_img_url('assets/images/button_diaper/button_diaper_yellow_hero.jpg', 640)) ?>"<?php if ($jskidsHeroSrcset !== ''): ?> imagesrcset="<?= htmlspecialchars($jskidsHeroSrcset) ?>" imagesizes="(max-width: 639px) 100vw, 512px"<?php endif; ?> fetchpriority="high" />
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
      <p class="text-xs sm:text-sm text-emerald-800 mt-1 font-bold">🚚 সারা বাংলাদেশে ক্যাশ অন ডেলিভারি — <?= htmlspecialchars($t3DeliveryText) ?>! পণ্য হাতে পেয়ে চেক করে মূল্য পরিশোধ করবেন।</p>
    </div>
    <?php 
    if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) { 
        $hideQuantityControls = true; 
        require __DIR__ . '/../includes/sections/checkout_section.php'; 
    } else { 
        echo '<div class="max-w-2xl mx-auto my-6 text-center p-6 bg-red-100 text-red-800 rounded-xl font-bold">দুঃখিত, এই মুহূর্তে অনলাইন অর্ডার ফর্মটি পাওয়া যাচ্ছে না। অর্ডার করতে কল করুন: 01344054883, 01341004204</div>'; 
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
<footer style="text-align:center;padding:20px 16px 96px;font-size:14px;font-weight:700;">© JS Kids Mart — হটলাইন: <a href="tel:01344054883">01344054883</a>, <a href="tel:01341004204">01341004204</a></footer>
</body>
</html>
