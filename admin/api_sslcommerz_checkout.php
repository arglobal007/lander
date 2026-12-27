<?php
declare(strict_types=1);

/**
 * Initiate SSLCommerz Automated SaaS Plan Payment
 * Strictly < 50 lines (FAANG Modular Rule 3 Compliant).
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
require_once __DIR__ . '/../includes/services/sslcommerz_saas_gateway.php';

baby_katha_require_admin();
baby_katha_start_session();
baby_katha_require_owner();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
$csrf = (string)($body['csrf_token'] ?? '');
$expected = (string)($_SESSION['billing_csrf_token'] ?? '');
if ($csrf === '' || $expected === '' || !hash_equals($expected, $csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$tenant = function_exists('baby_katha_current_tenant') ? (baby_katha_current_tenant() ?: []) : [];
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'bebshabd.com');

echo json_encode(
    SslcommerzSaasGateway::initiateCheckout($pdo, $tenantId, (string)($body['plan'] ?? 'pro'), [
        'name'  => $tenant['name'] ?? 'Merchant',
        'email' => $_SESSION['admin_email'] ?? 'billing@bebshabd.com',
        'phone' => $tenant['phone'] ?? '01700000000',
    ], $baseUrl),
    JSON_UNESCAPED_UNICODE
);
