<?php
declare(strict_types=1);

/**
 * Lightweight Frontend & App Error Ingestion Endpoint
 */
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/error_radar_service.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

$raw = (string)file_get_contents('php://input');
if (strlen($raw) > 16384 || trim($raw) === '') {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data) || empty($data['message'])) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$msg = (string)$data['message'];
if (stripos($msg, 'ResizeObserver loop') !== false) {
    echo json_encode(['success' => true, 'ignored' => true]);
    exit;
}

$role = 'customer';
if (function_exists('baby_katha_current_admin') && baby_katha_current_admin()) {
    $role = 'admin';
} elseif (function_exists('baby_katha_current_employee') && baby_katha_current_employee()) {
    $role = 'employee';
}

$ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200);
$data['user_role'] = $role;
if (empty($data['device_info'])) {
    $data['device_info'] = $ua;
}

try {
    $pdo = baby_katha_db();
    $tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    $res = ErrorRadarService::recordError($pdo, $tenantId, $data);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false]);
}
