<?php
declare(strict_types=1);

/**
 * Checkout State & Profile Hydration Helper
 * Handles theme defaults, product resolution, CSRF, delivery charges, and tracking payloads.
 * Strictly modular (< 200 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */

require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/tenant3_landing_guard.php';

// Tenant 3 (JS Kids Mart): detect from any filename signal available at
// checkout render time (master_template, landing file, or request).
$tenant3FilenameCandidates = [
    $current_page_filename ?? null,
    $landingPageFilename ?? null,
    $GLOBALS['baby_katha_current_page_filename'] ?? null,
    $_GET['page'] ?? null,
    $checkoutProfile['page_filename'] ?? null,
    $checkoutProfile['source_filename'] ?? null,
    basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')),
    basename((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH)),
];
$isTenant3Checkout = false;
foreach ($tenant3FilenameCandidates as $tenant3Candidate) {
    if (is_string($tenant3Candidate) && is_tenant3_landing_filename($tenant3Candidate)) {
        $isTenant3Checkout = true;
        break;
    }
}

// Zero-stale-cache invariant: guarantees landing page checkout never freezes on old client variants
if (!headers_sent() && php_sapi_name() !== 'cli') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

$themeHelperPath = __DIR__ . '/../landing_checkout_helper.php';
if (!function_exists('baby_katha_checkout_theme_defaults') && is_file($themeHelperPath)) {
    require_once $themeHelperPath;
}

$checkoutImageFallback = '/storage/uploads/media/katha_10pcs_box_banner.jpg';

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

if (!function_exists('baby_katha_misty_color_display')) {
    /**
     * Tenant 2 (Misty Rani) only: when a size_options label is a raw image URL,
     * derive a human display label + swatch URL. Returns null for normal labels.
     * The stored label/value are never changed — display only.
     */
    function baby_katha_misty_color_display(string $label, int $index): ?array
    {
        $label = trim($label);
        $url = null;
        if (preg_match('#(?:https?:)?//[^\s\'"<>]+#i', $label, $m)) {
            $url = $m[0];
        } elseif (preg_match('#^[^\s\'"<>]+\.(?:jpe?g|png|webp|gif|avif)(?:\?[^\s\'"<>]*)?$#i', $label) && str_contains($label, '/')) {
            $url = $label;
        }
        if ($url === null) return null;
        $rest = trim(str_replace($url, '', $label), " \t\n\r\0\x0B-|·:");
        if ($rest !== '') return ['display_label' => $rest, 'swatch_url' => $url];
        $file = strtolower(basename((string)parse_url($url, PHP_URL_PATH)));
        $colors = [
            'royal-blue' => 'রয়েল ব্লু', 'royal_blue' => 'রয়েল ব্লু', 'navy' => 'নেভি ব্লু',
            'sky-blue' => 'স্কাই ব্লু', 'sky_blue' => 'স্কাই ব্লু', 'deep-purple' => 'ডিপ পার্পল',
            'deep_purple' => 'ডিপ পার্পল', 'maroon' => 'মেরুন', 'purple' => 'পার্পল',
            'violet' => 'ভায়োলেট', 'lavender' => 'ল্যাভেন্ডার', 'magenta' => 'ম্যাজেন্টা',
            'pink' => 'গোলাপি', 'rose' => 'রোজ', 'red' => 'লাল', 'orange' => 'কমলা',
            'mustard' => 'সরিষা', 'yellow' => 'হলুদ', 'mint' => 'মিন্ট', 'olive' => 'অলিভ',
            'teal' => 'টিল', 'turquoise' => 'ফিরোজা', 'green' => 'সবুজ', 'blue' => 'ব্লু',
            'brown' => 'বাদামি', 'beige' => 'বেইজ', 'cream' => 'ক্রিম', 'peach' => 'পিচ',
            'gold' => 'গোল্ডেন', 'silver' => 'সিলভার', 'black' => 'কালো', 'white' => 'সাদা',
            'grey' => 'ধূসর', 'gray' => 'ধূসর',
        ];
        foreach ($colors as $needle => $name) {
            if (str_contains($file, $needle)) return ['display_label' => $name, 'swatch_url' => $url];
        }
        $bnIndex = strtr((string)($index + 1), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        return ['display_label' => 'কালার ' . $bnIndex, 'swatch_url' => $url];
    }
}

require_once __DIR__ . '/checkout_theme_css_helper.php';
$resolvedThemeData = baby_katha_checkout_resolve_theme_css($theme_colors ?? null);
$theme_colors = $resolvedThemeData['theme_colors'];
$preparedThemeColors = $resolvedThemeData['prepared_theme_colors'];
$themeCssDeclarations = $resolvedThemeData['theme_css_declarations'];

if (!isset($checkoutProfile) || empty($checkoutProfile) || empty($checkoutProfile['products'])) {
    require_once __DIR__ . '/../services/universal_checkout_resolver_service.php';
    $callerFile = !empty($current_page_filename) ? $current_page_filename : basename($_SERVER['SCRIPT_FILENAME'] ?? 'index.php');
    $resolvedPayload = UniversalCheckoutResolverService::resolve(baby_katha_db(), $callerFile);
    if (!empty($resolvedPayload['profile']) && !empty($resolvedPayload['products'])
        && (!$isTenant3Checkout || (int)($resolvedPayload['profile']['tenant_id'] ?? 0) === 3)) {
        $checkoutProfile = $resolvedPayload['profile'];
    } elseif ($isTenant3Checkout) {
        // Tenant-3 self-heal is fail-closed: never substitute another
        // tenant's profile/products; show the shop's numbers instead.
        echo tenant3_checkout_unavailable_html();
        return;
    } else {
        echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout configuration is missing.</div>';
        return;
    }
}

$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);
baby_katha_products_ensure_size_options_column($pdo);

