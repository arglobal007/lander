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

// Log webhook for debugging (optional, remove in production if high volume)
// file_put_contents(__DIR__ . '/steadfast_webhook.log', date('Y-m-d H:i:s') . " - " . $rawInput . "\n", FILE_APPEND);

// Check notification type
$notificationType = $data['notification_type'] ?? '';

if ($notificationType === 'delivery_status') {
    $consignmentId = $data['consignment_id'] ?? null;
    $invoice = $data['invoice'] ?? ''; // This might be our order number or ID
    $status = strtolower($data['status'] ?? '');
    
    if (!$consignmentId || !$invoice) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing consignment_id or invoice']);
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

            // Find order by consignment_id or invoice (order_number/id)
            $stmt = $pdo->prepare("SELECT id, order_number, status, delivery_attempt FROM orders WHERE consignment_id = ? OR order_number = ? OR id = ? LIMIT 1");
            $stmt->execute([(string)$consignmentId, $invoice, (int)$invoice]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                // Determine delivery attempt update
                $attemptSql = "";
                if (in_array($status, ['assigned_for_delivery', 'out_for_delivery', 'delivering'], true)) {
                    $attemptSql = ", delivery_attempt = CASE WHEN (delivery_attempt IS NULL OR delivery_attempt = 0) THEN 1 ELSE delivery_attempt END, assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()), last_attempt_at = NOW()";
                } elseif (in_array($status, ['hold', 'failed', 'rescheduled', 'unreachable'], true)) {
                    $attemptSql = ", delivery_attempt = GREATEST(2, COALESCE(delivery_attempt, 1) + 1), last_attempt_at = NOW()";
                } elseif (in_array($status, ['cancelled', 'return', 'returned', 'return_received'], true)) {
                    $attemptSql = ", delivery_attempt = GREATEST(3, COALESCE(delivery_attempt, 2) + 1), last_attempt_at = NOW()";
                }

                if ($newStatus === 'return_received') {
                    require_once __DIR__ . '/../../includes/services/return_verification_service.php';
                    ReturnVerificationService::intakeReturn($pdo, (int)$order['id'], 'Steadfast Webhook');
                    $pdo->prepare("UPDATE orders SET delivery_attempt = GREATEST(3, COALESCE(delivery_attempt, 2) + 1), last_attempt_at = NOW() WHERE id = ?")->execute([$order['id']]);
                } else {
                    $updateStmt = $pdo->prepare("UPDATE orders SET status = ?, courier_status = ?{$attemptSql} WHERE id = ?");
                    $updateStmt->execute([$newStatus, $status, $order['id']]);
                }
                
                // Log to courier dispatch logs
                CourierDispatchService::logAction($pdo, (int)$order['id'], 'steadfast', (string)$consignmentId, (string)$consignmentId, 'webhook', $status, 'Steadfast Webhook');

                $affServicePath = __DIR__ . '/../../includes/services/affiliate_partner_service.php';
                if (file_exists($affServicePath)) {
                    require_once $affServicePath;
                    AffiliatePartnerService::syncOrderStatusCommissions($pdo, (int)$order['id'], $newStatus);
                }

                // Add note in order_notes
                $trackingMsg = trim((string)($data['tracking_message'] ?? ''));
                $note = "Steadfast Webhook: স্ট্যাটাস আপডেট -> " . strtoupper($status) . ($trackingMsg !== '' ? " ({$trackingMsg})" : '');
                $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())");
                $noteStmt->execute([$order['id'], $note]);

                echo json_encode(['status' => 'success', 'message' => 'Order status updated']);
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
