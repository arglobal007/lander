<?php
declare(strict_types=1);

/**
 * Employee Lead & Half-Order Recovery Service
 * Scoped retrieval, WhatsApp follow-up, and 1-click conversion of dropped checkout leads.
 * Strictly Rule 3 Compliant (< 250 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../includes/services/abandoned_cart_service.php';

class EmployeeLeadRecoveryService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private bool $isOwnerOrAdmin = false;
    private array $assignedPages = [];

    public function __construct(PDO $pdo, int $employeeId, ?int $tenantId = null)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        AbandonedCartService::ensureSchema($pdo);
        $this->loadTenant($tenantId);
        $this->resolveOwnerOrAdminStatus();
        $this->loadAssignedLandingPages();
    }

    private function loadTenant(?int $tenantId): void
    {
        if ($tenantId !== null && $tenantId > 0) {
            $this->tenantId = $tenantId;
            return;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) { $this->tenantId = $t; return; }
        }
        if (!empty($_SESSION['active_tenant_id'])) {
            $this->tenantId = (int)$_SESSION['active_tenant_id'];
            return;
        }
        try {
            $stmt = $this->pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
            $stmt->execute([$this->employeeId]);
            $t = (int)$stmt->fetchColumn();
            $this->tenantId = $t > 0 ? $t : 1;
        } catch (Throwable $e) { $this->tenantId = 1; }
    }

    private function resolveOwnerOrAdminStatus(): void
    {
        if (empty($_SESSION['admin_impersonating']) && ((function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) || !empty($_SESSION['is_admin']))) {
            $this->isOwnerOrAdmin = true;
            return;
        }
        try {
            $stmt = $this->pdo->prepare("SELECT e.name, er.role_key, e.role_id FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = ? LIMIT 1");
            $stmt->execute([$this->employeeId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $rk = strtolower(trim((string)($row['role_key'] ?? '')));
                $rid = (int)($row['role_id'] ?? 0);
                $this->isOwnerOrAdmin = ($rid === 99 || in_array($rk, ['owner', 'business_owner', 'super_admin', 'admin', 'manager'], true));
            }
        } catch (Throwable $e) { $this->isOwnerOrAdmin = false; }
    }

    private function loadAssignedLandingPages(): void
    {
        $this->assignedPages = [];
        try {
            $tCond = ($this->tenantId === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . $this->tenantId;
            if ($this->isOwnerOrAdmin) {
                $stmt = $this->pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_pages lp WHERE {$tCond} ORDER BY title ASC");
                $stmt->execute();
            } else {
                $stmt = $this->pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND {$tCond} ORDER BY title ASC");
                $stmt->execute(['emp_id' => $this->employeeId]);
            }
            $this->assignedPages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}
    }

    public function getAssignedPages(): array
    {
        return $this->assignedPages;
    }

    private function buildScopeWhere(array &$params): string
    {
        $tCond = ($this->tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = ' . $this->tenantId;
        if ($this->isOwnerOrAdmin) {
            return $tCond;
        }
        $params['direct_emp_id'] = $this->employeeId;
        $directSql = "assigned_employee_id = :direct_emp_id";
        if (empty($this->assignedPages)) {
            return "{$tCond} AND {$directSql}";
        }
        $orParts = [];
        foreach ($this->assignedPages as $idx => $p) {
            $fn = trim((string)($p['filename'] ?? ''));
            $pid = (int)($p['id'] ?? 0);
            if ($fn !== '') {
                $base = preg_replace('/\.php$/i', '', basename($fn));
                $paramKey = "page_fn_" . $idx;
                $orParts[] = "source_url LIKE :{$paramKey}";
                $params[$paramKey] = "%{$base}%";
            }
            if ($pid > 0) {
                $paramIdKey = "page_id_" . $idx;
                $orParts[] = "source_url LIKE :{$paramIdKey}";
                $params[$paramIdKey] = "%lp=" . $pid . "%";
            }
        }
        if (empty($orParts)) {
            return "{$tCond} AND {$directSql}";
        }
        $pageScope = "(" . implode(' OR ', $orParts) . ") AND (assigned_employee_id IS NULL OR assigned_employee_id = 0)";
        return "{$tCond} AND ({$directSql} OR ({$pageScope}))";
    }

    public function getPendingCount(): int
    {
        try {
            $params = [];
            $scope = $this->buildScopeWhere($params);
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `abandoned_checkouts` WHERE {$scope} AND `recovery_status` = 'abandoned'");
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) { return 0; }
    }

    public function getCounts(): array
    {
        try {
            $this->throttledGhostSync();
            $params = [];
            $scope = $this->buildScopeWhere($params);
            $stmt = $this->pdo->prepare("SELECT 
                COUNT(CASE WHEN recovery_status = 'abandoned' THEN 1 END) as abandoned_count,
                COUNT(CASE WHEN recovery_status = 'contacted' THEN 1 END) as contacted_count,
                COUNT(CASE WHEN recovery_status = 'recovered' THEN 1 END) as recovered_count,
                COUNT(CASE WHEN assigned_employee_id > 0 AND recovery_status IN ('abandoned', 'contacted') THEN 1 END) as admin_task_count,
                COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN recovery_status = 'abandoned' THEN cart_total ELSE 0 END), 0) as recoverable_val,
                COALESCE(SUM(CASE WHEN recovery_status = 'recovered' THEN cart_total ELSE 0 END), 0) as recovered_val
                FROM `abandoned_checkouts` WHERE {$scope}");
            $stmt->execute($params);
            $r = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'abandoned'   => (int)($r['abandoned_count'] ?? 0),
                'contacted'   => (int)($r['contacted_count'] ?? 0),
                'recovered'   => (int)($r['recovered_count'] ?? 0),
                'admin_tasks' => (int)($r['admin_task_count'] ?? 0),
                'total'       => (int)($r['total_count'] ?? 0),
                'recoverable_val' => (float)($r['recoverable_val'] ?? 0.0),
                'recovered_val'   => (float)($r['recovered_val'] ?? 0.0)
            ];
        } catch (Throwable $e) {
            return ['abandoned' => 0, 'contacted' => 0, 'recovered' => 0, 'admin_tasks' => 0, 'total' => 0, 'recoverable_val' => 0.0, 'recovered_val' => 0.0];
        }
    }

    private function throttledGhostSync(): void
    {
        try {
            require_once __DIR__ . '/../../../includes/services/fast_transient_cache.php';
            $pdo = $this->pdo;
            $tid = $this->tenantId;
            FastTransientCache::remember("abandoned_ghost_sync_t{$tid}", 30, static function () use ($pdo, $tid) {
                AbandonedCartTaskHelper::syncGhostOrders($pdo, $tid, false);
                return true;
            });
        } catch (Throwable) {}
    }

    public function getAbandonedCarts(string $status = 'all', string $search = '', int $limit = 100): array
    {
        try {
            $this->throttledGhostSync();
            $params = [];
            $scope = $this->buildScopeWhere($params);
            $sql = "SELECT * FROM `abandoned_checkouts` WHERE {$scope}";

            if ($status === 'admin_tasks') {
                $sql .= " AND `assigned_employee_id` > 0 AND `recovery_status` IN ('abandoned', 'contacted')";
            } elseif ($status !== 'all' && in_array($status, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) {
                $sql .= " AND `recovery_status` = :st";
                $params['st'] = $status;
            }
            if ($search !== '') {
                $sql .= " AND (`customer_name` LIKE :q1 OR `customer_phone` LIKE :q2 OR `product_name` LIKE :q3)";
                $params['q1'] = "%{$search}%";
                $params['q2'] = "%{$search}%";
                $params['q3'] = "%{$search}%";
            }
            $limitSafe = min(500, max(10, $limit));
            $sql .= " ORDER BY CASE WHEN `assigned_employee_id` = " . (int)$this->employeeId . " THEN 0 ELSE 1 END ASC, `updated_at` DESC LIMIT {$limitSafe}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $carts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($carts as &$c) {
                $rawPhone = preg_replace('/\D+/', '', (string)$c['customer_phone']);
                $waPhone = str_starts_with($rawPhone, '880') ? $rawPhone : (str_starts_with($rawPhone, '0') ? ('88' . $rawPhone) : ('880' . $rawPhone));
                $pitch = AbandonedCartService::buildRecoveryPitch($c);
                $c['clean_phone'] = $rawPhone;
                $c['wa_url'] = "https://wa.me/{$waPhone}?text=" . rawurlencode($pitch);
                $c['pitch_text'] = $pitch;
                $c['is_admin_task'] = ((int)($c['assigned_employee_id'] ?? 0) > 0);
                $c['time_ago'] = function_exists('timeAgo') ? timeAgo($c['updated_at']) : date('d M h:i A', strtotime($c['updated_at']));
            }
            unset($c);
            return $carts;
        } catch (Throwable $e) {
            error_log('[EmployeeLeadRecoveryService::getAbandonedCarts] ' . $e->getMessage());
            return [];
        }
    }

    public function logOutcome(int $cartId, string $outcome): bool
    {
        if ($cartId <= 0) return false;
        $allowed = ['no_answer', 'call_later', 'wrong_number', 'not_interested', 'contacted'];
        if (!in_array($outcome, $allowed, true)) return false;

        $params = ['cid' => $cartId];
        $scope = $this->buildScopeWhere($params);
        $newStatus = in_array($outcome, ['wrong_number', 'not_interested'], true) ? 'dismissed' : 'contacted';

        $sql = "UPDATE `abandoned_checkouts`
                SET `recovery_status` = :st,
                    `follow_up_outcome` = :outc,
                    `contacted_at` = COALESCE(`contacted_at`, NOW()),
                    `last_called_at` = NOW(),
                    `recovery_attempts` = `recovery_attempts` + 1
                WHERE `id` = :cid AND {$scope}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($params, ['st' => $newStatus, 'outc' => $outcome]));
        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            require_once __DIR__ . '/../../../includes/services/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$this->tenantId}");
        }
        return $ok;
    }

    public function markContacted(int $cartId): bool
    {
        return $this->logOutcome($cartId, 'contacted');
    }

    public function convertToOrder(int $cartId, string $employeeName = 'Employee'): array
    {
        $res = AbandonedCartService::convertToOrder($this->pdo, $cartId, $this->tenantId, $employeeName, $this->employeeId);
        if (!empty($res['success']) && !empty($res['order_id'])) {
            $orderId = (int)$res['order_id'];
            try {
                $empInfo = $this->pdo->prepare("SELECT e.branch_id, bb.branch_code FROM employees e LEFT JOIN business_branches bb ON bb.id = e.branch_id WHERE e.id = ? LIMIT 1");
                $empInfo->execute([$this->employeeId]);
                $eb = $empInfo->fetch(PDO::FETCH_ASSOC) ?: [];
                $bId = !empty($eb['branch_id']) ? (int)$eb['branch_id'] : null;
                $bCode = trim((string)($eb['branch_code'] ?? '')) ?: null;

                $up = $this->pdo->prepare("UPDATE `orders` SET `assigned_employee_id` = ?, `confirmed_by_employee_id` = ?, `branch_id` = COALESCE(?, `branch_id`), `branch_code` = COALESCE(?, `branch_code`) WHERE `id` = ?");
                $up->execute([$this->employeeId, $this->employeeId, $bId, $bCode, $orderId]);
                $this->pdo->prepare("UPDATE `abandoned_checkouts` SET `follow_up_outcome` = 'emp_converted', `last_called_at` = NOW() WHERE `id` = ?")->execute([$cartId]);

                require_once dirname(__DIR__, 3) . '/admin/includes/services/orders/order_assignment_service.php';
                OrderAssignmentService::assignOrder($this->pdo, $orderId, $this->employeeId, $this->employeeId);
            } catch (Throwable $e) {
                error_log('[EmployeeLeadRecoveryService::assignOrder] ' . $e->getMessage());
            }
        }
        return $res;
    }
}
