<?php
declare(strict_types=1);

/**
 * Messenger Confirmed Orders Auto-Sync API Endpoint
 * Handles automated ingestion from Chrome Extension / Messenger Automation
 * SemVer 2.0.0 (v3.238.0) - Strictly < 250 lines (Global Modular Rule 3)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/manual_order_service.php';
require_once __DIR__ . '/../includes/services/order_parser_service.php';
require_once __DIR__ . '/../includes/services/messenger_sync_processor.php';

// 1. Strict Security Authentication Gate
$expectedSecret = !empty($_ENV['MESSENGER_SYNC_SECRET']) 
    ? (string)$_ENV['MESSENGER_SYNC_SECRET'] 
    : 'khajurabazar_sync_sec_2026';

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_SYNC_KEY'] ?? '';
$providedSecret = '';

if (!empty($authHeader)) {
    if (str_starts_with($authHeader, 'Bearer ')) {
        $providedSecret = trim(substr($authHeader, 7));
    } else {
        $providedSecret = trim($authHeader);
    }
}

$rawInput = file_get_contents('php://input');
$data = json_decode((string)$rawInput, true);

if (empty($providedSecret) && is_array($data) && !empty($data['api_key'])) {
    $providedSecret = trim((string)$data['api_key']);
}

if (!hash_equals($expectedSecret, $providedSecret)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: Invalid or missing API security key.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_array($data)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Bad Request: POST with valid JSON body is required.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$orders = $data['orders'] ?? [];
if (empty($orders) && !empty($data['raw_text'])) {
    // Single order payload fallback
    $orders = [[
        'message_id' => (string)($data['message_id'] ?? uniqid('msg_', true)),
        'text'       => (string)$data['raw_text'],
        'sender'     => (string)($data['sender'] ?? '')
    ]];
}

if (empty($orders) || !is_array($orders)) {
    echo json_encode([
        'success' => false,
        'message' => 'No orders provided in payload.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = baby_katha_db();
$tenantId = ManualOrderService::resolveTenantId(!empty($data['tenant_id']) ? (int)$data['tenant_id'] : 1);
$products = ManualOrderService::getProducts($pdo, $tenantId);
$defaultProduct = !empty($products[0]) ? $products[0] : ['id' => 1, 'name' => 'স্ট্যান্ডার্ড প্রোডাক্ট', 'price' => 500.0];

$results = [];
$successCount = 0;
$duplicateCount = 0;
$failCount = 0;

foreach ($orders as $item) {
    $res = MessengerSyncProcessor::processSingleItem($pdo, $item, $products, $defaultProduct, $tenantId);
    $results[] = $res;
    if (($res['status'] ?? '') === 'created') {
        $successCount++;
    } elseif (($res['status'] ?? '') === 'duplicate') {
        $duplicateCount++;
    } elseif (($res['status'] ?? '') === 'error') {
        $failCount++;
    }
}

echo json_encode([
    'success'         => true,
    'total_processed' => count($orders),
    'created_count'   => $successCount,
    'duplicate_count' => $duplicateCount,
    'failed_count'    => $failCount,
    'results'         => $results
], JSON_UNESCAPED_UNICODE);
