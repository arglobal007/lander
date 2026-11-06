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
        require_once dirname(__DIR__, 4) . '/includes/services/order_materialized_state_engine.php';
        return OrderMaterializedStateEngine::getInstantKpis($pdo, $activeTenantId, $startDate, $endDate);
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
