<?php

/**
 * Lander Project: Checkout Section (Tailwind CSS Version)
 *
 * This file handles both rendering and processing of the checkout form.
 * It has been refactored for improved security, readability, and functionality
 * using Tailwind CSS for a fully responsive, utility-first design.
 *
 * Security Focus:
 * 1. CSRF Protection: A token is generated and validated for each form submission.
 * 2. Server-Side Price Calculation: All prices are recalculated on the server
 *    to prevent client-side manipulation.
 *
 * @version 3.0 (Refactored with Tailwind CSS by AI Assistant)
 * @author Senior PHP Developer & Cybersecurity Analyst
 */

// --- [ STEP 1 & 2: PHP LOGIC - UNCHANGED ] ---
// The entire PHP logic section from your original file remains the same.
// We are only changing the presentation layer (HTML/CSS) in STEP 3.

require_once __DIR__ . '/../../system/bootstrap.php';

$themeHelperPath = __DIR__ . '/../landing_checkout_helper.php';
if (!function_exists('baby_katha_checkout_theme_defaults') && is_file($themeHelperPath)) {
    require_once $themeHelperPath;
}

$checkoutImageFallback = 'https://i.ibb.co/L6K4ZJz/diaper.png';

if (!function_exists('baby_katha_checkout_resolve_image_url')) {
    function baby_katha_checkout_resolve_image_url(?string $rawUrl, ?string $fallback = null): string
    {
        $url = trim((string)$rawUrl);
        if ($url === '') return $fallback ?? '';
        $normalized = str_replace('\\', '/', $url);
        if (preg_match('#^(https?:)?//#i', $normalized) || strncasecmp($normalized, 'data:', 5) === 0) return $normalized;
        $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
        if ($normalized[0] === '/') return ($base !== '' ? $base : '') . $normalized;
        return ($base !== '' ? $base . '/' : '/') . ltrim($normalized, '/');
    }
}

$inlineThemeDefaults = [
    'primary-color' => '#F37121', 'secondary-color' => '#111D5E', 'background-color' => '#f9f9f9',
    'text-color' => '#333333', 'border-color' => '#e0e0e0', 'error-color' => '#d93025',
    'success-color' => '#28a745', 'accent-color' => '#fff8f2',
];

if (!isset($theme_colors) || !is_array($theme_colors) || empty($theme_colors)) {
    if (isset($GLOBALS['baby_katha_checkout_theme_colors']) && is_array($GLOBALS['baby_katha_checkout_theme_colors'])) {
        $theme_colors = $GLOBALS['baby_katha_checkout_theme_colors'];
    } elseif (function_exists('baby_katha_detect_landing_theme_colors')) {
        $theme_colors = baby_katha_detect_landing_theme_colors($_SERVER['SCRIPT_FILENAME'] ?? null);
    } elseif (function_exists('baby_katha_checkout_theme_defaults')) {
        $theme_colors = baby_katha_checkout_theme_defaults();
    } else {
        $theme_colors = $inlineThemeDefaults;
    }
} elseif (function_exists('baby_katha_prepare_theme_colors')) {
    $theme_colors = baby_katha_prepare_theme_colors($theme_colors);
}

