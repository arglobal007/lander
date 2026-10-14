<?php
declare(strict_types=1);

/**
 * Product Details & 1-Click Express Checkout Page
 * Strictly modular & FAANG-Grade (< 260 lines)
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
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$product = kintecay_get_product_by_id($productId) ?? kintecay_fallback_products()[0];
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
            'district'        => $_POST['district'] ?? '',
            'thana'           => $_POST['thana'] ?? '',
            'address'         => $_POST['customer_address'] ?? '',
            'shipping_charge' => (float)($_POST['shipping_charge'] ?? 70),
            'coupon_code'     => $_POST['coupon_code'] ?? '',
            'discount_amount' => (float)($_POST['discount_amount'] ?? 0),
            'note'            => $_POST['customer_note'] ?? '',
        ];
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
  
  <!-- Favicon -->
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />
  <link rel="alternate icon" href="favicon.ico" />
  <?php require_once __DIR__ . '/includes/components/pwa_meta.php'; ?>
  <?php require_once __DIR__ . '/includes/components/schema_org.php'; ?>

  <!-- FAANG-Grade Compiled Static Tailwind CSS -->
  <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
  <style>
    :root {
      --brand-color: <?= htmlspecialchars($productTheme) ?>;
    }
  </style>
  <link rel="stylesheet" href="assets/css/storefront.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/storefront.css') ?: time()) ?>" />

  <!-- Universal Dual-Language Localization Engine -->
  <script src="assets/js/i18n.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/i18n.js') ?: time()) ?>"></script>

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
      <div class="md:col-span-1 lg:col-span-6 space-y-4">
        <div class="relative overflow-hidden rounded-2xl bg-neutral-100 aspect-square border border-neutral-200">
          <?php if (!empty($product['discount'])): ?>
            <span class="absolute left-3 top-3 z-10 rounded-lg px-2.5 py-1 text-xs font-black text-white shadow-sm" style="background-color: <?= htmlspecialchars($productTheme) ?>;">
              -<?= htmlspecialchars((string)$product['discount']) ?>% <span data-i18n="off"><?= lander_t('off', 'OFF', 'ছাড়') ?></span>
            </span>
          <?php endif; ?>
          
          <img 
            src="<?= htmlspecialchars($product['image']) ?>" 
            alt="<?= htmlspecialchars($product['title']) ?>" 
            class="h-full w-full object-cover transition-transform duration-500 hover:scale-105"
          />
        </div>

        <!-- Trust Features -->
        <div class="grid grid-cols-3 gap-2 sm:gap-2.5 pt-2 text-center text-xs">
          <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
            <div class="font-bold" data-i18n="authentic_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('authentic_badge', '100% Authentic', '১০০% অথেনটিক') ?></div>
            <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="quality_sub"><?= lander_t('quality_sub', 'Premium Quality', 'প্রিমিয়াম কোয়ালিটি') ?></div>
          </div>
          <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
            <div class="font-bold" data-i18n="cod_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('cod_badge', 'Cash on Delivery', 'ক্যাশ অন ডেলিভারি') ?></div>
            <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="cod_sub"><?= lander_t('cod_sub', 'Pay Upon Inspection', 'দেখে মূল্য দিন') ?></div>
          </div>
          <div class="rounded-xl border border-neutral-200 p-2 sm:p-2.5 bg-neutral-50">
            <div class="font-bold" data-i18n="return_badge" style="color: <?= htmlspecialchars($productTheme) ?>;"><?= lander_t('return_badge', 'Return Guarantee', 'রিটার্ন গ্যারান্টি') ?></div>
            <div class="text-[10px] sm:text-[11px] text-neutral-500" data-i18n="return_sub"><?= lander_t('return_sub', 'Within 7 Days', '৭ দিনের মধ্যে') ?></div>
          </div>
        </div>
      </div>

      <!-- Right: Product Info & Order Form -->
      <div class="md:col-span-1 lg:col-span-6 flex flex-col justify-between">
        <div>
          <div class="flex items-center gap-2 mb-2">
            <span class="rounded-full bg-rose-50 px-3 py-1 text-[11px] font-bold text-rose-600 border border-rose-200" data-i18n-badge="<?= htmlspecialchars($product['badge']) ?>">
              <?= htmlspecialchars(lander_translate_badge($product['badge'])) ?>
            </span>
            <span class="text-amber-500 font-bold text-xs">★ <?= htmlspecialchars((string)$product['rating']) ?> (<?= htmlspecialchars((string)$product['reviews']) ?>+ <span data-i18n="reviews_count"><?= lander_t('reviews_count', 'Reviews', 'রিভিউ') ?></span>)</span>
          </div>

          <h1 class="text-[20px] sm:text-[26px] font-black text-neutral-900 leading-snug">
            <?= htmlspecialchars($product['title']) ?>
          </h1>

          <!-- Price & Savings -->
          <div class="flex items-baseline gap-3 my-3">
            <span class="text-[26px] sm:text-[30px] font-black text-rose-600 tabular-nums">
              ৳<?= number_format($product['price']) ?>
            </span>
            <?php if (!empty($product['regular_price'])): ?>
              <span class="text-sm sm:text-base text-neutral-400 line-through tabular-nums">
                ৳<?= number_format($product['regular_price']) ?>
              </span>
              <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200">
                <span data-i18n="savings"><?= lander_t('savings', 'Save', 'সাশ্রয়!') ?></span> ৳<?= number_format($product['regular_price'] - $product['price']) ?>
              </span>
            <?php endif; ?>
          </div>

          <!-- Description -->
          <p class="text-xs sm:text-sm text-neutral-600 leading-relaxed border-y border-neutral-100 py-3 my-3">
            <?= htmlspecialchars($product['description']) ?>
          </p>

          <!-- Delivery Notice -->
          <div class="flex items-center gap-2 text-xs font-semibold text-neutral-700 bg-rose-50/70 p-3 rounded-xl border border-rose-100 mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-rose-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span data-i18n="delivery_guarantee"><?= lander_t('delivery_guarantee', 'Home delivery in 2-3 days nationwide. No advance payment needed.', 'সারা দেশে ২-৩ দিনে হোম ডেলিভারি। কোনো অগ্রিম পেমেন্ট লাগবে না।') ?></span>
          </div>
        </div>

        <!-- 1-Click Express Checkout Component -->
        <?php require_once __DIR__ . '/includes/components/product_order_form.php'; ?>

      </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
      <div class="pt-12">
        <h2 class="text-[18px] sm:text-[22px] font-black text-neutral-900 mb-4" data-i18n="related_products">
          <?= lander_t('related_products', 'You May Also Like', 'আরও পছন্দ হতে পারে') ?>
        </h2>
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
          <?php foreach ($relatedProducts as $rel): ?>
            <a href="product.php?id=<?= $rel['id'] ?>" class="group block rounded-2xl border border-neutral-200 bg-white p-3 hover:border-rose-400 hover:shadow-md transition-all">
              <div class="aspect-square rounded-xl overflow-hidden bg-neutral-100 mb-2">
                <img src="<?= htmlspecialchars($rel['image']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" class="h-full w-full object-cover group-hover:scale-105 transition-transform" />
              </div>
              <h4 class="text-xs font-bold text-neutral-900 line-clamp-1 group-hover:text-rose-600 transition-colors"><?= htmlspecialchars($rel['title']) ?></h4>
              <div class="text-xs font-black text-rose-600 mt-1">৳<?= number_format($rel['price']) ?></div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <!-- Sticky Mobile Buy Bar -->
  <div class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-neutral-200 p-2.5 px-4 flex items-center justify-between shadow-2xl">
    <div class="flex items-center gap-3">
      <a href="/" class="flex flex-col items-center text-neutral-500 hover:text-rose-600 text-[10px] font-medium" title="<?= htmlspecialchars(lander_t('home', 'Home', 'হোম')) ?>">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span data-i18n="home"><?= lander_t('home', 'Home', 'হোম') ?></span>
      </a>
      <div class="h-5 w-px bg-neutral-200"></div>
      <div>
        <div class="text-[10px] text-neutral-500 font-medium" data-i18n="order_amount_label"><?= lander_t('order_amount_label', 'Order Total:', 'অর্ডার মূল্য:') ?></div>
        <div class="text-base font-black text-rose-600 leading-none tabular-nums">৳<?= number_format($product['price']) ?></div>
      </div>
    </div>
    <?php if ($isOutOfStock): ?>
      <a href="tel:<?= htmlspecialchars($store['phone']) ?>" class="rounded-xl bg-amber-600 hover:bg-amber-700 px-4 py-2.5 text-xs font-black text-white shadow-md active:scale-95 transition-transform flex items-center gap-1.5">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        <span data-i18n="out_of_stock"><?= lander_t('out_of_stock', 'Out of Stock (Call us)', 'স্টক শেষ (কল করুন)') ?></span>
      </a>
    <?php else: ?>
      <a href="#order-section" class="rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-extrabold text-white shadow-md active:scale-95 transition-transform">
        <span data-i18n="order_now_btn"><?= lander_t('order_now_btn', 'Order Now', 'এখনই অর্ডার করুন') ?></span>
      </a>
    <?php endif; ?>
  </div>

  <?php require_once __DIR__ . '/includes/components/footer.php'; ?>
  <?php require_once __DIR__ . '/includes/components/cart_drawer.php'; ?>
  <script src="assets/js/storefront.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/storefront.js') ?: time()) ?>"></script>
  <?php if (function_exists('render_tracking_footer')) { render_tracking_footer(); } ?>
</body>
</html>
