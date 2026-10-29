<?php
declare(strict_types=1);

/**
 * Warehouse Pack Confirmation & Return Intake Scanner API
 * Handles instant barcode/QR verification, pack seals & auto inventory restock.
 * Strictly < 120 lines safe buffer (FAANG modular architecture).
 * 
 * @version 2.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/inventory_service.php';
require_once __DIR__ . '/../includes/services/scanner_dispatch_service.php';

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
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if (!empty($_SESSION['employee_data']['tenant_id'])) {
    $activeTenantId = (int)$_SESSION['employee_data']['tenant_id'];
}
if ($activeTenantId <= 0) $activeTenantId = 1;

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

try {
    switch ($action) {
        case 'stats':
            $stats = ScannerDispatchService::getStats($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'scan_pack':
            $ord = ScannerDispatchService::findOrder($pdo, $query, $activeTenantId);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "অর্ডার পাওয়া যায়নি ('{$query}')! সঠিক বারকোড/QR বা নম্বর দিন।"]);
                exit;
            }

            $sealRes = ScannerDispatchService::sealPack($pdo, $ord, $actorName);
            echo json_encode($sealRes);
            break;

        case 'scan_inspect':
            $ord = ScannerDispatchService::findOrder($pdo, $query, $activeTenantId);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "অর্ডার পাওয়া যায়নি ('{$query}')! সঠিক বারকোড/QR বা নম্বর দিন।"]);
                exit;
            }
            echo json_encode([
                'success' => true,
                'action' => 'inspect',
                'message' => "🔍 পার্সেল তথ্য যাচাই সম্পন্ন (#" . ($ord['order_number'] ?: $ord['id']) . ")",
                'order' => $ord
            ]);
            break;

        case 'unseal_pack':
            $ord = ScannerDispatchService::findOrder($pdo, $query, $activeTenantId);
            if (!$ord) {
                echo json_encode(['success' => false, 'message' => "অর্ডার পাওয়া যায়নি ('{$query}')!"]);
                exit;
            }
            ScannerDispatchService::unsealPack($pdo, (int)$ord['id']);
            echo json_encode(['success' => true, 'message' => "✓ অর্ডার #{$ord['id']} সিল রিসেট করা হয়েছে।"]);
            break;

        case 'scan_return':
            $ord = ScannerDispatchService::findOrder($pdo, $query, $activeTenantId);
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
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()]);
}
