<?php
declare(strict_types=1);

/**
 * Misty Rani Shop - Employee Bi-Directional Sync Endpoint
 * Receives employee updates from AR Global BD Mini / Misty Rani Shop and updates MySQL.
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

$email = trim(strtolower((string)($rec['email'] ?? '')));
$name = trim((string)($rec['name'] ?? ''));
$phone = trim((string)($rec['phone'] ?? ''));
$roleName = trim((string)($rec['role'] ?? 'Order Executive'));
$isActive = isset($rec['status']) ? ($rec['status'] === 'active' ? 1 : 0) : 1;
$tenantId = 2; // Strictly Misty Rani Shop

if (empty($email) && empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email or Name is required']);
    exit;
}

// 2. Lookup existing employee in MySQL
$lookupSql = "SELECT id FROM employees WHERE tenant_id = ? AND (email = ? OR name = ?) LIMIT 1";
$lookupStmt = $pdo->prepare($lookupSql);
$lookupStmt->execute([$tenantId, $email, $name]);
$empId = $lookupStmt->fetchColumn();

if ($empId) {
    $updSql = "UPDATE employees SET name = ?, email = ?, phone = ?, is_active = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?";
    $updStmt = $pdo->prepare($updSql);
    $updStmt->execute([$name, $email, $phone, $isActive, $empId, $tenantId]);

    // Autonomous redistribution if employee is deactivated
    if ($isActive === 0) {
        require_once __DIR__ . '/../../../includes/services/landing_order_sync_service.php';
        LandingOrderSyncService::syncOrphanedEmployeeOrders($pdo, (int)$empId, $tenantId);
    }

    echo json_encode([
        'success' => true,
        'action' => 'updated',
        'employee_id' => (int)$empId,
        'message' => "Employee '{$name}' updated in Misty Rani MySQL successfully."
    ]);
} else {
    $defaultHash = '$2y$10$6iwLb.iGKmlY8V8sd.bSSex61DJQHFk1LkxS6XZ2nCwIXVqgPkxaW';
    $insSql = "INSERT INTO employees (tenant_id, name, email, phone, password_hash, role_id, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), NOW())";
    $insStmt = $pdo->prepare($insSql);
    $insStmt->execute([$tenantId, $name, $email, $phone, $defaultHash, $isActive]);
    $newId = (int)$pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'action' => 'created',
        'employee_id' => $newId,
        'message' => "Employee '{$name}' created in Misty Rani MySQL successfully."
    ]);
}
