<?php
declare(strict_types=1);

/**
 * Sector 4: Employee Daily Desk & Live Payout Ledger Service
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (< 190 lines safe buffer)
 * 
 * @version 3.361.0
 */

class DailyDeskService
{
    private static bool $schemaChecked = false;

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tid = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tid === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tid;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        require_once __DIR__ . '/daily_desk_schema.php';
        DailyDeskSchema::ensure($pdo);
    }

    public static function syncTodayCases(PDO $pdo, int $tenantId = 1): void
    {
        self::ensureSchema($pdo);
        try {
            $oTCond = self::getTenantClause('o', $tenantId);
            $cTCond = self::getTenantClause('c', $tenantId);
            $dhakaToday = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
            $sql = "INSERT INTO daily_desk_cases (tenant_id, order_id, case_date, kind, status)
                    SELECT {$tenantId}, o.id, {$dhakaToday}, IF(LOWER(o.status) = 'returned', 'return', IF(LOWER(o.status) = 'on_hold', 'on_hold', 'cancel')), 'open'
                    FROM orders o WHERE {$oTCond} AND LOWER(o.status) IN ('canceled', 'cancelled', 'returned', 'on_hold')
                      AND (DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = {$dhakaToday} OR DATE(CONVERT_TZ(COALESCE(o.dispatched_at, o.order_date), '+00:00', '+06:00')) >= DATE_SUB({$dhakaToday}, INTERVAL 2 DAY))
                      AND NOT EXISTS (SELECT 1 FROM daily_desk_cases c WHERE c.order_id = o.id AND {$cTCond}) LIMIT 200";
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log('[DailyDeskService::syncTodayCases] ' . $e->getMessage());
        }
    }

    public static function getKpis(PDO $pdo, int $tenantId = 1, ?int $employeeId = null): array
    {
        self::ensureSchema($pdo);
        self::syncTodayCases($pdo, $tenantId);

        $tCond = self::getTenantClause('', $tenantId);
        $empClause = ($employeeId !== null && $employeeId > 0) ? " AND assigned_employee_id = " . (int)$employeeId : "";
        $kpis = ['today_total' => 0, 'today_open' => 0, 'today_resolved' => 0, 'backlog_count' => 0, 'my_earnings' => 0.0, 'pending_payout' => 0.0];

        try {
            $dhakaToday = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
            $r = $pdo->query("SELECT SUM(CASE WHEN case_date = {$dhakaToday} THEN 1 ELSE 0 END) AS today_cnt, SUM(CASE WHEN case_date = {$dhakaToday} AND status = 'open' THEN 1 ELSE 0 END) AS open_cnt, SUM(CASE WHEN case_date = {$dhakaToday} AND status = 'resolved' THEN 1 ELSE 0 END) AS resolved_cnt, SUM(CASE WHEN case_date < {$dhakaToday} AND status = 'open' THEN 1 ELSE 0 END) AS backlog_cnt FROM daily_desk_cases WHERE {$tCond} {$empClause}")->fetch(PDO::FETCH_ASSOC) ?: [];
            $kpis['today_total'] = (int)($r['today_cnt'] ?? 0);
            $kpis['today_open'] = (int)($r['open_cnt'] ?? 0);
            $kpis['today_resolved'] = (int)($r['resolved_cnt'] ?? 0);
            $kpis['backlog_count'] = (int)($r['backlog_cnt'] ?? 0);

            if ($employeeId !== null && $employeeId > 0) {
                $pr = $pdo->query("SELECT SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) AS approved_amt, SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) AS pending_amt FROM employee_payout_ledger WHERE {$tCond} AND employee_id = {$employeeId}")->fetch(PDO::FETCH_ASSOC) ?: [];
                $kpis['my_earnings'] = (float)($pr['approved_amt'] ?? 0.0);
                $kpis['pending_payout'] = (float)($pr['pending_amt'] ?? 0.0);
            }
        } catch (Throwable $e) {
            error_log('[DailyDeskService::getKpis] ' . $e->getMessage());
        }
        return $kpis;
    }

    public static function listCases(PDO $pdo, int $tenantId = 1, array $filters = []): array
    {
        self::ensureSchema($pdo);
        $scope = trim((string)($filters['scope'] ?? 'today'));
        $kind = trim((string)($filters['kind'] ?? 'all'));
        $status = trim((string)($filters['status'] ?? 'all'));
        $empId = isset($filters['employee_id']) && $filters['employee_id'] !== 'all' && $filters['employee_id'] !== '' ? (int)$filters['employee_id'] : null;
        $search = trim((string)($filters['search'] ?? ''));

        $where = [self::getTenantClause('c', $tenantId), self::getTenantClause('o', $tenantId)];
        $params = [];

        $dhakaToday = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
        if ($scope === 'today') $where[] = "c.case_date = {$dhakaToday}";
        elseif ($scope === 'backlog') $where[] = "c.case_date < {$dhakaToday} AND c.status = 'open'";

        if ($kind !== '' && $kind !== 'all') { $where[] = "c.kind = :kind"; $params['kind'] = $kind; }
        if ($status !== '' && $status !== 'all') { $where[] = "c.status = :status"; $params['status'] = $status; }
        if ($empId !== null && $empId > 0) { $where[] = "(c.assigned_employee_id = :emp_id OR c.assigned_employee_id IS NULL)"; $params['emp_id'] = $empId; }
        if ($search !== '') {
            $where[] = "(o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_phone LIKE :q3)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
        }

        $sql = "SELECT c.*, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.total_amount, o.order_date, o.status AS order_current_status, GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Item'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary FROM daily_desk_cases c JOIN orders o ON o.id = c.order_id LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id WHERE " . implode(' AND ', $where) . " GROUP BY c.id ORDER BY c.status ASC, c.id DESC LIMIT 150";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[DailyDeskService::listCases] ' . $e->getMessage());
            return [];
        }
    }

    public static function resolveCase(PDO $pdo, int $tenantId, int $caseId, string $resolution, string $note, string $actorName): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT c.*, o.id AS oid FROM daily_desk_cases c JOIN orders o ON o.id = c.order_id WHERE c.id = ? AND " . self::getTenantClause('c', $tenantId) . " AND " . self::getTenantClause('o', $tenantId) . " LIMIT 1");
        $stmt->execute([$caseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['success' => false, 'message' => 'কেস পাওয়া যায়নি।'];

        $tCond = self::getTenantClause('', $tenantId);
        $pdo->prepare("UPDATE daily_desk_cases SET status = 'resolved', resolution = :res, resolution_note = :note, resolved_by = :actor, resolved_at = NOW() WHERE id = :id AND {$tCond}")
            ->execute(['res' => trim($resolution), 'note' => $note, 'actor' => $actorName, 'id' => $caseId]);

        if (in_array(trim($resolution), ['reconfirmed', 'recovered_discount', 'exchange_arranged'], true)) {
            $pdo->prepare("UPDATE orders SET status = 'processing' WHERE id = ? AND {$tCond}")->execute([$row['oid']]);
        }
        return ['success' => true, 'message' => 'কেস সমাধান সফলভাবে রেকর্ড হয়েছে!'];
    }

    public static function assignCases(PDO $pdo, int $tenantId, array $caseIds, ?int $employeeId, string $employeeName): array
    {
        self::ensureSchema($pdo);
        if (empty($caseIds)) return ['success' => false, 'message' => 'অন্তত একটি কেস নির্বাচন করুন।'];
        $tCond = self::getTenantClause('', $tenantId);
        $ph = implode(',', array_fill(0, count($caseIds), '?'));
        $stmt = $pdo->prepare("UPDATE daily_desk_cases SET assigned_employee_id = ?, assigned_employee_name = ? WHERE id IN ({$ph}) AND {$tCond}");
        $stmt->execute(array_merge([$employeeId ?: null, $employeeName], $caseIds));
        if ($stmt->rowCount() === 0) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস বা কেস পাওয়া যায়নি।'];
        return ['success' => true, 'message' => $stmt->rowCount() . ' টি কেস অ্যাসাইন করা হয়েছে!'];
    }

    public static function getPayoutLedger(PDO $pdo, int $tenantId = 1, ?int $employeeId = null): array
    {
        require_once __DIR__ . '/daily_desk_payout_service.php';
        return DailyDeskPayoutService::getPayoutLedger($pdo, $tenantId, $employeeId);
    }

    public static function addPayout(PDO $pdo, int $tenantId, int $employeeId, string $employeeName, float $amount, string $note, string $actorName): bool
    {
        require_once __DIR__ . '/daily_desk_payout_service.php';
        return DailyDeskPayoutService::addPayout($pdo, $tenantId, $employeeId, $employeeName, $amount, $note, $actorName);
    }
}
