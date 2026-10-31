<?php
declare(strict_types=1);

/**
 * Misty Rani Shop - Product Bi-Directional Sync Endpoint
 * Receives product updates (price, stock) from AR Global BD Mini / Misty Rani Shop and updates MySQL.
 * Strictly < 150 lines (Global Rule 3).
 *
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../system/bootstrap.php';
require_once __DIR__ . '/../../../includes/services/sync_webhook_dispatcher.php';

$pdo = baby_katha_db();
$config = SyncWebhookDispatcher::getConfig();

// 1. Authenticate Request
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_SYNC_TOKEN'] ?? '';
$token = '';
if (!empty($authHeader)) {
    $token = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : trim($authHeader);
} elseif (!empty($_GET['token'])) {
    $token = trim((string)$_GET['token']);
}

$masterToken = 'kb_live_sync_6eb750167aa406290e8534c2e00214e6';
$configToken = (string)($config['secret_token'] ?? '');
$isAuthorized = (!empty($token) && (hash_equals($masterToken, $token) || ($configToken !== '' && hash_equals($configToken, $token))));

if (!$isAuthorized) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid Sync Token']);
    exit;
}

$rawInput = (string)file_get_contents('php://input');
$data = json_decode($rawInput, true) ?? $_POST;
$rec = is_array($data['record'] ?? null) ? $data['record'] : (is_array($data['data'] ?? null) ? $data['data'] : $data);

$name = trim((string)($rec['name'] ?? ''));
$sku = trim((string)($rec['sku'] ?? ''));
$price = (float)($rec['price'] ?? $rec['sale_price'] ?? 0);
$buyingPrice = (float)($rec['cost_price'] ?? $rec['buying_price'] ?? 0);
$stock = (int)($rec['stock_quantity'] ?? 0);
$tenantId = 2; // Strictly Misty Rani Shop

if (empty($name) && empty($sku)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Product Name or SKU is required']);
    exit;
}

// 2. Lookup existing product in MySQL
$lookupSql = "SELECT id FROM products WHERE tenant_id = ? AND (sku = ? OR name = ?) LIMIT 1";
$lookupStmt = $pdo->prepare($lookupSql);
$lookupStmt->execute([$tenantId, $sku, $name]);
$prodId = $lookupStmt->fetchColumn();

if ($prodId) {
    $updSql = "UPDATE products SET price = ?, buying_price = ?, stock_quantity = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?";
    $updStmt = $pdo->prepare($updSql);
    $updStmt->execute([$price, $buyingPrice, $stock, $prodId, $tenantId]);

    echo json_encode([
        'success' => true,
        'action' => 'updated',
        'product_id' => (int)$prodId,
        'message' => "Product '{$name}' updated in Misty Rani MySQL successfully."
    ]);
} else {
    $insSql = "INSERT INTO products (tenant_id, name, sku, price, buying_price, stock_quantity, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 'Published', NOW(), NOW())";
    $insStmt = $pdo->prepare($insSql);
    $insStmt->execute([$tenantId, $name, $sku, $price, $buyingPrice, $stock]);
    $newId = (int)$pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'action' => 'created',
        'product_id' => $newId,
        'message' => "Product '{$name}' created in Misty Rani MySQL successfully."
    ]);
}
