<?php
declare(strict_types=1);

/**
 * api_courier_remittance.php - Admin RESTful Controller for Courier Remittance & Payouts
 * Strict Line Limit: < 130 lines (Global Rule 3).
 *
 * @version 2.0.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_remittance_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
CourierRemittanceService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'summary':
            $summary = CourierRemittanceService::getSummary($pdo, $tenantId);
            echo json_encode(['success' => true, 'data' => $summary], JSON_UNESCAPED_UNICODE);
            break;

        case 'list':
            $courier = trim((string)($_GET['courier'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

            $items = CourierRemittanceService::getRemittances($pdo, $tenantId, [
                'courier' => $courier, 'status' => $status, 'search' => $search
            ], $limit);
            echo json_encode(['success' => true, 'remittances' => $items], JSON_UNESCAPED_UNICODE);
            break;

        case 'audit_preview':
            $courier = trim((string)($_POST['courier_name'] ?? 'steadfast'));
            $cids = CourierRemittanceService::parseConsignments($_POST['consignment_ids'] ?? '');
            $audit = CourierRemittanceService::auditBatchConsignments($pdo, $tenantId, $courier, $cids);
            echo json_encode(['success' => true, 'audit' => $audit], JSON_UNESCAPED_UNICODE);
            break;

        case 'create':
            $id = CourierRemittanceService::createRemittance($pdo, $tenantId, [
                'courier_name'          => trim((string)($_POST['courier_name'] ?? 'steadfast')),
                'remittance_number'     => trim((string)($_POST['remittance_number'] ?? '')),
                'disbursement_date'     => trim((string)($_POST['disbursement_date'] ?? date('Y-m-d'))),
                'bank_account'          => trim((string)($_POST['bank_account'] ?? 'City Bank A/C')),
                'total_orders_count'    => (int)($_POST['total_orders_count'] ?? 1),
                'gross_cod_collected'   => (float)($_POST['gross_cod_collected'] ?? 0.0),
                'delivery_fee_deducted' => (float)($_POST['delivery_fee_deducted'] ?? 0.0),
                'cod_fee_deducted'      => (float)($_POST['cod_fee_deducted'] ?? 0.0),
                'net_bank_disbursed'    => (float)($_POST['net_bank_disbursed'] ?? 0.0),
                'consignment_ids'       => trim((string)($_POST['consignment_ids'] ?? '')),
                'notes'                 => trim((string)($_POST['notes'] ?? ''))
            ]);

            echo json_encode(['success' => true, 'message' => 'রেমিট্যান্স ব্যাচ সফলভাবে রেকর্ড ও রিকনসাইল করা হয়েছে!', 'remittance_id' => $id], JSON_UNESCAPED_UNICODE);
            break;

        case 'reconcile':
            $remitId = (int)($_POST['remittance_id'] ?? 0);
            $ok = CourierRemittanceService::markReconciled($pdo, $tenantId, $remitId);
            echo json_encode(['success' => $ok, 'message' => 'ব্যাচটি সফলভাবে রিকনসাইল্ড মার্ক করা হয়েছে!'], JSON_UNESCAPED_UNICODE);
            break;

        case 'claim_note':
            $remitId = (int)($_GET['remittance_id'] ?? $_POST['remittance_id'] ?? 0);
            $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = ?";
            $params = [$remitId];
            if ($tenantId !== 1) $params[] = $tenantId;

            $stmt = $pdo->prepare("SELECT * FROM `courier_remittances` WHERE id = ? AND {$tenantWhere} LIMIT 1");
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                echo json_encode(['success' => false, 'error' => 'রেমিট্যান্স রেকর্ড পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
                break;
            }

            $note = CourierRemittanceService::generateDiscrepancyClaimNote($row, $tenantId);
            echo json_encode(['success' => true, 'claim_note' => $note, 'remittance' => $row], JSON_UNESCAPED_UNICODE);
            break;

        case 'branch_breakdown':
            $remitId = (int)($_GET['remittance_id'] ?? $_POST['remittance_id'] ?? 0);
            $breakdown = CourierRemittanceService::getRemittanceBranchBreakdown($pdo, $remitId, $tenantId);
            echo json_encode(['success' => true, 'breakdown' => $breakdown], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'অকার্যকর অ্যাকশন'], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
