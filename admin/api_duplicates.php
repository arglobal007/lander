<?php
declare(strict_types=1);

/**
 * Sector 5: Duplicate Circuit Breaker & Courier Dispute API
 * Strictly < 130 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/dispute_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

$adminUser = baby_katha_current_admin() ?? [];
$actorName = trim((string)($adminUser['name'] ?? 'Admin'));

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'list'));
$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'list_duplicates':
            $pairs = DisputeService::getDuplicatePairs($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'pairs' => $pairs]);
            break;

        case 'resolve_duplicate':
            $dupId = (int)($payload['duplicate_order_id'] ?? 0);
            $resAction = trim((string)($payload['resolve_action'] ?? 'cancel_duplicate'));
            $res = DisputeService::resolveDuplicate($pdo, $dupId, $resAction, $actorName, $activeTenantId);
            echo json_encode($res);
            break;

        case 'list_disputes':
            $status = trim((string)($payload['status'] ?? 'all'));
            $disputes = DisputeService::listDisputes($pdo, $status, $activeTenantId);
            echo json_encode(['success' => true, 'disputes' => $disputes]);
            break;

        case 'create_dispute':
            $res = DisputeService::createDispute($pdo, (array)($payload['dispute'] ?? []), $actorName, $activeTenantId);
            echo json_encode($res);
            break;

        case 'update_dispute':
            $id = (int)($payload['id'] ?? 0);
            $status = trim((string)($payload['status'] ?? 'resolved'));
            $note = trim((string)($payload['note'] ?? ''));
            $res = DisputeService::updateDisputeStatus($pdo, $id, $status, $note, $actorName, $activeTenantId);
            echo json_encode($res);
            break;

        default:
            throw new RuntimeException('অজ্ঞাত অ্যাকশন');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
