<?php
declare(strict_types=1);

/**
 * CourierSyncService - Autonomous Real-time Courier Status Sync Engine
 * Sweeps active in-transit parcels, detects Out-for-Delivery & RTO Risks,
 * and synchronizes Steadfast & Pathao statuses into orders and delivery alerts.
 * 
 * Strict Line Limit: 180-230 lines (FAANG Modular Architecture Rule 3).
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/courier_dispatch_helper.php';
require_once __DIR__ . '/delivery_alert_service.php';
require_once __DIR__ . '/../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';

class CourierSyncService
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        CourierDispatchHelper::ensureSchema($pdo);
        DeliveryAlertService::ensureSchema($pdo);

        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'last_synced_at'");
            if (!$stmt || $stmt->rowCount() === 0) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN last_synced_at DATETIME DEFAULT NULL, ADD INDEX idx_orders_synced (last_synced_at)");
            }
        } catch (Throwable $e) {
            error_log('[CourierSyncService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function syncActiveParcels(PDO $pdo, int $limit = 20, ?int $scopedTenantId = null): array
    {
        self::ensureSchema($pdo);
        $limit = max(1, min(50, $limit));

        if ($scopedTenantId !== null && $scopedTenantId > 0) {
            $sql = "SELECT id, courier_provider, consignment_id, status, courier_status, 
                           delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id
                    FROM orders
                    WHERE consignment_id IS NOT NULL AND consignment_id != ''
                      AND LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'processing')
                      AND deleted_at IS NULL AND tenant_id = ?
                    ORDER BY (last_synced_at IS NULL) DESC, last_synced_at ASC, id DESC
                    LIMIT " . (int)$limit;
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$scopedTenantId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $sql = "WITH RankedParcels AS (
                SELECT id, courier_provider, consignment_id, status, courier_status, 
                       delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id,
                       ROW_NUMBER() OVER (
                           PARTITION BY COALESCE(tenant_id, 1) 
                           ORDER BY (last_synced_at IS NULL) DESC, last_synced_at ASC, id DESC
                       ) as rn
                FROM orders
                WHERE consignment_id IS NOT NULL AND consignment_id != ''
                  AND LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'processing')
                  AND deleted_at IS NULL
            )
            SELECT id, courier_provider, consignment_id, status, courier_status, 
                   delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id
            FROM RankedParcels WHERE rn <= 5 ORDER BY rn ASC, id DESC LIMIT " . (int)$limit;
            $orders = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        $synced = 0;
        $delivered = 0;
        $rtoRisk = 0;
        $outForDelivery = 0;
        $errors = [];

        foreach ($orders as $order) {
            $res = self::syncSingleOrder($pdo, (int)$order['id'], 'CronSweeper', $order);
            if ($res['success']) {
                $synced++;
                if (($res['order_status'] ?? '') === 'delivered') $delivered++;
                if (($res['is_rto_risk'] ?? false)) $rtoRisk++;
                if (($res['is_out_for_delivery'] ?? false)) $outForDelivery++;
            } else {
                $errors[] = "#{$order['id']}: " . ($res['message'] ?? 'Unknown error');
            }
        }

        return [
            'total_queued'       => count($orders),
            'synced_count'       => $synced,
            'delivered_count'    => $delivered,
            'rto_risk_count'     => $rtoRisk,
            'out_for_delivery'   => $outForDelivery,
            'errors'             => $errors,
        ];
    }

    public static function syncSingleOrder(PDO $pdo, int $orderId, string $actor = 'System', ?array $ord = null): array
    {
        self::ensureSchema($pdo);

        if (!$ord) {
            $stmt = $pdo->prepare("SELECT id, courier_provider, consignment_id, status, courier_status, 
                                          delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id 
                                   FROM orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$ord || empty($ord['consignment_id'])) {
            return ['success' => false, 'message' => 'Consignment ID অনুপস্থিত।'];
        }

        $provider = strtolower(trim((string)$ord['courier_provider']));
        $cid = trim((string)$ord['consignment_id']);
        $orderTenantId = !empty($ord['tenant_id']) ? (int)$ord['tenant_id'] : 1;
        $liveStatus = '';

        try {
            CourierHelper::set_tenant_override($orderTenantId);
            if ($provider === 'steadfast') {
                $res = SteadfastCourier::get_status_by_cid($cid);
                $liveStatus = !empty($res['delivery_status']) ? strtolower((string)$res['delivery_status']) : '';
            } elseif ($provider === 'pathao') {
                $res = PathaoCourier::get_order_status($cid);
                $liveStatus = !empty($res['data']['order_status']) ? strtolower((string)$res['data']['order_status']) : '';
            }
        } catch (Throwable $e) {
            return ['success' => false, 'message' => "API ত্রুটি: " . $e->getMessage()];
        } finally {
            CourierHelper::set_tenant_override(null);
        }

        if ($liveStatus === '') {
            $pdo->prepare("UPDATE orders SET last_synced_at = NOW() WHERE id = ?")->execute([$orderId]);
            return ['success' => false, 'message' => "{$provider} স্ট্যাটাস পাওয়া যায়নি।"];
        }

        $oldOrderStatus = strtolower((string)$ord['status']);
        $oldCourierStatus = strtolower((string)$ord['courier_status']);
        $newOrderStatus = $oldOrderStatus;
        $isRtoRisk = false;
        $isOutForDelivery = false;

        if (in_array($liveStatus, ['delivered', 'partial_delivered'], true)) {
            $newOrderStatus = 'delivered';
            try {
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'confirmed' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
        } elseif (in_array($liveStatus, ['cancelled', 'returned', 'return', 'return_in_transit', 'return_received'], true)) {
            $newOrderStatus = in_array($liveStatus, ['return_received'], true) ? 'return_received' : 'returned';
            $isRtoRisk = true;
            try {
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'rto_risk' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
            if ($newOrderStatus === 'return_received') {
                require_once __DIR__ . '/return_verification_service.php';
                ReturnVerificationService::intakeReturn($pdo, $orderId, "Courier Sync (" . ucfirst($provider) . ")");
            }
        } elseif (in_array($liveStatus, ['assigned_for_delivery', 'out_for_delivery', 'delivering'], true)) {
            $newOrderStatus = 'assigned_for_delivery';
            $isOutForDelivery = true;
            try {
                $pdo->prepare("UPDATE orders SET assigned_for_delivery_at = NOW() WHERE id = ? AND assigned_for_delivery_at IS NULL")->execute([$orderId]);
                $insAlert = $pdo->prepare("INSERT IGNORE INTO delivery_day_alerts 
                    (tenant_id, order_id, order_number, customer_name, customer_phone, consignment_id, courier_name, cod_amount, alert_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $insAlert->execute([
                    $orderTenantId,
                    $orderId,
                    $ord['order_number'] ?: ('#ORD-' . $orderId),
                    $ord['customer_name'] ?: 'গ্রাহক',
                    preg_replace('/\D+/', '', (string)$ord['customer_phone']),
                    $cid,
                    ucfirst($provider),
                    (float)$ord['total_amount']
                ]);
            } catch (Throwable $e) {}
        } elseif (in_array($liveStatus, ['hold', 'failed', 'rescheduled', 'unreachable', 'delivery_failed'], true)) {
            $isRtoRisk = true;
            try {
                $pdo->prepare("UPDATE orders SET delivery_attempt = COALESCE(delivery_attempt, 1) + 1, last_attempt_at = NOW() WHERE id = ?")->execute([$orderId]);
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'rto_risk' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
        }

        $upd = $pdo->prepare("UPDATE orders SET courier_status = ?, status = ?, last_synced_at = NOW() WHERE id = ?");
        $upd->execute([$liveStatus, $newOrderStatus, $orderId]);

        if ($oldCourierStatus !== $liveStatus || $oldOrderStatus !== $newOrderStatus) {
            CourierDispatchHelper::logAction($pdo, $orderId, $provider, $cid, $cid, 'sync', $liveStatus, $actor);
            try {
                $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
                    ->execute([$orderId, "রিয়েল-টাইম কুরিয়ার সিঙ্ক ({$actor}): {$provider} -> " . strtoupper($liveStatus) . " (অর্ডার: {$newOrderStatus})"]);
            } catch (Throwable $e) {}
        }

        return [
            'success'            => true,
            'order_id'           => $orderId,
            'courier_status'     => $liveStatus,
            'order_status'       => $newOrderStatus,
            'is_rto_risk'        => $isRtoRisk,
            'is_out_for_delivery'=> $isOutForDelivery,
        ];
    }
}
