<?php
declare(strict_types=1);

/**
 * Employee Executive Dashboard Service
 * Aggregates live KPI metrics, courier delivery velocity, and live order tracking.
 * Uses unified EmployeeScopeService so Dashboard and Orders numbers match 100%.
 * Strictly < 180 lines (FAANG Modular Rule 3).
 */
require_once __DIR__ . '/employee_scope_service.php';
require_once __DIR__ . '/employee_live_orders_service.php';

class EmployeeDashboardService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private array $roleFlags = ['is_owner' => false, 'is_partner' => false, 'branch_id' => 0];
    private array $assignedPageIds = [];
    private array $assignedFbPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        $this->tenantId = EmployeeScopeService::resolveTenantId($pdo, $employeeId);
        $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
        if (file_exists($root . '/includes/services/branch_service.php')) {
            try {
                require_once $root . '/includes/services/branch_service.php';
                BranchService::ensureSchema($this->pdo);
            } catch (Throwable $e) {}
        }
        $this->roleFlags = EmployeeScopeService::resolveRoleFlags($pdo, $employeeId);
        $asgn = EmployeeScopeService::loadAssignments(
            $pdo,
            $employeeId,
            $this->tenantId,
            !empty($this->roleFlags['is_owner']),
            static fn(string $r, string $f = '') => $r !== '' ? $r : $f
        );
        $this->assignedPageIds = $asgn['assigned_page_ids'];
        $this->assignedFbPageIds = $asgn['assigned_fb_page_ids'];
    }

    public function getExecutiveMetrics(): array
    {
        $metrics = [
            'total_orders' => 0, 'total_cod' => 0.0, 'today_orders' => 0, 'today_cod' => 0.0,
            'pending_orders' => 0, 'confirmed_orders' => 0, 'on_hold_orders' => 0, 'canceled_orders' => 0,
            'in_transit_orders' => 0, 'in_transit_cod' => 0.0, 'delivered_orders' => 0, 'delivered_cod' => 0.0,
            'returned_orders' => 0, 'at_risk_orders' => 0, 'delivery_rate' => 0.0,
            'jashore_count' => 0, 'jashore_cod' => 0.0, 'dhaka_count' => 0, 'dhaka_cod' => 0.0,
        ];
        try {
            $join = EmployeeScopeService::getJoinClause($this->tenantId);
            [$scopeSql, $scopeParams] = EmployeeScopeService::buildOrderScope(
                $this->employeeId,
                $this->tenantId,
                $this->roleFlags,
                $this->assignedPageIds,
                $this->assignedFbPageIds
            );

            [$todayStart, $todayEnd] = EmployeeScopeService::getTodayDhakaUtcRange();
            $tf = "o.order_date >= '{$todayStart}' AND o.order_date <= '{$todayEnd}'";
            $transitCond = EmployeeScopeService::inTransitCondition('o.');
            $isDhakaCond = "(o.branch_id IN (2, 6, 76) OR LOWER(COALESCE(o.branch_code, '')) = 'dhaka')";

            $sql = "SELECT 
                COUNT(DISTINCT o.id) as total_orders,
                COALESCE(SUM(o.total_amount), 0) as total_cod,
                COUNT(DISTINCT CASE WHEN {$tf} THEN o.id END) as today_orders,
                COALESCE(SUM(CASE WHEN {$tf} THEN o.total_amount ELSE 0 END), 0) as today_cod,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) as pending_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing', 'confirmed') THEN o.id END) as confirmed_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('hold', 'on_hold') THEN o.id END) as on_hold_orders,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') THEN o.id END) as canceled_orders,
                COUNT(DISTINCT CASE WHEN {$transitCond} THEN o.id END) as in_transit_orders,
                COALESCE(SUM(CASE WHEN {$transitCond} THEN o.total_amount ELSE 0 END), 0) as in_transit_cod,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) = 'delivered' THEN o.id END) as delivered_orders,
                COALESCE(SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END), 0) as delivered_cod,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('returned', 'return_received') THEN o.id END) as returned_orders,
                COUNT(DISTINCT CASE WHEN ({$transitCond}) AND COALESCE(o.delivery_attempt, 1) >= 2 THEN o.id END) as at_risk_orders,
                COUNT(DISTINCT CASE WHEN {$isDhakaCond} THEN o.id END) as dhaka_count,
                COALESCE(SUM(CASE WHEN {$isDhakaCond} THEN o.total_amount ELSE 0 END), 0) as dhaka_cod,
                COUNT(DISTINCT CASE WHEN NOT {$isDhakaCond} THEN o.id END) as jashore_count,
                COALESCE(SUM(CASE WHEN NOT {$isDhakaCond} THEN o.total_amount ELSE 0 END), 0) as jashore_cod
            FROM orders o {$join}
            WHERE {$scopeSql} AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($scopeParams);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach ($metrics as $k => $v) {
                if (isset($row[$k])) {
                    $metrics[$k] = is_float($v) ? (float)$row[$k] : (int)$row[$k];
                }
            }
            $deliv = $metrics['delivered_orders'];
            $ret = $metrics['returned_orders'];
            $metrics['delivery_rate'] = ($deliv + $ret) > 0
                ? round(($deliv / ($deliv + $ret)) * 100, 1)
                : ($metrics['in_transit_orders'] > 0 ? 100.0 : 0.0);
        } catch (Throwable $e) {
            error_log('[EmployeeDashboardService::getExecutiveMetrics] ' . $e->getMessage());
        }
        return $metrics;
    }

    public function getLiveOrdersTable(array $filters = [], int $limit = 50): array
    {
        $tCond = EmployeeScopeService::getTenantCond($this->tenantId, 'o.');
        $join = EmployeeScopeService::getJoinClause($this->tenantId);
        [$scopeSql, $scopeParams] = EmployeeScopeService::buildOrderScope(
            $this->employeeId,
            $this->tenantId,
            $this->roleFlags,
            $this->assignedPageIds,
            $this->assignedFbPageIds
        );
        return EmployeeLiveOrdersService::getLiveOrdersTable($this->pdo, $tCond, $join, $scopeSql, $scopeParams, $filters, $limit);
    }

    public static function resolveLiveBadge(array $order): array
    {
        return EmployeeLiveOrdersService::resolveLiveBadge($order);
    }
}