if ($isTenant3Checkout) {
    // Verify the profile itself belongs to tenant 3 (landing files may
    // build $checkoutProfile inline with a hardcoded profile id). A
    // profile with no id is verified through its products below.
    $tenant3ProfileTenantId = isset($checkoutProfile['tenant_id']) ? (int)$checkoutProfile['tenant_id'] : null;
    if ($tenant3ProfileTenantId === null && !empty($checkoutProfile['id'])) {
        try {
            $tenant3ProfileStmt = $pdo->prepare('SELECT tenant_id FROM checkout_profiles WHERE id = ? LIMIT 1');
            $tenant3ProfileStmt->execute([(int)$checkoutProfile['id']]);
            $tenant3FetchedTenant = $tenant3ProfileStmt->fetchColumn();
            $tenant3ProfileTenantId = $tenant3FetchedTenant === false ? 0 : (int)$tenant3FetchedTenant;
        } catch (Throwable) {
            $tenant3ProfileTenantId = 0;
        }
    }
    if ($tenant3ProfileTenantId !== null && $tenant3ProfileTenantId !== 3) {
        echo tenant3_checkout_unavailable_html();
        return;
    }
    $checkoutProfile['tenant_id'] = 3;
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['csrf_token'];

$checkoutHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$needsHydration = false;
foreach ($checkoutProfile['products'] as $product) {
    if (!isset($product['id']) && !isset($product['product_id'])) { $needsHydration = true; break; }
    if (!array_key_exists('size_options', $product)) { $needsHydration = true; break; }
    if ($checkoutHostTenantId === 5 && !array_key_exists('tenant_id', $product)) { $needsHydration = true; break; }
    if ($isTenant3Checkout && !array_key_exists('tenant_id', $product)) { $needsHydration = true; break; }
}
if ($needsHydration && isset($checkoutProfile['id'])) {
    $stmt = $pdo->prepare('SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options FROM products p INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL ORDER BY p.price ASC');
    $stmt->execute([$checkoutProfile['id']]);
    $hydratedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($hydratedProducts)) $checkoutProfile['products'] = $hydratedProducts;
}

if ($isTenant3Checkout) {
    // Resolve any still-unknown product tenants from the DB so inline
    // profiles without tenant_id cannot smuggle another tenant's product.
    $tenant3UnknownIds = [];
    foreach ($checkoutProfile['products'] as $product) {
        $pid = (int)($product['id'] ?? $product['product_id'] ?? 0);
        if ($pid > 0 && !isset($product['tenant_id'])) $tenant3UnknownIds[] = $pid;
    }
    if ($tenant3UnknownIds !== []) {
        $tenant3TenantById = [];
        try {
            $tenant3Placeholders = implode(',', array_fill(0, count($tenant3UnknownIds), '?'));
            $tenant3ProdStmt = $pdo->prepare("SELECT id, tenant_id FROM products WHERE id IN ({$tenant3Placeholders}) AND deleted_at IS NULL");
            $tenant3ProdStmt->execute($tenant3UnknownIds);
            foreach ($tenant3ProdStmt->fetchAll(PDO::FETCH_ASSOC) as $tenant3Row) {
                $tenant3TenantById[(int)$tenant3Row['id']] = (int)$tenant3Row['tenant_id'];
            }
        } catch (Throwable) {}
        foreach ($checkoutProfile['products'] as &$product) {
            $pid = (int)($product['id'] ?? $product['product_id'] ?? 0);
            if ($pid > 0 && !isset($product['tenant_id'])) {
                // Unknown/deleted product: mark non-tenant-3 so it drops out.
                $product['tenant_id'] = $tenant3TenantById[$pid] ?? 0;
            }
        }
        unset($product);
    }
}

