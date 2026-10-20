<?php
declare(strict_types=1);

/**
 * Enterprise RTO Radar Action Service
 * Decoupled controller action handler for admin/api_rto_radar.php
 * strictly < 150 lines (FAANG Modular Rule 3)
 * 
 * @version 1.0.0
 */

require_once __DIR__ . '/rto_prevention_service.php';
require_once __DIR__ . '/whatsapp_cloud_service.php';

final class RtoRadarActionService
{
    public static function getStats(PDO $pdo, int $activeTenantId): array
    {
        $tCond = RtoPreventionService::getTenantClause('', $activeTenantId);
        $sql = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN rto_evaluated_at IS NOT NULL THEN 1 ELSE 0 END) as scanned_count,
            SUM(CASE WHEN rto_risk_tier = 'high' THEN 1 ELSE 0 END) as high_risk_count,
            SUM(CASE WHEN rto_risk_tier = 'moderate' THEN 1 ELSE 0 END) as moderate_risk_count,
            SUM(CASE WHEN rto_hold_status = 'hold_advance' THEN 1 ELSE 0 END) as hold_advance_count,
            SUM(CASE WHEN rto_hold_status = 'advance_submitted' THEN 1 ELSE 0 END) as advance_submitted_count,
            SUM(CASE WHEN rto_hold_status = 'cleared' THEN 1 ELSE 0 END) as cleared_count,
            COALESCE(SUM(rto_advance_paid), 0) as total_advance_collected
            FROM `orders` WHERE {$tCond}";
        $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
        
        $highRisk = (int)($row['high_risk_count'] ?? 0);
        $advSubmitted = (int)($row['advance_submitted_count'] ?? 0);
        $holdAdv = (int)($row['hold_advance_count'] ?? 0);
        $collected = (float)($row['total_advance_collected'] ?? 0);
        $preventedLoss = ($holdAdv + $highRisk) * 160.0;

