<?php
declare(strict_types=1);

// Load system bootstrap
require_once __DIR__ . '/../../system/bootstrap.php';

// Set response header
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
    exit;
}

// Get raw input
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON']);
    exit;
}

// Optional Secret Token Validation Gate
require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
$cSettings = CourierHelper::get_settings();
$expectedSecret = (string)($cSettings['couriers']['steadfast']['webhook_secret'] ?? '');
if ($expectedSecret !== '') {
    $incomingSecret = $_SERVER['HTTP_X_STEADFAST_SECRET'] ?? ($_GET['secret'] ?? ($_GET['token'] ?? ''));
    if (empty($incomingSecret) || !hash_equals($expectedSecret, (string)$incomingSecret)) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Invalid or missing webhook secret']);
        exit;
    }
}

// Log webhook for debugging (optional, remove in production if high volume)
// file_put_contents(__DIR__ . '/steadfast_webhook.log', date('Y-m-d H:i:s') . " - " . $rawInput . "\n", FILE_APPEND);

// Check notification type
$notificationType = $data['notification_type'] ?? '';

if ($notificationType === 'delivery_status') {
    $consignmentId = $data['consignment_id'] ?? null;
    $invoice = $data['invoice'] ?? ''; // This might be our order number or ID
    $status = strtolower($data['status'] ?? '');
    
    if (!$consignmentId) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing consignment_id']);
        exit;
    }

    // Map Steadfast status to our 2-phase system status
    $statusMap = [
        'delivered'             => 'delivered',
        'partial_delivered'     => 'delivered',
        'cancelled'             => 'returned',
        'return'                => 'returned',
        'returned'              => 'returned',
        'return_received'       => 'return_received',
        'assigned_for_delivery' => 'assigned_for_delivery',
        'out_for_delivery'      => 'assigned_for_delivery',
        'in_transit'            => 'courier',
        'picked'                => 'courier',
        'pending'               => 'courier',
        'in_review'             => 'courier',
        'hold'                  => 'on_hold',
    ];

    $newStatus = $statusMap[$status] ?? 'courier';

    if ($newStatus) {
        try {
            $pdo = baby_katha_db();
            require_once __DIR__ . '/../../includes/services/courier_dispatch_service.php';
            CourierDispatchService::ensureSchema($pdo);

            // 1. Multi-key order resolution (consignment_id -> invoice -> order_id -> customer_phone)
            $order = null;
            $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE consignment_id = ? LIMIT 1");
            $stmt->execute([(string)$consignmentId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order && !empty($invoice)) {
                $rawInv = trim((string)$invoice);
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

                // Fallback: If invoice contains customer phone number (external manual booking)
                if (!$order && strlen($numOnly) >= 10) {
                    $cleanPhone = substr($numOnly, -11);
                    $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, status, delivery_attempt, consignment_id, courier_provider, customer_phone FROM orders WHERE RIGHT(REGEXP_REPLACE(customer_phone, '[^0-9]', ''), 11) = ? AND (consignment_id IS NULL OR consignment_id = '' OR consignment_id = ?) ORDER BY id DESC LIMIT 1");
                    $stmt->execute([$cleanPhone, (string)$consignmentId]);
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            }

            if ($order) {
                // Auto-bind consignment ID & provider if booked externally
                $wasExternal = false;
                if (empty($order['consignment_id'])) {
                    $wasExternal = true;
                    $pdo->prepare("UPDATE orders SET consignment_id = ?, courier_tracking_code = ?, courier_provider = 'steadfast', dispatched_at = COALESCE(dispatched_at, NOW()) WHERE id = ?")
                        ->execute([(string)$consignmentId, (string)$consignmentId, (int)$order['id']]);
                }

                // Determine delivery attempt update (Calendar Day-Aware)
                $attemptSql = "";
                if (in_array($status, ['assigned_for_delivery', 'out_for_delivery', 'delivering'], true)) {
                    $attemptSql = ", assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()), delivery_attempt = CASE 
                        WHEN delivery_attempt IS NULL OR delivery_attempt = 0 OR assigned_for_delivery_at IS NULL THEN 1 
                        WHEN DATE(NOW()) > DATE(COALESCE(last_attempt_at, assigned_for_delivery_at)) THEN LEAST(3, delivery_attempt + 1) 
                        ELSE delivery_attempt 
                    END, last_attempt_at = NOW()";
                } elseif (in_array($status, ['hold', 'failed', 'rescheduled', 'unreachable'], true)) {
                    $attemptSql = ", last_attempt_at = NOW()";
                } elseif (in_array($status, ['cancelled', 'return', 'returned', 'return_received'], true)) {
                    $attemptSql = ", last_attempt_at = NOW()";
                }

                if ($newStatus === 'return_received') {
                    require_once __DIR__ . '/../../includes/services/return_verification_service.php';
                    ReturnVerificationService::intakeReturn($pdo, (int)$order['id'], 'Steadfast Webhook');
                    $pdo->prepare("UPDATE orders SET last_attempt_at = NOW(), last_synced_at = NOW() WHERE id = ?")->execute([$order['id']]);
                } else {
                    $updateStmt = $pdo->prepare("UPDATE orders SET status = ?, courier_status = ?{$attemptSql}, last_synced_at = NOW() WHERE id = ?");
                    $updateStmt->execute([$newStatus, $status, $order['id']]);
                }
                
                // Log to courier dispatch logs
                CourierDispatchService::logAction($pdo, (int)$order['id'], 'steadfast', (string)$consignmentId, (string)$consignmentId, 'webhook', $status, 'Steadfast Webhook');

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

                // Add note in order_notes
                $trackingMsg = trim((string)($data['tracking_message'] ?? ''));
                $extLabel = $wasExternal ? ' [Auto-Bound External Booking]' : '';
                $note = "Steadfast Webhook{$extLabel}: স্ট্যাটাস আপডেট -> " . strtoupper($status) . ($trackingMsg !== '' ? " ({$trackingMsg})" : '');
                $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())");
                $noteStmt->execute([$order['id'], $note]);

                try {
                    require_once __DIR__ . '/../../includes/helpers/courier_push_notifier.php';
                    CourierPushNotifier::notifyStatusChange($pdo, $order, 'Steadfast', $newStatus, $status);
                } catch (Throwable) {}

                echo json_encode(['status' => 'success', 'message' => 'Order status updated', 'auto_bound' => $wasExternal]);
                exit;
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Order not found']);
                exit;
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        // Status not mapped, just acknowledge
        echo json_encode(['status' => 'success', 'message' => 'Status ignored']);
        exit;
    }
}

// Default response for other notification types
echo json_encode(['status' => 'success', 'message' => 'Webhook received']);
