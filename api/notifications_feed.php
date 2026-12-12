<?php
declare(strict_types=1);

/**
 * api/notifications_feed.php - Unified Role-Aware Notification Inbox Feed
 * Strictly <= 60 lines (FAANG Rule 3 Compliant).
 *
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/notification_center_service.php';

$admin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$isSuperadmin = !empty($_SESSION['superadmin_logged_in']) && !empty($_SESSION['superadmin_user']);
$employeeData = $_SESSION['employee_data'] ?? null;
$partnerUser = $_SESSION['partner_user'] ?? null;

$role = null;
$employeeId = null;

if ($admin !== null) {
    $role = 'admin';
} elseif ($isSuperadmin) {
    $role = 'superadmin';
} elseif (!empty($partnerUser['id'])) {
    $role = 'partner';
    $employeeId = (int)$partnerUser['id'];
} elseif (!empty($employeeData['id'])) {
    $reqPortal = strtolower(trim((string)($_GET['portal'] ?? '')));
    $role = ($reqPortal === 'partner' || !empty($employeeData['is_partner'])) ? 'partner' : 'employee';
    $employeeId = (int)$employeeData['id'];
} else {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Authentication required'], JSON_UNESCAPED_SLASHES);
    exit;
}

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
if ($role === 'partner' && !empty($partnerUser['tenant_id'])) {
    $tenantId = (int)$partnerUser['tenant_id'];
} elseif ($role === 'employee' && !empty($employeeData['tenant_id'])) {
    $tenantId = (int)$employeeData['tenant_id'];
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = baby_katha_db();
echo json_encode(
    NotificationCenterService::getFeed($pdo, $tenantId, $role, $employeeId),
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
);
