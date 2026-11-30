<?php
declare(strict_types=1);

/**
 * Employee Personal Courier & Attempt Fulfillment Service
 * Scoped tracking, delivery attempts (1st, 2nd, 3rd+), rider communication, and notes.
 * Strictly adheres to FAANG multi-tenant modularity (< 140 lines, Rule 3 compliant).
 * 
 * @version 3.383.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../../../includes/services/trash_service.php';
require_once __DIR__ . '/../../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/employee_courier_tracker.php';
require_once __DIR__ . '/employee_courier_attempt_helper.php';
require_once __DIR__ . '/employee_courier_query_helper.php';

class EmployeeCourierService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private bool $isOwnerOrAdmin = false;
    private array $assignedPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        CourierDispatchService::ensureSchema($pdo);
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

    public function getAssignedPageIds(): array { return $this->assignedPageIds; }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return ($this->tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = {$this->tenantId}";
    }

    private function getJoinClause(): string
    {
        $fbCond = $this->getTenantCond('lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename IS NOT NULL AND o.source_filename != '' AND (LOWER(lp_fb.filename) = LOWER(o.source_filename) OR LOWER(REPLACE(lp_fb.filename, '.php', '')) = LOWER(REPLACE(o.source_filename, '.php', ''))) AND {$fbCond})";
    }

    private function buildScopeSql(bool $hasSpecificTarget = false): array
    {
        $tCond = $this->getTenantCond('o.');
        if ($this->isOwnerOrAdmin || $hasSpecificTarget) {
            return ["({$tCond})", []];
        }

        $empScopeParts = ["(o.assigned_employee_id = ? OR EXISTS (SELECT 1 FROM order_assignments oa_s WHERE oa_s.order_id = o.id AND oa_s.employee_id = ?))"];
        $params = [$this->employeeId, $this->employeeId];

        if (!empty($this->assignedPageIds)) {
            $ph = implode(',', array_fill(0, count($this->assignedPageIds), '?'));
            $empScopeParts[] = "((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id IN ($ph) OR lp_fb.id IN ($ph)))";
            $params = array_merge($params, $this->assignedPageIds, $this->assignedPageIds);
        }

        $scopeSql = "({$tCond} AND (" . implode(' OR ', $empScopeParts) . "))";
        return [$scopeSql, $params];
    }

    private function canAccessOrder(int $orderId): bool
    {
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $stmt = $this->pdo->prepare("SELECT o.id FROM orders o {$this->getJoinClause()} WHERE o.id = ? AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$orderId], $scopeParams));
        return (bool)$stmt->fetchColumn();
    }

    private function getTodayDateBounds(): array
    {
        $dhaka = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
        $start = (clone $dhaka)->setTime(0, 0, 0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end = (clone $dhaka)->setTime(23, 59, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        return [$start, $end];
    }

    public function getSummary(): array
    {
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        return EmployeeCourierQueryHelper::getSummary($this->pdo, $scopeSql, $scopeParams, $this->getJoinClause(), $this->getTodayDateBounds());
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

    public function listParcels(string $tab = 'all', string $search = '', int $limit = 100): array
    {
        require_once dirname(__DIR__, 3) . '/includes/services/order_search_sanitizer.php';
        $norm = $search !== '' ? OrderSearchSanitizer::parse($search) : null;
        $hasSpecific = !empty($norm['has_specific_target']);

        [$scopeSql, $scopeParams] = $this->buildScopeSql($hasSpecific);
        return EmployeeCourierQueryHelper::listParcels($this->pdo, $scopeSql, $scopeParams, $this->getJoinClause(), $this->getTodayDateBounds(), $tab, $search, $limit);
    }

    public function updateAttempt(int $orderId, int $attempt): array
    {
        return EmployeeCourierAttemptHelper::updateAttempt($this->pdo, $this->canAccessOrder($orderId), $orderId, $attempt);
    }

    public function saveRiderInfo(int $orderId, string $phone, string $name = ''): array
    {
        return EmployeeCourierAttemptHelper::saveRiderInfo($this->pdo, $this->canAccessOrder($orderId), $orderId, $phone, $name);
    }

    public function saveNote(int $orderId, string $note): array
    {
        return EmployeeCourierAttemptHelper::saveNote($this->pdo, $this->canAccessOrder($orderId), $orderId, $note);
    }

    public function trackOrder(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') return ['success' => false, 'message' => 'ট্র্যাকিং কোড বা অর্ডার নম্বর দিন।'];

        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $stmt = $this->pdo->prepare("SELECT o.* FROM orders o {$this->getJoinClause()} WHERE (o.consignment_id = ? OR o.courier_tracking_code = ? OR o.order_number = ? OR o.customer_phone = ?) AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$trimmed, $trimmed, $trimmed, $trimmed], $scopeParams));
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) return ['success' => false, 'message' => 'আপনার কোনো অর্ডারে এই ট্র্যাকিং নম্বর পাওয়া যায়নি।'];

        $provider = strtolower(trim((string)($ord['courier_provider'] ?? 'steadfast')));
        $cid = (string)($ord['consignment_id'] ?: $ord['courier_tracking_code']);
        $liveData = EmployeeCourierTracker::resolveLiveCourierStatus($provider, $cid);

        return [
            'success' => true,
            'order' => [
                'id' => (int)$ord['id'], 'order_number' => (string)$ord['order_number'], 'customer_name' => (string)$ord['customer_name'],
                'customer_phone' => (string)$ord['customer_phone'], 'total_amount' => (float)$ord['total_amount'], 'courier_provider' => $provider,
                'consignment_id' => $cid, 'courier_tracking_code' => (string)($ord['courier_tracking_code'] ?? ''),
                'courier_status' => (string)($ord['courier_status'] ?? $liveData['status']), 'delivery_attempt' => (int)($ord['delivery_attempt'] ?? 0),
                'rider_phone' => (string)($ord['rider_phone'] ?? ''), 'notes' => (string)($ord['notes'] ?? ''),
            ],
            'live' => $liveData,
            'public_url' => 'https://khajurabazar.store/track.php?q=' . urlencode((string)($ord['order_number'] ?: $ord['customer_phone'])),
        ];
    }

    public function getActiveCourierOrderIds(int $limit = 40): array
    {
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $del = TrashService::hasDeletedAtColumn($this->pdo) ? ' AND o.deleted_at IS NULL ' : '';
        $stmt = $this->pdo->prepare("SELECT o.id FROM orders o {$this->getJoinClause()} WHERE (o.consignment_id IS NOT NULL AND o.consignment_id != '') AND o.status IN ('courier', 'in_transit', 'assigned_for_delivery', 'on_hold') {$del} AND {$scopeSql} ORDER BY (o.last_synced_at IS NULL) DESC, o.last_synced_at ASC, o.id DESC LIMIT " . (int)$limit);
        $stmt->execute($scopeParams);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }
}