        return [
            'total_orders'            => (int)($row['total_orders'] ?? 0),
            'scanned_count'           => (int)($row['scanned_count'] ?? 0),
            'high_risk_count'         => $highRisk,
            'moderate_risk_count'     => (int)($row['moderate_risk_count'] ?? 0),
            'hold_advance_count'      => $holdAdv,
            'advance_submitted_count' => $advSubmitted,
            'cleared_count'           => (int)($row['cleared_count'] ?? 0),
            'total_advance_collected' => $collected,
            'prevented_loss_est'      => $preventedLoss,
        ];
    }

    public static function getRadarOrders(PDO $pdo, int $activeTenantId, string $tab, string $search, int $limit): array
    {
        $where = [RtoPreventionService::getTenantClause('', $activeTenantId)];
        $params = [];

        if ($tab === 'high_risk') {
            $where[] = "rto_risk_tier = 'high'";
        } elseif ($tab === 'moderate_risk') {
            $where[] = "rto_risk_tier = 'moderate'";
        } elseif ($tab === 'hold_advance') {
            $where[] = "rto_hold_status = 'hold_advance'";
        } elseif ($tab === 'advance_submitted') {
            $where[] = "rto_hold_status = 'advance_submitted'";
        } elseif ($tab === 'cleared') {
            $where[] = "rto_hold_status = 'cleared'";
        }

        if ($search !== '') {
            $where[] = "(order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereSql = implode(' AND ', $where);
        $stmt = $pdo->prepare("SELECT id, tenant_id, order_number, customer_name, customer_phone, shipping_address, total_amount, status, courier_rate, courier_total, courier_delivered, courier_cancelled, trust_badge, rto_risk_score, rto_risk_tier, rto_hold_status, rto_advance_required, rto_advance_paid, rto_advance_trxid, rto_advance_token, rto_hold_reason, rto_evaluated_at, order_date FROM `orders` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit}");
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($orders as &$ord) {
            $token = (string)($ord['rto_advance_token'] ?? '');
            if ($token === '') {
                $token = bin2hex(random_bytes(16));
                try {
                    $uStmt = $pdo->prepare("UPDATE `orders` SET `rto_advance_token` = ? WHERE `id` = ?");
                    $uStmt->execute([$token, (int)$ord['id']]);
                    $ord['rto_advance_token'] = $token;
                } catch (Throwable) {}
            }
            $ordTenantId = (int)($ord['tenant_id'] ?? $activeTenantId);
            $ord['payment_url'] = RtoPreventionService::generatePaymentUrl($token, $ordTenantId, $pdo);

            $rawAmt = (float)($ord['rto_advance_required'] ?? 0);
            $ord['rto_advance_required'] = $rawAmt > 0 ? $rawAmt : 100.0;

            $digits = preg_replace('/\D+/', '', (string)($ord['customer_phone'] ?? ''));
            if (str_starts_with($digits, '880')) {
                $waPhone = $digits;
            } elseif (str_starts_with($digits, '01')) {
                $waPhone = '88' . $digits;
            } elseif (str_starts_with($digits, '1') && strlen($digits) === 10) {
                $waPhone = '880' . $digits;
            } else {
                $waPhone = '880' . ltrim($digits, '0');
            }
            $cleanPhone = $digits;
            if (str_starts_with($cleanPhone, '880')) {
                $cleanPhone = '0' . substr($cleanPhone, 3);
            }
            $ord['customer_phone_clean'] = $cleanPhone;

            $msg = RtoPreventionService::generateWhatsAppMessage($ord, $token, $pdo);
            $ord['wa_link'] = 'https://wa.me/' . $waPhone . '?text=' . urlencode($msg);
        }
        unset($ord);

        return $orders;
    }

    public static function bulkScan(PDO $pdo, int $activeTenantId, int $limit = 25): int
    {
        $tCond = RtoPreventionService::getTenantClause('', $activeTenantId);
        $scanWhere = "{$tCond} AND (rto_evaluated_at IS NULL OR rto_risk_tier IS NULL)";
        $stmt = $pdo->prepare("SELECT id FROM `orders` WHERE {$scanWhere} ORDER BY id DESC LIMIT {$limit}");
        $stmt->execute();
        $ids = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        $scanned = 0;
        foreach ($ids as $oid) {
            RtoPreventionService::evaluateOrderRisk($pdo, (int)$oid, false);
            $scanned++;
        }
        return $scanned;
    }

    public static function requestAdvance(PDO $pdo, array $order, int $orderId): array
    {
        $token = (string)($order['rto_advance_token'] ?? '') ?: bin2hex(random_bytes(16));
        $up = $pdo->prepare("UPDATE `orders` SET `rto_hold_status` = 'hold_advance', `rto_advance_required` = 100.0, `rto_advance_token` = :tok WHERE `id` = :id");
        $up->execute(['tok' => $token, 'id' => $orderId]);
        $order['rto_advance_token'] = $token;
        $order['rto_advance_required'] = 100.0;

        $msg = RtoPreventionService::generateWhatsAppMessage($order, $token, $pdo);
        $phone = (string)$order['customer_phone'];
        $orderTenantId = (int)($order['tenant_id'] ?? 1);
        $metaSent = false;
        try {
            $metaSent = WhatsAppCloudService::sendMessage($pdo, $orderTenantId, $phone, $msg);
        } catch (Throwable $e) {}

        $cleanPhone = preg_replace('/\D+/', '', $phone);
        $waPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : ('88' . $cleanPhone);
        $waUrl = 'https://wa.me/' . $waPhone . '?text=' . urlencode($msg);

        return [
            'success'   => true,
            'meta_sent' => $metaSent,
            'wa_url'    => $waUrl,
            'message'   => 'অগ্রিম পেমেন্ট দাবি সক্রিয় করা হয়েছে ও মেসেজ প্রস্তুত!',
        ];
    }
}
