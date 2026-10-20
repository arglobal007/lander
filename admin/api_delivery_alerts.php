<?php
declare(strict_types=1);

/**
 * api_delivery_alerts.php - Admin RESTful Controller for Delivery-Day Smart Alert Desk
 * Serves real-time alert queue, status updates, sync telemetry, and WhatsApp dispatch.
 * 
 * Strict Line Limit: strictly < 130 lines (FAANG Modular Rule 3)
 * @version 1.5.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/delivery_alert_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
DeliveryAlertService::ensureSchema($pdo);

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
            $metrics = DeliveryAlertService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_alerts':
            $status = trim((string)($payload['status'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = max(1, min(200, (int)($payload['limit'] ?? 60)));
            $alerts = DeliveryAlertService::getAlerts($pdo, $status, $search, $limit, $activeTenantId);
            echo json_encode(['success' => true, 'alerts' => $alerts], JSON_UNESCAPED_UNICODE);
            break;

        case 'mark_sent':
            $alertId = (int)($payload['alert_id'] ?? 0);
            if ($alertId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid alert ID'], JSON_UNESCAPED_UNICODE);
                break;
            }
            if ($activeTenantId > 1) {
                $chk = $pdo->prepare("SELECT tenant_id FROM `delivery_day_alerts` WHERE id = ?");
                $chk->execute([$alertId]);
                if ((int)$chk->fetchColumn() !== $activeTenantId) {
                    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যালার্ট অ্যাক্সেস।'], JSON_UNESCAPED_UNICODE);
                    break;
                }
            }
            $res = DeliveryAlertService::markAlertSent($pdo, $alertId, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'update_status':
            $alertId = (int)($payload['alert_id'] ?? 0);
            $newStatus = trim((string)($payload['new_status'] ?? 'pending'));
            $notes = trim((string)($payload['notes'] ?? ''));
            if ($alertId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid alert ID'], JSON_UNESCAPED_UNICODE);
                break;
            }
            if ($activeTenantId > 1) {
                $chk = $pdo->prepare("SELECT tenant_id FROM `delivery_day_alerts` WHERE id = ?");
                $chk->execute([$alertId]);
                if ((int)$chk->fetchColumn() !== $activeTenantId) {
                    echo json_encode(['success' => false, 'message' => 'অননুমোদিত অ্যালার্ট অ্যাক্সেস।'], JSON_UNESCAPED_UNICODE);
                    break;
                }
            }
            $res = DeliveryAlertService::updateStatus($pdo, $alertId, $newStatus, $notes, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'sync_orders':
            $count = DeliveryAlertService::syncEligibleOrders($pdo, $activeTenantId);
            echo json_encode([
                'success' => true,
                'synced_count' => $count,
                'message' => "{$count} টি নতুন পার্সেল ডেলিভারি অ্যালার্ট কিউতে সিঙ্ক হয়েছে।"
            ], JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . htmlspecialchars($action)], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
