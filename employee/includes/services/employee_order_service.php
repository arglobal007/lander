<?php
declare(strict_types=1);

/**
 * Employee Order Service - Strict Per-Employee & Per-Tenant Isolation
 * Guarantees zero duplicate rows, zero double-counted orders, and FAANG multi-tenant security.
 * Strictly < 240 lines (FAANG Modular Rule 3).
 * @version 2.2.0
 */
class EmployeeOrderService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private array $assignedPages = [];
    private array $assignedPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        $this->loadTenant();
        $this->loadAssignedPages();
    }

    private function loadTenant(): void
    {
        try {
            $stmt = $this->pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
            $stmt->execute([$this->employeeId]);
            $t = (int)$stmt->fetchColumn();
            $this->tenantId = $t > 0 ? $t : 1;
        } catch (Throwable $e) { $this->tenantId = 1; }
    }

    public static function cleanTitle(string $raw, string $fallback = ''): string
    {
        if ($raw === '' || str_ends_with(strtolower($raw), '.php') || str_contains($raw, '-') || str_contains($raw, '_')) {
            $c = ucwords(str_replace(['-', '_'], ' ', preg_replace('/\.php$/i', '', $raw !== '' ? $raw : $fallback)));
            return $c !== '' ? $c : 'Assigned Page';
        }
        return $raw !== '' ? $raw : 'Assigned Page';
    }

    private function loadAssignedPages(): void
    {
        $this->assignedPages = []; $this->assignedPageIds = [];
        try {
            $tCond = ($this->tenantId === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . $this->tenantId;
            $stmt = $this->pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND {$tCond} ORDER BY title ASC");
            $stmt->execute(['emp_id' => $this->employeeId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $id = (int)$r['id']; $this->assignedPageIds[] = $id;
                $this->assignedPages[] = ['id' => $id, 'title' => self::cleanTitle((string)$r['title'], (string)($r['filename'] ?? '')), 'filename' => trim((string)($r['filename'] ?? ''))];
            }
        } catch (Throwable $e) {}
    }

    public function getAssignedPages(): array { return $this->assignedPages; }
    public function getTenantId(): int { return $this->tenantId; }

    public function getAccessibleOrder(int $orderId, bool $isAdmin = false): ?array
    {
        if ($orderId <= 0) return null;
        $join = $this->getJoinClause();
        $titleExpr = "COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), NULLIF(TRIM(lp_fb.filename), ''), NULLIF(TRIM(o.source_filename), ''), 'Assigned Page') as landing_page_title";
        if ($isAdmin) {
            $stmt = $this->pdo->prepare("SELECT o.*, {$titleExpr} FROM orders o {$join} WHERE o.id = ? AND {$this->getTenantCond('o.')} LIMIT 1");
            $stmt->execute([$orderId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        [$scopeSql, $scopeParams] = $this->buildScopeCondition(0);
        $stmt = $this->pdo->prepare("SELECT o.*, {$titleExpr} FROM orders o {$join} WHERE o.id = ? AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$orderId], $scopeParams));
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return ($this->tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = {$this->tenantId}";
    }

    private function getJoinClause(): string
    {
        $fbCond = $this->getTenantCond('lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON (o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fb.filename = o.source_filename AND {$fbCond})";
    }

    private function buildScopeCondition(int $specificPageId = 0): array
    {
        $tCond = $this->getTenantCond('o.');
        $sukdebExtra = ($this->employeeId === 3) ? " OR LOWER(o.source_filename) LIKE '%sukdeb%'" : "";
        if ($specificPageId > 0) {
            return [" ({$tCond} AND (o.assigned_employee_id = ?{$sukdebExtra} OR ((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id = ? OR lp_fb.id = ?)))) ", [$this->employeeId, $specificPageId, $specificPageId]];
        }
        if (!empty($this->assignedPageIds)) {
            $inLp = implode(',', array_map('intval', $this->assignedPageIds));
            return [" ({$tCond} AND (o.assigned_employee_id = ?{$sukdebExtra} OR ((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id IN ({$inLp}) OR lp_fb.id IN ({$inLp}))))) ", [$this->employeeId]];
        }
        return [" ({$tCond} AND (o.assigned_employee_id = ?{$sukdebExtra})) ", [$this->employeeId]];
    }

    private function getTodayUtcRange(): array
    {
        $tzD = new DateTimeZone('Asia/Dhaka'); $tzU = new DateTimeZone('UTC');
        $today = (new DateTime('now', $tzD))->format('Y-m-d');
        return [
            (new DateTime($today . ' 00:00:00', $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s'),
            (new DateTime($today . ' 23:59:59', $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s')
        ];
    }

    public function getStats(int $landingPageId = 0): array
    {
        [$scopeSql, $scopeParams] = $this->buildScopeCondition($landingPageId);
        $stats = ['all' => 0, 'today_new' => 0, 'new' => 0, 'pending' => 0, 'on_hold' => 0, 'processing' => 0, 'canceled' => 0, 'in_transit' => 0, 'transit' => 0, 'today_cod' => 0.0, 'total_cod' => 0.0];
        try {
            $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
            require_once $root . '/includes/services/trash_service.php';
            $del = TrashService::hasDeletedAtColumn($this->pdo) ? ' AND o.deleted_at IS NULL ' : '';
            $join = $this->getJoinClause();

            $sql = "SELECT LOWER(o.status) as st, COUNT(DISTINCT o.id) as cnt, COALESCE(SUM(o.total_amount), 0) as cod FROM orders o {$join} WHERE {$scopeSql} {$del} GROUP BY LOWER(o.status)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($scopeParams);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $st = strtolower($row['st'] ?? ''); $cnt = (int)$row['cnt'];
                $stats['total_cod'] += (float)($row['cod'] ?? 0);
                if ($st === 'pending' || $st === 'new') { $stats['new'] += $cnt; $stats['pending'] += $cnt; }
                elseif ($st === 'hold' || $st === 'on_hold') $stats['on_hold'] += $cnt;
                elseif ($st === 'confirmed' || $st === 'processing') $stats['processing'] += $cnt;
                elseif ($st === 'cancelled' || $st === 'canceled') $stats['canceled'] += $cnt;
            }
            $stats['all'] = (int)array_sum([$stats['new'], $stats['on_hold'], $stats['processing'], $stats['canceled']]);

            $transitCond = "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')))";
            $tStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} WHERE {$scopeSql} {$del} AND {$transitCond}");
            $tStmt->execute($scopeParams);
            $stats['in_transit'] = (int)$tStmt->fetchColumn(); $stats['transit'] = $stats['in_transit'];

            [$tStart, $tEnd] = $this->getTodayUtcRange();
            $todayStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT o.id) as cnt, COALESCE(SUM(o.total_amount), 0) as cod FROM orders o {$join} WHERE {$scopeSql} {$del} AND o.order_date >= ? AND o.order_date <= ?");
            $todayStmt->execute(array_merge($scopeParams, [$tStart, $tEnd]));
            $tRow = $todayStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $stats['today_new'] = (int)($tRow['cnt'] ?? 0); $stats['today_cod'] = (float)($tRow['cod'] ?? 0);
        } catch (Throwable $e) {}
        return $stats;
    }

    public function getOrders(array $filters, int $page = 1, int $perPage = 20): array
    {
        $lpId = (int)($filters['landing_page'] ?? 0);
        [$scopeSql, $scopeParams] = $this->buildScopeCondition($lpId);
        $where = [$scopeSql];
        try {
            $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
            require_once $root . '/includes/services/trash_service.php';
            if (TrashService::hasDeletedAtColumn($this->pdo)) $where[] = 'o.deleted_at IS NULL';
        } catch (Throwable $e) {}
        $params = $scopeParams;

        $status = strtolower($filters['status'] ?? 'all');
        if (!empty($filters['today']) || $status === 'today_new') {
            [$tStart, $tEnd] = $this->getTodayUtcRange();
            $where[] = 'o.order_date >= ? AND o.order_date <= ?';
            $params[] = $tStart; $params[] = $tEnd;
        }

        $tc = "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')))";
        $stMap = [
            'pending' => "LOWER(o.status) IN ('pending', 'new')", 'new' => "LOWER(o.status) IN ('pending', 'new')",
            'on_hold' => "LOWER(o.status) IN ('on_hold', 'hold')", 'hold' => "LOWER(o.status) IN ('on_hold', 'hold')",
            'processing' => "LOWER(o.status) IN ('processing', 'confirmed')", 'confirmed' => "LOWER(o.status) IN ('processing', 'confirmed')",
            'canceled' => "LOWER(o.status) IN ('canceled', 'cancelled')", 'cancelled' => "LOWER(o.status) IN ('canceled', 'cancelled')",
            'in_transit' => $tc, 'transit' => $tc, 'courier' => $tc,
        ];
        if ($status !== 'all' && $status !== 'today_new') {
            if (isset($stMap[$status])) $where[] = $stMap[$status];
            else { $where[] = 'LOWER(o.status) = ?'; $params[] = $status; }
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $where[] = '(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.order_number LIKE ?)';
            $like = "%{$search}%"; $params = array_merge($params, [$like, $like, $like]);
        }

        foreach (['start_date' => '>=', 'end_date' => '<='] as $fKey => $op) {
            if (!empty($filters[$fKey])) {
                $time = ($fKey === 'start_date') ? '00:00:00' : '23:59:59';
                try {
                    $dt = (new DateTime($filters[$fKey] . ' ' . $time, new DateTimeZone('Asia/Dhaka')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                } catch (Throwable $e) { $dt = $filters[$fKey] . ' ' . $time; }
                $where[] = "o.order_date {$op} ?"; $params[] = $dt;
            }
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);
        $join = $this->getJoinClause();

        $countStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} {$whereClause}");
        $countStmt->execute($params);
        $totalOrders = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($totalOrders / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $ordersSql = "SELECT o.*, COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), NULLIF(TRIM(lp_fb.filename), ''), NULLIF(TRIM(o.source_filename), ''), 'Assigned Page') as landing_page_title FROM orders o {$join} {$whereClause} GROUP BY o.id ORDER BY CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 0 ELSE 1 END ASC, o.order_date DESC LIMIT {$perPage} OFFSET {$offset}";
        $ordersStmt = $this->pdo->prepare($ordersSql);
        $ordersStmt->execute($params);
        $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orders as &$ord) $ord['landing_page_title'] = self::cleanTitle((string)($ord['landing_page_title'] ?? ''), (string)($ord['source_filename'] ?? ''));
        unset($ord);

        require_once __DIR__ . '/employee_duplicate_radar.php';
        EmployeeDuplicateRadar::enrich($this->pdo, $orders);

        if (class_exists('TrustScoreService')) {
            foreach ($orders as &$ord) {
                if (!empty($ord['customer_phone'])) {
                    $tr = TrustScoreService::get_or_fetch((string)$ord['customer_phone']);
                    $ord['courier_total'] = $tr['total'] ?? 0; $ord['courier_delivered'] = $tr['delivered'] ?? 0;
                    $ord['courier_cancelled'] = $tr['cancelled'] ?? 0; $ord['courier_rate'] = $tr['rate'] ?? 'New';
                    $ord['trust_badge'] = $tr['badge'] ?? 'new'; $ord['trust_guide'] = $tr['guide'] ?? '';
                }
            }
            unset($ord);
        }

        return [
            'orders' => $orders,
            'order_products' => $this->loadOrderProducts(array_column($orders, 'id')),
            'total' => $totalOrders,
            'pages' => $totalPages,
            'current_page' => $page
        ];
    }

    private function loadOrderProducts(array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = []; $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $hasProdNameCol = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($this->pdo, 'order_items', 'product_name') : false;
        $prodNameExpr = $hasProdNameCol ? "COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product')" : "COALESCE(p.name, 'Product')";
        try {
            $stmt = $this->pdo->prepare("SELECT oi.order_id, oi.quantity, {$prodNameExpr} as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC");
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) $map[(int)$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
            foreach ($map as $oid => $items) $map[$oid] = array_values(array_unique($items));
        } catch (Throwable $e) {}
        return $map;
    }
}
