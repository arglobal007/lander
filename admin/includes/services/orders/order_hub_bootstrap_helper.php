<?php
declare(strict_types=1);

/**
 * OrderHubBootstrapHelper - KPI Aggregation & Hub Bootstrap Builder
 * Modularized Controller Helper for admin/orders.php (< 150 lines, Global Rule 3).
 */

class OrderHubBootstrapHelper
{
    public static function getLiveKpis(PDO $pdo, int $activeTenantId, ?string $startDate = null, ?string $endDate = null, ?array $scope = null): array
    {
        $isPartner = !empty($scope['is_partner']);
        $isRestricted = !empty($scope['restricted']);

        if (!$isPartner && !$isRestricted) {
            require_once dirname(__DIR__, 4) . '/includes/services/order_materialized_state_engine.php';
            return OrderMaterializedStateEngine::getInstantKpis($pdo, $activeTenantId, $startDate, $endDate);
        }

        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $nowDhaka = new DateTime('now', $dhakaTz);
        $todayDhaka = $nowDhaka->format('Y-m-d');

        $dtTodayStart = new DateTime($todayDhaka . ' 00:00:00', $dhakaTz);
        $dtTodayStart->setTimezone($utcTz);
        $qTodayStart = $pdo->quote($dtTodayStart->format('Y-m-d H:i:s'));

        $dtTodayEnd = new DateTime($todayDhaka . ' 23:59:59', $dhakaTz);
        $dtTodayEnd->setTimezone($utcTz);
        $qTodayEnd = $pdo->quote($dtTodayEnd->format('Y-m-d H:i:s'));

        $scopeWhere = "";
        if ($isPartner) {
            $teamIds = $scope['team_ids'] ?? [];
            $branchId = (int)($scope['branch_id'] ?? 0);
            $storeId = (int)($scope['store_id'] ?? 0);
            $fbIds = $scope['fb_page_ids'] ?? [];

            $teamInSql = !empty($teamIds) ? implode(',', array_map('intval', $teamIds)) : '0';
            $pClauses = ["assigned_employee_id IN ({$teamInSql})"];
            if ($branchId > 0) {
                $pClauses[] = "branch_id = {$branchId}";
            }
            if ($storeId > 0) {
                $pClauses[] = "courier_store_id = '{$storeId}'";
            }
            if (!empty($fbIds)) {
                $fbInSql = implode(',', array_map('intval', $fbIds));
                $pClauses[] = "fb_page_id IN ({$fbInSql})";
            }
            $scopeWhere = " AND (" . implode(' OR ', $pClauses) . ")";
        } elseif ($isRestricted) {
            $empId = (int)($scope['employee_id'] ?? 0);
            $landingIds = !empty($scope['landing_page_ids']) ? array_map('intval', $scope['landing_page_ids']) : [];
            $lpInSql = !empty($landingIds) ? implode(',', $landingIds) : '';
            $empOrs = [
                "assigned_employee_id = {$empId}",
                "EXISTS (SELECT 1 FROM order_assignments oa_k WHERE oa_k.order_id = orders.id AND oa_k.employee_id = {$empId})"
            ];
            if ($lpInSql !== '') {
                $empOrs[] = "source_landing_page_id IN ({$lpInSql})";
                $empOrs[] = "EXISTS (SELECT 1 FROM landing_pages lp_k WHERE lp_k.id IN ({$lpInSql}) AND lp_k.filename IS NOT NULL AND lp_k.filename != '' AND (orders.source_landing_page_id IS NULL OR orders.source_landing_page_id = 0) AND LOWER(lp_k.filename) = LOWER(orders.source_filename))";
            }
            $scopeWhere = " AND (" . implode(' OR ', $empOrs) . ")";
        }

        // Explicit test orders only; see AdminDashboardService for rationale.
        $notTestCond = "NOT (COALESCE(customer_name,'') REGEXP '(?i)^[[:space:]]*TEST([[:space:]]*\$|[[:space:]]+ORDER([[:space:]]|[-:(]|\$)|[[:space:]]*[-:][[:space:]]*CANCEL)')";

        $tenantWhere = ($activeTenantId === 1)
            ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)"
            : "tenant_id = " . (int)$activeTenantId;

        $sql = "SELECT 
            COUNT(DISTINCT id) as all_orders,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') AND order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as todays_new,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as pending,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') THEN id END) as new,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('processing', 'confirmed') THEN id END) as processing,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('on_hold', 'hold') THEN id END) as on_hold,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit', 'delivering') THEN id END) as shipped,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') THEN id END) as delivered,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('canceled', 'cancelled', 'cancel') AND order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as cancelled_today,
            COUNT(DISTINCT CASE WHEN LOWER(status) IN ('returned', 'return', 'return_received', 'return_in_transit') THEN id END) as returned
        FROM orders
        WHERE {$tenantWhere} AND (deleted_at IS NULL) AND (is_duplicate = 0 OR is_duplicate IS NULL) AND {$notTestCond} {$scopeWhere}";

        try {
            $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            $row = [];
        }

        $defaultKpis = [
            'all_orders' => 0, 'todays_new' => 0, 'new' => 0, 'pending' => 0, 'processing' => 0,
            'on_hold' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled_today' => 0, 'returned' => 0,
        ];
        return array_merge($defaultKpis, is_array($row) ? array_map(fn($v) => (int)($v ?? 0), $row) : []);
    }

    public static function getCachedDropdowns(PDO $pdo, array $scope, int $activeTenantId): array
    {
        require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
        require_once __DIR__ . '/../../../../includes/services/manual_order_service.php';

        $isP = !empty($scope['is_partner']);
        $pId = (int)($scope['partner_id'] ?? 0);
        $cacheKey = $isP ? "orders_dropdowns_t{$activeTenantId}_p{$pId}" : "orders_dropdowns_t{$activeTenantId}";

        return FastTransientCache::remember($cacheKey, 60, function() use ($pdo, $scope, $activeTenantId) {
            return [
                'employees' => !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo, $activeTenantId, $scope) : [],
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
        $flagFile = __DIR__ . '/../../../../storage/cache/order_perf_indexes_v3.flag';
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
                'idx_orders_tenant_status_del' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_status_del (tenant_id, deleted_at, status)',
                'idx_orders_tenant_phone' => 'ALTER TABLE orders ADD INDEX idx_orders_tenant_phone (tenant_id, customer_phone)',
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
