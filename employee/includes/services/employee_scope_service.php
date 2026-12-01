<?php
declare(strict_types=1);

/**
 * Unified Employee Scope, Role, Tenant & Timezone Service
 * Single source of truth across Dashboard, All Orders, Courier Hub, and Daily Performance.
 * Strictly Rule 3 Compliant (< 160 lines).
 *
 * @version 1.0.0
 */
final class EmployeeScopeService
{
    public static function resolveTenantId(PDO $pdo, int $employeeId): int
    {
        if (function_exists('baby_katha_current_tenant_id')) {
            $actTid = (int)baby_katha_current_tenant_id();
            if ($actTid > 0) return $actTid;
        }
        if (!empty($_SESSION['active_tenant_id'])) {
            $sTid = (int)$_SESSION['active_tenant_id'];
            if ($sTid > 0) return $sTid;
        }
        if ($employeeId > 0) {
            try {
                $stmt = $pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
                $stmt->execute([$employeeId]);
                $t = (int)$stmt->fetchColumn();
                if ($t > 0) return $t;
            } catch (Throwable $e) {}
        }
        return 1;
    }

    /**
     * @return array{is_owner: bool, is_partner: bool, branch_id: int}
     */
    public static function resolveRoleFlags(PDO $pdo, int $employeeId): array
    {
        $flags = ['is_owner' => false, 'is_partner' => false, 'branch_id' => 0];
        $isImpersonating = !empty($_SESSION['admin_impersonating']);

        if (!$isImpersonating && ((function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) || !empty($_SESSION['is_admin']))) {
            $flags['is_owner'] = true;
        }

        if ($employeeId > 0) {
            try {
                $stmt = $pdo->prepare('SELECT e.role_id, e.is_partner, e.branch_id, er.role_key FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = ? LIMIT 1');
                $stmt->execute([$employeeId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $rk = strtolower(trim((string)($row['role_key'] ?? '')));
                    $rid = (int)($row['role_id'] ?? 0);
                    $flags['branch_id'] = (int)($row['branch_id'] ?? 0);
                    $flags['is_partner'] = !empty($row['is_partner']) || $rk === 'partner_admin';
                    if ($rid === 99 || in_array($rk, ['owner', 'business_owner', 'super_admin', 'admin', 'manager'], true)) {
                        $flags['is_owner'] = true;
                    }
                }
            } catch (Throwable $e) {}
        }
        return $flags;
    }

    public static function getTenantCond(int $tenantId, string $prefix = 'o.'): string
    {
        return ($tenantId === 1)
            ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)"
            : "{$prefix}tenant_id = {$tenantId}";
    }

