<?php
declare(strict_types=1);

/**
 * RESTful AJAX Controller for Influencer & Affiliate Partner Tracking Hub
 * Handles partner registration, referral link tracking, commission ledger, and payout recording.
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 * Line limit: strictly < 200 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/affiliate_partner_service.php';
require_once __DIR__ . '/includes/services/affiliate_query_helper.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
AffiliatePartnerService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}
$currentAdmin = baby_katha_current_admin() ?? [];
$isSuperAdmin = !empty($currentAdmin['is_super_admin']) || ($currentAdmin['role'] ?? '') === 'super_admin';
$defaultTenant = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($currentAdmin['tenant_id'] ?? 1);
$activeTenantId = ($isSuperAdmin && !empty($payload['tenant_id'])) ? (int)$payload['tenant_id'] : $defaultTenant;
if ($activeTenantId <= 0) $activeTenantId = 1;

$action = trim((string)($payload['action'] ?? ''));

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = AffiliatePartnerService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_partners':
            $search = trim((string)($payload['search'] ?? ''));
            $rawPartners = AffiliatePartnerService::getPartners($pdo, $search, $activeTenantId);
            $partners = AffiliateQueryHelper::enrichPartners($pdo, $rawPartners, $activeTenantId);
            echo json_encode(['success' => true, 'partners' => $partners], JSON_UNESCAPED_UNICODE);
            break;

        case 'save_partner':
            $data = [
                'id'              => (int)($payload['id'] ?? 0),
                'name'            => trim((string)($payload['name'] ?? '')),
                'phone'           => trim((string)($payload['phone'] ?? '')),
                'channel_name'    => trim((string)($payload['channel_name'] ?? '')),
                'referral_code'   => trim((string)($payload['referral_code'] ?? '')),
                'commission_type' => trim((string)($payload['commission_type'] ?? 'flat')),
                'commission_rate' => (float)($payload['commission_rate'] ?? 50.0),
                'payout_channel'  => trim((string)($payload['payout_channel'] ?? 'bkash')),
                'payout_account'  => trim((string)($payload['payout_account'] ?? '')),
                'status'          => trim((string)($payload['status'] ?? 'active')),
            ];

            $result = AffiliatePartnerService::savePartner($pdo, $data, $activeTenantId);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            break;

        case 'toggle_status':
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড পার্টনার আইডি।']);
                break;
            }
            $tcP = AffiliatePartnerService::getTenantClause('', $activeTenantId);
            $stmt = $pdo->prepare("SELECT `status` FROM `affiliate_partners` WHERE `id` = ? AND {$tcP}");
            $stmt->execute([$id]);
            $current = (string)$stmt->fetchColumn();
            if ($current === '') {
                echo json_encode(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
                break;
            }
            $newStatus = ($current === 'active') ? 'paused' : 'active';
            $up = $pdo->prepare("UPDATE `affiliate_partners` SET `status` = ? WHERE `id` = ? AND {$tcP}");
            $up->execute([$newStatus, $id]);
            echo json_encode(['success' => true, 'new_status' => $newStatus, 'message' => "স্ট্যাটাস পরিবর্তন করে {$newStatus} করা হয়েছে।"]);
            break;

        case 'get_commissions':
            $commissions = AffiliateQueryHelper::getCommissions($pdo, $activeTenantId, $payload);
            echo json_encode(['success' => true, 'commissions' => $commissions], JSON_UNESCAPED_UNICODE);
            break;

        case 'record_payout':
            $partnerId = (int)($payload['partner_id'] ?? 0);
            $amount = (float)($payload['amount'] ?? 0.0);
            $trxId = trim((string)($payload['trx_id'] ?? ''));
            $channel = trim((string)($payload['payout_channel'] ?? 'bkash'));

            if ($partnerId <= 0 || $amount <= 0 || $trxId === '') {
                echo json_encode(['success' => false, 'message' => 'পার্টনার, পেআউট পরিমাণ এবং TrxID নিশ্চিত করুন।']);
                break;
            }

            $ok = AffiliatePartnerService::recordPayout($pdo, $partnerId, $amount, $trxId, $channel, $activeTenantId);
            echo json_encode([
                'success' => $ok, 
                'message' => $ok ? 'কমিশন পেআউট সফলভাবে রেকর্ড করা হয়েছে!' : 'পেআউট সম্পন্ন করতে সমস্যা হয়েছে।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'attribute_order':
        case 'record_affiliation':
            $orderId = (int)($payload['order_id'] ?? 0);
            $refCode = trim((string)($payload['referral_code'] ?? ''));
            $totalAmount = (float)($payload['total_amount'] ?? 0.0);
            if ($orderId <= 0) {
                $tcO = ($activeTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$activeTenantId;
                $orderId = (int)$pdo->query("SELECT id FROM `orders` WHERE {$tcO} ORDER BY `id` DESC LIMIT 1")->fetchColumn();
            }
            if ($orderId <= 0 || $refCode === '') {
                echo json_encode(['success' => false, 'message' => 'অর্ডার আইডি ও রেফারেল কোড আবশ্যক।']);
                break;
            }
            if ($totalAmount <= 0) {
                $ordStmt = $pdo->prepare("SELECT total_amount FROM `orders` WHERE `id` = ?");
                $ordStmt->execute([$orderId]);
                $totalAmount = (float)$ordStmt->fetchColumn();
            }
            $ok = AffiliatePartnerService::recordOrderAffiliation($pdo, $orderId, $refCode, $totalAmount, $activeTenantId);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'অর্ডার সফলভাবে অ্যাফিলিয়েট করা হয়েছে!' : 'অ্যাফিলিয়েট কোড পাওয়া যায়নি।']);
            break;

        case 'sync_status':
            $orderId = (int)($payload['order_id'] ?? 0);
            $newStatus = trim((string)($payload['status'] ?? 'delivered'));
            AffiliatePartnerService::syncOrderStatusCommissions($pdo, $orderId, $newStatus, $activeTenantId);
            echo json_encode(['success' => true, 'message' => 'কমিশন স্ট্যাটাস সিঙ্ক সম্পন্ন হয়েছে।']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট।']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
