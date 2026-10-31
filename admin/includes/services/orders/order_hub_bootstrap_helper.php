<?php
declare(strict_types=1);

/**
 * OrderHubBootstrapHelper - KPI Aggregation & Hub Bootstrap Builder
 * Modularized Controller Helper for admin/orders.php (< 150 lines, Global Rule 3).
 */

class OrderHubBootstrapHelper
{
    public static function getLiveKpis(PDO $pdo, int $activeTenantId, ?string $startDate = null, ?string $endDate = null): array
    {
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');

        $todayDhaka = (new DateTime('now', $dhakaTz))->format('Y-m-d');
        $dtTodayStart = new DateTime($todayDhaka . ' 00:00:00', $dhakaTz);
        $dtTodayStart->setTimezone($utcTz);
        $qTodayStart = $pdo->quote($dtTodayStart->format('Y-m-d H:i:s'));
        $dtTodayEnd = new DateTime($todayDhaka . ' 23:59:59', $dhakaTz);
        $dtTodayEnd->setTimezone($utcTz);
        $qTodayEnd = $pdo->quote($dtTodayEnd->format('Y-m-d H:i:s'));

        $hasRange = !empty($startDate);
        if ($hasRange) {
            $dtStart = new DateTime($startDate . ' 00:00:00', $dhakaTz);
            $dtStart->setTimezone($utcTz);
            $qStart = $pdo->quote($dtStart->format('Y-m-d H:i:s'));

            $endStr = !empty($endDate) ? $endDate : $startDate;
            $dtEnd = new DateTime($endStr . ' 23:59:59', $dhakaTz);
            $dtEnd->setTimezone($utcTz);
            $qEnd = $pdo->quote($dtEnd->format('Y-m-d H:i:s'));

            $dateClause = "AND (order_date >= {$qStart} AND order_date <= {$qEnd})";
            $cacheKey = "kpi_summary_t{$activeTenantId}_" . md5($qStart . $qEnd);
        } else {
            $dateClause = "";
            $cacheKey = "kpi_summary_t{$activeTenantId}";
        }

        $tenantKpiWhere = ($activeTenantId === 1)
            ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)"
            : "tenant_id = :tenant_id";

