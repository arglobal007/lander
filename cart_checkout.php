<?php
declare(strict_types=1);

/**
 * Cart Drawer Express Checkout Handler
 * Processes multi-item orders submitted from the storefront slide-in cart.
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
require_once __DIR__ . '/includes/services/order_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

$rawPayload = $_POST['cart_payload'] ?? '[]';
$cartItems = json_decode($rawPayload, true) ?: [];

if (empty($cartItems)) {
    $_SESSION['checkout_error'] = 'আপনার কার্ট খালি রয়েছে।';
    header('Location: /');
    exit;
}

$customer = [
    'name'        => $_POST['customer_name'] ?? '',
    'phone'       => $_POST['customer_phone'] ?? '',
    'address'     => $_POST['customer_address'] ?? '',
    'note'        => $_POST['customer_note'] ?? '',
    'coupon_code' => $_POST['coupon_code'] ?? '',
];

$result = kintecay_create_order($customer, $cartItems, 'storefront_cart');

if ($result['success']) {
    try {
        $pdo = baby_katha_db();
        require_once __DIR__ . '/includes/services/abandoned_cart_service.php';
        AbandonedCartService::markAsRecovered($pdo, (string)$customer['phone'], (int)($result['order_id'] ?? 0));
    } catch (Throwable $e) {}

    $redirectUrl = 'thank_you.php?token=' . urlencode($result['access_token']);
    header('Location: ' . $redirectUrl);
    exit;
}

$_SESSION['checkout_error'] = $result['error'] ?? 'অর্ডার ব্যর্থ হয়েছে।';
header('Location: /');
exit;
