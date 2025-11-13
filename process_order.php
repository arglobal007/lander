<?php
declare(strict_types=1);

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);

$redirectTarget = $_SERVER['HTTP_REFERER'] ?? 'index.php';
$redirectWithErrors = function (array $errors, array $oldInput) use ($redirectTarget): void {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old_input'] = $oldInput;
    header('Location: ' . $redirectTarget);
    exit;
};

$oldInput = [
    'full_name' => baby_katha_array_string($_POST, 'full_name'),
    'phone' => baby_katha_array_string($_POST, 'phone'),
    'address' => baby_katha_array_string($_POST, 'address', '', false),
    'city' => baby_katha_array_string($_POST, 'city'),
    'delivery_location' => strtolower(baby_katha_array_string($_POST, 'delivery_location', 'inside')),
    'checkout_slug' => baby_katha_array_string($_POST, 'checkout_slug'),
    'source_filename' => basename(baby_katha_array_string($_POST, 'source_filename')),
];

if ($oldInput['source_filename'] === '' && !empty($_SERVER['HTTP_REFERER'])) {
    $refererPath = parse_url((string)$_SERVER['HTTP_REFERER'], PHP_URL_PATH);
    if (is_string($refererPath) && $refererPath !== '') {
        $oldInput['source_filename'] = basename($refererPath);
    }
}

if (!in_array($oldInput['delivery_location'], ['inside', 'outside'], true)) {
    $oldInput['delivery_location'] = 'inside';
}

$errors = [];
$phoneDigits = preg_replace('/\D+/', '', $oldInput['phone']);

if ($oldInput['full_name'] === '') {
    $errors['full_name'] = 'Full name is required.';
}
if ($oldInput['address'] === '') {
    $errors['address'] = 'Delivery address is required.';
}
if ($oldInput['checkout_slug'] === '') {
    $errors['checkout_slug'] = 'Invalid checkout reference supplied.';
}
if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) {
    $errors['phone'] = 'Please provide a valid Bangladeshi mobile number (11 digits starting with 01).';
}

if ($errors !== []) {
    $redirectWithErrors($errors, $oldInput);
}

$checkoutStmt = $pdo->prepare(
    'SELECT id, profile_name, delivery_charge_inside, delivery_charge_outside
     FROM checkout_profiles
     WHERE slug = :slug
     LIMIT 1'
);
$checkoutStmt->execute(['slug' => $oldInput['checkout_slug']]);
$checkoutProfile = $checkoutStmt->fetch(PDO::FETCH_ASSOC);

if (!$checkoutProfile) {
    $errors['checkout_slug'] = 'Checkout configuration could not be found.';
    $redirectWithErrors($errors, $oldInput);
}

$productStmt = $pdo->prepare(
    'SELECT p.id, p.name, p.price
     FROM checkout_profile_products AS cpp
     INNER JOIN products AS p ON p.id = cpp.product_id
     WHERE cpp.checkout_profile_id = :profile_id'
);
$productStmt->execute(['profile_id' => $checkoutProfile['id']]);
$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

if (!$products) {
    $errors['products'] = 'No products are linked to this checkout profile.';
    $redirectWithErrors($errors, $oldInput);
}

$subtotal = 0.0;
$sessionProducts = [];
$trackingItems = [];
$orderItems = [];

foreach ($products as $product) {
    $price = isset($product['price']) ? (float)$product['price'] : 0.0;
    $subtotal += $price;

    $orderItems[] = [
        'product_id' => (int)$product['id'],
        'quantity' => 1,
        'price_per_unit' => $price,
    ];

    $sessionProducts[] = [
        'name' => $product['name'],
        'quantity' => 1,
        'price' => $price,
        'line_total' => $price,
    ];

    $sku = baby_katha_slugify($product['name']);
    if ($sku === '') {
        $sku = substr(md5((string)$product['id'] . $product['name']), 0, 12);
    }
    $trackingItems[] = [
        'item_id' => $sku,
        'item_name' => $product['name'],
        'price' => $price,
        'quantity' => 1,
    ];
}

$insideCharge = isset($checkoutProfile['delivery_charge_inside'])
    ? (float)$checkoutProfile['delivery_charge_inside']
    : 60.0;
$outsideCharge = isset($checkoutProfile['delivery_charge_outside'])
    ? (float)$checkoutProfile['delivery_charge_outside']
    : 120.0;
$shippingCharge = $oldInput['delivery_location'] === 'inside' ? $insideCharge : $outsideCharge;
$total = $subtotal + $shippingCharge;