$preparedThemeColors = [];
foreach ($inlineThemeDefaults as $token => $fallbackColor) {
    $value = $theme_colors[$token] ?? $fallbackColor;
    if (function_exists('baby_katha_normalize_theme_color')) {
        $value = baby_katha_normalize_theme_color((string)$value, $fallbackColor);
    }
    $preparedThemeColors[$token] = $value;
}
$themeCssDeclarations = implode("\n", array_map(
    static fn($token, $value): string => sprintf('--%s: %s;', $token, htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')),
    array_keys($preparedThemeColors), $preparedThemeColors
));

if (!isset($checkoutProfile) || empty($checkoutProfile) || empty($checkoutProfile['products'])) {
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout configuration is missing.</div>';
    return;
}
$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);
baby_katha_products_ensure_size_options_column($pdo);
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_token'];
$needsHydration = false;
foreach ($checkoutProfile['products'] as $product) { if (!isset($product['id']) && !isset($product['product_id'])) { $needsHydration = true; break; } }
if ($needsHydration && isset($checkoutProfile['id'])) {
    $stmt = $pdo->prepare('SELECT p.id, p.name, p.price, p.image_url, p.size_options FROM products p INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL');
    $stmt->execute([$checkoutProfile['id']]);
    $hydratedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($hydratedProducts)) $checkoutProfile['products'] = $hydratedProducts;
}
$productsById = [];
foreach ($checkoutProfile['products'] as $product) {
    $productId = (int)($product['id'] ?? $product['product_id'] ?? 0);
    if ($productId > 0) {
        $resolvedImage = baby_katha_checkout_resolve_image_url($product['image_url'] ?? '', $checkoutImageFallback);
        $comparePrice = null;
        foreach (['compare_price','original_price','mrp'] as $priceKey) { if (isset($product[$priceKey]) && is_numeric($product[$priceKey])) { $comparePrice = (float)$product[$priceKey]; break; } }
        $productsById[$productId] = [
            'id' => $productId, 'name' => $product['name'] ?? 'Unknown Product', 'price' => (float)($product['price'] ?? 0.0),
            'image_url' => $resolvedImage, 'size_options' => $product['size_options'] ?? null, 'compare_price' => $comparePrice,
        ];
    }
}
$checkoutProfile['products'] = $productsById;
$productSizeOptionsMap = [];
foreach ($checkoutProfile['products'] as $productId => &$productData) {
    $decodedSizes = baby_katha_decode_size_options($productData['size_options'] ?? null);
    if (!empty($decodedSizes)) $productSizeOptionsMap[$productId] = $decodedSizes;
    $productData['size_options'] = $decodedSizes;
}
unset($productData);
$productKeyOrder = array_keys($checkoutProfile['products']);
$defaultProductId = !empty($productKeyOrder) ? (int)$productKeyOrder[0] : 0;
if (empty($checkoutProfile['products'])) {
    error_log('Checkout render aborted: unable to resolve product IDs for checkout profile ID ' . ($checkoutProfile['id'] ?? 'unknown'));
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout products are misconfigured. Please contact support.</div>';
    return;
}
$deliveryOptions = ['inside' => ['label' => 'ঢাকার মধ্যে ডেলিভারি', 'charge' => (int)($checkoutProfile['delivery_charge_inside'] ?? 60)], 'outside' => ['label' => 'ঢাকার বাইরে ডেলিভারি', 'charge' => (int)($checkoutProfile['delivery_charge_outside'] ?? 120)]];
$detectedSourceFilename = basename((string)($checkoutProfile['source_filename'] ?? $checkoutProfile['page_filename'] ?? $current_page_filename ?? $landingPageFilename ?? $_SERVER['SCRIPT_FILENAME'] ?? ''));
$errors = $_SESSION['checkout_errors'] ?? [];
$oldInput = $_SESSION['checkout_old_input'] ?? ['full_name' => '', 'phone' => '', 'address' => '', 'shipping_option' => 'inside', 'note' => '', 'source_filename' => $detectedSourceFilename, 'package' => $defaultProductId ? (string)$defaultProductId : '', 'size' => ''];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);
$oldInput['source_filename'] = basename($oldInput['source_filename'] ?? $detectedSourceFilename);
$oldInput['size'] = $oldInput['size'] ?? '';
$oldPackageId = (int)($oldInput['package'] ?? 0);
if ($oldPackageId <= 0 || !isset($checkoutProfile['products'][$oldPackageId])) $oldInput['package'] = $defaultProductId ? (string)$defaultProductId : '';
$oldQuantities = $_SESSION['checkout_old_quantities'] ?? [];
unset($_SESSION['checkout_old_quantities']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) { unset($_SESSION['csrf_token']); die('Invalid security token.'); }
    $oldInput = ['full_name' => baby_katha_array_string($_POST, 'full_name'), 'phone' => baby_katha_array_string($_POST, 'phone'), 'address' => baby_katha_array_string($_POST, 'address'), 'shipping_option' => baby_katha_array_string($_POST, 'shipping_option'), 'note' => baby_katha_array_string($_POST, 'note'), 'source_filename' => basename(baby_katha_array_string($_POST, 'source_filename')), 'package' => baby_katha_array_string($_POST, 'package'), 'size' => baby_katha_array_string($_POST, 'size')];
    $submittedQuantities = $_POST['quantities'] ?? [];
    $selectedPackageId = (int)$oldInput['package'];
    $selectedSizeLabel = '';
    if (empty($oldInput['full_name'])) $errors['full_name'] = 'অনুগ্রহ করে আপনার পূর্ণ নাম লিখুন।';
    if (empty($oldInput['address'])) $errors['address'] = 'ডেলিভারি ঠিকানা লিখুন।';
    if (!array_key_exists($oldInput['shipping_option'], $deliveryOptions)) $errors['shipping'] = 'অনুগ্রহ করে একটি বৈধ ডেলিভারি অপশন নির্বাচন করুন।';
    if ($selectedPackageId <= 0 || !isset($productsById[$selectedPackageId])) $errors['package'] = 'অনুগ্রহ করে একটি প্যাকেজ নির্বাচন করুন।';
    $availableSizesForSelectedProduct = $productSizeOptionsMap[$selectedPackageId] ?? [];
    if (!empty($availableSizesForSelectedProduct)) {
        $allowedSizeValues = array_column($availableSizesForSelectedProduct, 'value');
        if ($oldInput['size'] === '' || !in_array($oldInput['size'], $allowedSizeValues, true)) { $errors['size'] = 'অনুগ্রহ করে একটি সাইজ নির্বাচন করুন।'; } else { foreach ($availableSizesForSelectedProduct as $sizeOption) { if ($sizeOption['value'] === $oldInput['size']) { $selectedSizeLabel = $sizeOption['label']; break; } } }
    } else { $oldInput['size'] = ''; }
    $phoneDigits = preg_replace('/\D+/', '', $oldInput['phone']);
    if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) $errors['phone'] = 'একটি বৈধ ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন (০১XXXXXXXXX)।';
    if (count($errors) === 0) {
        $subtotal = 0; $orderItems = [];
        if ($selectedPackageId > 0 && !isset($submittedQuantities[$selectedPackageId])) $submittedQuantities[$selectedPackageId] = 1;
        foreach ($submittedQuantities as $productId => $quantity) {
            $productId = (int)$productId; if ($selectedPackageId > 0 && $productId !== $selectedPackageId) continue;
            if (isset($productsById[$productId])) {
                $product = $productsById[$productId]; $safeQuantity = max(1, (int)$quantity);
                $orderItems[] = ['product_id' => $product['id'], 'quantity' => $safeQuantity, 'price_per_unit' => $product['price'], 'name' => $product['name'], 'image_url' => $product['image_url'], 'selected_size' => $oldInput['size'], 'selected_size_label' => $selectedSizeLabel, 'line_total' => $product['price'] * $safeQuantity];
                $subtotal += $product['price'] * $safeQuantity;
            }
        }
        if (empty($orderItems)) { $errors['package'] = 'নির্বাচিত প্যাকেজ পাওয়া যায়নি। আবার চেষ্টা করুন।'; } else {
            $shippingCharge = $deliveryOptions[$oldInput['shipping_option']]['charge']; $total = $subtotal + $shippingCharge;
            $sourceLandingPageId = null;
            if (!empty($oldInput['source_filename'])) { try { $resolvedLanding = baby_katha_fetch_landing_page($pdo, $oldInput['source_filename']); $sourceLandingPageId = isset($resolvedLanding['id']) ? (int)$resolvedLanding['id'] : null; if ($sourceLandingPageId !== null && $sourceLandingPageId <= 0) $sourceLandingPageId = null; } catch (Throwable $e) { if (APP_LOG_DEBUG) error_log('[checkout_section] Unable to resolve landing page: ' . $e->getMessage()); } }
            $orderNumber = baby_katha_generate_order_number();
            $shippingAddressDetails = [$deliveryOptions[$oldInput['shipping_option']]['label'], 'ডেলিভারি চার্জ: ৳' . number_format($shippingCharge)];
            if ($selectedSizeLabel !== '') $shippingAddressDetails[] = 'প্রয়োজনীয় সাইজ: ' . $selectedSizeLabel;
            if (!empty($oldInput['note'])) $shippingAddressDetails[] = 'গ্রাহকের নোট: ' . $oldInput['note'];
            $fullShippingAddress = $oldInput['address'] . PHP_EOL . PHP_EOL . implode(PHP_EOL, $shippingAddressDetails);
            try {
                $pdo->beginTransaction();
                $orderStmt = $pdo->prepare('INSERT INTO orders (order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, source_filename, source_landing_page_id) VALUES (:order_number, :customer_name, :customer_phone, :shipping_address, :billing_address, :total_amount, :status, :source_filename, :source_landing_page_id)');
                $orderStmt->execute(['order_number' => $orderNumber, 'customer_name' => $oldInput['full_name'], 'customer_phone' => $phoneDigits, 'shipping_address' => $fullShippingAddress, 'billing_address' => $oldInput['address'], 'total_amount' => number_format($total, 2, '.', ''), 'status' => 'Pending', 'source_filename' => $oldInput['source_filename'] ?: null, 'source_landing_page_id' => $sourceLandingPageId]);
                $orderId = (int)$pdo->lastInsertId();
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)');
                foreach ($orderItems as $item) { $itemStmt->execute(['order_id' => $orderId, 'product_id' => $item['product_id'], 'quantity' => $item['quantity'], 'price_per_unit' => number_format($item['price_per_unit'], 2, '.', '')]); }
                $pdo->commit();
                $_SESSION['thank_you_data'] = ['order_id' => $orderId, 'order_number' => $orderNumber, 'full_name' => $oldInput['full_name'], 'phone' => $phoneDigits, 'address' => $oldInput['address'], 'shipping_label' => $deliveryOptions[$oldInput['shipping_option']]['label'], 'note' => $oldInput['note'], 'products' => $orderItems, 'subtotal' => $subtotal, 'shipping_charge' => $shippingCharge, 'total' => $total, 'source_filename' => $oldInput['source_filename'], 'source_landing_page_id' => $sourceLandingPageId, 'selected_size' => $oldInput['size'], 'selected_size_label' => $selectedSizeLabel];
                unset($_SESSION['csrf_token']);
                $thankYouPage = defined('THANK_YOU_PAGE') ? trim((string)THANK_YOU_PAGE) : 'thank_you.php';
                if ($thankYouPage === '') {
                    $thankYouPage = 'thank_you.php';
                }
                if (!preg_match('#^https?://#i', $thankYouPage)) {
                    $thankYouPage = '/' . ltrim($thankYouPage, '/');
                }
                lander_redirect($thankYouPage);
            } catch (PDOException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors['general'] = 'অর্ডার সম্পন্ন করতে সমস্যা হচ্ছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।'; error_log('Checkout order save failed: ' . $e->getMessage()); }
        }
    }
    if (!empty($errors) && APP_LOG_DEBUG) {
        error_log('[checkout_section] validation failed: ' . json_encode($errors, JSON_UNESCAPED_UNICODE));
    }
    $_SESSION['checkout_errors'] = $errors; $_SESSION['checkout_old_input'] = $oldInput; $_SESSION['checkout_old_quantities'] = array_map('intval', $submittedQuantities ?? []);
    lander_redirect($_SERVER['REQUEST_URI'] . '#order-form');
}

