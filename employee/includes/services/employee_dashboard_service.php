<?php
declare(strict_types=1);

/**
 * Employee Executive Dashboard Service
 * Aggregates live KPI metrics, courier delivery velocity, and live order tracking.
 * Strictly < 250 lines (FAANG Modular Rule 3).
 */
require_once __DIR__ . '/employee_live_orders_service.php';

class EmployeeDashboardService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private bool $isOwnerOrAdmin = false;
    private array $assignedPageIds = [];
    private array $assignedFbPageIds = [];
    private int $branchId = 0;

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        $this->loadTenant();
        $this->resolveOwnerOrAdminStatus();
        $this->loadAssignedPageIds();
    }

    private function resolveOwnerOrAdminStatus(): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT e.name, er.role_key, e.role_id FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = ? LIMIT 1");
            $stmt->execute([$this->employeeId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $rk = strtolower(trim((string)($row['role_key'] ?? '')));
                $rid = (int)($row['role_id'] ?? 0);
                if ($rid === 99 || in_array($rk, ['owner', 'business_owner', 'super_admin'], true)) {
                    $this->isOwnerOrAdmin = true;
                } else {
                    $this->isOwnerOrAdmin = false;
                }
            }
        } catch (Throwable $e) {
            $this->isOwnerOrAdmin = false;
        }
    }

    private function loadTenant(): void
    {
        try {
            $stmt = $this->pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
            $stmt->execute([$this->employeeId]);
            $t = (int)$stmt->fetchColumn();
            $this->tenantId = $t > 0 ? $t : 1;
            $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
            if (file_exists($root . '/includes/services/branch_service.php')) {
                require_once $root . '/includes/services/branch_service.php';
                BranchService::ensureSchema($this->pdo);
            }
        } catch (Throwable $e) { $this->tenantId = 1; }
    }

    private function loadAssignedPageIds(): void
    {
        try {
            $tCond = ($this->tenantId === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . $this->tenantId;
            $stmt = $this->pdo->prepare("SELECT lpa.landing_page_id FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND {$tCond}");
            $stmt->execute(['emp_id' => $this->employeeId]);
            $this->assignedPageIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $stmtFb = $this->pdo->prepare("SELECT page_id FROM fb_page_assignments WHERE employee_id = ?");
            $stmtFb->execute([$this->employeeId]);
            $this->assignedFbPageIds = array_map('intval', $stmtFb->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $stmtB = $this->pdo->prepare("SELECT branch_id FROM employees WHERE id = ?");
            $stmtB->execute([$this->employeeId]);
            $this->branchId = (int)($stmtB->fetchColumn() ?: 0);
        } catch (Throwable $e) { $this->assignedPageIds = []; $this->assignedFbPageIds = []; $this->branchId = 0; }
    }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return ($this->tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = {$this->tenantId}";
    }

    private function getJoinClause(): string
    {
        $fbCond = $this->getTenantCond('lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename IS NOT NULL AND o.source_filename != '' AND (LOWER(lp_fb.filename) = LOWER(o.source_filename) OR LOWER(REPLACE(lp_fb.filename, '.php', '')) = LOWER(REPLACE(o.source_filename, '.php', ''))) AND {$fbCond})";
    }

    private function buildScopeCondition(): array
    {
        $tCond = $this->getTenantCond('o.');
        if ($this->isOwnerOrAdmin) {
            return ["({$tCond})", []];
        }
        $orClauses = [];
        $params = [];

        if (!empty($this->assignedPageIds)) {
            $ph = implode(',', array_fill(0, count($this->assignedPageIds), '?'));
            $orClauses[] = "(o.source_landing_page_id IN ($ph) OR lp_fb.id IN ($ph))";
            $params = array_merge($params, $this->assignedPageIds, $this->assignedPageIds);
        }

        if (!empty($this->assignedFbPageIds)) {
            $phFb = implode(',', array_fill(0, count($this->assignedFbPageIds), '?'));
            $orClauses[] = "o.fb_page_id IN ($phFb)";
            $params = array_merge($params, $this->assignedFbPageIds);
        }

        if ($this->branchId > 0) {
            $orClauses[] = "o.branch_id = ?";
            $params[] = $this->branchId;
        }

        $orClauses[] = "(o.assigned_employee_id = ? OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.order_id = o.id AND oa.employee_id = ?))";
        $params[] = $this->employeeId;
        $params[] = $this->employeeId;

        $scopeSql = "(" . implode(" OR ", $orClauses) . ")";
        return ["({$tCond} AND {$scopeSql})", $params];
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
            $tCond = $this->getTenantCond('o.');
            $join = $this->getJoinClause();
            [$scopeSql, $scopeParams] = $this->buildScopeCondition();

            $nowDhaka = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
            $todayStart = (clone $nowDhaka)->setTime(0, 0, 0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $todayEnd = (clone $nowDhaka)->setTime(23, 59, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $tf = "o.order_date >= '{$todayStart}' AND o.order_date <= '{$todayEnd}'";

            $sql = "SELECT 
                COUNT(o.id) as total_orders, COALESCE(SUM(o.total_amount), 0) as total_cod,
                COUNT(CASE WHEN {$tf} THEN 1 END) as today_orders,
                COALESCE(SUM(CASE WHEN {$tf} THEN o.total_amount ELSE 0 END), 0) as today_cod,
                COUNT(CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 1 END) as pending_orders,
                COUNT(CASE WHEN LOWER(o.status) IN ('processing', 'confirmed') THEN 1 END) as confirmed_orders,
                COUNT(CASE WHEN LOWER(o.status) IN ('hold', 'on_hold') THEN 1 END) as on_hold_orders,
                COUNT(CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') THEN 1 END) as canceled_orders,
                COUNT(CASE WHEN LOWER(o.status) IN ('courier', 'shipped') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')) THEN 1 END) as in_transit_orders,
                COALESCE(SUM(CASE WHEN LOWER(o.status) IN ('courier', 'shipped') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')) THEN o.total_amount ELSE 0 END), 0) as in_transit_cod,
                COUNT(CASE WHEN LOWER(o.status) = 'delivered' THEN 1 END) as delivered_orders,
                COALESCE(SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END), 0) as delivered_cod,
                COUNT(CASE WHEN LOWER(o.status) IN ('returned', 'return_received') THEN 1 END) as returned_orders,
                COUNT(CASE WHEN (LOWER(o.status) IN ('courier', 'shipped') OR o.consignment_id IS NOT NULL) AND COALESCE(o.delivery_attempt, 1) >= 2 AND LOWER(o.status) NOT IN ('delivered', 'returned', 'canceled') THEN 1 END) as at_risk_orders,
                COUNT(CASE WHEN (o.branch_id = 2 OR o.branch_code = 'dhaka') THEN 1 END) as dhaka_count,
                COALESCE(SUM(CASE WHEN (o.branch_id = 2 OR o.branch_code = 'dhaka') THEN o.total_amount ELSE 0 END), 0) as dhaka_cod,
                COUNT(CASE WHEN (o.branch_id = 1 OR o.branch_code = 'jashore' OR (COALESCE(o.branch_id, 0) != 2 AND COALESCE(o.branch_code, '') != 'dhaka')) THEN 1 END) as jashore_count,
                COALESCE(SUM(CASE WHEN (o.branch_id = 1 OR o.branch_code = 'jashore' OR (COALESCE(o.branch_id, 0) != 2 AND COALESCE(o.branch_code, '') != 'dhaka')) THEN o.total_amount ELSE 0 END), 0) as jashore_cod
            FROM orders o {$join} WHERE {$scopeSql} AND {$tCond} AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($scopeParams);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach ($metrics as $k => $v) {
                if (isset($row[$k])) $metrics[$k] = is_float($v) ? (float)$row[$k] : (int)$row[$k];
            }
            $deliv = $metrics['delivered_orders'];
            $ret = $metrics['returned_orders'];
            $metrics['delivery_rate'] = ($deliv + $ret) > 0 ? round(($deliv / ($deliv + $ret)) * 100, 1) : ($metrics['in_transit_orders'] > 0 ? 100.0 : 0.0);
        } catch (Throwable $e) {
            error_log('[EmployeeDashboardService::getExecutiveMetrics] ' . $e->getMessage());
        }
        return $metrics;
    }

    public function getLiveOrdersTable(array $filters = [], int $limit = 50): array
    {
        $tCond = $this->getTenantCond('o.');
        $join = $this->getJoinClause();
        [$scopeSql, $scopeParams] = $this->buildScopeCondition();
        return EmployeeLiveOrdersService::getLiveOrdersTable($this->pdo, $tCond, $join, $scopeSql, $scopeParams, $filters, $limit);
    }

    public static function resolveLiveBadge(array $order): array
    {
        return EmployeeLiveOrdersService::resolveLiveBadge($order);
    }
}
