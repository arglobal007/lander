<?php
declare(strict_types=1);

/**
 * api_ceo_cockpit.php - Admin RESTful Controller for AI CEO Executive Cockpit
 * Serves real-time business health score, autonomous directives, and 15-sector radar telemetry.
 * 
 * Strict Line Limit: strictly < 90 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ceo_cockpit_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true) ?: ($_POST ?: $_GET ?: []);
$action = trim((string)($payload['action'] ?? 'get_pulse'));

try {
    switch ($action) {
        case 'get_pulse':
        default:
            $currentAdmin = baby_katha_current_admin() ?? [];
            $isSuperAdmin = !empty($currentAdmin['is_super_admin']) || ($currentAdmin['role'] ?? '') === 'super_admin';
            $defaultTenant = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($currentAdmin['tenant_id'] ?? 1);
            $targetTenant = ($isSuperAdmin && !empty($payload['tenant_id'])) ? (int)$payload['tenant_id'] : $defaultTenant;
            if ($targetTenant <= 0) $targetTenant = 1;
            $pulse = CeoCockpitService::getExecutivePulse($pdo, $targetTenant);
            echo json_encode(['success' => true, 'pulse' => $pulse], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