$formAction = htmlspecialchars((string)($_SERVER['REQUEST_URI'] ?? ''), ENT_QUOTES, 'UTF-8');
$defaultShippingOption = $oldInput['shipping_option'] ?? 'inside';
$isFreeDelivery = !empty($checkoutProfile['is_free_delivery']) || (($deliveryOptions['inside']['charge'] == 0) && ($deliveryOptions['outside']['charge'] == 0));
$initialSelectedProductId = (int)($oldInput['package'] ?? $defaultProductId);
if ($initialSelectedProductId <= 0 || !isset($checkoutProfile['products'][$initialSelectedProductId])) $initialSelectedProductId = $defaultProductId;
$quantityDefaults = [];
foreach ($checkoutProfile['products'] as $productId => $productData) { $quantityDefaults[$productId] = max(1, (int)($oldQuantities[$productId] ?? 1)); }
$initialProduct = $checkoutProfile['products'][$initialSelectedProductId] ?? reset($checkoutProfile['products']);
$initialQuantity = $quantityDefaults[$initialSelectedProductId] ?? 1;
$defaultProductImage = $initialProduct['image_url'] ?? baby_katha_checkout_resolve_image_url('', $checkoutImageFallback);
$initialProductName = $initialProduct['name'] ?? 'পণ্য';
$initialProductPrice = (float)($initialProduct['price'] ?? 0.0);
$initialSubtotal = $initialProductPrice * $initialQuantity;
$initialDeliveryCharge = $isFreeDelivery ? 0 : ($deliveryOptions[$defaultShippingOption]['charge'] ?? 0);
$initialTotal = $initialSubtotal + $initialDeliveryCharge;
$productSizeOptionsJson = json_encode((object)$productSizeOptionsMap, JSON_UNESCAPED_UNICODE);
$initialProductSizeOptions = $productSizeOptionsMap[$initialSelectedProductId] ?? [];
$sizeSectionShouldRender = !empty($productSizeOptionsMap);
$sizeCardInitialAttribute = empty($initialProductSizeOptions) ? ' style="display: none;"' : '';
$selectedSizeValue = $oldInput['size'] ?? '';
$checkoutCurrencyCode = baby_katha_tracking_currency();
$beginCheckoutItems = [];
$beginCheckoutValue = 0.0;
foreach ($checkoutProfile['products'] as $productId => $productData) {
    $price = (float)($productData['price'] ?? 0.0);
    $quantity = max(1, (int)($quantityDefaults[$productId] ?? 1));
    $beginCheckoutValue += $price * $quantity;
    $beginCheckoutItems[] = [
        'item_id' => (string)($productData['sku'] ?? $productData['id'] ?? $productId),
        'item_name' => $productData['name'] ?? ('Package ' . $productId),
        'price' => round($price, 2),
        'quantity' => $quantity,
    ];
}
$checkoutDataLayerPayload = [];
if ($beginCheckoutItems !== []) {
    $checkoutDataLayerPayload = [
        'event' => 'begin_checkout',
        'currency' => $checkoutCurrencyCode,
        'value' => round($beginCheckoutValue, 2),
        'items' => array_values($beginCheckoutItems),
        'landing_page' => $oldInput['source_filename'],
    ];
}
?>
<?php // ==================================================================================== ?>
<?php // --- STEP 3: PRESENTATION (HTML & JS) --- Tailwind CSS Version --- ?>
<?php // ==================================================================================== ?>

