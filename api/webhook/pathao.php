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

// Optional Signature / Token Validation Gate
require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
$cSettings = CourierHelper::get_settings();
$pathaoSecret = (string)($cSettings['couriers']['pathao']['webhook_secret'] ?? '');
if ($pathaoSecret !== '') {
    $incomingSig = $_SERVER['HTTP_X_PATHAO_SIGNATURE'] ?? ($_GET['secret'] ?? ($_GET['token'] ?? ''));
    $expectedSig = hash_hmac('sha256', (string)$rawInput, $pathaoSecret);
    if (empty($incomingSig) || (!hash_equals($expectedSig, (string)$incomingSig) && !hash_equals($pathaoSecret, (string)$incomingSig))) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Invalid Pathao signature or token']);
        exit;
    }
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
    'hold'                  => 'on_hold',
    'order_delivered'       => 'delivered',
    'order_returned'        => 'returned',
];

$newStatus = $statusMap[$normStatus] ?? 'courier';
$riderName = trim((string)($data['rider_name'] ?? ($data['data']['rider_name'] ?? '')));
$riderPhone = trim((string)($data['rider_phone'] ?? ($data['data']['rider_phone'] ?? '')));

try {
    $pdo = baby_katha_db();
    CourierDispatchService::ensureSchema($pdo);

    // 1. Multi-key order resolution (consignment_id -> merchant_order_id -> numeric id -> customer_phone)
    $order = null;
    if ($consignmentId !== '') {
        $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE consignment_id = ? LIMIT 1");
        $stmt->execute([$consignmentId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$order && $merchantOrderId !== '') {
        $rawInv = trim($merchantOrderId);
        $numOnly = preg_replace('/\D+/', '', $rawInv);

        // Match order_number or numeric id
        if ($numOnly !== '' && (int)$numOnly > 0) {
            $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE order_number = ? OR id = ? LIMIT 1");
            $stmt->execute([$rawInv, (int)$numOnly]);
        } else {
            $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE order_number = ? LIMIT 1");
            $stmt->execute([$rawInv]);
        }
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fallback: If merchant_order_id contains customer phone number (external manual booking)
        if (!$order && strlen($numOnly) >= 10) {
            $cleanPhone = substr($numOnly, -11);
            $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE RIGHT(REGEXP_REPLACE(customer_phone, '[^0-9]', ''), 11) = ? AND (consignment_id IS NULL OR consignment_id = '' OR consignment_id = ?) ORDER BY id DESC LIMIT 1");
            $stmt->execute([$cleanPhone, $consignmentId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

    if ($order) {
        // Auto-bind consignment ID & provider if booked externally
        $wasExternal = false;
        if (empty($order['consignment_id']) && $consignmentId !== '') {
            $wasExternal = true;
            $pdo->prepare("UPDATE orders SET consignment_id = ?, courier_tracking_code = ?, courier_provider = 'pathao', dispatched_at = COALESCE(dispatched_at, NOW()) WHERE id = ?")
                ->execute([$consignmentId, $consignmentId, (int)$order['id']]);
        }

        // Determine delivery attempt update (Calendar Day-Aware)
        $attemptSql = "";
        if (in_array($normStatus, ['assigned_for_delivery', 'out_for_delivery'], true)) {
            $attemptSql = ", assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()), delivery_attempt = CASE 
                WHEN delivery_attempt IS NULL OR delivery_attempt = 0 OR assigned_for_delivery_at IS NULL THEN 1 
                WHEN DATE(NOW()) > DATE(COALESCE(last_attempt_at, assigned_for_delivery_at)) THEN LEAST(3, delivery_attempt + 1) 
                ELSE delivery_attempt 
            END, last_attempt_at = NOW()";
        } elseif (in_array($normStatus, ['hold', 'failed', 'rescheduled', 'unreachable'], true)) {
            $attemptSql = ", last_attempt_at = NOW()";
        } elseif (in_array($normStatus, ['order_returned', 'returned', 'return_received', 'cancelled'], true)) {
            $attemptSql = ", last_attempt_at = NOW()";
        }

        $riderSql = "";
        $updateParams = [$newStatus, $rawStatus];
        if ($riderName !== '') {
            $riderSql .= ", rider_name = ?";
            $updateParams[] = $riderName;
        }
        if ($riderPhone !== '') {
            $riderSql .= ", rider_phone = ?";
            $updateParams[] = $riderPhone;
        }
        if ($newStatus === 'delivered') {
            $whCod = 0.0;
            $whCollected = $data['collected_amount'] ?? ($data['data']['collected_amount'] ?? null);
            if ($whCollected !== null && is_numeric($whCollected) && (float)$whCollected > 0) {
                $whCod = (float)$whCollected;
            } else {
                $whReason = (string)($data['reason'] ?? ($data['failed_reason'] ?? ($data['data']['reason'] ?? ($data['data']['failed_reason'] ?? ''))));
                if ($whReason !== '' && preg_match('/partial[-\s]*delivery\s+with\s+([0-9]+(?:\.[0-9]+)?)\s*(?:tk|bdt)?/i', $whReason, $m)) {
                    $whCod = (float)$m[1];
                } elseif (isset($data['amount_to_collect']) && is_numeric($data['amount_to_collect']) && (float)$data['amount_to_collect'] > 0) {
                    $whCod = (float)$data['amount_to_collect'];
                }
            }
            if ($whCod > 0) {
                $riderSql .= ", total_amount = ?";
                $updateParams[] = $whCod;
            }
        }
        $updateParams[] = $order['id'];

        if ($newStatus === 'return_received') {
            require_once __DIR__ . '/../../includes/services/return_verification_service.php';
            ReturnVerificationService::intakeReturn($pdo, (int)$order['id'], 'Pathao Webhook');
            $pdo->prepare("UPDATE orders SET last_attempt_at = NOW(), last_synced_at = NOW() WHERE id = ?")->execute([$order['id']]);
        } else {
            $updateStmt = $pdo->prepare("UPDATE orders SET status = ?, courier_status = ?{$attemptSql}{$riderSql}, last_synced_at = NOW() WHERE id = ?");
            $updateStmt->execute($updateParams);
        }

        CourierDispatchService::logAction($pdo, (int)$order['id'], 'pathao', $consignmentId, $consignmentId, 'webhook', $rawStatus, 'Pathao Webhook');

        try {
            $tId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1;
            require_once __DIR__ . '/../../includes/services/order_materialized_state_engine.php';
            OrderMaterializedStateEngine::rebuildMaterializedState($pdo, $tId);
        } catch (Throwable $e) {}

        $affServicePath = __DIR__ . '/../../includes/services/affiliate_partner_service.php';
        if (file_exists($affServicePath)) {
            require_once $affServicePath;
            AffiliatePartnerService::syncOrderStatusCommissions($pdo, (int)$order['id'], $newStatus);
        }

        $extLabel = $wasExternal ? ' [Auto-Bound External Booking]' : '';
        $note = "Pathao Webhook{$extLabel}: স্ট্যাটাস আপডেট -> " . strtoupper($rawStatus);
        $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())");
        $noteStmt->execute([$order['id'], $note]);

        try {
            require_once __DIR__ . '/../../includes/helpers/courier_push_notifier.php';
            CourierPushNotifier::notifyStatusChange($pdo, $order, 'Pathao', $newStatus, $rawStatus);
        } catch (Throwable) {}

        echo json_encode(['status' => 'success', 'message' => 'Pathao status updated', 'auto_bound' => $wasExternal]);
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
