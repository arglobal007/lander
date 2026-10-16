<?php
declare(strict_types=1);

/**
 * Courier Hub Query & Summary Service
 * Handles hub statistical aggregations and parcel queue queries.
 * Modular sub-service extracted from courier_dispatch_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class CourierHubQueryService
{
    public static function getHubSummary(PDO $pdo, ?int $tenantId = null): array
    {
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }
        $summary = [
            'ready_count' => 0, 'ready_cod' => 0.0, 'transit_count' => 0, 'transit_cod' => 0.0,
            'delivered_count' => 0, 'delivered_cod' => 0.0, 'returned_count' => 0, 'returned_cod' => 0.0,
            'courier_fees' => 0.0, 'net_receivable' => 0.0, 'printed_count' => 0,
            'steadfast_count' => 0, 'pathao_count' => 0,
        ];

        try {
            $tenantClause = ($tenantId !== null && $tenantId > 0) ? " AND tenant_id = " . (int)$tenantId : "";
            $sql = "SELECT SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') THEN 1 ELSE 0 END) AS ready_count,
                        SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') THEN total_amount ELSE 0 END) AS ready_cod,
                        SUM(CASE WHEN LOWER(status) IN ('courier','shipped','assigned_for_delivery') THEN 1 ELSE 0 END) AS transit_count,
                        SUM(CASE WHEN LOWER(status) IN ('courier','shipped','assigned_for_delivery') THEN total_amount ELSE 0 END) AS transit_cod,
                        SUM(CASE WHEN LOWER(status) = 'delivered' THEN 1 ELSE 0 END) AS delivered_count,
                        SUM(CASE WHEN LOWER(status) = 'delivered' THEN total_amount ELSE 0 END) AS delivered_cod,
                        SUM(CASE WHEN LOWER(status) IN ('returned','canceled','return_received') THEN 1 ELSE 0 END) AS returned_count,
                        SUM(CASE WHEN LOWER(status) IN ('returned','canceled','return_received') THEN total_amount ELSE 0 END) AS returned_cod,
                        SUM(CASE WHEN LOWER(status) IN ('delivered','returned') THEN COALESCE(courier_fee, 0) ELSE 0 END) AS total_fees,
                        SUM(CASE WHEN label_printed_at IS NOT NULL THEN 1 ELSE 0 END) AS printed_count,
                        SUM(CASE WHEN LOWER(COALESCE(courier_provider,'')) = 'steadfast' THEN 1 ELSE 0 END) AS steadfast_count,
                        SUM(CASE WHEN LOWER(COALESCE(courier_provider,'')) = 'pathao' THEN 1 ELSE 0 END) AS pathao_count
                    FROM orders WHERE deleted_at IS NULL" . $tenantClause;
            $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach (['ready_count', 'transit_count', 'delivered_count', 'returned_count', 'printed_count', 'steadfast_count', 'pathao_count'] as $k) {
                $summary[$k] = (int)($row[$k] ?? 0);
            }
            foreach (['ready_cod', 'transit_cod', 'delivered_cod', 'returned_cod'] as $k) {
                $summary[$k] = (float)($row[$k] ?? 0);
            }
            $estFees = (float)($row['total_fees'] ?? 0);
            if ($estFees <= 0 && $summary['delivered_count'] > 0) {
                $estFees = ($summary['delivered_count'] * 80.0) + ($summary['returned_count'] * 60.0);
            }
            $summary['courier_fees'] = $estFees;
            $summary['net_receivable'] = max(0.0, $summary['delivered_cod'] - $estFees);
        } catch (Throwable $e) {
            error_log('[CourierHubQueryService::getHubSummary] ' . $e->getMessage());
        }
        return $summary;
    }

    public static function listParcels(PDO $pdo, array $filters = []): array
    {
        $tab = trim((string)($filters['tab'] ?? 'dispatch_queue'));
        $provider = strtolower(trim((string)($filters['provider'] ?? 'all')));
        $search = trim((string)($filters['search'] ?? ''));
        $limit = min(500, max(20, (int)($filters['limit'] ?? 150)));
        $tenantId = $filters['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : null);

        $where = ["o.deleted_at IS NULL"];
        $params = [];

        if ($tenantId !== null && (int)$tenantId > 0) {
            $where[] = "o.tenant_id = :tenant_id";
            $params['tenant_id'] = (int)$tenantId;
        }

        $tabMap = [
            'dispatch_queue' => "LOWER(o.status) IN ('processing', 'confirmed', 'pending')",
            'in_transit'     => "LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery')",
            'delivered'      => "LOWER(o.status) = 'delivered'",
            'returned'       => "LOWER(o.status) IN ('returned', 'canceled', 'return_received')"
        ];
        $where[] = $tabMap[$tab] ?? "LOWER(o.status) IN ('processing', 'confirmed', 'pending', 'courier', 'shipped', 'delivered', 'returned')";

        if ($provider !== '' && $provider !== 'all') {
            if ($provider === 'unassigned') {
                $where[] = "(o.courier_provider IS NULL OR o.courier_provider = '')";
            } else {
                $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :provider";
                $params['provider'] = $provider;
            }
        }

        if ($search !== '') {
            $where[] = "(o.order_number LIKE :q OR o.customer_name LIKE :q OR o.customer_phone LIKE :q OR o.shipping_address LIKE :q OR o.consignment_id LIKE :q)";
            $params['q'] = '%' . $search . '%';
        }

        $branchId = !empty($filters['branch_id']) ? (int)$filters['branch_id'] : 0;
        if ($branchId > 0) {
            $where[] = "o.branch_id = :branch_id";
            $params['branch_id'] = $branchId;
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address,
                       o.total_amount, o.status, o.order_date, o.courier_provider, o.consignment_id,
                       o.courier_tracking_code, o.courier_status, o.courier_fee, o.dispatched_at,
                       o.label_printed_at, o.courier_rate, o.trust_badge, o.branch_id, b.branch_name,
                       GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Product'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary,
                       SUM(COALESCE(oi.quantity, 1)) AS total_pieces
                FROM orders o
                LEFT JOIN business_branches b ON b.id = o.branch_id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE {$whereSql} GROUP BY o.id ORDER BY o.id DESC LIMIT {$limit}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[CourierHubQueryService::listParcels] ' . $e->getMessage());
            return [];
        }
    }
}
