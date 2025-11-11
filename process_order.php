<?php
// process_order.php

session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/tracking/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit();
}

$pdo = baby_katha_db();
$errors = [];
$old = [
    'full_name' => baby_katha_array_string($_POST, 'full_name'),
    'phone' => baby_katha_array_string($_POST, 'phone'),
    'address' => baby_katha_array_string($_POST, 'address'),
    'city' => baby_katha_array_string($_POST, 'city'),
    'delivery_location' => baby_katha_array_string($_POST, 'delivery_location'),
    'checkout_slug' => baby_katha_array_string($_POST, 'checkout_slug')
];

// --- Validation ---
if (empty($old['full_name'])) $errors['full_name'] = 'পূর্ণ নাম আবশ্যক।';
$phoneDigits = preg_replace('/\D+/', '', $old['phone']);
if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) $errors['phone'] = 'একটি বৈধ ১১ সংখ্যার বাংলাদেশী মোবাইল নম্বর লিখুন।';
if (empty($old['address'])) $errors['address'] = 'সম্পূর্ণ ঠিকানা আবশ্যক।';
if (empty($old['delivery_location'])) $errors['delivery_location'] = 'ডেলিভারি এলাকা নির্বাচন করুন।';

if (!empty($errors)) {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old_input'] = $old;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
    exit();
}

try {
    // 1. Get checkout profile
    $stmt = $pdo->prepare('SELECT * FROM checkout_profiles WHERE slug = ?');
    $stmt->execute([$old['checkout_slug']]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$checkoutProfile) {
        throw new Exception('Error: Invalid checkout profile submitted.');
    }

    // 2. Get product details
    $prod_stmt = $pdo->prepare('SELECT name, price FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ?');
    $prod_stmt->execute([$checkoutProfile['id']]);
    $products = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Calculate totals
    $subtotal = array_sum(array_column($products, 'price'));
    $shippingCharge = ($old['delivery_location'] === 'inside') ? $checkoutProfile['delivery_charge_inside'] : $checkoutProfile['delivery_charge_outside'];
    $total = $subtotal + $shippingCharge;
    $displayProductName = count($products) > 1 ? $checkoutProfile['profile_name'] : ($products[0]['name'] ?? 'Product');

    $sessionProducts = [];
    $trackingItems = [];
    foreach ($products as $product) {
        $lineTotal = (float)($product['price'] ?? 0);

        $sessionProducts[] = [
            'name' => $product['name'],
            'quantity' => 1,
            'price' => $lineTotal,
            'line_total' => $lineTotal,
        ];

        $itemId = baby_katha_slugify($product['name']);
        if ($itemId === '') {
            $itemId = substr(md5($product['name']), 0, 12);
        }

        $trackingItems[] = [
            'item_id' => $itemId,
            'item_name' => $product['name'],
            'price' => $lineTotal,
            'quantity' => 1,
        ];
    }

    // 4. Insert order into the database
    $insert = $pdo->prepare('INSERT INTO orders (product_name, unit_price, quantity, subtotal, shipping_charge, total, full_name, phone, city, address, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([
        $displayProductName,
        $subtotal,
        1,
        $subtotal,
        $shippingCharge,
        $total,
        $old['full_name'],
        $phoneDigits,
        $old['city'],
        $old['address'],
        'cod',
        'Pending'
    ]);

    // 5. Persist confirmation payloads for UI + tracking
    $orderId = $pdo->lastInsertId();
    $orderNumber = sprintf('ORD-%06d', $orderId);
    $shippingLabel = $old['delivery_location'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka';

    $_SESSION['thank_you_data'] = [
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'full_name' => $old['full_name'],
        'phone' => $phoneDigits,
        'address' => $old['address'],
        'city' => $old['city'],
        'shipping_label' => $shippingLabel,
        'subtotal' => $subtotal,
        'shipping_charge' => $shippingCharge,
        'total' => $total,
        'products' => $sessionProducts,
    ];

    $businessModel = baby_katha_business_model();
    $trackingPlan = baby_katha_tracking_plan();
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
            'name' => $old['full_name'],
            'phone' => $phoneDigits,
            'city' => $old['city'],
        ],
        'lead_context' => [
            'lead_id' => $orderNumber,
            'lead_type' => 'checkout_completion',
        ],
    ];

    // পুরনো ডেটা মুছে দিন
    unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);

    // 6. Redirect to the Thank You page
    header('Location: ../thank_you.php');
    exit();

} catch (Exception $e) {
    // কোনো error হলে তা লগ করুন এবং ব্যবহারকারীকে একটি সাধারণ বার্তা দেখান
    error_log('Order processing failed: ' . $e->getMessage());

    $_SESSION['checkout_errors']['general'] = 'অর্ডার সম্পন্ন করতে একটি সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন অথবা আমাদের সাথে যোগাযোগ করুন।';
    $_SESSION['checkout_old_input'] = $old;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
    exit();
}
?>
