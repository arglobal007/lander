<?php
declare(strict_types=1);

/**
 * api_fraud_disputes.php - Admin RESTful Controller for Courier Disputes & Risk Radar
 * Strict Line Limit: < 150 lines (Global Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/fraud_dispute_service.php';
require_once __DIR__ . '/../includes/services/anti_fraud_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
FraudDisputeService::ensureSchema($pdo);
AntiFraudService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'summary':
            $summary = FraudDisputeService::getSummary($pdo, $tenantId);
            echo json_encode(['success' => true, 'data' => $summary], JSON_UNESCAPED_UNICODE);
            break;

        case 'list':
            $status = trim((string)($_GET['status'] ?? ''));
            $courier = trim((string)($_GET['courier'] ?? ''));
            $search = trim((string)($_GET['search'] ?? ''));
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

            $disputes = FraudDisputeService::getDisputes($pdo, $tenantId, [
                'status' => $status, 'courier' => $courier, 'search' => $search
            ], $limit);
            echo json_encode(['success' => true, 'disputes' => $disputes], JSON_UNESCAPED_UNICODE);
            break;

        case 'create':
            $orderNumber = trim((string)($_POST['order_number'] ?? ''));
            $courier = trim((string)($_POST['courier_name'] ?? 'steadfast'));
            $trackingCode = trim((string)($_POST['tracking_code'] ?? ''));
            $disputeType = trim((string)($_POST['dispute_type'] ?? 'fake_attempt'));
            $riderPhone = trim((string)($_POST['rider_phone'] ?? ''));
            $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
            $claimAmount = (float)($_POST['claim_amount'] ?? 0.0);
            $notes = trim((string)($_POST['dispute_notes'] ?? ''));
            $evidenceUrl = trim((string)($_POST['evidence_url'] ?? ''));

            $orderId = 0;
            if ($orderNumber !== '') {
                $tClause = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
                $oSt = $pdo->prepare("SELECT id, customer_phone FROM `orders` WHERE order_number = ? AND {$tClause} LIMIT 1");
                $oSt->execute([$orderNumber]);
                $ord = $oSt->fetch(PDO::FETCH_ASSOC);
                if ($ord) {
                    $orderId = (int)$ord['id'];
                    if (empty($customerPhone)) $customerPhone = $ord['customer_phone'];
                }
            }

            $id = FraudDisputeService::createDispute($pdo, $tenantId, [
                'order_id'       => $orderId,
                'order_number'   => $orderNumber,
                'courier_name'   => $courier,
                'tracking_code'  => $trackingCode,
                'dispute_type'   => $disputeType,
                'rider_phone'    => $riderPhone,
                'customer_phone' => $customerPhone,
                'claim_amount'   => $claimAmount,
                'dispute_notes'  => $notes,
                'evidence_url'   => $evidenceUrl
            ]);

            echo json_encode(['success' => true, 'message' => 'ডিসপিউট রেকর্ড সফলভাবে তৈরি হয়েছে!', 'dispute_id' => $id], JSON_UNESCAPED_UNICODE);
            break;

        case 'update_status':
            $disputeId = (int)($_POST['dispute_id'] ?? 0);
            $status = trim((string)($_POST['status'] ?? 'under_review'));
            $settled = (float)($_POST['settlement_amount'] ?? 0.0);
            $admin = baby_katha_current_admin()['name'] ?? 'Admin';

            $ok = FraudDisputeService::updateDisputeStatus($pdo, $tenantId, $disputeId, $status, $settled, $admin);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'ডিসপিউট স্ট্যাটাস আপডেট সম্পন্ন হয়েছে!' : 'অননুমোদিত অ্যাক্সেস বা রেকর্ড পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
            break;

        case 'check_risk':
            $phone = trim((string)($_GET['phone'] ?? $_POST['phone'] ?? ''));
            $risk = FraudDisputeService::calculateCustomerRiskScore($pdo, $phone, $tenantId);
            echo json_encode(['success' => true, 'data' => $risk], JSON_UNESCAPED_UNICODE);
            break;

        case 'add_blacklist':
            $type = trim((string)($_POST['type'] ?? 'phone'));
            $value = trim((string)($_POST['value'] ?? ''));
            $reason = trim((string)($_POST['reason'] ?? 'সন্দেহজনক ফেক রিটার্ন'));
            $admin = baby_katha_current_admin()['name'] ?? 'Admin';

            if (!in_array($type, ['phone', 'ip', 'device'], true) || empty($value)) {
                echo json_encode(['success' => false, 'error' => 'ভুল ইনপুট']);
                exit;
            }

            $ok = AntiFraudService::ban($pdo, $type, $value, $reason, $admin, $tenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? "সফলভাবে {$type} ব্ল্যাকলিস্টে যুক্ত করা হয়েছে!" : 'ব্ল্যাকলিস্টে যুক্ত করতে ব্যর্থ হয়েছে।'], JSON_UNESCAPED_UNICODE);
            break;

        case 'remove_blacklist':
            $id = (int)($_POST['id'] ?? 0);
            $ok = AntiFraudService::unbanById($pdo, $id, $tenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'ব্ল্যাকলিস্ট থেকে মুছে ফেলা হয়েছে!' : 'অননুমোদিত অ্যাক্সেস বা রেকর্ড পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'অকার্যকর রিকোয়েস্ট অ্যাকশন']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
