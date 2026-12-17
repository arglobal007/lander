<?php
/**
 * Branch Period Piece & Shortage Report Helper (v3.999.225)
 * Computes multi-branch order pieces, dispatch counts, and parcel/stock shortages over Dhaka dates.
 */

require_once __DIR__ . '/../services/branch_inception_audit_service.php';
require_once __DIR__ . '/../services/branch_daily_stock_radar_service.php';

class BranchPeriodReportHelper
{
    public static function buildReport(PDO $pdo, int $tenantId = 2, string $fromDate = '2026-12-01', string $toDate = '2026-12-18'): array
    {
        $fromDt = $fromDate . ' 00:00:00';
        $toDt = $toDate . ' 23:59:59';
        $dhakaOrderDt = "CONVERT_TZ(o.order_date, '+00:00', '+06:00')";
        $shortCond = "((o.packed_at IS NOT NULL OR LOWER(o.status) IN ('courier', 'assigned_for_delivery')) AND (o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned')) AND LOWER(o.status) NOT IN ('shipped', 'delivered', 'return_received', 'returned', 'canceled', 'cancelled'))";

        $branchesStmt = $pdo->prepare("SELECT b.id, b.tenant_id, b.branch_name, b.branch_code, b.pathao_store_id,
            (SELECT e.name FROM employees e WHERE e.branch_id = b.id AND e.is_partner = 1 AND e.is_active = 1 LIMIT 1) AS partner_name
            FROM business_branches b WHERE b.tenant_id = ? AND b.is_active = 1 ORDER BY b.id ASC");
        $branchesStmt->execute([$tenantId]);
        $branches = $branchesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $results = [];
        foreach ($branches as $b) {
            $bid = (int)$b['id'];
            $storeId = !empty($b['pathao_store_id']) ? (int)$b['pathao_store_id'] : null;

            $empStmt = $pdo->prepare("SELECT id, name FROM employees WHERE branch_id = ? AND is_active = 1");
            $empStmt->execute([$bid]);
            $emps = $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $empIds = array_map(static fn($e) => (int)$e['id'], $emps);
            $empIn = !empty($empIds) ? implode(',', $empIds) : '0';

            $branchFilter = "(o.branch_id = {$bid}" . ($storeId ? " OR o.courier_store_id = {$storeId}" : "") . " OR o.assigned_employee_id IN ({$empIn}))";

            $sumSql = "SELECT
                COUNT(DISTINCT o.id) AS total_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('courier','in_transit','shipped','delivered','complete','completed') THEN o.id END) AS dispatched_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('new','pending','processing','confirmed') THEN o.id END) AS pending_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled','cancelled','returned','return_received') THEN o.id END) AS cancel_return_orders,
                COUNT(DISTINCT CASE WHEN {$shortCond} THEN o.id END) AS short_orders,
                COALESCE(SUM(CASE WHEN {$shortCond} THEN o.total_amount ELSE 0 END), 0) AS short_cod,
                COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o2 ON o2.id = oi.order_id WHERE o2.id IN (SELECT id FROM (SELECT o.id FROM orders o WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND {$dhakaOrderDt} BETWEEN ? AND ? AND {$branchFilter}) x)), 0) AS total_pieces,
                COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o2 ON o2.id = oi.order_id WHERE o2.tenant_id = ? AND o2.deleted_at IS NULL AND CONVERT_TZ(o2.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND (o2.branch_id = {$bid}" . ($storeId ? " OR o2.courier_store_id = {$storeId}" : "") . " OR o2.assigned_employee_id IN ({$empIn})) AND LOWER(o2.status) IN ('courier','in_transit','shipped','delivered','complete','completed')), 0) AS dispatched_pieces,
                COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o2 ON o2.id = oi.order_id WHERE o2.tenant_id = ? AND o2.deleted_at IS NULL AND CONVERT_TZ(o2.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND (o2.branch_id = {$bid}" . ($storeId ? " OR o2.courier_store_id = {$storeId}" : "") . " OR o2.assigned_employee_id IN ({$empIn})) AND LOWER(o2.status) IN ('new','pending','processing','confirmed')), 0) AS pending_pieces,
                COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o2 ON o2.id = oi.order_id WHERE o2.tenant_id = ? AND o2.deleted_at IS NULL AND CONVERT_TZ(o2.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND (o2.branch_id = {$bid}" . ($storeId ? " OR o2.courier_store_id = {$storeId}" : "") . " OR o2.assigned_employee_id IN ({$empIn})) AND ((o2.packed_at IS NOT NULL OR LOWER(o2.status) IN ('courier', 'assigned_for_delivery')) AND (o2.courier_status IS NULL OR LOWER(o2.courier_status) IN ('in_review', 'pending', '', 'unassigned')) AND LOWER(o2.status) NOT IN ('shipped', 'delivered', 'return_received', 'returned', 'canceled', 'cancelled'))), 0) AS short_pieces
                FROM orders o
                WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND {$dhakaOrderDt} BETWEEN ? AND ? AND {$branchFilter}";
            $st = $pdo->prepare($sumSql);
            $st->execute([$tenantId, $fromDt, $toDt, $tenantId, $fromDt, $toDt, $tenantId, $fromDt, $toDt, $tenantId, $fromDt, $toDt, $tenantId, $fromDt, $toDt]);
            $summary = $st->fetch(PDO::FETCH_ASSOC) ?: [];

            $dailySql = "SELECT DATE({$dhakaOrderDt}) AS dt,
                COUNT(DISTINCT o.id) AS orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('courier','in_transit','shipped','delivered','complete','completed') THEN o.id END) AS dispatched_orders,
                COUNT(DISTINCT CASE WHEN {$shortCond} THEN o.id END) AS short_orders,
                COALESCE(SUM(CASE WHEN LOWER(o.status) IN ('courier','in_transit','shipped','delivered','complete','completed') THEN o.total_amount ELSE 0 END), 0) AS dispatched_cod
                FROM orders o
                WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND {$dhakaOrderDt} BETWEEN ? AND ? AND {$branchFilter}
                GROUP BY dt ORDER BY dt DESC";
            $dSt = $pdo->prepare($dailySql);
            $dSt->execute([$tenantId, $fromDt, $toDt]);
            $daily = $dSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $shortDetSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.status, o.courier_status, o.consignment_id, o.packed_at, DATE({$dhakaOrderDt}) AS dt
                FROM orders o WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND {$dhakaOrderDt} BETWEEN ? AND ? AND {$branchFilter} AND {$shortCond}
                ORDER BY o.id DESC LIMIT 20";
            $sSt = $pdo->prepare($shortDetSql);
            $sSt->execute([$tenantId, $fromDt, $toDt]);
            $shortDetails = $sSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $pendSql = "SELECT LOWER(o.status) AS st, DATE({$dhakaOrderDt}) AS dt, COUNT(*) AS cnt
                FROM orders o WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND {$dhakaOrderDt} BETWEEN ? AND ? AND {$branchFilter} AND LOWER(o.status) IN ('new','pending','processing','confirmed')
                GROUP BY LOWER(o.status), DATE({$dhakaOrderDt}) ORDER BY dt DESC, cnt DESC";
            $pSt = $pdo->prepare($pendSql);
            $pSt->execute([$tenantId, $fromDt, $toDt]);
            $pendingBreakdown = $pSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $radarToday = BranchDailyStockRadarService::getDailyRadar($pdo, $bid, $storeId, $toDate, $tenantId);
            $results[] = [
                'branch' => $b,
                'employee_count' => count($emps),
                'period_summary' => $summary,
                'short_details' => $shortDetails,
                'pending_breakdown' => $pendingBreakdown,
                'daily_breakdown' => $daily,
                'radar_to_date' => [
                    'date' => $radarToday['target_date'],
                    'inward_pieces' => $radarToday['inward_pieces'],
                    'pushed_pieces' => $radarToday['pushed_pieces'],
                    'pushed_orders' => $radarToday['pushed_orders'],
                    'stock_shortage_pieces' => $radarToday['shortage_pieces'],
                    'available_pieces' => $radarToday['available_pieces'],
                ],
            ];
        }

        return ['tenant_id' => $tenantId, 'from' => $fromDate, 'to' => $toDate, 'branches' => $results];
    }
}
