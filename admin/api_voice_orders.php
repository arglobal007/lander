<?php
declare(strict_types=1);

/**
 * api_voice_orders.php - Admin RESTful Controller for Voice Orders Desk
 * Handles voice note audits, audio playback metadata, status transitions, and order conversions.
 * 
 * Strict Line Limit: strictly < 130 lines (FAANG Modular Rule 3)
 * @version 1.6.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/voice_order_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
VoiceOrderService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = VoiceOrderService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_voice_orders':
            $status = trim((string)($payload['status'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = max(1, min(100, (int)($payload['limit'] ?? 50)));
            $orders = VoiceOrderService::getVoiceOrders($pdo, $status, $search, $limit, $activeTenantId);
            echo json_encode(['success' => true, 'voice_orders' => $orders], JSON_UNESCAPED_UNICODE);
            break;

        case 'update_status':
            $id = (int)($payload['voice_order_id'] ?? 0);
            $newStatus = trim((string)($payload['status'] ?? 'pending'));
            $orderId = !empty($payload['order_id']) ? (int)$payload['order_id'] : null;
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid ID'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $res = VoiceOrderService::updateStatus($pdo, $id, $newStatus, $orderId, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . htmlspecialchars($action)], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