        require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 20, function() use ($pdo, $tenantKpiWhere, $hasRange, $dateClause, $qTodayStart, $qTodayEnd, $activeTenantId) {
            if ($hasRange) {
                $kpiSql = "SELECT 
                    COUNT(DISTINCT id) as all_orders,
                    COUNT(DISTINCT id) as todays_new,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as pending,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as new,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'processing' THEN id END) as processing,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('on_hold', 'hold') THEN id END) as on_hold,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit') THEN id END) as shipped,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('delivered', 'delivery') THEN id END) as delivered,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'canceled' THEN id END) as cancelled_today,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'returned' THEN id END) as returned
                FROM orders
                WHERE {$tenantKpiWhere} {$dateClause} AND (deleted_at IS NULL) AND (is_duplicate = 0 OR is_duplicate IS NULL)";
            } else {
                $kpiSql = "SELECT 
                    COUNT(DISTINCT id) as all_orders,
                    COUNT(DISTINCT CASE WHEN order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as todays_new,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as pending,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as new,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'processing' THEN id END) as processing,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('on_hold', 'hold') THEN id END) as on_hold,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit') THEN id END) as shipped,
                    COUNT(DISTINCT CASE WHEN LOWER(status) IN ('delivered', 'delivery') THEN id END) as delivered,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'canceled' AND order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as cancelled_today,
                    COUNT(DISTINCT CASE WHEN LOWER(status) = 'returned' THEN id END) as returned
                FROM orders
                WHERE {$tenantKpiWhere} AND (deleted_at IS NULL) AND (is_duplicate = 0 OR is_duplicate IS NULL)";
            }

            $kpiStmt = $pdo->prepare($kpiSql);
            if ($activeTenantId === 1) {
                $kpiStmt->execute();
            } else {
                $kpiStmt->execute(['tenant_id' => $activeTenantId]);
            }
            $row = $kpiStmt->fetch(PDO::FETCH_ASSOC);

            $defaultKpis = [
                'all_orders' => 0, 'todays_new' => 0, 'new' => 0, 'pending' => 0, 'processing' => 0,
                'on_hold' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled_today' => 0, 'returned' => 0,
            ];
            return array_merge($defaultKpis, is_array($row) ? array_map(fn($v) => $v ?? 0, $row) : []);
        });
    }

    public static function getCachedDropdowns(PDO $pdo, array $scope, int $activeTenantId): array
    {
        require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
        require_once __DIR__ . '/../../../../includes/services/manual_order_service.php';

        return FastTransientCache::remember("orders_dropdowns_t{$activeTenantId}", 60, function() use ($pdo, $scope, $activeTenantId) {
            return [
                'employees' => !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo, $activeTenantId) : [],
                'landing_pages' => lander_orders_collect_landing_pages($pdo, $activeTenantId),
                'fb_pages' => ManualOrderService::getFbPages($pdo, $activeTenantId),
                'products' => lander_orders_collect_products($pdo, $activeTenantId),
            ];
        });
    }

    public static function getEnabledCouriers(): array
    {
        require_once __DIR__ . '/../../courier/CourierHelper.php';
        $courierSettings = CourierHelper::get_settings();
        $enabled = [];
        foreach ($courierSettings['couriers'] ?? [] as $slug => $data) {
            if (!empty($data['enabled'])) {
                $enabled[] = $slug;
            }
        }
        if (!in_array('steadfast', $enabled, true)) {
            $enabled[] = 'steadfast';
        }
        if (!in_array('pathao', $enabled, true)) {
            $enabled[] = 'pathao';
        }
        return $enabled;
    }

    public static function buildBootstrap(
        array $filters,
        array $ordersResult,
        array $liveKpis,
        array $scope,
        array $options,
        string $csrfToken,
        array $enabledCouriers,
        ?array $crossTenant = null
    ): array {
        return [
            'filters' => $filters,
            'orders' => $ordersResult['orders'],
            'pagination' => [
                'page' => $ordersResult['page'],
                'per_page' => $ordersResult['per_page'],
                'pages' => $ordersResult['pages'],
                'total' => $ordersResult['total'],
                'from' => $ordersResult['from'],
                'to' => $ordersResult['to'],
            ],
            'kpis' => $liveKpis,
            'scope' => $scope,
            'options' => $options,
            'csrf' => $csrfToken,
            'enabled_couriers' => $enabledCouriers,
            'cross_tenant' => $crossTenant,
        ];
    }

    public static function ensurePerformanceIndexes(PDO $pdo): void
    {
        $flagFile = __DIR__ . '/../../../../storage/cache/order_perf_indexes_v2.flag';
        if (file_exists($flagFile)) {
            return;
        }
        try {
            $indexes = [
                'idx_orders_tenant_date' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_date (tenant_id, order_date DESC)',
                'idx_orders_tenant_dispatched' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_dispatched (tenant_id, dispatched_at DESC)',
                'idx_orders_consignment' => 'ALTER TABLE orders ADD INDEX idx_orders_consignment (consignment_id)',
                'idx_orders_tracking' => 'ALTER TABLE orders ADD INDEX idx_orders_tracking (courier_tracking_code)',
                'idx_orders_tenant_duplicate' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_duplicate (tenant_id, is_duplicate)',
                'idx_orders_tenant_rto' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_rto (tenant_id, rto_hold_status)',
            ];
            foreach ($indexes as $idxName => $sql) {
                if (function_exists('baby_katha_table_has_index') && !baby_katha_table_has_index($pdo, 'orders', $idxName)) {
                    $pdo->exec($sql);
                }
            }
            $dir = dirname($flagFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($flagFile, 'ready_' . time());
        } catch (\Throwable $e) {
            // Suppress schema permission or race exceptions
        }
    }
}
