<?php
declare(strict_types=1);

/**
 * Enterprise Daily Ad Spend & Order Hishab Matrix Service
 * Cross-aggregates daily operator USD/BDT ad spend with daily placed orders & CPO.
 * Strictly < 230 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/fast_transient_cache.php';
require_once __DIR__ . '/marketing_roi_service.php';

class DailyHishabService
{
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
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function getFilterOptions(PDO $pdo, ?int $partnerId = null, ?int $branchId = null, ?int $tenantId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('e', $tid);
        MarketingRoiService::ensureSchema($pdo);

        if ($partnerId !== null && $partnerId > 0) {
            $pId = (int)$partnerId;
            $bId = (int)($branchId ?? 0);
            $empSql = "SELECT id, name, branch_id FROM employees e 
                       WHERE {$tCond} AND (e.id = {$pId} OR e.parent_employee_id = {$pId}" . ($bId > 0 ? " OR e.branch_id = {$bId}" : "") . ") 
                       ORDER BY e.id ASC";
            $employees = $pdo->query($empSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $bCond = self::getTenantClause('', $tid);
            $bSql = ($bId > 0)
                ? "SELECT id, branch_name, branch_code FROM business_branches WHERE {$bCond} AND id = {$bId} LIMIT 1"
                : "SELECT id, branch_name, branch_code FROM business_branches WHERE {$bCond} AND is_active = 1";
            $branches = $pdo->query($bSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } else {
            $eStmt = $pdo->query("SELECT id, name, branch_id FROM employees e WHERE {$tCond} AND e.is_active = 1 ORDER BY e.name ASC");
            $employees = $eStmt ? ($eStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            $bCond = self::getTenantClause('', $tid);
            $bStmt = $pdo->query("SELECT id, branch_name, branch_code FROM business_branches WHERE {$bCond} AND is_active = 1 ORDER BY branch_name ASC");
            $branches = $bStmt ? ($bStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        }

        return ['employees' => $employees, 'branches' => $branches];
    }

    public static function getDailyMatrix(
        PDO $pdo,
        string $startDate,
        string $endDate,
        ?int $filterEmpId = null,
        ?int $filterBranchId = null,
        ?int $partnerId = null,
        ?int $tenantId = null
    ): array {
        $tid = self::resolveTenantId($tenantId);
        MarketingRoiService::ensureSchema($pdo);

        $cacheKey = "daily_hishab_t{$tid}_p{$partnerId}_" . md5("{$startDate}_{$endDate}_{$filterEmpId}_{$filterBranchId}");
        return FastTransientCache::remember($cacheKey, 20, function() use ($pdo, $startDate, $endDate, $filterEmpId, $filterBranchId, $partnerId, $tid) {
            $tCondOrder = self::getTenantClause('o', $tid);
            $tCondSpend = self::getTenantClause('a', $tid);

            $partnerEmpIds = [];
            if ($partnerId !== null && $partnerId > 0) {
                $bClause = ($filterBranchId > 0) ? " OR branch_id = " . (int)$filterBranchId : "";
                $st = $pdo->prepare("SELECT id FROM employees WHERE id = ? OR parent_employee_id = ?{$bClause}");
                $st->execute([$partnerId, $partnerId]);
                $partnerEmpIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: [$partnerId]);
            }

            $sEsc = $pdo->quote($startDate);
            $eEsc = $pdo->quote($endDate);
            $dateClauseSpend = "a.spend_date BETWEEN {$sEsc} AND {$eEsc}";
            $dateClauseOrder = "DATE(o.order_date) BETWEEN {$sEsc} AND {$eEsc}";

            $spendWhere = "{$tCondSpend} AND {$dateClauseSpend}";
            $orderWhere = "{$tCondOrder} AND {$dateClauseOrder} AND o.deleted_at IS NULL AND (o.status NOT IN ('canceled', 'cancelled'))";

            if ($filterEmpId !== null && $filterEmpId > 0) {
                $fEmp = (int)$filterEmpId;
                $spendWhere .= " AND a.employee_id = {$fEmp}";
                $orderWhere .= " AND o.assigned_employee_id = {$fEmp}";
            } elseif (!empty($partnerEmpIds)) {
                $inList = implode(',', $partnerEmpIds);
                $spendWhere .= " AND a.employee_id IN ({$inList})";
                $orderWhere .= " AND o.assigned_employee_id IN ({$inList})";
            }

            if ($filterBranchId !== null && $filterBranchId > 0 && empty($partnerEmpIds)) {
                $fBr = (int)$filterBranchId;
                $spendWhere .= " AND (a.branch_id = {$fBr} OR a.employee_id IN (SELECT id FROM employees WHERE branch_id = {$fBr}))";
                $orderWhere .= " AND (o.branch_id = {$fBr} OR o.assigned_employee_id IN (SELECT id FROM employees WHERE branch_id = {$fBr}))";
            }

            $sql = "
            SELECT 
                d.report_date,
                d.employee_id,
                COALESCE(e.name, 'সার্বিক / সাধারণ') AS employee_name,
                e.branch_id AS emp_branch_id,
                COALESCE(b.branch_name, 'মেইন অফিস / আনঅ্যাসাইন্ড') AS branch_name,
                COALESCE(s.spend_usd, 0.00) AS spend_usd,
                COALESCE(s.spend_bdt, 0.00) AS spend_bdt,
                COALESCE(o.order_count, 0) AS order_count,
                COALESCE(o.total_revenue, 0.00) AS total_revenue
            FROM (
                SELECT spend_date AS report_date, employee_id FROM ad_spend_entries a WHERE {$spendWhere} AND a.employee_id IS NOT NULL
                UNION
                SELECT DATE(order_date) AS report_date, assigned_employee_id AS employee_id FROM orders o WHERE {$orderWhere} AND o.assigned_employee_id IS NOT NULL
            ) d
            LEFT JOIN (
                SELECT a.spend_date, a.employee_id, SUM(a.amount_usd) AS spend_usd, SUM(a.amount) AS spend_bdt
                FROM ad_spend_entries a
                WHERE {$spendWhere}
                GROUP BY a.spend_date, a.employee_id
            ) s ON s.spend_date = d.report_date AND (s.employee_id = d.employee_id OR (s.employee_id IS NULL AND d.employee_id IS NULL))
            LEFT JOIN (
                SELECT DATE(o.order_date) AS odate, o.assigned_employee_id, COUNT(*) AS order_count, SUM(o.total_amount) AS total_revenue
                FROM orders o
                WHERE {$orderWhere}
                GROUP BY DATE(o.order_date), o.assigned_employee_id
            ) o ON o.odate = d.report_date AND o.assigned_employee_id = d.employee_id
            LEFT JOIN employees e ON e.id = d.employee_id
            LEFT JOIN business_branches b ON b.id = e.branch_id
            ORDER BY d.report_date DESC, spend_usd DESC, order_count DESC, d.employee_id ASC
            LIMIT 300";

            $stmt = $pdo->query($sql);
            $rawRows = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            $rows = [];
            $totUsd = 0.0; $totBdt = 0.0; $totOrders = 0; $totRev = 0.0;

            foreach ($rawRows as $r) {
                $usd = (float)($r['spend_usd'] ?? 0.0);
                $bdt = (float)($r['spend_bdt'] ?? 0.0);
                $cnt = (int)($r['order_count'] ?? 0);
                $rev = (float)($r['total_revenue'] ?? 0.0);

                $cpoUsd = ($cnt > 0 && $usd > 0) ? round($usd / $cnt, 2) : 0.0;
                $cpoBdt = ($cnt > 0 && $bdt > 0) ? round($bdt / $cnt, 2) : 0.0;
                $roas   = ($bdt > 0) ? round($rev / $bdt, 2) : 0.0;

                $totUsd += $usd; $totBdt += $bdt; $totOrders += $cnt; $totRev += $rev;

                $r['spend_usd'] = $usd;
                $r['spend_bdt'] = $bdt;
                $r['order_count'] = $cnt;
                $r['total_revenue'] = $rev;
                $r['cpo_usd'] = $cpoUsd;
                $r['cpo_bdt'] = $cpoBdt;
                $r['roas'] = $roas;
                $rows[] = $r;
            }

            $summary = [
                'total_spend_usd' => round($totUsd, 2),
                'total_spend_bdt' => round($totBdt, 2),
                'total_orders'    => $totOrders,
                'total_revenue'   => round($totRev, 2),
                'avg_cpo_usd'     => ($totOrders > 0 && $totUsd > 0) ? round($totUsd / $totOrders, 2) : 0.0,
                'avg_cpo_bdt'     => ($totOrders > 0 && $totBdt > 0) ? round($totBdt / $totOrders, 2) : 0.0,
                'overall_roas'    => ($totBdt > 0) ? round($totRev / $totBdt, 2) : 0.0,
                'rows_count'      => count($rows),
            ];

            return ['summary' => $summary, 'matrix' => $rows];
        });
    }

    public static function logDailySpend(PDO $pdo, array $data, string $actor, ?int $tenantId = null): array
    {
        $res = MarketingRoiService::logSpend($pdo, $data, $actor, $tenantId);
        if (!empty($res['success'])) {
            FastTransientCache::forgetTenant($tenantId ?? 1);
        }
        return $res;
    }
}
