<?php
declare(strict_types=1);

require_once __DIR__ . '/employee_scope_service.php';
require_once __DIR__ . '/employee_order_stats_helper.php';
require_once __DIR__ . '/employee_order_items_loader.php';
require_once __DIR__ . '/employee_order_query_helper.php';

/**
 * Employee Order Service - Strict Per-Employee & Per-Tenant Isolation
 * Uses unified EmployeeScopeService so Dashboard, Orders, Courier & Performance match 100%.
 * Strictly Rule 3 Compliant (< 250 lines)
 * 
 * @version 3.535.0
 */
class EmployeeOrderService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private array $roleFlags = ['is_owner' => false, 'is_partner' => false, 'branch_id' => 0];
    private bool $isOwnerOrAdmin = false;
    private array $assignedPages = [];
    private array $assignedPageIds = [];
    private array $assignedFbPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        require_once dirname(__DIR__, 3) . '/admin/includes/services/orders/order_assignment_service.php';
        OrderAssignmentService::ensureTableExists($this->pdo);
        $this->tenantId = EmployeeScopeService::resolveTenantId($pdo, $employeeId);
        $this->roleFlags = EmployeeScopeService::resolveRoleFlags($pdo, $employeeId);
        $this->isOwnerOrAdmin = !empty($this->roleFlags['is_owner']);

        $asgn = EmployeeScopeService::loadAssignments(
            $pdo,
            $employeeId,
            $this->tenantId,
            $this->isOwnerOrAdmin,
            [self::class, 'cleanTitle']
        );
        $this->assignedPages = $asgn['assigned_pages'];
        $this->assignedPageIds = $asgn['assigned_page_ids'];
        $this->assignedFbPageIds = $asgn['assigned_fb_page_ids'];

        if (!empty($this->assignedPageIds)) {
            require_once dirname(__DIR__, 3) . '/includes/services/landing_order_sync_service.php';
            LandingOrderSyncService::syncOrdersForLandingPages($this->pdo, $this->assignedPageIds, $this->tenantId);
        }
    }

    public function isOwnerOrAdmin(): bool
    {
        return $this->isOwnerOrAdmin;
    }

    public static function cleanTitle(string $raw, string $fallback = ''): string
    {
        if ($raw === '' || str_ends_with(strtolower($raw), '.php') || str_contains($raw, '-') || str_contains($raw, '_')) {
            $c = ucwords(str_replace(['-', '_'], ' ', preg_replace('/\.php$/i', '', $raw !== '' ? $raw : $fallback)));
            return $c !== '' ? $c : 'Assigned Page';
        }
        return $raw !== '' ? $raw : 'Assigned Page';
    }

    public function getAssignedPages(): array { return $this->assignedPages; }
    public function getTenantId(): int { return $this->tenantId; }

    public function getAccessibleOrder(int $orderId, bool $isAdmin = false, bool $allowTenantFallback = false): ?array
    {
        if ($orderId <= 0) return null;
        $join = $this->getJoinClause();
        $titleExpr = "COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), NULLIF(TRIM(lp_fb.filename), ''), NULLIF(TRIM(o.source_filename), ''), 'Assigned Page') as landing_page_title";
        $attrExpr = "COALESCE(emp_asgn.name, '') as assigned_employee_name, COALESCE(emp_asgn.phone, '') as assigned_employee_phone, COALESCE(NULLIF(TRIM(bb_ord.branch_name), ''), '') as branch_name, COALESCE(NULLIF(o.branch_id, 0), emp_asgn.branch_id, 0) as effective_branch_id";
        if (($isAdmin && empty($_SESSION['admin_impersonating'])) || $this->isOwnerOrAdmin) {
            $tCond = ($this->tenantId === 1) ? '1=1' : $this->getTenantCond('o.');
            $stmt = $this->pdo->prepare("SELECT o.*, {$attrExpr}, {$titleExpr} FROM orders o {$join} WHERE o.id = ? AND {$tCond} LIMIT 1");
            $stmt->execute([$orderId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        [$scopeSql, $scopeParams] = $this->buildScopeCondition(0);
        $stmt = $this->pdo->prepare("SELECT o.*, {$attrExpr}, {$titleExpr} FROM orders o {$join} WHERE o.id = ? AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$orderId], $scopeParams));
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($res) return $res;

        if ($allowTenantFallback) {
            $tCond = $this->getTenantCond('o.');
            $stmt = $this->pdo->prepare("SELECT o.*, {$attrExpr}, {$titleExpr} FROM orders o {$join} WHERE o.id = ? AND {$tCond} LIMIT 1");
            $stmt->execute([$orderId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        return null;
    }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return EmployeeScopeService::getTenantCond($this->tenantId, $prefix);
    }

    private function getJoinClause(): string
    {
        return EmployeeScopeService::getJoinClause($this->tenantId);
    }

    private function buildScopeCondition(int $specificPageId = 0, bool $hasSpecificTarget = false): array
    {
        return EmployeeScopeService::buildOrderScope(
            $this->employeeId,
            $this->tenantId,
            $this->roleFlags,
            $this->assignedPageIds,
            $this->assignedFbPageIds,
            $specificPageId,
            $hasSpecificTarget
        );
    }

    public function getTodayUtcRange(): array
    {
        return EmployeeOrderStatsHelper::getTodayUtcRange();
    }

    public function getStats(int $landingPageId = 0): array
    {
        [$scopeSql, $scopeParams] = $this->buildScopeCondition($landingPageId);
        return EmployeeOrderStatsHelper::computeStats($this->pdo, $scopeSql, $scopeParams, $this->getJoinClause());
    }

    public function findCrossTenantOrder(string $searchQuery): ?array
    {
        $finderPath = dirname(__DIR__, 3) . '/admin/includes/services/orders/order_cross_tenant_finder.php';
        if (file_exists($finderPath)) {
            require_once $finderPath;
            return OrderCrossTenantFinder::find($this->pdo, $searchQuery, $this->tenantId);
        }
        return null;
    }

    public function getOrders(array $filters, int $page = 1, int $perPage = 20): array
    {
        $search = trim((string)($filters['search'] ?? ''));
        require_once dirname(__DIR__, 3) . '/includes/services/order_search_sanitizer.php';
        $norm = $search !== '' ? OrderSearchSanitizer::parse($search) : null;
        $hasSpecific = !empty($norm['has_specific_target']);

        [$scopeSql, $scopeParams] = $this->buildScopeCondition((int)($filters['landing_page'] ?? 0), $hasSpecific);
        [$where, $params] = EmployeeOrderQueryHelper::buildFilters($this->pdo, $filters, $scopeSql, $scopeParams, $this->getTodayUtcRange());

        $whereClause = 'WHERE ' . implode(' AND ', $where);
        $join = $this->getJoinClause();

        $countStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM orders o {$join} {$whereClause}");
        $countStmt->execute($params);
        $totalOrders = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($totalOrders / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $ordersSql = "SELECT o.*, COALESCE(emp_asgn.name, '') as assigned_employee_name, COALESCE(emp_asgn.phone, '') as assigned_employee_phone, COALESCE(NULLIF(TRIM(bb_ord.branch_name), ''), '') as branch_name, COALESCE(NULLIF(o.branch_id, 0), emp_asgn.branch_id, 0) as effective_branch_id, COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), NULLIF(TRIM(lp_fb.filename), ''), NULLIF(TRIM(o.source_filename), ''), 'Assigned Page') as landing_page_title FROM orders o {$join} {$whereClause} GROUP BY o.id ORDER BY CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 0 ELSE 1 END ASC, o.order_date DESC LIMIT {$perPage} OFFSET {$offset}";
        $ordersStmt = $this->pdo->prepare($ordersSql);
        $ordersStmt->execute($params);
        $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orders as &$ord) {
            $ord['landing_page_title'] = self::cleanTitle((string)($ord['landing_page_title'] ?? ''), (string)($ord['source_filename'] ?? ''));
            $ord['branch_label'] = EmployeeScopeService::resolveBranchLabel((int)($ord['effective_branch_id'] ?? $ord['branch_id'] ?? 0), (string)($ord['branch_code'] ?? ''), (string)($ord['branch_name'] ?? ''));
        }
        unset($ord);

        require_once __DIR__ . '/employee_duplicate_radar.php';
        EmployeeDuplicateRadar::enrich($this->pdo, $orders);

        if (class_exists('TrustScoreService')) {
            $cleanPhoneMap = [];
            foreach ($orders as $o) {
                $cl = TrustScoreService::normalize_phone($o['customer_phone'] ?? '');
                if (strlen($cl) >= 10) $cleanPhoneMap[$cl] = true;
            }
            $trustCacheMap = [];
            if (!empty($cleanPhoneMap)) {
                $inClean = implode(',', array_fill(0, count($cleanPhoneMap), '?'));
                try {
                    $tcStmt = $this->pdo->prepare("SELECT phone, trust_badge, success_rate, courier_total, courier_delivered, courier_cancelled, trust_guide FROM customer_trust_cache WHERE phone IN ({$inClean})");
                    $tcStmt->execute(array_keys($cleanPhoneMap));
                    foreach ($tcStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $tc) {
                        $trustCacheMap[$tc['phone']] = $tc;
                    }
                } catch (Throwable $e) {}
            }
            foreach ($orders as &$ord) {
                $cl = TrustScoreService::normalize_phone($ord['customer_phone'] ?? '');
                $tc = $trustCacheMap[$cl] ?? null;
                $ord['courier_total'] = (int)($tc['courier_total'] ?? 0);
                $ord['courier_delivered'] = (int)($tc['courier_delivered'] ?? 0);
                $ord['courier_cancelled'] = (int)($tc['courier_cancelled'] ?? 0);
                $ord['courier_rate'] = !empty($tc) ? ($tc['success_rate'] . '%') : 'New';
                $ord['trust_badge'] = $tc['trust_badge'] ?? 'new';
                $ord['trust_guide'] = $tc['trust_guide'] ?? '';
            }
            unset($ord);
        }

        return ['orders' => $orders, 'order_products' => EmployeeOrderItemsLoader::load($this->pdo, array_column($orders, 'id')), 'total' => $totalOrders, 'pages' => $totalPages, 'current_page' => $page];
    }
}
