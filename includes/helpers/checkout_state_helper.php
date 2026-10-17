<?php
declare(strict_types=1);

/**
 * Checkout State & Profile Hydration Helper
 * Handles theme defaults, product resolution, CSRF, delivery charges, and tracking payloads.
 * Strictly modular (< 200 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */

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
    require_once __DIR__ . '/../services/universal_checkout_resolver_service.php';
    $callerFile = !empty($current_page_filename) ? $current_page_filename : basename($_SERVER['SCRIPT_FILENAME'] ?? 'index.php');
    $resolvedPayload = UniversalCheckoutResolverService::resolve(baby_katha_db(), $callerFile);
    if (!empty($resolvedPayload['profile']) && !empty($resolvedPayload['products'])) {
        $checkoutProfile = $resolvedPayload['profile'];
    } else {
        echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout configuration is missing.</div>';
        return;
    }
}

$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);
baby_katha_products_ensure_size_options_column($pdo);

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_token'];

$needsHydration = false;
foreach ($checkoutProfile['products'] as $product) {
    if (!isset($product['id']) && !isset($product['product_id'])) { $needsHydration = true; break; }
}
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
        foreach (['compare_price','original_price','mrp'] as $priceKey) {
            if (isset($product[$priceKey]) && is_numeric($product[$priceKey])) { $comparePrice = (float)$product[$priceKey]; break; }
        }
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

$chargeInside = (int)($checkoutProfile['delivery_charge_inside'] ?? 60);
$chargeOutside = (int)($checkoutProfile['delivery_charge_outside'] ?? 120);
$labelInside = $chargeInside > 0 ? 'ঢাকার মধ্যে ডেলিভারি (৳' . $chargeInside . ')' : 'ফ্রি ডেলিভারি (সারা বাংলাদেশ)';
$labelOutside = $chargeOutside > 0 ? 'ঢাকার বাইরে ডেলিভারি (৳' . $chargeOutside . ')' : 'ফ্রি ডেলিভারি (সারা বাংলাদেশ)';

$deliveryOptions = [
    'inside' => ['label' => $labelInside, 'charge' => $chargeInside],
    'outside' => ['label' => $labelOutside, 'charge' => $chargeOutside]
];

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
    require_once __DIR__ . '/landing_order_processor.php';
    LandingOrderProcessor::process($pdo, $checkoutProfile, $deliveryOptions, $productsById, $productSizeOptionsMap, $csrfToken);
}

$formAction = htmlspecialchars((string)($_SERVER['REQUEST_URI'] ?? ''), ENT_QUOTES, 'UTF-8');
$defaultShippingOption = $oldInput['shipping_option'] ?? 'inside';
$isFreeDelivery = !empty($checkoutProfile['is_free_delivery']) || (($deliveryOptions['inside']['charge'] == 0) && ($deliveryOptions['outside']['charge'] == 0));
$initialSelectedProductId = (int)($oldInput['package'] ?? $defaultProductId);
if ($initialSelectedProductId <= 0 || !isset($checkoutProfile['products'][$initialSelectedProductId])) $initialSelectedProductId = $defaultProductId;

$quantityDefaults = [];
foreach ($checkoutProfile['products'] as $productId => $productData) {
    $quantityDefaults[$productId] = max(1, (int)($oldQuantities[$productId] ?? 1));
}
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
