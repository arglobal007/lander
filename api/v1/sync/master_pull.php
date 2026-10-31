<?php
declare(strict_types=1);

/**
 * Master Data Pull / Incremental Catch-up API
 * SemVer 2.0.0 (v3.269.0) - Strictly < 250 lines (Global Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../system/bootstrap.php';
require_once __DIR__ . '/../../../includes/services/sync_payload_builder.php';
require_once __DIR__ . '/../../../includes/services/sync_webhook_dispatcher.php';

$pdo = baby_katha_db();
$config = SyncWebhookDispatcher::getConfig();

// 1. Strict Security Authentication Gate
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
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid or missing Master Sync Token.']);
    exit;
}

$entity = trim((string)($_GET['entity'] ?? 'orders'));
$limit = min(200, max(1, (int)($_GET['limit'] ?? 50)));
$since = trim((string)($_GET['since'] ?? ''));
$afterId = max(0, (int)($_GET['after_id'] ?? 0));
// Default to Tenant 2 (Misty Rani Shop) unless explicitly specified
$tenantId = isset($_GET['tenant_id']) && is_numeric($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : 2;

// Summary KPI Pulse
if ($entity === 'summary') {
    $whereSummary = $tenantId !== null ? " WHERE tenant_id = " . (int)$tenantId : "";
    $lastOrderStmt = $pdo->query("SELECT id, order_date, status FROM orders {$whereSummary} ORDER BY id DESC LIMIT 1");
    $lastOrder = $lastOrderStmt ? $lastOrderStmt->fetch(PDO::FETCH_ASSOC) : null;
    $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders {$whereSummary}")->fetchColumn();
    $prodWhere = " WHERE deleted_at IS NULL" . ($tenantId !== null ? " AND tenant_id = " . (int)$tenantId : "");
    $totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products {$prodWhere}")->fetchColumn();

    echo json_encode([
        'success' => true,
        'system' => 'Misty Rani Shop Live Platform',
        'tenant_id' => $tenantId,
        'server_time' => date('c'),
        'total_orders' => $totalOrders,
        'total_products' => $totalProducts,
        'latest_order_id' => (int)($lastOrder['id'] ?? 0),
        'latest_order_date' => $lastOrder['order_date'] ?? null,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Product Catalog & Stock Sync
if ($entity === 'products') {
    $pSql = "SELECT id, tenant_id, category_id, name, sku, price, buying_price, stock_quantity, status, updated_at 
             FROM products WHERE deleted_at IS NULL";
    $pParams = [];
    if ($tenantId !== null) {
        $pSql .= " AND tenant_id = ?";
        $pParams[] = $tenantId;
    }
    $pSql .= " ORDER BY id ASC LIMIT " . $limit;
    $pStmt = $pdo->prepare($pSql);
    $pStmt->execute($pParams);
    $products = $pStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'entity' => 'products',
        'tenant_id' => $tenantId,
        'count' => count($products),
        'products' => $products,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Employee Staff Sync
if ($entity === 'employees') {
    $eSql = "SELECT * FROM employees WHERE is_active = 1";
    $eParams = [];
    if ($tenantId !== null) {
        $eSql .= " AND tenant_id = ?";
        $eParams[] = $tenantId;
    }
    $eStmt = $pdo->prepare($eSql);
    $eStmt->execute($eParams);
    $rawEmployees = $eStmt->fetchAll(PDO::FETCH_ASSOC);
    $employees = array_map(function($e) {
        unset($e['password_hash'], $e['password'], $e['remember_token']);
        return $e;
    }, $rawEmployees);

    echo json_encode([
        'success' => true,
        'entity' => 'employees',
        'tenant_id' => $tenantId,
        'count' => count($employees),
        'employees' => $employees,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// Orders Full / Incremental Sync
$where = ['1=1'];
$params = [];

if ($afterId > 0) {
    $where[] = "id > ?";
    $params[] = $afterId;
}

if ($since !== '') {
    $where[] = "(order_date >= ? OR trust_checked_at >= ?)";
    $params[] = $since;
    $params[] = $since;
}

if ($tenantId !== null) {
    $where[] = "tenant_id = ?";
    $params[] = $tenantId;
}

$direction = isset($_GET['order']) && strtolower((string)$_GET['order']) === 'desc' ? 'DESC' : 'ASC';
$whereClause = implode(' AND ', $where);
$sql = "SELECT id FROM orders WHERE {$whereClause} ORDER BY id {$direction} LIMIT {$limit}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orderIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

$results = [];
foreach ($orderIds as $oId) {
    $payload = SyncPayloadBuilder::buildOrderPayload($pdo, (int)$oId);
    if ($payload && !empty($payload['order'])) {
        $results[] = $payload['order'];
    }
}

$maxReturnedId = !empty($orderIds) ? max(array_map('intval', $orderIds)) : $afterId;

echo json_encode([
    'success' => true,
    'entity' => 'orders',
    'count' => count($results),
    'max_id' => $maxReturnedId,
    'has_more' => (count($results) >= $limit),
    'orders' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
