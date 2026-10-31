<?php
declare(strict_types=1);

/**
 * Reverse Order Status & Courier Updater for KhajuraBazar
 * Receives updates from AR Global BD Mini or Misty Rani Shop and updates KhajuraBazar's MySQL database.
 * Strict FAANG modular line limit: < 200 lines (Global Rule 3).
 *
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../system/bootstrap.php';
require_once __DIR__ . '/../../../includes/services/sync_webhook_dispatcher.php';

$MASTER_SECRET_TOKEN = 'kb_live_sync_6eb750167aa406290e8534c2e00214e6';

// 1. Authenticate Request
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_SYNC_TOKEN'] ?? '';
$token = '';
if (!empty($authHeader)) {
    $token = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : trim($authHeader);
} elseif (!empty($_GET['token'])) {
    $token = trim((string)$_GET['token']);
}

if (empty($token) || !hash_equals($MASTER_SECRET_TOKEN, $token)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid Sync Token']);
    exit;
}

$rawInput = (string)file_get_contents('php://input');
$data = json_decode($rawInput, true) ?? $_POST;

// Support Supabase Database Webhooks (where row is in 'record') or Outbound workers (in 'data')
$rec = is_array($data['record'] ?? null) ? $data['record'] : (is_array($data['data'] ?? null) ? $data['data'] : $data);

$orderCode = trim((string)($rec['order_code'] ?? $rec['order_number'] ?? $data['order_code'] ?? ''));
$orderId = (int)($rec['order_id'] ?? $data['order_id'] ?? 0);
$status = strtolower(trim((string)($rec['delivery_status'] ?? $rec['status'] ?? $data['status'] ?? '')));
$courierProvider = trim((string)($rec['courier_name'] ?? $rec['courier_provider'] ?? $data['courier_provider'] ?? ''));
$courierTrackingCode = trim((string)($rec['courier_tracking_id'] ?? $rec['courier_tracking_code'] ?? $data['courier_tracking_code'] ?? ''));
$consignmentId = trim((string)($rec['courier_consignment_id'] ?? $rec['consignment_id'] ?? $data['consignment_id'] ?? ''));
$notes = trim((string)($rec['notes'] ?? $data['notes'] ?? ''));

$pdo = baby_katha_db();

// Resolve order by ID or order_code
if ($orderId <= 0 && $orderCode !== '') {
    if (preg_match('/(\d+)/', $orderCode, $matches)) {
        $extractedId = (int)$matches[1];
        $checkStmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? OR order_number = ? LIMIT 1");
        $checkStmt->execute([$extractedId, $orderCode]);
        $orderId = (int)($checkStmt->fetchColumn() ?: 0);
    }
}

if ($orderId <= 0) {
    // If order not found in Khajura Bazar, return 200 skipped so webhook does not loop/fail
    echo json_encode([
        'success' => true,
        'skipped' => true,
        'message' => 'Order not found in KhajuraBazar MySQL (external tenant or manual order); skipping sync.'
    ]);
    exit;
}

// Build dynamic update SQL
$fields = [];
$params = [];

if ($status !== '') {
    $statusMap = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'dispatched' => 'In Courier',
        'courier' => 'In Courier',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'on_hold' => 'On Hold',
    ];
    $kbStatus = $statusMap[$status] ?? ucfirst($status);
    $fields[] = "`status` = ?";
    $params[] = $kbStatus;
}

if ($courierProvider !== '') {
    $fields[] = "`courier_provider` = ?";
    $params[] = $courierProvider;
}

if ($courierTrackingCode !== '') {
    $fields[] = "`courier_tracking_code` = ?";
    $params[] = $courierTrackingCode;
}

if ($consignmentId !== '') {
    $fields[] = "`consignment_id` = ?";
    $params[] = $consignmentId;
}

$assignedEmpId = isset($rec['assigned_employee_id']) ? (int)$rec['assigned_employee_id'] : 0;
if ($assignedEmpId > 0) {
    $fields[] = "`assigned_employee_id` = ?";
    $params[] = $assignedEmpId;
}

if ($notes !== '') {
    $fields[] = "`notes` = CONCAT(COALESCE(`notes`, ''), '\n[Sync Note]: ', ?)";
    $params[] = $notes;
}

if (empty($fields)) {
    echo json_encode(['success' => true, 'message' => 'No fields to update']);
    exit;
}

$fields[] = "`trust_checked_at` = NOW()";
$sql = "UPDATE `orders` SET " . implode(', ', $fields) . " WHERE `id` = ?";
$params[] = $orderId;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode([
    'success' => true,
    'message' => "Order #{$orderId} updated in KhajuraBazar MySQL successfully",
    'order_id' => $orderId,
    'updated_fields' => array_keys($data),
    'updated_at' => date('c'),
]);
