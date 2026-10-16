<?php
declare(strict_types=1);

/**
 * ============================================================================
 * KhajuraBazar / MistyRani Live Sync - Turnkey Webhook Receiver & Live Dashboard
 * ============================================================================
 * 
 * Instructions:
 * 1. Copy this file into your OTHER project (e.g. at /api/khajurabazar_receiver.php).
 * 2. Set your secret token below (must match KhajuraBazar secret token).
 * 3. Point KhajuraBazar Webhook URL to this file's public URL.
 * 4. Open this file in your browser with ?view=1 to watch LIVE orders stream in!
 * 
 * Strict FAANG modular line limit: < 300 lines (Global Rule 3).
 * Version: 3.269.0
 */

// Secret Token: Must match KhajuraBazar config
$MASTER_SECRET_TOKEN = 'kb_live_sync_6eb750167aa406290e8534c2e00214e6';

// Database Initialization (SQLite automatic fallback for instant zero-config setup)
$dbFile = __DIR__ . '/synced_orders_store.sqlite';
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$pdo->exec("CREATE TABLE IF NOT EXISTS `synced_orders` (
    `id` INTEGER PRIMARY KEY AUTOINCREMENT,
    `order_id` INTEGER NOT NULL,
    `order_number` TEXT,
    `store_name` TEXT,
    `customer_name` TEXT,
    `customer_phone` TEXT,
    `shipping_address` TEXT,
    `total_amount` REAL,
    `status` TEXT,
    `courier_provider` TEXT,
    `consignment_id` TEXT,
    `courier_tracking_code` TEXT,
    `items_json` TEXT,
    `raw_payload` TEXT,
    `synced_at` TEXT,
    UNIQUE(`order_id`) ON CONFLICT REPLACE
)");

// Mode 1: Visual Live Feed Table View (?view=1)
if (isset($_GET['view'])) {
    require_once __DIR__ . '/turnkey_receiver_dashboard_view.php';
    exit;
}

// Mode 2: Inbound Webhook Processing (POST Request from KhajuraBazar)
header('Content-Type: application/json; charset=utf-8');

$rawPayload = (string)file_get_contents('php://input');
$signatureHeader = $_SERVER['HTTP_X_KB_SIGNATURE'] ?? '';
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$event = $_SERVER['HTTP_X_KB_EVENT'] ?? 'unknown';

// Authentication Verification
$isAuthenticated = false;
if (str_starts_with($signatureHeader, 'sha256=')) {
    $expectedSig = hash_hmac('sha256', $rawPayload, $MASTER_SECRET_TOKEN);
    $receivedSig = substr($signatureHeader, 7);
    $isAuthenticated = hash_equals($expectedSig, $receivedSig);
}
if (!$isAuthenticated && !empty($authHeader)) {
    $token = str_starts_with($authHeader, 'Bearer ') ? substr($authHeader, 7) : $authHeader;
    $isAuthenticated = hash_equals($MASTER_SECRET_TOKEN, trim($token));
}

if (!$isAuthenticated) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized signature or token']);
    exit;
}

$payload = json_decode($rawPayload, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
    exit;
}

// Handle Ping Event
if ($event === 'ping') {
    echo json_encode(['success' => true, 'message' => 'Pong! Receiver connected successfully to KhajuraBazar.']);
    exit;
}

// Handle Order Lifecycle Events
$order = $payload['order'] ?? null;
if (is_array($order) && !empty($order['id'])) {
    $orderId = (int)$order['id'];
    $orderNumber = (string)($order['order_number'] ?? ('#AR-' . $orderId));
    $storeName = (string)($order['store_name'] ?? '');
    $customerName = (string)($order['customer']['name'] ?? '');
    $customerPhone = (string)($order['customer']['phone'] ?? '');
    $shippingAddress = (string)($order['customer']['shipping_address'] ?? '');
    $totalAmount = (float)($order['financials']['total_amount'] ?? 0.0);
    $status = (string)($order['status'] ?? 'pending');
    $courierProvider = (string)($order['courier']['provider'] ?? '');
    $consignmentId = (string)($order['courier']['consignment_id'] ?? '');
    $courierTracking = (string)($order['courier']['tracking_code'] ?? '');
    $itemsJson = json_encode($order['items'] ?? [], JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare("INSERT INTO `synced_orders` 
        (`order_id`, `order_number`, `store_name`, `customer_name`, `customer_phone`, `shipping_address`, `total_amount`, `status`, `courier_provider`, `consignment_id`, `courier_tracking_code`, `items_json`, `raw_payload`, `synced_at`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now', 'localtime'))");
    $stmt->execute([
        $orderId, $orderNumber, $storeName, $customerName, $customerPhone,
        $shippingAddress, $totalAmount, $status, $courierProvider, $consignmentId,
        $courierTracking, $itemsJson, $rawPayload
    ]);

    echo json_encode([
        'success' => true,
        'message' => "Order #{$orderNumber} synced successfully in target project!",
        'order_id' => $orderId,
        'event' => $event,
    ]);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Event processed', 'event' => $event]);
