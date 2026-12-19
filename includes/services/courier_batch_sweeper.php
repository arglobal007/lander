<?php
declare(strict_types=1);

/**
 * Autonomous Courier Batch Sweeper Engine
 * Sweeps active in-transit parcels across tenants and syncs live tracking data.
 * Strictly < 90 lines (Rule 3 compliant).
 */

class CourierBatchSweeper
{
    public static function syncActiveParcels(PDO $pdo, int $limit = 20, ?int $scopedTenantId = null): array
    {
        CourierSyncService::ensureSchema($pdo);
        $limit = max(1, min(120, $limit));
        $startedAt = microtime(true);

        if ($scopedTenantId !== null && $scopedTenantId > 0) {
            $tCond = ($scopedTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$scopedTenantId;
            $sql = "SELECT id, courier_provider, consignment_id, status, courier_status, 
                           delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id
                    FROM orders
                    WHERE consignment_id IS NOT NULL AND consignment_id != ''
                      AND LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'processing', 'pending', 'confirmed', 'new')
                      AND deleted_at IS NULL AND {$tCond}
                    ORDER BY (last_synced_at IS NULL) DESC, last_synced_at ASC, id DESC
                    LIMIT " . (int)$limit;
            $orders = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $tenantCap = max(15, (int)ceil($limit / 3));
            $sql = "WITH RankedParcels AS (
                SELECT id, courier_provider, consignment_id, status, courier_status, 
                       delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id,
                       ROW_NUMBER() OVER (
                           PARTITION BY (CASE WHEN tenant_id IS NULL OR tenant_id = 0 THEN 1 ELSE tenant_id END) 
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
            if ((microtime(true) - $startedAt) > 25.0) {
                break;
            }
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