$productsById = [];
foreach ($checkoutProfile['products'] as $product) {
    // Tenant 5 checkout never sells another tenant's product, even if a
    // checkout profile was misconfigured with cross-tenant products.
    if ($checkoutHostTenantId === 5 && isset($product['tenant_id']) && (int)$product['tenant_id'] !== 5) {
        continue;
    }
    // Tenant 3 checkout likewise only sells tenant-3 products.
    if ($isTenant3Checkout && isset($product['tenant_id']) && (int)$product['tenant_id'] !== 3) {
        continue;
    }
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
if ($isTenant3Checkout && !empty($checkoutProfile['products'])) {
    // Tenant 3 default selection is always the smallest/advertised pack
    // (lowest price), never a pre-selected upsell pack.
    $tenant3CheapestId = $defaultProductId;
    $tenant3CheapestPrice = null;
    foreach ($checkoutProfile['products'] as $tenant3Pid => $tenant3Product) {
        $tenant3Price = (float)($tenant3Product['price'] ?? 0.0);
        if ($tenant3CheapestPrice === null || $tenant3Price < $tenant3CheapestPrice) {
            $tenant3CheapestPrice = $tenant3Price;
            $tenant3CheapestId = (int)$tenant3Pid;
        }
    }
    $defaultProductId = $tenant3CheapestId;
}
if (empty($checkoutProfile['products'])) {
    error_log('Checkout render aborted: unable to resolve product IDs for checkout profile ID ' . ($checkoutProfile['id'] ?? 'unknown'));
    echo $isTenant3Checkout
        ? tenant3_checkout_unavailable_html()
        : '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout products are misconfigured. Please contact support.</div>';
    return;
}

$chargeInside = (int)($checkoutProfile['delivery_charge_inside'] ?? 60);
$chargeOutside = (int)($checkoutProfile['delivery_charge_outside'] ?? 120);
$labelInside = $chargeInside > 0 ? 'ঢাকার ভিতর ডেলিভারি' : 'ফ্রি ডেলিভারি (সারা বাংলাদেশ)';
$labelOutside = $chargeOutside > 0 ? 'সারা বাংলাদেশ ডেলিভারি' : 'ফ্রি ডেলিভারি (সারা বাংলাদেশ)';

$deliveryOptions = [
    'inside' => ['label' => $labelInside, 'charge' => $chargeInside],
    'outside' => ['label' => $labelOutside, 'charge' => $chargeOutside]
];

$detectedCandidate = (string)($checkoutProfile['source_filename'] ?? $checkoutProfile['page_filename'] ?? $GLOBALS['baby_katha_current_page_filename'] ?? $current_page_filename ?? $landingPageFilename ?? (!empty($_GET['page']) ? $_GET['page'] : ''));
if ($detectedCandidate === '' || in_array(strtolower(basename($detectedCandidate)), ['landing_router.php', 'master_template.php', 'index.php'], true)) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $uriFile = basename($uriPath);
    if ($uriFile !== '' && str_ends_with(strtolower($uriFile), '.php') && !in_array(strtolower($uriFile), ['landing_router.php', 'master_template.php', 'index.php'], true)) {
        $detectedCandidate = $uriFile;
    } elseif (!empty($_GET['page'])) {
        $detectedCandidate = (string)$_GET['page'];
    } elseif (!empty($_SERVER['SCRIPT_FILENAME'])) {
        $detectedCandidate = (string)$_SERVER['SCRIPT_FILENAME'];
    }
}
$detectedSourceFilename = basename($detectedCandidate);
// Tenant 5 (Maya Moni): package, size and delivery area are never
// pre-selected; the customer must choose explicitly (server validation
// in LandingOrderValidator already rejects missing selections).
$requireExplicitSelection = $checkoutHostTenantId === 5
    || (int)($checkoutProfile['tenant_id'] ?? 0) === 5
    || in_array(strtolower($detectedSourceFilename), ['mayamoni-pant-diaper.php', 'mayamoni-waterproof-bedsheet.php', 'hasibul-pant-dp.php', 'rabeya-pant-dp.php', 'janis-pant-dp.php'], true);
