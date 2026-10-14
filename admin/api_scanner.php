<?php
declare(strict_types=1);

/**
 * Warehouse Pack Confirmation & Return Intake Scanner API
 * Handles instant barcode/QR verification, pack seals & auto inventory restock.
 * Strictly < 240 lines (FAANG modular architecture).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/inventory_service.php';

$currentAdmin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if (!$currentAdmin && empty($_SESSION['employee_id']) && empty($_SESSION['employee_data'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'লগইন প্রয়োজন।']);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);
InventoryService::ensureSchema($pdo);

$actorName = 'Warehouse Staff';
if (!empty($_SESSION['employee_data']['name'])) {
    $actorName = trim((string)$_SESSION['employee_data']['name']);
} elseif (!empty($currentAdmin['name'])) {
    $actorName = trim((string)$currentAdmin['name']);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'stats'));
$query = trim((string)($payload['query'] ?? ''));

function findScannerOrder(PDO $pdo, string $q): ?array {
    $q = trim($q);
    if ($q === '') return null;
    $cleanPhone = preg_replace('/\D+/', '', $q);
    if (strlen($cleanPhone) === 13 && str_starts_with($cleanPhone, '880')) {
        $cleanPhone = substr($cleanPhone, 2);
    }

    $params = [
        'q1' => $q,
        'q2' => $q,
        'id' => ctype_digit($q) ? (int)$q : 0,
    ];

    $phoneClause = "0 = 1";
    if ($cleanPhone !== '') {
        $phoneClause = "o.customer_phone LIKE :phonelike";
        $params['phonelike'] = '%' . substr($cleanPhone, -8);
    }

    $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address,
                   o.total_amount, o.status, o.courier_provider, o.consignment_id,
                   o.packed_at, o.packed_by, o.returned_received_at, o.label_printed_at,
                   GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Item'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary,
                   SUM(COALESCE(oi.quantity, 1)) AS total_qty
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE o.deleted_at IS NULL
              AND (
                  o.order_number = :q1
                  OR o.consignment_id = :q2
                  OR o.id = :id
                  OR {$phoneClause}
              )
            GROUP BY o.id
            ORDER BY o.id DESC
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

try {
    switch ($action) {
        case 'stats':
            $statStmt = $pdo->query("SELECT
                SUM(CASE WHEN DATE(packed_at) = CURDATE() THEN 1 ELSE 0 END) AS packed_today,
                SUM(CASE WHEN DATE(returned_received_at) = CURDATE() THEN 1 ELSE 0 END) AS returned_today,
                SUM(CASE WHEN LOWER(status) IN ('processing', 'courier') AND packed_at IS NULL THEN 1 ELSE 0 END) AS pending_pack
            FROM orders WHERE deleted_at IS NULL");
            $st = $statStmt ? $statStmt->fetch(PDO::FETCH_ASSOC) : [];
            echo json_encode([
                'success' => true,
                'stats' => [
                    'packed_today' => (int)($st['packed_today'] ?? 0),
                    'returned_today' => (int)($st['returned_today'] ?? 0),
                    'pending_pack' => (int)($st['pending_pack'] ?? 0),
                ]
            ]);
            break;

        case 'scan_pack':
            $ord = findScannerOrder($pdo, $query);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "অর্ডার পাওয়া যায়নি ('{$query}')! সঠিক বারকোড/QR বা নম্বর দিন।"]);
                exit;
            }

            $orderId = (int)$ord['id'];
            $isAlreadyPacked = !empty($ord['packed_at']);

            if ($isAlreadyPacked) {
                echo json_encode([
                    'success' => false,
                    'is_warning' => true,
                    'message' => "⚠️ পার্সেলটি ইতিমধ্যে প্যাক ও সিল করা হয়েছে ({$ord['packed_at']} - {$ord['packed_by']})!",
                    'order' => $ord,
                ]);
                exit;
            }

            // Mark packed
            $pdo->prepare("UPDATE orders 
                           SET packed_at = NOW(), 
                               packed_by = :staff,
                               status = CASE WHEN LOWER(status) = 'pending' THEN 'processing' ELSE status END
                           WHERE id = :id")
                ->execute(['staff' => $actorName, 'id' => $orderId]);

            try {
                $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
                    ->execute([$orderId, "📦 ওয়্যারহাউস সিল সম্পন্ন: স্টিকার স্ক্যান ও প্যাকেজিং নিশ্চিত করেছেন {$actorName}"]);
            } catch (Throwable $e) {}

            $ord['packed_at'] = date('Y-m-d H:i:s');
            $ord['packed_by'] = $actorName;

            echo json_encode([
                'success' => true,
                'action' => 'pack',
                'message' => "✓ পার্সেল #{$ord['order_number']} সফলভাবে সিল ও প্যাকিং নিশ্চিত হয়েছে!",
                'order' => $ord,
            ]);
            break;

        case 'unseal_pack':
            $ord = findScannerOrder($pdo, $query);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "অর্ডার পাওয়া যায়নি ('{$query}')!"]);
                exit;
            }
            $pdo->prepare("UPDATE orders SET packed_at = NULL, packed_by = NULL WHERE id = ?")->execute([(int)$ord['id']]);
            echo json_encode(['success' => true, 'message' => "✓ অর্ডার #{$ord['id']} সিল রিসেট করা হয়েছে।"]);
            break;

        case 'scan_return':
            $ord = findScannerOrder($pdo, $query);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "রিটার্ন পার্সেলটি সিস্টেমে পাওয়া যায়নি ('{$query}')!"]);
                exit;
            }

            $orderId = (int)$ord['id'];
            require_once dirname(__DIR__) . '/includes/services/return_verification_service.php';
            $retRes = ReturnVerificationService::intakeReturn($pdo, $orderId, $actorName);

            if (!empty($retRes['already_returned'])) {
                echo json_encode([
                    'success' => false,
                    'is_warning' => true,
                    'message' => $retRes['message'],
                    'order' => $retRes['order'] ?? $ord,
                ]);
                exit;
            }

            if (!$retRes['success']) {
                echo json_encode(['success' => false, 'message' => $retRes['message']]);
                exit;
            }

            echo json_encode([
                'success' => true,
                'action' => 'return',
                'restocked_count' => $retRes['restocked_count'],
                'message' => $retRes['message'],
                'order' => $retRes['order'],
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid scanner action']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()]);
}
