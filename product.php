<?php
declare(strict_types=1);

/**
 * Product Details & 1-Click Express Checkout Page
 * Strictly modular & FAANG-Grade (< 210 lines safe buffer)
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    if (file_exists(__DIR__ . '/system/bootstrap.php')) {
        require_once __DIR__ . '/system/bootstrap.php';
    }
} catch (Throwable $e) {}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/tracking/helpers.php';
require_once __DIR__ . '/includes/i18n_helper.php';
require_once __DIR__ . '/includes/components/store_data.php';
require_once __DIR__ . '/includes/services/order_service.php';

$store = kintecay_store_info();
$productTheme = $store['theme_color'] ?? '#E11D48';
$isJskidsProduct = (int)($store['id'] ?? 0) === 3;
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$product = kintecay_get_product_by_id($productId);
if (!$product) {
    $tenantProds = kintecay_products();
    if (!empty($tenantProds)) {
        $product = $tenantProds[0];
    } else {
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>404 - পণ্যটি পাওয়া যায়নি</title></head><body style="text-align:center;padding:50px;font-family:sans-serif;"><h1>৪০৪ - পণ্যটি পাওয়া যায়নি</h1><p><a href="/shop.php" style="color:#047857;font-weight:bold;">শপে ফিরে যান</a></p></body></html>';
        exit;
    }
}
$isOutOfStock = !empty($product['is_out_of_stock']) || ((int)($product['stock_quantity'] ?? 0) <= 0);
$relatedProducts = array_slice(array_filter(kintecay_products(), static fn($p) => $p['id'] !== $product['id']), 0, 4);

$orderError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isOutOfStock) {
        $orderError = lander_t('out_of_stock_order_err', 'Sorry! This product is currently out of stock.', 'দুঃখিত! এই পণ্যটি বর্তমানে স্টক আউট (Out of Stock)। খুব শীঘ্রই নতুন স্টক যুক্ত করা হবে।');
    } else {
        $customer = [
            'name'            => $_POST['customer_name'] ?? '',
            'phone'           => $_POST['customer_phone'] ?? '',
            'email'           => $_POST['customer_email'] ?? '',
            'district'        => $_POST['district'] ?? '',
            'thana'           => $_POST['thana'] ?? '',
            'address'         => $_POST['customer_address'] ?? '',
            'shipping_charge' => (float)($_POST['shipping_charge'] ?? 70), // may be forced to 0 below for Ayan free-delivery products
            'coupon_code'     => $_POST['coupon_code'] ?? '',
            'discount_amount' => (float)($_POST['discount_amount'] ?? 0),
            'note'            => $_POST['customer_note'] ?? '',
        ];
        // Ayan Shop (tenant 6) & JS Kids Mart (tenant 3): never charge
        // delivery on "ফ্রি ডেলিভারি" products, whatever the client posted.
        $__prodTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
        $__prodHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $__isJskidsProd = $__prodTenantId === 3 || $__prodHost === 'jskidsmart.com' || $__prodHost === 'www.jskidsmart.com';
        // JS Kids Mart DLG/button packs: delivery decided server-side,
        // Dhaka 60 / outside 110 from 2027-01-01 (no longer free).
        if ($__isJskidsProd && tenant3_product_is_dlg_button_pack((string)$product['title'])) {
            $customer['shipping_charge'] = trim((string)$customer['district']) === 'ঢাকা' ? 60.0 : 110.0;
        } elseif (($__prodTenantId === 6 || $__prodHost === 'ayanbrand.com' || $__prodHost === 'www.ayanbrand.com'
                || $__isJskidsProd)
            && (str_contains((string)$product['title'], 'ফ্রি ডেলিভারি') || stripos((string)$product['title'], 'free delivery') !== false)) {
            $customer['shipping_charge'] = 0.0;
        }
        // Maya Moni Shop (tenant 5): delivery is decided server-side from
        // the product, never from the posted value — pant diaper free,
        // everything else Dhaka 60 / outside 100 (landing profiles 49/64).
        if ($__prodTenantId === 5 || $__prodHost === 'mayamonibd.com' || $__prodHost === 'www.mayamonibd.com') {
            $__mayaProdTitle = mb_strtolower((string)$product['title'], 'UTF-8');
            if (str_contains($__mayaProdTitle, 'প্যান্ট') || str_contains($__mayaProdTitle, 'pant')) {
                $customer['shipping_charge'] = 0.0;
            } else {
                $customer['shipping_charge'] = trim((string)$customer['district']) === 'ঢাকা' ? 60.0 : 100.0;
            }
        }
        $orderItems = [
            [
                'id'       => (int)($_POST['product_id'] ?? $product['id']),
                'title'    => $product['title'],
                'price'    => (float)$product['price'],
                'quantity' => 1,
            ]
        ];
        $res = kintecay_create_order($customer, $orderItems, 'product_details_' . $product['id']);
        if ($res['success']) {
            header('Location: thank_you.php?token=' . urlencode($res['access_token']));
            exit;
        }
        $orderError = $res['error'] ?? lander_t('order_failed', 'Failed to place order. Please try again.', 'অর্ডার সম্পন্ন করতে সমস্যা হয়েছে। আবার চেষ্টা করুন।');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title><?= htmlspecialchars($product['title']) ?> — <?= htmlspecialchars($store['name']) ?></title>
  <meta name="description" content="<?= htmlspecialchars($product['description']) ?>" />
  
  <meta property="og:title" content="<?= htmlspecialchars($product['title']) ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($product['description']) ?>" />
  <meta property="og:image" content="<?= htmlspecialchars($product['image']) ?>" />
  <meta property="og:type" content="product" />
  <meta property="product:price:amount" content="<?= number_format((float)$product['price'], 2, '.', '') ?>" />
  <meta property="product:price:currency" content="BDT" />
  
  <link rel="icon" type="image/svg+xml" href="favicon.svg?v=3.708.0" />
  <link rel="alternate icon" href="favicon.ico?v=3.708.0" />
  <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
  <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer<?= $isJskidsProduct ? ' fetchpriority="low"' : '' ?>></script>
  <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
  <?php require_once __DIR__ . '/includes/components/schema_org.php'; ?>

  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <style>
    :root {
      --brand-color: <?= htmlspecialchars($productTheme) ?>;
    }
  </style>
  <?php if ($isJskidsProduct): ?><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap"><?php
    // Tenant 3 only: inline storefront.css (its @import duplicates the
    // font link above) to drop one render-blocking request + chain.
    $jskidsCss = @file_get_contents(__DIR__ . '/assets/css/storefront.css');
    if (is_string($jskidsCss)) $jskidsCss = preg_replace('/^\s*@import\s+url\([^)]*\)\s*;\s*/', '', $jskidsCss, 1);
    if (!is_string($jskidsCss) || $jskidsCss === '' || stripos($jskidsCss, '@import') !== false || stripos($jskidsCss, '</style') !== false) $jskidsCss = null;
  ?><?php if ($jskidsCss !== null): ?><style><?= $jskidsCss ?></style><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?><?php else: ?><link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" /><?php endif; ?>
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"<?= $isJskidsProduct ? ' defer' : '' ?>></script>
  <?php if (function_exists('render_tracking_header')) { render_tracking_header(); } ?>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased selection:bg-neutral-900 selection:text-white pb-24 lg:pb-12">

  <?php require_once __DIR__ . '/includes/components/header.php'; ?>

  <!-- Breadcrumbs -->
  <div class="mx-auto max-w-7xl px-4 py-3 lg:px-6">
    <nav class="flex items-center gap-1.5 text-xs text-neutral-500">
      <a href="/" data-i18n="home" class="hover:underline transition-colors" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('home', 'Home', 'হোম') ?></a>
      <span>/</span>
      <span class="text-neutral-700 font-medium" data-i18n-cat="<?= htmlspecialchars($product['category_name']) ?>"><?= htmlspecialchars(lander_translate_category($product['category_name'])) ?></span>
      <span>/</span>
      <span class="font-bold truncate max-w-xs" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= htmlspecialchars($product['title']) ?></span>
    </nav>
  </div>

  <main class="mx-auto max-w-7xl px-4 lg:px-6">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-6 lg:gap-8 bg-white rounded-3xl border border-neutral-200/80 p-4 sm:p-6 lg:p-8 shadow-xs">
      
      <!-- Left: Product Image & Badges -->
      <?php require_once __DIR__ . '/includes/components/product_gallery_view.php'; ?>

      <!-- Right: Product Info & Order Form -->
      <div class="md:col-span-1 lg:col-span-6 flex flex-col justify-between">
        <?php require_once __DIR__ . '/includes/components/product_info_panel.php'; ?>

        <!-- 1-Click Express Checkout Component -->
        <?php require_once __DIR__ . '/includes/components/product_order_form.php'; ?>

      </div>
    </div>

    <!-- Related Products -->
    <?php require_once __DIR__ . '/includes/components/product_related_section.php'; ?>
  </main>

  <!-- Sticky Mobile Buy Bar -->
  <?php require_once __DIR__ . '/includes/components/product_mobile_bar.php'; ?>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/cart_drawer.php'; ?>
  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"<?= $isJskidsProduct ? ' defer' : '' ?>></script>
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
