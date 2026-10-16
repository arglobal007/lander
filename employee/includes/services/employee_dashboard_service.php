<?php
declare(strict_types=1);

/**
 * Employee Executive Dashboard Service
 * Aggregates live KPI metrics, courier delivery velocity, and live order tracking.
 * Strictly < 250 lines (FAANG Modular Rule 3).
 */
class EmployeeDashboardService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private array $assignedPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        $this->loadTenant();
        $this->loadAssignedPageIds();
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
        } catch (Throwable $e) { $this->assignedPageIds = []; }
    }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return ($this->tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = {$this->tenantId}";
    }

    private function getJoinClause(): string
    {
        $fbCond = $this->getTenantCond('lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fb.filename = o.source_filename AND {$fbCond})";
    }

    private function buildScopeCondition(): array
    {
        $tCond = $this->getTenantCond('o.');
        if (!empty($this->assignedPageIds)) {
            $ph = implode(',', array_fill(0, count($this->assignedPageIds), '?'));
            $params = array_merge([$this->employeeId], $this->assignedPageIds, $this->assignedPageIds);
            return ["(o.assigned_employee_id = ? OR ({$tCond} AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id IN ($ph) OR ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fb.id IN ($ph)))))", $params];
        }
        return ["(o.assigned_employee_id = ?)", [$this->employeeId]];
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
            FROM orders o {$join} WHERE {$scopeSql} AND {$tCond} AND o.deleted_at IS NULL";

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
        $where = [$scopeSql, $tCond];
        $params = $scopeParams;

        $status = strtolower(trim((string)($filters['status'] ?? 'all')));
        if ($status !== 'all' && $status !== '') {
            if (in_array($status, ['new', 'pending'], true)) $where[] = "LOWER(o.status) IN ('new', 'pending')";
            elseif (in_array($status, ['processing', 'confirmed'], true)) $where[] = "LOWER(o.status) IN ('processing', 'confirmed')";
            elseif (in_array($status, ['courier', 'in_transit'], true)) $where[] = "(LOWER(o.status) IN ('courier', 'shipped') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '')) AND LOWER(o.status) NOT IN ('delivered', 'returned', 'canceled')";
            elseif ($status === 'delivered') $where[] = "LOWER(o.status) = 'delivered'";
            elseif (in_array($status, ['returned', 'canceled'], true)) $where[] = "LOWER(o.status) IN ('returned', 'return_received', 'canceled', 'cancelled')";
            else { $where[] = "LOWER(o.status) = ?"; $params[] = $status; }
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.order_number LIKE ? OR o.consignment_id LIKE ?)";
            $lk = "%{$search}%";
            $params = array_merge($params, [$lk, $lk, $lk, $lk]);
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where) . ' AND o.deleted_at IS NULL';
        $sql = "SELECT o.id, o.order_number, o.order_date, o.customer_name, o.customer_phone,
                       o.shipping_address, o.notes, o.total_amount, o.status, o.courier_provider,
                       o.consignment_id, o.courier_tracking_code, o.courier_status, o.courier_fee,
                       o.dispatched_at, o.delivery_attempt, o.branch_id, o.branch_code
                FROM orders o {$join} {$whereClause} ORDER BY o.id DESC LIMIT {$limit}";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $itemMap = $this->loadOrderProducts(array_column($rows, 'id'));
            foreach ($rows as &$r) {
                $r['order_items'] = $itemMap[$r['id']] ?? ['প্রোডাক্ট × 1'];
                $r['product_summary'] = implode(', ', $r['order_items']);
                $r['live_badge'] = self::resolveLiveBadge($r);
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            error_log('[EmployeeDashboardService::getLiveOrdersTable] ' . $e->getMessage());
            return [];
        }
    }

    public static function resolveLiveBadge(array $order): array
    {
        $status = strtolower((string)($order['status'] ?? ''));
        $cStatus = strtolower((string)($order['courier_status'] ?? ''));
        $cid = trim((string)($order['consignment_id'] ?? ''));
        $attempts = (int)($order['delivery_attempt'] ?? 1);

        if ($status === 'delivered') return ['label' => 'সফল ডেলিভারি', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'icon' => 'fas fa-circle-check', 'color' => 'text-emerald-600'];
        if (in_array($status, ['returned', 'return_received', 'canceled', 'cancelled'], true)) return ['label' => 'বাতিল / রিটার্ন', 'class' => 'bg-rose-100 text-rose-800 border-rose-300', 'icon' => 'fas fa-arrow-rotate-left', 'color' => 'text-rose-600'];
        if ($cid !== '' || in_array($status, ['courier', 'shipped'], true)) {
            if ($attempts >= 3) return ['label' => '৩য় অ্যাটেমপ্ট (রিটার্ন রিস্ক)', 'class' => 'bg-rose-500 text-white border-rose-600 animate-pulse', 'icon' => 'fas fa-triangle-exclamation', 'color' => 'text-white'];
            if ($attempts === 2) return ['label' => '২য় অ্যাটেমপ্ট (আর্জেন্ট)', 'class' => 'bg-amber-100 text-amber-900 border-amber-300', 'icon' => 'fas fa-phone-volume', 'color' => 'text-amber-600'];
            if (in_array($cStatus, ['pending', 'in_review'], true)) return ['label' => 'পিকআপ রিকোয়েস্ট (Pickup)', 'class' => 'bg-amber-100 text-amber-800 border-amber-200', 'icon' => 'fas fa-clock', 'color' => 'text-amber-600'];
            return ['label' => 'কুরিয়ারে পথে আছে (In Transit)', 'class' => 'bg-cyan-100 text-cyan-800 border-cyan-300', 'icon' => 'fas fa-truck-moving', 'color' => 'text-cyan-600'];
        }
        if (in_array($status, ['processing', 'confirmed'], true)) return ['label' => 'কনফার্ম (প্যাকিং হচ্ছে)', 'class' => 'bg-indigo-100 text-indigo-800 border-indigo-200', 'icon' => 'fas fa-box-open', 'color' => 'text-indigo-600'];
        return ['label' => 'নিউ অর্ডার (কল বাকি)', 'class' => 'bg-amber-500 text-white border-amber-600', 'icon' => 'fas fa-sparkles', 'color' => 'text-white'];
    }

    private function loadOrderProducts(array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = []; $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT oi.order_id, oi.quantity, COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product') as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) $map[$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
            foreach ($map as $oid => $items) $map[$oid] = array_values(array_unique($items));
        } catch (Throwable $e) {}
        return $map;
    }
}
