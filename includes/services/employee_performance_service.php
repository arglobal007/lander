<?php
declare(strict_types=1);

/**
 * Employee Performance & Daily Gamification Service
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (Strictly < 230 lines).
 *
 * @version 2.0.0
 */
require_once __DIR__ . '/employee_performance_schema.php';
require_once __DIR__ . '/employee_leaderboard_service.php';

class EmployeePerformanceService
{
    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function resolveTenantId(PDO $pdo, int $employeeId = 0, ?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if ($employeeId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT tenant_id FROM employees WHERE id = ? LIMIT 1");
                $stmt->execute([$employeeId]);
                $tid = (int)$stmt->fetchColumn();
                if ($tid > 0) return $tid;
            } catch (Throwable $e) {}
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $tid = (int)baby_katha_current_tenant_id();
            if ($tid > 0) return $tid;
        }
        return 1;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        EmployeePerformanceSchema::ensureSchema($pdo);
    }

    public static function setDailyTarget(PDO $pdo, int $employeeId, int $targetCount, ?int $tenantId = null, ?string $date = null): bool
    {
        if ($employeeId <= 0 || $targetCount <= 0) return false;
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("INSERT INTO employee_daily_targets (tenant_id, employee_id, target_date, target_count) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE target_count = VALUES(target_count), tenant_id = VALUES(tenant_id)");
            return $stmt->execute([self::resolveTenantId($pdo, $employeeId, $tenantId), $employeeId, $date ?: date('Y-m-d'), $targetCount]);
        } catch (Throwable $e) {
            error_log('[EmployeePerformanceService::setDailyTarget] ' . $e->getMessage());
            return false;
        }
    }

    public static function recordConfirmation(PDO $pdo, int $orderId, int $employeeId, ?int $tenantId = null): bool
    {
        if ($orderId <= 0 || $employeeId <= 0) return false;
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveTenantId($pdo, $employeeId, $tenantId));
        try {
            $stmt = $pdo->prepare("UPDATE `orders` SET `confirmed_by_employee_id` = :emp_id, `confirmed_at` = COALESCE(`confirmed_at`, NOW()), `assigned_employee_id` = COALESCE(`assigned_employee_id`, :emp_id2) WHERE `id` = :order_id AND {$tCond}");
            $stmt->execute(['emp_id' => $employeeId, 'emp_id2' => $employeeId, 'order_id' => $orderId]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('[EmployeePerformanceService::recordConfirmation] ' . $e->getMessage());
            return false;
        }
    }

    public static function getMyDailyMetrics(PDO $pdo, int $employeeId, array $assignedPageIds = [], ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($pdo, $employeeId, $tenantId);
        $tCond = self::getTenantClause('', $tid);
        $oTCond = self::getTenantClause('o', $tid);

        $defaultTarget = 50;
        try {
            $stmt = $pdo->prepare("SELECT target_count FROM employee_daily_targets WHERE employee_id = ? AND target_date = CURDATE() AND {$tCond} LIMIT 1");
            $stmt->execute([$employeeId]);
            $custom = $stmt->fetchColumn();
            if ($custom !== false && (int)$custom > 0) $defaultTarget = (int)$custom;
        } catch (Throwable $e) {}

        $isOwnerOrAdmin = false;
        if ($employeeId > 0) {
            try {
                $rStmt = $pdo->prepare("SELECT e.role_id, er.role_key FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = ? LIMIT 1");
                $rStmt->execute([$employeeId]);
                $rRow = $rStmt->fetch(PDO::FETCH_ASSOC);
                if ($rRow) {
                    $rk = strtolower(trim((string)($rRow['role_key'] ?? '')));
                    $rid = (int)($rRow['role_id'] ?? 0);
                    if ($rid === 99 || in_array($rk, ['owner', 'business_owner', 'super_admin'], true)) {
                        $isOwnerOrAdmin = true;
                    }
                }
            } catch (Throwable $e) {}
        }

        $confirmedCount = 0; $pendingCount = 0; $onHoldCount = 0; $nextUrgentOrder = null;
        try {
            $dupFilter = " AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";

            if ($isOwnerOrAdmin) {
                $confSql = "SELECT COUNT(DISTINCT o.id) FROM orders o WHERE {$oTCond}
                            AND LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered')
                            AND DATE(COALESCE(o.confirmed_at, o.order_date)) = CURDATE(){$dupFilter}";
                $stmt = $pdo->prepare($confSql);
                $stmt->execute();
                $confirmedCount = (int)$stmt->fetchColumn();

                $backlogSql = "SELECT LOWER(o.status) as st, COUNT(DISTINCT o.id) as cnt FROM orders o WHERE {$oTCond}
                               AND LOWER(o.status) IN ('new', 'pending', 'on_hold', 'hold'){$dupFilter}
                               GROUP BY LOWER(o.status)";
                $stmt = $pdo->prepare($backlogSql);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $st = strtolower($row['st'] ?? ''); $c = (int)$row['cnt'];
                    if ($st === 'new' || $st === 'pending') $pendingCount += $c;
                    elseif ($st === 'on_hold' || $st === 'hold') $onHoldCount += $c;
                }

                $urgentSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.order_date
                              FROM orders o WHERE {$oTCond} AND LOWER(o.status) IN ('new', 'pending'){$dupFilter}
                              ORDER BY o.order_date ASC, o.id ASC LIMIT 1";
                $stmt = $pdo->prepare($urgentSql);
                $stmt->execute();
                $urgent = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $pageScopeSql = ''; $pageScopeParams = [];
                if (!empty($assignedPageIds)) {
                    $ph = implode(',', array_fill(0, count($assignedPageIds), '?'));
                    $pageScopeSql = " OR ((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND o.source_landing_page_id IN ({$ph}))";
                    $pageScopeParams = array_values(array_map('intval', $assignedPageIds));
                }

                $confSql = "SELECT COUNT(DISTINCT o.id) FROM orders o WHERE {$oTCond}
                            AND (o.confirmed_by_employee_id = ? OR (o.confirmed_by_employee_id IS NULL AND (o.assigned_employee_id = ?{$pageScopeSql})))
                            AND LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered')
                            AND DATE(COALESCE(o.confirmed_at, o.order_date)) = CURDATE(){$dupFilter}";
                $stmt = $pdo->prepare($confSql);
                $stmt->execute(array_merge([$employeeId, $employeeId], $pageScopeParams));
                $confirmedCount = (int)$stmt->fetchColumn();

                $backlogSql = "SELECT LOWER(o.status) as st, COUNT(DISTINCT o.id) as cnt FROM orders o WHERE {$oTCond}
                               AND (o.assigned_employee_id = ?{$pageScopeSql}) AND LOWER(o.status) IN ('new', 'pending', 'on_hold', 'hold'){$dupFilter}
                               GROUP BY LOWER(o.status)";
                $stmt = $pdo->prepare($backlogSql);
                $stmt->execute(array_merge([$employeeId], $pageScopeParams));
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $st = strtolower($row['st'] ?? ''); $c = (int)$row['cnt'];
                    if ($st === 'new' || $st === 'pending') $pendingCount += $c;
                    elseif ($st === 'on_hold' || $st === 'hold') $onHoldCount += $c;
                }

                $urgentSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.order_date
                              FROM orders o WHERE {$oTCond} AND (o.assigned_employee_id = ?{$pageScopeSql}) AND LOWER(o.status) IN ('new', 'pending'){$dupFilter}
                              ORDER BY o.order_date ASC, o.id ASC LIMIT 1";
                $stmt = $pdo->prepare($urgentSql);
                $stmt->execute(array_merge([$employeeId], $pageScopeParams));
                $urgent = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            if ($urgent) {
                $nextUrgentOrder = [
                    'id' => (int)$urgent['id'], 'order_number' => (string)$urgent['order_number'], 'customer_name' => (string)$urgent['customer_name'],
                    'customer_phone' => (string)$urgent['customer_phone'], 'total_amount' => (float)$urgent['total_amount'], 'order_date' => (string)$urgent['order_date'],
                ];
            }
        } catch (Throwable $e) { error_log('[EmployeePerformanceService::getMyDailyMetrics] ' . $e->getMessage()); }

        $pct = min(100, (int)round(($confirmedCount / max(1, $defaultTarget)) * 100));
        [$tier, $tierLabel, $badgeClass] = match (true) {
            $confirmedCount >= 50 || $pct >= 100 => ['platinum', '💎 প্লাটিনাম স্টার', 'bg-cyan-100 text-cyan-800 border-cyan-300 animate-pulse'],
            $confirmedCount >= 35 || $pct >= 70  => ['gold', '🥇 গোল্ড পারফর্মার', 'bg-yellow-100 text-yellow-800 border-yellow-300'],
            $confirmedCount >= 20 || $pct >= 40  => ['silver', '🥈 সিলভার মেম্বার', 'bg-slate-200 text-slate-800 border-slate-300'],
            default                              => ['bronze', '🥉 ব্রোঞ্জ স্তর', 'bg-amber-100 text-amber-800 border-amber-300'],
        };

        return [
            'tenant_id' => $tid, 'target_count' => $defaultTarget, 'today_confirmed' => $confirmedCount,
            'target_percentage' => $pct, 'remaining_count' => max(0, $defaultTarget - $confirmedCount),
            'today_pending' => $pendingCount, 'today_on_hold' => $onHoldCount, 'tier' => $tier,
            'tier_label' => $tierLabel, 'badge_class' => $badgeClass, 'next_urgent_order' => $nextUrgentOrder,
        ];
    }

    public static function getLeaderboard(PDO $pdo, int $limit = 5, ?int $tenantId = null): array
    {
        return EmployeeLeaderboardService::getLeaderboard($pdo, $limit, $tenantId);
    }

    public static function getPerformancePayload(PDO $pdo, int $employeeId, array $assignedPageIds = [], ?int $tenantId = null): array
    {
        $tid = self::resolveTenantId($pdo, $employeeId, $tenantId);
        return [
            'success' => true, 'metrics' => self::getMyDailyMetrics($pdo, $employeeId, $assignedPageIds, $tid),
            'leaderboard' => self::getLeaderboard($pdo, 5, $tid), 'server_time' => date('h:i A'),
        ];
    }
}
