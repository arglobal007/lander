<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/coupon_service.php';

$pdo = baby_katha_db();
$code = trim((string)($_POST['code'] ?? $_GET['code'] ?? ''));
$subtotal = (float)($_POST['subtotal'] ?? $_GET['subtotal'] ?? 0);

if ($code === '') {
    $msg = (function_exists('lander_current_lang') && lander_current_lang() === 'en') ? 'Please enter a coupon code.' : 'কুপন কোড প্রদান করুন।';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$res = CouponService::applyCoupon($pdo, $code, $subtotal, $activeTenantId);
if ($res['ok']) {
    echo json_encode([
        'success' => true,
        'code' => $res['code'],
        'discount' => $res['discount'],
        'subtotal' => $res['subtotal'],
        'final_total' => $res['final_total'],
        'message' => $res['message'],
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $res['error'] ?? 'কুপনটি প্রযোজ্য নয়।',
    ]);
}
