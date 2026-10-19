<?php
declare(strict_types=1);

// Load system bootstrap
require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/../../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../../includes/services/pathao_ingest_service.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
    exit;
}

$consignmentId = (string)($data['consignment_id'] ?? ($data['data']['consignment_id'] ?? ''));
$merchantOrderId = (string)($data['merchant_order_id'] ?? ($data['data']['merchant_order_id'] ?? ''));
$rawStatus = (string)($data['order_status'] ?? ($data['data']['order_status'] ?? ($data['event'] ?? '')));

if ($consignmentId === '' && $merchantOrderId === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing consignment_id or merchant_order_id']);
    exit;
}

$normStatus = strtolower(str_replace([' ', '-', '.'], '_', trim($rawStatus)));

$statusMap = [
    'delivered'             => 'delivered',
    'partial_delivered'     => 'delivered',
    'return'                => 'returned',
    'returned'              => 'returned',
    'return_in_transit'     => 'returned',
    'return_received'       => 'return_received',
    'assigned_for_delivery' => 'assigned_for_delivery',
    'out_for_delivery'      => 'assigned_for_delivery',
    'in_transit'            => 'courier',
    'picked'                => 'courier',
    'pickup_requested'      => 'courier',
    'pending'               => 'courier',
    'order_delivered'       => 'delivered',
    'order_returned'        => 'returned',
];

$newStatus = $statusMap[$normStatus] ?? 'courier';

try {
    $pdo = baby_katha_db();
    CourierDispatchService::ensureSchema($pdo);

    $stmt = $pdo->prepare("SELECT id, order_number, status, delivery_attempt FROM orders WHERE consignment_id = ? OR order_number = ? LIMIT 1");
    $stmt->execute([$consignmentId, $merchantOrderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $attemptSql = "";
        if (in_array($normStatus, ['assigned_for_delivery', 'out_for_delivery'], true)) {
            $attemptSql = ", delivery_attempt = CASE WHEN (delivery_attempt IS NULL OR delivery_attempt = 0) THEN 1 ELSE delivery_attempt END, assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()), last_attempt_at = NOW()";
        } elseif (in_array($normStatus, ['hold', 'failed', 'rescheduled', 'unreachable'], true)) {
            $attemptSql = ", delivery_attempt = GREATEST(2, COALESCE(delivery_attempt, 1) + 1), last_attempt_at = NOW()";
        } elseif (in_array($normStatus, ['order_returned', 'returned', 'return_received', 'cancelled'], true)) {
            $attemptSql = ", delivery_attempt = GREATEST(3, COALESCE(delivery_attempt, 2) + 1), last_attempt_at = NOW()";
        }

        if ($newStatus === 'return_received') {
            require_once __DIR__ . '/../../includes/services/return_verification_service.php';
            ReturnVerificationService::intakeReturn($pdo, (int)$order['id'], 'Pathao Webhook');
            $pdo->prepare("UPDATE orders SET delivery_attempt = GREATEST(3, COALESCE(delivery_attempt, 2) + 1), last_attempt_at = NOW() WHERE id = ?")->execute([$order['id']]);
        } else {
            $updateStmt = $pdo->prepare("UPDATE orders SET status = ?, courier_status = ?{$attemptSql} WHERE id = ?");
            $updateStmt->execute([$newStatus, $rawStatus, $order['id']]);
        }

        CourierDispatchService::logAction($pdo, (int)$order['id'], 'pathao', $consignmentId, $consignmentId, 'webhook', $rawStatus, 'Pathao Webhook');

        $affServicePath = __DIR__ . '/../../includes/services/affiliate_partner_service.php';
        if (file_exists($affServicePath)) {
            require_once $affServicePath;
            AffiliatePartnerService::syncOrderStatusCommissions($pdo, (int)$order['id'], $newStatus);
        }

        $note = "Pathao Webhook: স্ট্যাটাস আপডেট -> " . strtoupper($rawStatus);
        $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())");
        $noteStmt->execute([$order['id'], $note]);

        echo json_encode(['status' => 'success', 'message' => 'Pathao status updated']);
        exit;
    } else {
        // Autonomous Ingestion: Auto-fetch and create order from Pathao API
        if ($consignmentId !== '') {
            $ingestResult = PathaoIngestService::ingestExternalParcel($pdo, $consignmentId, $data);
            if (!empty($ingestResult['success'])) {
                echo json_encode([
                    'status'    => 'success',
                    'message'   => 'Pathao external parcel auto-ingested',
                    'order_id'  => $ingestResult['order_id'],
                    'tenant_id' => $ingestResult['tenant_id']
                ]);
                exit;
            }
        }

        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Order not found and could not be auto-ingested']);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}
