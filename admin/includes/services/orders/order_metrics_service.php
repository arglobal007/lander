<?php

declare(strict_types=1);

/**
 * Order Metrics Service
 * Aggregates dashboard KPI counts across multiple status criteria, Dhaka timezone, and scopes.
 * Canonical status sets (shared with dashboard/logistics/P&L): pending=new/pending,
 * processing=processing/confirmed, in-transit=courier/shipped/assigned_for_delivery/
 * in_transit/delivering, delivered=delivered/delivery/complete/completed/partial_delivered,
 * returned=returned/return/return_received/return_in_transit, cancelled=canceled/cancelled/cancel.
 * All counts are all-time except todays_new (pending/new created today, Dhaka) and
 * cancelled_today (cancelled, created today, Dhaka). Test/duplicate/deleted excluded.
 *
 * @package Khajurabazar
 * @version 3.119.0
 */

if (!function_exists('lander_orders_fetch_metrics')) {
    function lander_orders_fetch_metrics(PDO $pdo, array $filters, array $scope): array
    {
        $metricsFilters = $filters;
        $metricsFilters['status'] = 'all';
        $metricsFilters['start_date'] = null;
        $metricsFilters['end_date'] = null;
        $metricsParams = [];
        $metricsWhere = lander_orders_build_where_clause($metricsFilters, $scope, $metricsParams);
        // Explicit test orders only ("TEST ORDER", "TEST - CANCEL", bare "TEST").
        $notTestCond = "NOT (COALESCE(o.customer_name,'') REGEXP '(?i)^[[:space:]]*TEST([[:space:]]*\$|[[:space:]]+ORDER([[:space:]]|[-:(]|\$)|[[:space:]]*[-:][[:space:]]*CANCEL)')";
        $metricsWhere .= ($metricsWhere === '' ? 'WHERE ' : ' AND ') . $notTestCond;

        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $todayDhaka = (new DateTime('now', $dhakaTz))->format('Y-m-d');
        $dtStart = new DateTime($todayDhaka . ' 00:00:00', $dhakaTz);
        $dtStart->setTimezone($utcTz);
        $metricTodayStart = $dtStart->format('Y-m-d H:i:s');
        $dtEnd = new DateTime($todayDhaka . ' 23:59:59', $dhakaTz);
        $dtEnd->setTimezone($utcTz);
        $metricTodayEnd = $dtEnd->format('Y-m-d H:i:s');

        $metricsParams['metric_today_start'] = $metricTodayStart;
        $metricsParams['metric_today_end'] = $metricTodayEnd;
        $metricsParams['metric_cancel_today_start'] = $metricTodayStart;
        $metricsParams['metric_cancel_today_end'] = $metricTodayEnd;

        $todaysNewExpr = "COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') AND o.order_date >= :metric_today_start AND o.order_date <= :metric_today_end THEN o.id END)";
        $cancelledTodayExpr = "COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled', 'cancel') AND o.order_date >= :metric_cancel_today_start AND o.order_date <= :metric_cancel_today_end THEN o.id END)";

        $sql = <<<SQL
SELECT
    COUNT(DISTINCT o.id) AS all_orders,
    {$todaysNewExpr} AS todays_new,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) AS pending,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing', 'confirmed') THEN o.id END) AS processing,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('on_hold', 'hold') THEN o.id END) AS on_hold,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit', 'delivering') THEN o.id END) AS shipped,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') THEN o.id END) AS delivered,
    {$cancelledTodayExpr} AS cancelled_today,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled', 'cancel') THEN o.id END) AS cancelled,
    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('returned', 'return', 'return_received', 'return_in_transit') THEN o.id END) AS returned
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename AND lp_fallback.tenant_id = o.tenant_id)
{$metricsWhere}
SQL;

        $stmt = $pdo->prepare($sql);
        foreach ($metricsParams as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'all_orders' => (int)($row['all_orders'] ?? 0),
            'todays_new' => (int)($row['todays_new'] ?? 0),
            'new' => (int)($row['pending'] ?? 0),
            'pending' => (int)($row['pending'] ?? 0),
            'processing' => (int)($row['processing'] ?? 0),
            'on_hold' => (int)($row['on_hold'] ?? 0),
            'shipped' => (int)($row['shipped'] ?? 0),
            'delivered' => (int)($row['delivered'] ?? 0),
            'cancelled_today' => (int)($row['cancelled_today'] ?? 0),
            'cancelled' => (int)($row['cancelled'] ?? 0),
            'returned' => (int)($row['returned'] ?? 0),
            'total_pending' => (int)($row['pending'] ?? 0),
            'processing_now' => (int)($row['processing'] ?? 0),
            'shipped_today' => (int)($row['shipped'] ?? 0),
        ];
    }
}