$errors = $_SESSION['checkout_errors'] ?? [];
$hadOldInput = isset($_SESSION['checkout_old_input']);
$oldInput = $_SESSION['checkout_old_input'] ?? ['full_name' => '', 'phone' => '', 'address' => '', 'shipping_option' => 'inside', 'note' => '', 'source_filename' => $detectedSourceFilename, 'package' => $defaultProductId ? (string)$defaultProductId : '', 'size' => ''];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);
$oldInput['source_filename'] = basename($oldInput['source_filename'] ?? $detectedSourceFilename);
$oldInput['size'] = $oldInput['size'] ?? '';
$oldPackageId = (int)($oldInput['package'] ?? 0);
if ($requireExplicitSelection) {
    if (!$hadOldInput) {
        $oldInput['package'] = '';
        $oldInput['shipping_option'] = '';
        $oldInput['size'] = '';
    } elseif ($oldPackageId <= 0 || !isset($checkoutProfile['products'][$oldPackageId])) {
        $oldInput['package'] = '';
    }
} elseif ($oldPackageId <= 0 || !isset($checkoutProfile['products'][$oldPackageId])) {
    $oldInput['package'] = $defaultProductId ? (string)$defaultProductId : '';
}
$oldQuantities = $_SESSION['checkout_old_quantities'] ?? [];
unset($_SESSION['checkout_old_quantities']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/landing_order_processor.php';
    LandingOrderProcessor::process($pdo, $checkoutProfile, $deliveryOptions, $productsById, $productSizeOptionsMap, $csrfToken);
}

$formAction = htmlspecialchars((string)($_SERVER['REQUEST_URI'] ?? ''), ENT_QUOTES, 'UTF-8');
$defaultShippingOption = $oldInput['shipping_option'] ?? ($defaultShippingOption ?? 'outside');
if ($requireExplicitSelection && !array_key_exists((string)$defaultShippingOption, $deliveryOptions)) {
    $defaultShippingOption = '';
}
$isFreeDelivery = !empty($checkoutProfile['is_free_delivery']) || (($deliveryOptions['inside']['charge'] == 0) && ($deliveryOptions['outside']['charge'] == 0));
$initialSelectedProductId = (int)($oldInput['package'] ?? $defaultProductId);
if ($initialSelectedProductId <= 0 || !isset($checkoutProfile['products'][$initialSelectedProductId])) {
    $initialSelectedProductId = $requireExplicitSelection ? 0 : $defaultProductId;
}

$quantityDefaults = [];
foreach ($checkoutProfile['products'] as $productId => $productData) {
    $quantityDefaults[$productId] = max(1, (int)($oldQuantities[$productId] ?? 1));
}
$initialProduct = $checkoutProfile['products'][$initialSelectedProductId] ?? ($requireExplicitSelection ? [] : reset($checkoutProfile['products']));
$initialQuantity = $quantityDefaults[$initialSelectedProductId] ?? 1;
$defaultProductImage = $initialProduct['image_url'] ?? baby_katha_checkout_resolve_image_url('', $checkoutImageFallback);
$initialProductName = $initialProduct['name'] ?? ($requireExplicitSelection ? 'প্যাকেজ বাছাই করুন' : 'পণ্য');
$initialProductPrice = (float)($initialProduct['price'] ?? 0.0);
$initialSubtotal = $initialProductPrice * $initialQuantity;
$initialDeliveryCharge = $isFreeDelivery ? 0 : ($deliveryOptions[$defaultShippingOption]['charge'] ?? 0);
$initialTotal = $initialSubtotal + $initialDeliveryCharge;
// Tenant 2 (Misty Rani) display-only fix: raw image-URL color labels get a
// swatch + human label in the rendered/JSON copy. $productSizeOptionsMap
// itself (used by order processing above) and every option value stay intact.
$mistyHost = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
$isMistyTenant2Checkout = ((int)($checkoutProfile['tenant_id'] ?? 0) === 2)
    || in_array($mistyHost, ['mistyrani.store', 'www.mistyrani.store'], true)
    || str_starts_with(strtolower($detectedSourceFilename), 'misty-')
    || str_contains(strtolower($detectedSourceFilename), 'mistyrani');
$displaySizeOptionsMap = $productSizeOptionsMap;
if ($isMistyTenant2Checkout) {
    foreach ($displaySizeOptionsMap as $displayProductId => $displayOptions) {
        foreach ($displayOptions as $displayIdx => $displayOption) {
            $colorDisplay = baby_katha_misty_color_display((string)($displayOption['label'] ?? ''), (int)$displayIdx);
            if ($colorDisplay !== null) {
                $displaySizeOptionsMap[$displayProductId][$displayIdx]['display_label'] = $colorDisplay['display_label'];
                $displaySizeOptionsMap[$displayProductId][$displayIdx]['swatch_url'] = $colorDisplay['swatch_url'];
            }
        }
    }
}
$productSizeOptionsJson = json_encode((object)$displaySizeOptionsMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '{}';
$initialProductSizeOptions = $displaySizeOptionsMap[$initialSelectedProductId] ?? [];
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
if ($requireExplicitSelection && $initialSelectedProductId <= 0) {
    $beginCheckoutItems = [];
}
if ($beginCheckoutItems !== []) {
    $checkoutDataLayerPayload = [
        'event' => 'begin_checkout',
        'currency' => $checkoutCurrencyCode,
        'value' => round($beginCheckoutValue, 2),
        'items' => array_values($beginCheckoutItems),
        'landing_page' => $oldInput['source_filename'],
    ];
}
