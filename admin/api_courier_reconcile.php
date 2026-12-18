<?php
declare(strict_types=1);

/**
 * Sector 2: 1-Click Instant Courier Reconcile API Endpoint
 * Reconciles external courier parcels directly against pending store orders.
 * Strictly Rule 3 Compliant (< 70 lines).
 * 
 * @version 1.0.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/external_courier_matcher_service.php';

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if ($adminUser === null) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $adminUser = baby_katha_try_cli_api_auth();
    if ($adminUser === null) {
        baby_katha_require_admin();
    }
}
header('Content-Type: application/json; charset=UTF-8');

// Non-blocking session release
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

try {
    $result = ExternalCourierMatcherService::reconcileTenant($pdo, $activeTenantId, 25);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'reconciled_count' => 0,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
