<?php
declare(strict_types=1);

/**
 * Employee 1-Click Courier Bulk Dispatch API Endpoint
 * Dispatches 10-50 orders to Pathao or Steadfast with automatic geo-mapping and instant 12-up sticker printing.
 * Strictly < 170 lines (Rule 3 compliant).
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/../../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/employee_order_service.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee() ?? [];
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = $employee['name'] ?? 'Employee';

if ($employeeId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। অনুগ্রহ করে পুনরায় লগইন করুন।']);
    exit;
}

// 0. Security Guard: Courier dispatch is strictly restricted to Admin Panel
$isAdmin = !empty($_SESSION['admin_logged_in'])
    || !empty($_SESSION['superadmin_logged_in'])
    || !empty($_SESSION['admin_impersonating'])
    || !empty($_SESSION['superadmin_impersonating']);

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'অননুমোদিত অ্যাক্সেস। কুরিয়ারে বুকিং শুধুমাত্র অ্যাডমিন প্যানেল থেকে সম্ভব।'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) {
    echo json_encode(['success' => false, 'message' => 'অনুরোধের তথ্য ত্রুটিপূর্ণ।']);
    exit;
}

// 1. Session and CSRF Auto-Healing Verification
$token = trim((string)($input['csrf_token'] ?? ''));
$sessionToken = trim((string)($_SESSION['employee_csrf_token'] ?? ''));
if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    echo json_encode([
        'success'      => false,
        'csrf_expired' => true,
        'message'      => 'নিরাপত্তা টোকেন মেয়াদোত্তীর্ণ। স্বয়ংক্রিয়ভাবে রিফ্রেশ হচ্ছে...'
    ]);
    exit;
}

$rawIds = $input['order_ids'] ?? [];
if (!is_array($rawIds) || empty($rawIds)) {
    echo json_encode(['success' => false, 'message' => 'কোনো অর্ডার নির্বাচন করা হয়নি।']);
    exit;
}

$orderIds = array_values(array_unique(array_filter(array_map('intval', $rawIds))));
if (empty($orderIds)) {
    echo json_encode(['success' => false, 'message' => 'অর্ডার আইডিগুলো সঠিক নয়।']);
    exit;
}

if (count($orderIds) > 60) {
    echo json_encode(['success' => false, 'message' => 'একসাথে সর্বোচ্চ ৬০টি অর্ডার বাল্ক বুকিং করা সম্ভব।']);
    exit;
}

$provider = strtolower(trim((string)($input['provider'] ?? 'pathao')));
if (!in_array($provider, ['pathao', 'steadfast', 'manual'], true)) {
    $provider = 'pathao';
}

$pdo = baby_katha_db();
$orderService = new EmployeeOrderService($pdo, $employeeId);

$successfulIds = [];
$failed = [];
$consignments = [];

foreach ($orderIds as $oid) {
    $accessible = $orderService->getAccessibleOrder($oid, false);
    if (!$accessible) {
        $failed[] = ['order_id' => $oid, 'error' => 'অর্ডার অ্যাক্সেসের অনুমতি নেই'];
        continue;
    }

    $currStatus = strtolower(trim((string)($accessible['status'] ?? '')));
    if (in_array($currStatus, ['delivered', 'returned', 'return_received'], true)) {
        $failed[] = ['order_id' => $oid, 'error' => 'অর্ডারের বর্তমান স্ট্যাটাস ' . $currStatus];
        continue;
    }

    $res = CourierDispatchService::pushOrderToCourier($pdo, $oid, $provider, [], $employeeName);
    if (!empty($res['success'])) {
        $successfulIds[] = $oid;
        if (!empty($res['consignment_id'])) {
            $consignments[$oid] = $res['consignment_id'];
        }
    } else {
        $failed[] = ['order_id' => $oid, 'error' => $res['message'] ?? 'বুকিং ব্যর্থ হয়েছে'];
    }
}

// 2. Generate 12-Up A4 Sticker Print URL
$printUrl = '';
if (!empty($successfulIds)) {
    $idsStr = implode(',', $successfulIds);
    $sign = hash_hmac('sha256', $idsStr, 'khajura_sticker_safe_key_2026');
    $printUrl = '../admin/print_stickers.php?ids=' . urlencode($idsStr) . '&token=' . $sign;
}

$provLabel = ($provider === 'pathao') ? 'পাঠাওয়ে' : (($provider === 'steadfast') ? 'স্টেডফাস্টে' : 'ম্যানুয়ালি');

$message = count($successfulIds) > 0
    ? count($successfulIds) . 'টি অর্ডার সফলভাবে ' . $provLabel . ' বুকিং করা হয়েছে!'
    : 'কোনো অর্ডার বুকিং করা যায়নি। ত্রুটিগুলো পর্যালোচনা করুন।';

if (count($failed) > 0 && count($successfulIds) > 0) {
    $message .= ' (' . count($failed) . 'টি অর্ডারে সমস্যা হয়েছে)';
}

echo json_encode([
    'success'        => !empty($successfulIds),
    'provider'       => $provider,
    'processed'      => count($orderIds),
    'successful'     => count($successfulIds),
    'failed'         => count($failed),
    'successful_ids' => $successfulIds,
    'failed_orders'  => $failed,
    'consignments'   => $consignments,
    'print_url'      => $printUrl,
    'message'        => $message
], JSON_UNESCAPED_UNICODE);
