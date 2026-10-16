<?php
declare(strict_types=1);

/**
 * RESTful AJAX Controller for RTO Return Prevention Radar & COD Advance Gateway
 * 
 * @version 2.1.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3: safe buffer < 120 lines).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/rto_prevention_service.php';
require_once __DIR__ . '/../includes/services/rto_radar_action_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
RtoPreventionService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['payload']['action'] ?? $payload['action'] ?? ''));
$adminUser = baby_katha_current_admin() ?? [];
$actorName = trim((string)($adminUser['name'] ?? 'Admin'));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

$assertOrderTenant = function(int $oid) use ($pdo, $activeTenantId): array {
    $tCond = RtoPreventionService::getTenantClause('', $activeTenantId);
    $st = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = ? AND {$tCond} LIMIT 1");
    $st->execute([$oid]);
    $ord = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ord) throw new RuntimeException('অর্ডার পাওয়া যায়নি বা অননুমোদিত অ্যাক্সেস।');
    return $ord;
};

try {
    switch ($action) {
        case 'get_stats':
            $stats = RtoRadarActionService::getStats($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'list':
            $tab = trim((string)($payload['tab'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $limit = min(150, max(10, (int)($payload['limit'] ?? 50)));
            $orders = RtoRadarActionService::getRadarOrders($pdo, $activeTenantId, $tab, $search, $limit);
            echo json_encode(['success' => true, 'orders' => $orders]);
            break;

        case 'scan_order':
            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) throw new RuntimeException('অর্ডার আইডি প্রয়োজন।');
            $assertOrderTenant($orderId);
            $res = RtoPreventionService::evaluateOrderRisk($pdo, $orderId, true);
            echo json_encode($res);
            break;

        case 'bulk_scan':
            $scanned = RtoRadarActionService::bulkScan($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'scanned_count' => $scanned]);
            break;

        case 'record_advance':
            $orderId = (int)($payload['order_id'] ?? 0);
            $amount = (float)($payload['amount'] ?? 100.0);
            $trxId = strtoupper(trim((string)($payload['trxid'] ?? '')));
            $method = strtolower(trim((string)($payload['method'] ?? 'bkash')));
            $notes = trim((string)($payload['notes'] ?? ''));

            if ($orderId <= 0 || $trxId === '') throw new RuntimeException('সঠিক অর্ডার আইডি ও TrxID দিন।');
            $assertOrderTenant($orderId);

            $res = RtoPreventionService::recordAdvancePayment($pdo, $orderId, $amount, $trxId, $method, $actorName, $notes, $activeTenantId);
            echo json_encode(['success' => $res, 'message' => $res ? 'অগ্রিম পেমেন্ট সফলভাবে রেকর্ড হয়েছে ও হোল্ড ক্লিয়ার করা হয়েছে!' : 'ব্যর্থ হয়েছে।']);
            break;

        case 'clear_hold':
            $orderId = (int)($payload['order_id'] ?? 0);
            $reason = trim((string)($payload['reason'] ?? 'ম্যানুয়ালি ক্লিয়ার করা হয়েছে'));
            if ($orderId <= 0) throw new RuntimeException('অর্ডার আইডি প্রয়োজন।');
            $assertOrderTenant($orderId);

            $res = RtoPreventionService::overrideHold($pdo, $orderId, $reason, $actorName, $activeTenantId);
            echo json_encode(['success' => $res, 'message' => $res ? 'হোল্ড সফলভাবে ক্লিয়ার করা হয়েছে!' : 'ব্যর্থ হয়েছে।']);
            break;

        case 'request_advance':
            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) throw new RuntimeException('অর্ডার আইডি প্রয়োজন।');
            $order = $assertOrderTenant($orderId);
            $res = RtoRadarActionService::requestAdvance($pdo, $order, $orderId);
            echo json_encode($res);
            break;

        case 'logs':
            $limit = min(100, max(10, (int)($payload['limit'] ?? 50)));
            $logs = RtoPreventionService::getAdvanceLogs($pdo, $activeTenantId, $limit);
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
