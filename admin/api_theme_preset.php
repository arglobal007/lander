<?php
declare(strict_types=1);

/**
 * Admin Luxury Storefront Theme Preset API
 * Strictly < 50 lines (FAANG Modular Rule 3 Compliant).
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
require_once __DIR__ . '/../includes/services/storefront_theme_service.php';

baby_katha_require_admin();
baby_katha_start_session();
baby_katha_require_owner();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '[]', true) ?: $_POST;

$csrf = (string)($body['csrf_token'] ?? '');
$expected = (string)($_SESSION['admin_settings_csrf'] ?? '');
if ($csrf === '' || $expected === '' || !hash_equals($expected, $csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$presetKey = trim((string)($body['preset_key'] ?? ''));

echo json_encode(
    StorefrontThemeService::applyPreset($pdo, $tenantId, $presetKey),
    JSON_UNESCAPED_UNICODE
);
