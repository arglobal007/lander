<?php
declare(strict_types=1);

/**
 * api_courier_reconciliation.php - RESTful Controller for Return Verification & Radar
 * Handles idempotent return verification, inventory restock, and bulk intake.
 * Line limit: Strictly < 120 lines (FAANG Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/return_verification_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$adminName = $_SESSION['admin_user']['name'] ?? 'Admin';

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'intake_return':
            $orderId = (int)($_POST['order_id'] ?? 0);
            $note = trim((string)($_POST['note'] ?? ''));
            $res = ReturnVerificationService::intakeReturn($pdo, $orderId, $adminName, $note !== '' ? $note : null);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'bulk_intake':
            $rawIds = $_POST['order_ids'] ?? [];
            if (is_string($rawIds)) {
                $rawIds = json_decode($rawIds, true) ?: explode(',', $rawIds);
            }
            $orderIds = array_filter(array_map('intval', (array)$rawIds));
            if (empty($orderIds)) {
                echo json_encode(['success' => false, 'message' => 'কোনো অর্ডার সিলেক্ট করা হয়নি।'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $bulkRes = ReturnVerificationService::bulkIntake($pdo, $orderIds, $adminName);
            echo json_encode([
                'success' => true,
                'message' => "মোট {$bulkRes['success_count']}টি পার্সেল রিটার্ন ইনটেক হয়েছে (+{$bulkRes['total_restocked']} পিস রিস্টক)।",
                'data' => $bulkRes
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'return_radar':
            $provider = trim((string)($_GET['provider'] ?? 'all'));
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
            $data = ReturnVerificationService::getReturnRadar($pdo, ['provider' => $provider, 'limit' => $limit], $tenantId);
            echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
            break;

        case 'overdue_claim':
            $provider = trim((string)($_POST['provider'] ?? 'all'));
            $radar = ReturnVerificationService::getReturnRadar($pdo, ['provider' => $provider, 'limit' => 200], $tenantId);
            $overdue = array_filter($radar['parcels'], static fn($p) => !empty($p['is_overdue']));
            $claimText = ReturnVerificationService::generateOverdueClaimNote(array_values($overdue), $provider === 'all' ? 'Steadfast / Pathao' : $provider, $tenantId);
            echo json_encode(['success' => true, 'claim_text' => $claimText, 'overdue_count' => count($overdue)], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'অকার্যকর অ্যাকশন'], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
