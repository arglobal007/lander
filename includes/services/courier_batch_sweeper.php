<?php
declare(strict_types=1);

/**
 * Autonomous Courier Batch Sweeper Engine
 * Sweeps active in-transit parcels across tenants and syncs live tracking data.
 * Strictly < 75 lines (Rule 3 compliant).
 */

class CourierBatchSweeper
{
    public static function syncActiveParcels(PDO $pdo, int $limit = 20, ?int $scopedTenantId = null): array
    {
        CourierSyncService::ensureSchema($pdo);
        $limit = max(1, min(50, $limit));

        if ($scopedTenantId !== null && $scopedTenantId > 0) {
            $sql = "SELECT id, courier_provider, consignment_id, status, courier_status, 
                           delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id
                    FROM orders
                    WHERE consignment_id IS NOT NULL AND consignment_id != ''
                      AND LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'processing', 'pending', 'confirmed', 'new')
                      AND deleted_at IS NULL AND tenant_id = ?
                    ORDER BY (last_synced_at IS NULL) DESC, last_synced_at ASC, id DESC
                    LIMIT " . (int)$limit;
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$scopedTenantId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $tenantCap = max(10, (int)ceil($limit / 2));
            $sql = "WITH RankedParcels AS (
                SELECT id, courier_provider, consignment_id, status, courier_status, 
                       delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id,
                       ROW_NUMBER() OVER (
                           PARTITION BY COALESCE(tenant_id, 1) 
                           ORDER BY (last_synced_at IS NULL) DESC, last_synced_at ASC, id DESC
                       ) as rn
                FROM orders
                WHERE consignment_id IS NOT NULL AND consignment_id != ''
                  AND LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'processing', 'pending', 'confirmed', 'new')
                  AND deleted_at IS NULL
            )
            SELECT id, courier_provider, consignment_id, status, courier_status, 
                   delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id
            FROM RankedParcels WHERE rn <= " . (int)$tenantCap . " ORDER BY rn ASC, id DESC LIMIT " . (int)$limit;
            $orders = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $synced = 0;
        $delivered = 0;
        $rtoRisk = 0;
        $outForDelivery = 0;
        $errors = [];

        foreach ($orders as $order) {
            $res = CourierSyncService::syncSingleOrder($pdo, (int)$order['id'], 'CronSweeper', $order);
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
}
