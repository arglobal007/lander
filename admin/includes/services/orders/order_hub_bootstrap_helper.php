<?php
declare(strict_types=1);

/**
 * OrderHubBootstrapHelper - KPI Aggregation & Hub Bootstrap Builder
 * Modularized Controller Helper for admin/orders.php (< 150 lines, Global Rule 3).
 */

class OrderHubBootstrapHelper
{
    public static function getLiveKpis(PDO $pdo, int $activeTenantId): array
    {
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $todayDhaka = (new DateTime('now', $dhakaTz))->format('Y-m-d');
        $dtStart = new DateTime($todayDhaka . ' 00:00:00', $dhakaTz);
        $dtStart->setTimezone($utcTz);
        $kpiTodayStart = $dtStart->format('Y-m-d H:i:s');
        $dtEnd = new DateTime($todayDhaka . ' 23:59:59', $dhakaTz);
        $dtEnd->setTimezone($utcTz);
        $kpiTodayEnd = $dtEnd->format('Y-m-d H:i:s');

        $qTodayStart = $pdo->quote($kpiTodayStart);
        $qTodayEnd = $pdo->quote($kpiTodayEnd);

        $tenantKpiWhere = ($activeTenantId === 1)
            ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)"
            : "tenant_id = :tenant_id";

        require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
        return FastTransientCache::remember("kpi_summary_t{$activeTenantId}", 20, function() use ($pdo, $tenantKpiWhere, $qTodayStart, $qTodayEnd, $activeTenantId) {
            $kpiSql = "SELECT 
                COUNT(DISTINCT id) as all_orders,
                COUNT(DISTINCT CASE WHEN LOWER(status) IN ('pending', 'new') AND order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as todays_new,
                COUNT(DISTINCT CASE WHEN LOWER(status) = 'pending' THEN id END) as pending,
                COUNT(DISTINCT CASE WHEN LOWER(status) = 'processing' THEN id END) as processing,
                COUNT(DISTINCT CASE WHEN LOWER(status) IN ('on_hold', 'hold') THEN id END) as on_hold,
                COUNT(DISTINCT CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit') THEN id END) as shipped,
                COUNT(DISTINCT CASE WHEN LOWER(status) IN ('delivered', 'delivery') THEN id END) as delivered,
                COUNT(DISTINCT CASE WHEN LOWER(status) = 'canceled' AND order_date >= {$qTodayStart} AND order_date <= {$qTodayEnd} THEN id END) as cancelled_today,
                COUNT(DISTINCT CASE WHEN LOWER(status) = 'returned' THEN id END) as returned
            FROM orders
            WHERE {$tenantKpiWhere} AND (deleted_at IS NULL)";

            $kpiStmt = $pdo->prepare($kpiSql);
            if ($activeTenantId === 1) {
                $kpiStmt->execute();
            } else {
                $kpiStmt->execute(['tenant_id' => $activeTenantId]);
            }
            $row = $kpiStmt->fetch(PDO::FETCH_ASSOC);

            $defaultKpis = [
                'all_orders' => 0, 'todays_new' => 0, 'pending' => 0, 'processing' => 0,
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
                'employees' => !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo) : [],
                'landing_pages' => lander_orders_collect_landing_pages($pdo),
                'fb_pages' => ManualOrderService::getFbPages($pdo, $activeTenantId),
                'products' => lander_orders_collect_products($pdo),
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
        array $enabledCouriers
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
        ];
    }
}
