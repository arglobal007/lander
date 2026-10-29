<?php
declare(strict_types=1);

/**
 * KhajuraBazar -> Supabase Realtime Sync Bridge
 * Receives webhook events from SyncWebhookDispatcher and writes directly into Supabase.
 * Strict FAANG modular line limit: < 220 lines (Global Rule 3).
 *
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');

$MASTER_SECRET_TOKEN = 'kb_live_sync_6eb750167aa406290e8534c2e00214e6';
$SUPABASE_URL = 'https://xtkpuegcxrslmehdpvkc.supabase.co';
$SUPABASE_ANON_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inh0a3B1ZWdjeHJzbG1laGRwdmtjIiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODY4MDQ3MTAsImV4cCI6MjEwMjM4MDcxMH0.din7ReMedzf4fPsTs0S_CnddQz-BsfPW8NFsVZW4PWU';
$TARGET_BUSINESS_ID = '46ba33f6-27d1-4b64-847d-1b58cad90464'; // AR Global BD

// 1. Authenticate Request
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$signatureHeader = $_SERVER['HTTP_X_KB_SIGNATURE'] ?? '';
$rawInput = (string)file_get_contents('php://input');

$isAuth = false;
if (str_starts_with($authHeader, 'Bearer ')) {
    $isAuth = hash_equals($MASTER_SECRET_TOKEN, trim(substr($authHeader, 7)));
} elseif (str_starts_with($signatureHeader, 'sha256=')) {
    $expected = hash_hmac('sha256', $rawInput, $MASTER_SECRET_TOKEN);
    $isAuth = hash_equals($expected, substr($signatureHeader, 7));
}

if (!$isAuth) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$payload = json_decode($rawInput, true);
if (!is_array($payload) || empty($payload['order'])) {
    if (($payload['event'] ?? '') === 'ping') {
        echo json_encode(['success' => true, 'message' => 'Pong from Supabase Bridge!']);
        exit;
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order payload']);
    exit;
}

$order = $payload['order'];
$orderId = (int)($order['id'] ?? 0);
$orderCode = (string)($order['order_number'] ?? ('AR-' . $orderId));
if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

// 2. Map Status to Supabase delivery_status
$statusMap = [
    'pending' => 'pending',
    'confirmed' => 'confirmed',
    'processing' => 'confirmed',
    'in transit' => 'confirmed',
    'dispatched' => 'confirmed',
    'courier' => 'confirmed',
    'delivered' => 'confirmed',
    'cancelled' => 'on_hold',
    'on_hold' => 'on_hold',
];
$rawStatus = strtolower(trim((string)($order['status'] ?? 'pending')));
$deliveryStatus = $statusMap[$rawStatus] ?? 'pending';

// 3. Prepare Supabase Order Record
$customer = $order['customer'] ?? [];
$financials = $order['financials'] ?? [];
$courier = $order['courier'] ?? [];

$orderRecord = [
    'business_id' => $TARGET_BUSINESS_ID,
    'order_code' => $orderCode,
    'customer_name' => (string)($customer['name'] ?? 'Guest'),
    'customer_phone' => (string)($customer['phone'] ?? ''),
    'customer_address' => (string)($customer['shipping_address'] ?? ''),
    'due_amount' => (float)($financials['total_amount'] ?? 0),
    'courier_delivery_charge' => (float)($financials['courier_fee'] ?? 0),
    'delivery_status' => $deliveryStatus,
    'courier_name' => (string)($courier['provider'] ?? ''),
    'courier_tracking_id' => (string)($courier['tracking_code'] ?? ''),
    'courier_consignment_id' => (string)($courier['consignment_id'] ?? ''),
    'order_source' => 'website',
];

if (!empty($order['order_date'])) {
    $orderRecord['order_date'] = date('c', strtotime((string)$order['order_date']));
}

// 4. Send to Supabase via cURL (Lookup then Upsert)
function callSupabase(string $url, string $method, array $data = [], array $headers = []): array {
    global $SUPABASE_ANON_KEY;
    $defaultHeaders = [
        'apikey: ' . $SUPABASE_ANON_KEY,
        'Authorization: Bearer ' . $SUPABASE_ANON_KEY,
        'Content-Type: application/json',
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge($defaultHeaders, $headers));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = (string)curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => json_decode($response, true)];
}

// Check existing order in Supabase
$lookupUrl = $SUPABASE_URL . '/rest/v1/orders?select=id&order_code=eq.' . urlencode($orderCode);
$lookupRes = callSupabase($lookupUrl, 'GET');
$existingId = $lookupRes['body'][0]['id'] ?? null;

$supabaseOrderId = null;
if (!empty($existingId)) {
    // Update existing
    $updateUrl = $SUPABASE_URL . '/rest/v1/orders?id=eq.' . urlencode((string)$existingId);
    $updateRes = callSupabase($updateUrl, 'PATCH', $orderRecord, ['Prefer: return=representation']);
    $supabaseOrderId = $existingId;
} else {
    // Insert new
    $insertUrl = $SUPABASE_URL . '/rest/v1/orders';
    $insertRes = callSupabase($insertUrl, 'POST', [$orderRecord], ['Prefer: return=representation']);
    $supabaseOrderId = $insertRes['body'][0]['id'] ?? null;
}

// 5. Sync Order Items if present
$items = $order['items'] ?? [];
if ($supabaseOrderId && is_array($items) && !empty($items)) {
    // Delete old items for this order to prevent duplicates on update
    callSupabase($SUPABASE_URL . '/rest/v1/order_items?order_id=eq.' . urlencode((string)$supabaseOrderId), 'DELETE');

    $itemRows = [];
    foreach ($items as $item) {
        $itemRows[] = [
            'order_id' => $supabaseOrderId,
            'business_id' => $TARGET_BUSINESS_ID,
            'product_name' => (string)($item['product_name'] ?? 'Product'),
            'quantity' => max(1, (int)($item['quantity'] ?? 1)),
            'unit_price' => (float)($item['unit_price'] ?? 0),
        ];
    }
    if (!empty($itemRows)) {
        callSupabase($SUPABASE_URL . '/rest/v1/order_items', 'POST', $itemRows);
    }
}

echo json_encode([
    'success' => true,
    'message' => 'Order successfully synced to Supabase (AR Global BD Mini & Misty Rani Shop)',
    'order_code' => $orderCode,
    'supabase_order_id' => $supabaseOrderId,
    'synced_at' => date('c'),
]);
