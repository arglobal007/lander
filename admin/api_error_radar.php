<?php
declare(strict_types=1);

/**
 * Admin & CLI-API Endpoint for Auto Error Radar
 */
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/error_radar_service.php';

header('Content-Type: application/json; charset=utf-8');

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if (empty($adminUser['id'])) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $cliAdmin = baby_katha_try_cli_api_auth();
    if ($cliAdmin !== null) {
        $adminUser = $cliAdmin;
    }
}

if (empty($adminUser['id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'অনুমতি নেই।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET;
}
$action = trim((string)($payload['action'] ?? 'list'));
$tenantId = !empty($payload['tenant_id'])
    ? (int)$payload['tenant_id']
    : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);

try {
    $pdo = baby_katha_db();

    if ($action === 'list') {
        $status = trim((string)($payload['status'] ?? 'open'));
        $limit = (int)($payload['limit'] ?? 60);
        echo json_encode([
            'success' => true,
            'tenant_id' => $tenantId,
            'summary' => ErrorRadarService::getSummary($pdo, $tenantId),
            'errors' => ErrorRadarService::listErrors($pdo, $tenantId, $status, $limit),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'resolve_noise') {
        $resolved = ErrorRadarService::resolveFixedAndNoise($pdo, $tenantId);
        echo json_encode(['success' => true, 'resolved_count' => $resolved], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'resolve' || $action === 'ignore' || $action === 'reopen') {
        $id = (int)($payload['id'] ?? 0);
        if ($id <= 0) {
            throw new RuntimeException('Invalid error report ID.');
        }
        $target = $action === 'resolve' ? 'resolved' : ($action === 'ignore' ? 'ignored' : 'open');
        $note = trim((string)($payload['note'] ?? ''));
        $ok = ErrorRadarService::updateStatus($pdo, $tenantId, $id, $target, $note);
        echo json_encode(['success' => $ok, 'status' => $target], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'অবৈধ অ্যাকশন।'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
