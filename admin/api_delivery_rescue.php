<?php
declare(strict_types=1);
/** Delivery Rescue API (Phase 1): list cases, update status, manual scan. Mistyrani tenant only. */
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/delivery_rescue_service.php';
baby_katha_require_admin();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
$pdo = baby_katha_db();
$payload = json_decode(file_get_contents('php://input') ?: 'null', true);
if (!is_array($payload)) $payload = $_POST ?: $_GET ?: [];
$action = trim((string)($payload['action'] ?? 'list'));
try {
    switch ($action) {
        case 'scan':
            echo json_encode(['success' => true, 'result' => DeliveryRescueService::scan($pdo)], JSON_UNESCAPED_UNICODE);
            break;
        case 'update':
            echo json_encode(DeliveryRescueService::updateCase($pdo, (int)($payload['id'] ?? 0), (string)($payload['status'] ?? ''), (string)($payload['notes'] ?? '')), JSON_UNESCAPED_UNICODE);
            break;
        default:
            echo json_encode(['success' => true, 'summary' => DeliveryRescueService::getSummary($pdo),
                'cases' => DeliveryRescueService::getCases($pdo, (string)($payload['status'] ?? 'open'))], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