$shippingLines = array_filter([
    trim($oldInput['address']),
    trim($oldInput['city']),
    $oldInput['delivery_location'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka',
]);
$shippingAddress = implode(PHP_EOL, $shippingLines);
$billingAddress = trim($oldInput['address']);

$landingPageRecord = null;
$sourceLandingPageId = null;
if (!empty($oldInput['source_filename'])) {
    try {
        $landingPageRecord = baby_katha_fetch_landing_page($pdo, $oldInput['source_filename']);
        $sourceLandingPageId = isset($landingPageRecord['id']) ? (int)$landingPageRecord['id'] : null;
        if ($sourceLandingPageId !== null && $sourceLandingPageId <= 0) {
            $sourceLandingPageId = null;
        }
    } catch (Throwable $exception) {
        if (APP_LOG_DEBUG) {
            error_log('[process_order] Failed to resolve landing page for "' . $oldInput['source_filename'] . '": ' . $exception->getMessage());
        }
        $landingPageRecord = null;
        $sourceLandingPageId = null;
    }
}

$pageTrackingEffective = $landingPageRecord ? baby_katha_effective_landing_tracking($landingPageRecord) : [];
$pageTrackingOverrides = $landingPageRecord ? baby_katha_landing_tracking_overrides($landingPageRecord) : [];

$orderNumber = baby_katha_generate_order_number();
$status = 'Pending';

try {
    $pdo->beginTransaction();

    $orderInsert = $pdo->prepare(
        'INSERT INTO orders (
            order_number,
            customer_name,
            customer_phone,
            shipping_address,
            billing_address,
            total_amount,
            status,
            source_filename,
            source_landing_page_id
        ) VALUES (
            :order_number,
            :customer_name,
            :customer_phone,
            :shipping_address,
            :billing_address,
            :total_amount,
            :status,
            :source_filename,
            :source_landing_page_id
        )'
    );

    $orderInsert->execute([
        'order_number' => $orderNumber,
        'customer_name' => $oldInput['full_name'],
        'customer_phone' => $phoneDigits,
        'shipping_address' => $shippingAddress,
        'billing_address' => $billingAddress,
        'total_amount' => number_format($total, 2, '.', ''),
        'status' => $status,
        'source_filename' => $oldInput['source_filename'] ?: null,
        'source_landing_page_id' => $sourceLandingPageId,
    ]);

    $orderId = (int)$pdo->lastInsertId();

    if ($orderItems !== []) {
        $itemInsert = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, price_per_unit)
             VALUES (:order_id, :product_id, :quantity, :price_per_unit)'
        );
        foreach ($orderItems as $item) {
            $itemInsert->execute([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price_per_unit' => number_format($item['price_per_unit'], 2, '.', ''),
            ]);
        }
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Order processing failed: ' . $exception->getMessage());
    $errors['general'] = 'We could not save your order. Please try again in a moment.';
    $redirectWithErrors($errors, $oldInput);
}

$shippingLabel = $oldInput['delivery_location'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka';
$_SESSION['thank_you_data'] = [
    'order_id' => $orderId,
    'order_number' => $orderNumber,
    'full_name' => $oldInput['full_name'],
    'phone' => $phoneDigits,
    'address' => $billingAddress,
    'shipping_label' => $shippingLabel,
    'subtotal' => $subtotal,
    'shipping_charge' => $shippingCharge,
    'total' => $total,
    'products' => $sessionProducts,
    'source_filename' => $oldInput['source_filename'],
    'source_landing_page_id' => $sourceLandingPageId,
];

$businessModel = baby_katha_business_model();
$trackingPlan = $pageTrackingEffective['tracking_plan'] ?? baby_katha_tracking_plan();
$currencyCode = baby_katha_tracking_currency();
$eventName = $businessModel === 'Landing Page' ? 'generate_lead' : 'purchase';
$metaEventName = $businessModel === 'Landing Page' ? 'Lead' : 'Purchase';

$_SESSION['order_confirmation_data'] = [
    'business_model' => $businessModel,
    'tracking_plan' => $trackingPlan,
    'transaction_id' => $orderNumber,
    'event_name' => $eventName,
    'meta_event_name' => $metaEventName,
    'event_id' => $orderNumber,
    'value' => (float)$total,
    'currency' => $currencyCode,
    'shipping' => (float)$shippingCharge,
    'tax' => 0.0,
    'items' => $trackingItems,
    'user_data' => [
        'name' => $oldInput['full_name'],
        'phone' => $phoneDigits,
        'city' => $oldInput['city'],
    ],
    'lead_context' => [
        'lead_id' => $orderNumber,
        'lead_type' => 'checkout_completion',
    ],
    'source_filename' => $oldInput['source_filename'],
    'source_landing_page_id' => $sourceLandingPageId,
    'tracking_context' => $pageTrackingEffective,
    'tracking_overrides' => $pageTrackingOverrides,
];

unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);
header('Location: thank_you.php');
exit;