    public static function getJoinClause(int $tenantId): string
    {
        $fbCond = self::getTenantCond($tenantId, 'lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename IS NOT NULL AND o.source_filename != '' AND (LOWER(lp_fb.filename) = LOWER(o.source_filename) OR LOWER(REPLACE(lp_fb.filename, '.php', '')) = LOWER(REPLACE(o.source_filename, '.php', ''))) AND {$fbCond}) LEFT JOIN employees emp_asgn ON emp_asgn.id = o.assigned_employee_id LEFT JOIN business_branches bb_ord ON bb_ord.id = COALESCE(NULLIF(o.branch_id, 0), emp_asgn.branch_id)";
    }

    public static function resolveBranchLabel(?int $branchId, ?string $branchCode = '', ?string $dbBranchName = ''): string
    {
        $clean = trim((string)$dbBranchName);
        if ($clean !== '') {
            return $clean;
        }
        $bid = (int)$branchId;
        $code = strtolower(trim((string)$branchCode));
        if ($bid === 2 || $bid === 6 || $bid === 76 || $code === 'dhaka') return 'ঢাকা মেইন ব্রাঞ্চ';
        if ($bid === 65 || $bid === 71 || $bid === 74 || $code === 'store_499113') return 'কোটুরাকান্দি ব্রাঞ্চ';
        if ($bid === 66 || $bid === 72 || $bid === 77 || $code === 'store_243848') return 'শাদিপুর ব্রাঞ্চ';
        if ($bid === 1 || $bid === 5 || $bid === 75 || $code === 'jashore') return 'যশোর হেড হাব';
        return 'মেইন ব্রাঞ্চ';
    }

    /**
     * @return array{assigned_pages: array, assigned_page_ids: array<int>, assigned_fb_page_ids: array<int>}
     */
    public static function loadAssignments(PDO $pdo, int $employeeId, int $tenantId, bool $isOwner, callable $titleCleaner): array
    {
        $assignedPages = [];
        $assignedPageIds = [];
        $assignedFbPageIds = [];
        try {
            $tCond = ($tenantId === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . $tenantId;
            if ($isOwner) {
                $stmt = $pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_pages lp WHERE {$tCond} ORDER BY title ASC");
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND {$tCond} ORDER BY title ASC");
                $stmt->execute(['emp_id' => $employeeId]);

                $stmtFb = $pdo->prepare('SELECT page_id FROM fb_page_assignments WHERE employee_id = ?');
                $stmtFb->execute([$employeeId]);
                $assignedFbPageIds = array_map('intval', $stmtFb->fetchAll(PDO::FETCH_COLUMN) ?: []);
            }
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
                $id = (int)$r['id'];
                $assignedPageIds[] = $id;
                $assignedPages[] = [
                    'id' => $id,
                    'title' => $titleCleaner((string)$r['title'], (string)($r['filename'] ?? '')),
                    'filename' => trim((string)($r['filename'] ?? '')),
                ];
            }
        } catch (Throwable $e) {}

        return [
            'assigned_pages' => $assignedPages,
            'assigned_page_ids' => $assignedPageIds,
            'assigned_fb_page_ids' => $assignedFbPageIds,
        ];
    }

    /**
     * @return array{0: string, 1: array<mixed>}
     */
    public static function buildOrderScope(
        int $employeeId,
        int $tenantId,
        array $flags,
        array $assignedPageIds,
        array $assignedFbPageIds,
        int $specificPageId = 0,
        bool $hasSpecificTarget = false
    ): array {
        $tCond = self::getTenantCond($tenantId, 'o.');
        if (!empty($flags['is_owner']) || $hasSpecificTarget) {
            if ($specificPageId > 0) {
                return [" ({$tCond} AND (o.source_landing_page_id = ? OR lp_fb.id = ?)) ", [$specificPageId, $specificPageId]];
            }
            return [" ({$tCond}) ", []];
        }

        $extraCond = '';
        $extraParams = [];
        if ($specificPageId > 0) {
            if (!in_array($specificPageId, $assignedPageIds, true) && empty($flags['is_partner'])) {
                return [' (1=0) ', []];
            }
            $extraCond = ' AND (o.source_landing_page_id = ? OR lp_fb.id = ?) ';
            $extraParams = [$specificPageId, $specificPageId];
        }

        $orClauses = [
            '(o.assigned_employee_id = ? OR EXISTS (SELECT 1 FROM order_assignments oa_s WHERE oa_s.order_id = o.id AND oa_s.employee_id = ?))'
        ];
        $params = [$employeeId, $employeeId];

        if (!empty($assignedPageIds)) {
            $ph = implode(',', array_fill(0, count($assignedPageIds), '?'));
            $orClauses[] = "((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id = ?) AND (o.source_landing_page_id IN ($ph) OR lp_fb.id IN ($ph)))";
            $params = array_merge($params, [$employeeId], $assignedPageIds, $assignedPageIds);
        }

        if (!empty($assignedFbPageIds)) {
            $phFb = implode(',', array_fill(0, count($assignedFbPageIds), '?'));
            $orClauses[] = "((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id = ?) AND o.fb_page_id IN ($phFb))";
            $params = array_merge($params, [$employeeId], $assignedFbPageIds);
        }

        $branchId = (int)($flags['branch_id'] ?? 0);
        if (!empty($flags['is_partner']) && $branchId > 0) {
            $orClauses[] = 'o.branch_id = ?';
            $params[] = $branchId;
        } elseif ($branchId > 0) {
            $orClauses[] = '((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fb.id IS NULL AND o.branch_id = ?)';
            $params[] = $branchId;
        }

        return [" ({$tCond} AND (" . implode(' OR ', $orClauses) . "){$extraCond}) ", array_merge($params, $extraParams)];
    }

    public static function getTodayDhakaUtcRange(): array
    {
        $tzD = new DateTimeZone('Asia/Dhaka');
        $tzU = new DateTimeZone('UTC');
        $t = (new DateTime('now', $tzD))->format('Y-m-d');
        return [
            (new DateTime("$t 00:00:00", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s'),
            (new DateTime("$t 23:59:59", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s'),
            $t,
        ];
    }

    public static function inTransitCondition(string $prefix = 'o.'): string
    {
        return "(LOWER({$prefix}status) IN ('courier', 'shipped', 'in_transit', 'assigned_for_delivery') OR ({$prefix}consignment_id IS NOT NULL AND {$prefix}consignment_id != '')) AND LOWER({$prefix}status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled', 'archived')";
    }
}