<?php if (!defined('BABY_KATHA_CHECKOUT_ASSETS_EMITTED')): define('BABY_KATHA_CHECKOUT_ASSETS_EMITTED', true); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        // Set default font for Tailwind CSS
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Hind Siliguri', 'sans-serif'] } } }
        };
    </script>
    <style>
        /* Custom styles for number input arrows */
        input[type=number]::-webkit-outer-spin-button,
        input[type=number]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        input[type=number] { -moz-appearance: textfield; }
    </style>
<?php endif; ?>

<style>
    /* Dynamic theme colors are injected here */
    .baby-katha-checkout-wrapper { <?php echo $themeCssDeclarations; ?> }
    .package-card-label.selected {
        border-color: var(--primary-color);
        box-shadow: 0 6px 18px rgba(243, 113, 33, 0.18);
    }
    .package-card-label .radio-indicator-dot {
        transition: background-color 0.2s ease;
    }
    .package-radio-input:checked + .radio-indicator .radio-indicator-dot,
    .package-card-label.selected .radio-indicator-dot {
        background-color: var(--primary-color);
    }
    .package-card-label.selected .bg-[#F75B5B] {
        border-color: transparent;
    }
</style>

<?php if (!empty($checkoutDataLayerPayload)): ?>
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(<?php echo json_encode($checkoutDataLayerPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
    </script>
<?php endif; ?>

<section class="baby-katha-checkout-wrapper bg-[var(--background-color)]">
    <form id="checkout-form" method="POST" action="<?php echo $formAction; ?>" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        <input type="hidden" name="source_filename" value="<?php echo htmlspecialchars($oldInput['source_filename']); ?>">
        <input type="hidden" name="shipping_option" id="shipping-option-input" value="<?php echo htmlspecialchars($defaultShippingOption); ?>">

        <div class="max-w-6xl mx-auto px-4 py-8 md:py-12">
            <div class="text-center mb-8">
                <h1 class="text-3xl md:text-4xl font-bold text-[var(--secondary-color)]">অর্ডার করতে নিচের ফর্মে আপনার নাম, পূর্ণ ঠিকানা এবং মোবাইল নাম্বার লিখুন।</h1>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="p-4 mb-6 text-sm text-red-800 bg-red-100 rounded-lg" role="alert">
                    <span class="font-bold">কিছু তথ্যে ভুল রয়েছে!</span>
                    <ul class="mt-1.5 ml-4 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- Left Column: Product Selection & Form -->
                <div class="lg:col-span-2 flex flex-col gap-6">
                    
                    <!-- Package Selection Card -->
                    <div class="flex flex-col gap-4">
                        <?php foreach ($checkoutProfile['products'] as $product): ?>
                        <?php
                            $productId = (int)$product['id'];
                            $isChecked = $initialSelectedProductId === $productId;
                            $hasCompare = ($product['compare_price'] ?? null) !== null 
                                          && (float)$product['compare_price'] > (float)$product['price'];
                        ?>
                        <label
                            class="package-card-label relative p-3 bg-white border border-gray-200 rounded-xl flex items-center gap-3 cursor-pointer transition-all duration-150 hover:border-[var(--primary-color)]/60 <?php echo $isChecked ? 'selected' : ''; ?>">
                            
                            <input type="radio"
                                   class="package-radio-input absolute inset-0 opacity-0 pointer-events-none"
                                   name="package"
                                   value="<?php echo $productId; ?>"
                                   data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', '')); ?>"
                                   data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                   data-image="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
                                <?php echo $isChecked ? 'checked' : ''; ?>>

                            <!-- Radio Circle -->
                             <div class="radio-indicator absolute left-2 top-2 w-5 h-5 bg-white border-2 border-[var(--primary-color)] rounded-full flex items-center justify-center z-10">
                                <div class="w-3 h-3 rounded-full radio-indicator-dot transition-colors"></div>
                            </div>
                            
                            <!-- Image Box -->
                            <div class="w-20 h-20 border-2 border-[var(--primary-color)] rounded-xl overflow-hidden bg-white flex-shrink-0">
                                <img src="<?php echo htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : $checkoutImageFallback); ?>"
                                     class="w-full h-full object-cover">
                            </div>
                            
                            <!-- Content -->
                            <div class="flex-grow min-w-0">
                                <h3 class="font-semibold text-gray-700 text-base leading-tight line-clamp-2">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h3>
                                <div class="flex items-center justify-between mt-2">
                                    <div class="flex items-baseline gap-2">
                                        <span class="bg-[#F75B5B] text-white font-bold text-xl py-0.5 px-2 rounded-md">
                                            ৳<?php echo number_format((float)$product['price'], 0); ?>
                                        </span>
                                        <?php if ($hasCompare): ?>
                                        <span class="text-sm text-gray-400 line-through">
                                            ৳<?php echo number_format((float)$product['compare_price'], 0); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="text-gray-600 font-semibold mr-1 text-xs">Qty:</span>
                                        <button type="button" class="qty-btn w-6 h-6 flex items-center justify-center rounded-full border text-gray-600" data-action="decrease">-</button>
                                        <input type="number"
                                               class="qty-input w-10 h-7 text-center border-x-0 focus:ring-0 text-sm text-gray-700"
                                               name="quantities[<?php echo $productId; ?>]"
                                               value="<?php echo $quantityDefaults[$productId] ?? 1; ?>" min="1">
                                        <button type="button" class="qty-btn w-6 h-6 flex items-center justify-center rounded-full border text-gray-600" data-action="increase">+</button>
                                    </div>
                                </div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if ($sizeSectionShouldRender): ?>
                    <div id="size-options-card" class="relative border-2 border-[var(--primary-color)] rounded-lg p-4 pt-9 bg-white shadow-sm"<?php echo $sizeCardInitialAttribute; ?>>
                        <div class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-[var(--primary-color)] text-white font-semibold text-sm px-4 py-1 rounded-md shadow-md">
                            সাইজ বাছাই করুন <span class="text-white/80 font-bold">*</span>
                        </div>
                        <div id="size-options-list" class="flex flex-wrap gap-x-6 gap-y-3">
                            <!-- JS will render size options here -->
                        </div>
                        <?php if (isset($errors['size'])): ?>
                            <p class="mt-2 text-sm text-[var(--error-color)]"><?php echo htmlspecialchars($errors['size']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Delivery Information Card -->
                    <div class="bg-white border border-[var(--border-color)] rounded-2xl p-7 shadow-md" id="order-form">
                        <div class="flex items-center gap-2 mb-5">
                            <div class="w-2 h-6 bg-[var(--primary-color)] rounded"></div>
                            <h3 class="text-2xl font-semibold text-[var(--secondary-color)]">ডেলিভারি তথ্য</h3>
                        </div>
                        <div class="space-y-5">
                            <div>
                                <label for="name" class="block font-semibold text-gray-700 mb-1.5">আপনার নাম <span class="text-red-500">*</span></label>
                                <input type="text" id="name" name="full_name" placeholder="এখানে আপনার সম্পূর্ণ নাম লিখুন" value="<?php echo htmlspecialchars($oldInput['full_name']); ?>"
                                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-[15px] text-gray-700 placeholder-gray-400 focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/40 transition-all duration-200 <?php echo isset($errors['full_name']) ? 'border-red-500' : '' ?>" required>
                                <?php if (isset($errors['full_name'])): ?>
                                    <p class="mt-1 text-sm text-[var(--error-color)]"><?php echo htmlspecialchars($errors['full_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="phone" class="block font-semibold text-gray-700 mb-1.5">আপনার মোবাইল নাম্বার <span class="text-red-500">*</span></label>
                                <input type="tel" id="phone" name="phone" placeholder="সচল একটি মোবাইল নাম্বার দিন" value="<?php echo htmlspecialchars($oldInput['phone']); ?>"
                                       class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-[15px] text-gray-700 placeholder-gray-400 focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/40 transition-all duration-200 <?php echo isset($errors['phone']) ? 'border-red-500' : '' ?>" required>
                                <?php if (isset($errors['phone'])): ?>
                                    <p class="mt-1 text-sm text-[var(--error-color)]"><?php echo htmlspecialchars($errors['phone']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="address" class="block font-semibold text-gray-700 mb-1.5">আপনার ঠিকানা <span class="text-red-500">*</span></label>
                                <textarea id="address" name="address" rows="3" placeholder="বাসা/হোল্ডিং, রোড, এলাকা, থানা, জেলা"
                                          class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-[15px] text-gray-700 placeholder-gray-400 focus:border-[var(--primary-color)] focus:ring-2 focus:ring-[var(--primary-color)]/40 transition-all duration-200 <?php echo isset($errors['address']) ? 'border-red-500' : '' ?>" required><?php echo htmlspecialchars($oldInput['address']); ?></textarea>
                                <?php if (isset($errors['address'])): ?>
                                    <p class="mt-1 text-sm text-[var(--error-color)]"><?php echo htmlspecialchars($errors['address']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right Column (Sticky Summary) -->
                <div class="lg:sticky lg:top-6 h-fit">
                    <div class="bg-white border border-[var(--border-color)] rounded-2xl p-7 shadow-md">
                        <div class="flex items-center gap-2 mb-4">
                            <div class="w-2 h-6 bg-[var(--primary-color)] rounded"></div>
                            <h3 class="text-2xl font-semibold text-[var(--secondary-color)]">Order Summary</h3>
                        </div>
                        <div class="mt-3 space-y-3">
                            <div class="flex justify-between items-center py-4 border-b border-dashed border-gray-200">
                                <div class="flex items-center gap-4">
                                    <img id="summary-img" src="<?php echo htmlspecialchars($defaultProductImage); ?>" alt="Product" class="w-16 h-16 rounded-lg object-cover shadow-sm border border-gray-200">
                                    <div>
                                        <span id="summary-product-name" class="font-semibold text-gray-800 block leading-tight"><?php echo htmlspecialchars($initialProductName); ?></span>
                                        <small id="summary-product-qty" class="text-gray-500">× <?php echo $initialQuantity; ?></small>
                                    </div>
                                </div>
                                <span id="summary-product-price" class="font-semibold text-gray-800 text-lg">৳<?php echo number_format($initialSubtotal, 0); ?></span>
                            </div>
                            <div class="flex justify-between items-center py-2 text-gray-700">
                                <span>Subtotal</span>
                                <span id="summary-subtotal" class="font-medium">৳<?php echo number_format($initialSubtotal, 0); ?></span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-dashed border-gray-200 <?php echo $isFreeDelivery ? 'hidden' : ''; ?>" id="delivery-charge-section">
                                <span>ডেলিভারি চার্জ</span>
                                <span id="summary-delivery" class="font-medium">৳<?php echo number_format($initialDeliveryCharge, 0); ?></span>
                            </div>
                            <div class="flex justify-between items-center pt-4 text-xl font-bold text-[var(--primary-color)]">
                                <span>সর্বমোট</span>
                                <span id="summary-total">৳<?php echo number_format($initialTotal, 0); ?></span>
                            </div>
                        </div>
                        <div class="mt-6 <?php echo $isFreeDelivery ? 'hidden' : ''; ?>" id="delivery-options-container">
                            <h4 class="font-semibold mb-2 text-gray-700 text-[15px]">ডেলিভারি এলাকা</h4>
                            <div class="space-y-3">
                                <?php foreach ($deliveryOptions as $key => $option): ?>
                                <label class="flex items-center gap-3 p-4 border rounded-xl cursor-pointer transition-all duration-200 hover:bg-orange-50 hover:border-[var(--primary-color)] has-[:checked]:bg-orange-50 has-[:checked]:border-[var(--primary-color)] has-[:checked]:ring-2 has-[:checked]:ring-orange-100">
                                    <input type="radio" name="delivery_area" value="<?php echo htmlspecialchars(number_format($option['charge'], 2, '.', '')); ?>" data-option-key="<?php echo $key; ?>"
                                           class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" <?php echo $defaultShippingOption === $key ? 'checked' : ''; ?>>
                                    <div class="flex justify-between w-full font-medium text-[15px] text-gray-700">
                                        <span><?php echo htmlspecialchars($option['label']); ?></span>
                                        <span class="font-semibold text-gray-800">৳<?php echo number_format($option['charge'], 0); ?></span>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mt-6 text-center text-lg font-bold text-white bg-gradient-to-r from-green-500 to-green-600 rounded-xl p-4 shadow-sm <?php echo $isFreeDelivery ? '' : 'hidden'; ?>">
                            <strong>সারা বাংলাদেশে ফ্রি ডেলিভারি! 🎉</strong>
                        </div>
                        <div class="mt-7">
                            <button type="submit" class="w-full flex justify-between items-center bg-[var(--primary-color)] text-white text-lg font-bold py-4 px-6 rounded-xl shadow-lg hover:opacity-90 transition-all transform hover:-translate-y-0.5">
                                <span><i class="fa-solid fa-lock mr-2"></i> অর্ডার কনফার্ম করুন</span>
                                <span id="btn-total" class="font-bold">৳<?php echo number_format($initialTotal, 0); ?></span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // [ JAVASCRIPT LOGIC - UNCHANGED ]
        const isFreeDelivery = <?php echo $isFreeDelivery ? 'true' : 'false'; ?>;
        const form = document.getElementById('checkout-form');
        const summaryImg = document.getElementById('summary-img');
        const shippingOptionInput = document.getElementById('shipping-option-input');
        
        const summaryProductName = document.getElementById('summary-product-name');
        const summaryProductQty = document.getElementById('summary-product-qty');
        const summaryProductPrice = document.getElementById('summary-product-price');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryDelivery = document.getElementById('summary-delivery');
        const summaryTotal = document.getElementById('summary-total');
        const btnTotal = document.getElementById('btn-total');
        const productSizeOptionsMap = <?php echo $productSizeOptionsJson ?: '{}'; ?>;
        const sizeCard = document.getElementById('size-options-card');
        const sizeOptionsList = document.getElementById('size-options-list');
        const formatAmount = (value) => {
            const number = Number.isFinite(value) ? value : parseFloat(value) || 0;
            try { return new Intl.NumberFormat('bn-BD').format(Math.round(number)); } 
            catch (error) { return Math.round(number).toString(); }
        };

        const escapeHtml = (value = '') => String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        function syncPackageVisualState() {
            document.querySelectorAll('.package-card-label').forEach(label => {
                const radio = label.querySelector('.package-radio-input');
                label.classList.toggle('selected', Boolean(radio && radio.checked));
            });
        }

        function renderSizeOptions(options) {
            if (!sizeCard || !sizeOptionsList) return;
            const previousValue = form.querySelector('input[name="size"]:checked')?.value || '<?php echo $selectedSizeValue; ?>';
            const safeOptions = Array.isArray(options) ? options : [];

            if (!safeOptions.length) {
                sizeCard.style.display = 'none';
                sizeOptionsList.innerHTML = '';
                return;
            }

            sizeCard.style.display = '';
            const markup = safeOptions.map((option, index) => {
                const label = String(option?.label ?? '').trim();
                const value = String(option?.value ?? '').trim() || label;
                if (!label) return '';
                const optionId = `size-option-dynamic-${index}`;
                const isChecked = previousValue ? (previousValue === value) : (index === 0);
                return `
                    <label class="flex items-center gap-2 text-base font-medium text-[var(--secondary-color)] cursor-pointer" for="${optionId}">
                        <input type="radio" id="${optionId}" name="size" value="${escapeHtml(value)}" class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" ${isChecked ? 'checked' : ''}>
                        <span>${escapeHtml(label)}</span>
                    </label>
                `;
            }).join('');
            sizeOptionsList.innerHTML = markup;
        }

        function refreshSizeOptionsForSelectedPackage() {
            if (!sizeCard || !sizeOptionsList) return;
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) { renderSizeOptions([]); return; }
            const productId = selectedPackage.value;
            const rawOptions = productSizeOptionsMap[productId];
            const options = Array.isArray(rawOptions) ? rawOptions : [];
            renderSizeOptions(options);
        }

        function updateSummary() {
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) return;

            const basePrice = parseFloat(selectedPackage.dataset.price);
            const productName = selectedPackage.dataset.name;
            const productImage = selectedPackage.dataset.image;
            const labelEl = selectedPackage.closest('label');
            const quantityInput = labelEl.querySelector('.qty-input');
            const quantity = parseInt(quantityInput.value, 10) || 1;
            const subtotal = basePrice * quantity;
            let deliveryCharge = 0;

            if (!isFreeDelivery) {
                const selectedDelivery = form.querySelector('input[name="delivery_area"]:checked');
                deliveryCharge = selectedDelivery ? parseFloat(selectedDelivery.value) : 0;
                if (shippingOptionInput && selectedDelivery) {
                    shippingOptionInput.value = selectedDelivery.dataset.optionKey;
                }
            } else if (shippingOptionInput) {
                shippingOptionInput.value = 'inside';
            }

            const total = subtotal + deliveryCharge;

            summaryImg.src = productImage;
            summaryProductName.textContent = productName;
            summaryProductQty.textContent = '× ' + quantity;
            summaryProductPrice.textContent = '৳' + formatAmount(subtotal);
            summarySubtotal.textContent = '৳' + formatAmount(subtotal);
            summaryDelivery.textContent = isFreeDelivery ? 'ফ্রি' : '৳' + formatAmount(deliveryCharge);
            summaryTotal.textContent = '৳' + formatAmount(total);
            btnTotal.textContent = '৳' + formatAmount(total);
            syncPackageVisualState();
        }

        form.addEventListener('change', function(e) {
            if (e.target.name === 'package' || e.target.name === 'delivery_area') {
                if (e.target.name === 'package') refreshSizeOptionsForSelectedPackage();
                updateSummary();
            }
        });
        
        form.querySelectorAll('.qty-btn').forEach(button => {
            button.addEventListener('click', function() {
                const action = this.dataset.action;
                const input = this.parentElement.querySelector('.qty-input');
                let currentValue = parseInt(input.value, 10);
                if (action === 'increase') currentValue++;
                else if (action === 'decrease' && currentValue > 1) currentValue--;
                input.value = currentValue;
                const parentRadio = this.closest('label').querySelector('input[type="radio"]');
                if (!parentRadio.checked) {
                    parentRadio.checked = true;
                    refreshSizeOptionsForSelectedPackage();
                }
                updateSummary();
            });
        });
        
        form.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('input', () => {
                 if(parseInt(input.value, 10) < 1 || isNaN(parseInt(input.value, 10))) {
                     input.value = 1;
                 }
                 const parentRadio = input.closest('label').querySelector('input[type="radio"]');
                 if (!parentRadio.checked) {
                    parentRadio.checked = true;
                    refreshSizeOptionsForSelectedPackage();
                 }
                 updateSummary();
            });
        });

        const firstErrorField = form.querySelector('.border-red-500');
        if (firstErrorField) firstErrorField.focus();

        refreshSizeOptionsForSelectedPackage();
        updateSummary();
    });
    </script>
</section>
