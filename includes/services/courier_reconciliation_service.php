<?php
declare(strict_types=1);

require_once __DIR__ . '/courier_claim_helper.php';

/**
 * Enterprise Tri-State Courier Reconciliation & Missing Parcel Audit Service
 * Reconciles: Pushed (Stage 1) -> Warehouse Packed (Stage 2) -> Courier In-Transit (Stage 3).
 * Detects lost parcels and generates 1-click WhatsApp claim notices.
 * Strictly < 220 lines (FAANG modular architecture).
 */

class CourierReconciliationService
{
    public static function getReconciliationSummary(PDO $pdo, string $date = '', string $provider = 'all', ?int $tenantId = null): array
    {
        $delSql = '';
        try {
            require_once dirname(__DIR__) . '/services/trash_service.php';
            if (class_exists('TrashService') && TrashService::hasDeletedAtColumn($pdo)) {
                $delSql = "o.deleted_at IS NULL";
            }
        } catch (Throwable $e) {}

        $where = $delSql !== '' ? [$delSql] : [];
        $params = [];

        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        if ($tenantId !== null && $tenantId > 0) {
            if ($tenantId === 1) {
                $where[] = "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
            } else {
                $where[] = "o.tenant_id = :tid";
                $params['tid'] = $tenantId;
            }
        }

        $where[] = "( (o.courier_provider IS NOT NULL AND o.courier_provider != '') OR o.packed_at IS NOT NULL OR LOWER(o.status) IN ('courier', 'shipped', 'delivered', 'returned') )";

        if ($date !== '') {
            $where[] = "(DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = :dt1 OR (o.dispatched_at IS NOT NULL AND DATE(CONVERT_TZ(o.dispatched_at, '+00:00', '+06:00')) = :dt2) OR (o.packed_at IS NOT NULL AND DATE(CONVERT_TZ(o.packed_at, '+00:00', '+06:00')) = :dt3))";
            $params['dt1'] = $date;
            $params['dt2'] = $date;
            $params['dt3'] = $date;
        }

        if ($provider !== '' && $provider !== 'all') {
            $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :prov";
            $params['prov'] = strtolower($provider);
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT
                    COUNT(DISTINCT o.id) AS total_pushed,
                    SUM(CASE WHEN o.packed_at IS NOT NULL THEN 1 ELSE 0 END) AS total_packed,
                    SUM(CASE WHEN LOWER(COALESCE(o.courier_status, '')) IN ('in_transit', 'picked', 'in_depo', 'assigned_for_delivery', 'delivered', 'partial_delivered')
                              OR LOWER(o.status) IN ('shipped', 'delivered') THEN 1 ELSE 0 END) AS total_intransit,
                    SUM(CASE WHEN o.packed_at IS NOT NULL 
                              AND (o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned'))
                              AND LOWER(o.status) NOT IN ('shipped', 'delivered', 'return_received') THEN 1 ELSE 0 END) AS total_missing_courier,
                    SUM(CASE WHEN o.packed_at IS NULL AND LOWER(o.status) IN ('courier', 'processing') THEN 1 ELSE 0 END) AS total_unpacked,
                    SUM(o.total_amount) AS total_pushed_cod,
                    SUM(CASE WHEN o.packed_at IS NOT NULL THEN o.total_amount ELSE 0 END) AS total_packed_cod
                FROM orders o
                WHERE {$whereSql}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'total_pushed'           => (int)($row['total_pushed'] ?? 0),
                'total_packed'           => (int)($row['total_packed'] ?? 0),
                'total_intransit'        => (int)($row['total_intransit'] ?? 0),
                'total_missing_courier'  => (int)($row['total_missing_courier'] ?? 0),
                'total_unpacked'         => (int)($row['total_unpacked'] ?? 0),
                'total_pushed_cod'       => (float)($row['total_pushed_cod'] ?? 0),
                'total_packed_cod'       => (float)($row['total_packed_cod'] ?? 0),
            ];
        } catch (Throwable $e) {
            error_log('[CourierReconciliationService::getReconciliationSummary] ' . $e->getMessage());
            return [
                'total_pushed' => 0, 'total_packed' => 0, 'total_intransit' => 0,
                'total_missing_courier' => 0, 'total_unpacked' => 0, 'total_pushed_cod' => 0.0, 'total_packed_cod' => 0.0
            ];
        }
    }

    public static function getMissingParcels(PDO $pdo, array $filters = [], ?int $tenantId = null): array
    {
        return CourierClaimHelper::getMissingParcels($pdo, $filters, $tenantId);
    }

    public static function generateClaimNote(array $missingParcels, string $courierName = 'Steadfast', ?int $tenantId = null): string
    {
        return CourierClaimHelper::generateClaimNote($missingParcels, $courierName, $tenantId);
    }
}
