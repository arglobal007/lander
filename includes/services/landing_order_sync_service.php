<?php
declare(strict_types=1);

/**
 * Landing Order Sync Service
 * Automatically synchronizes order ownership whenever landing page assignments change.
 * Ensures orders of newly assigned or unassigned landing pages immediately reflect in the assigned employee's dashboard.
 * Strictly scoped to the specified tenant (defaults to Tenant 2: Misty Rani Shop).
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 200 lines).
 * 
 * @version 2.2.0
 */
class LandingOrderSyncService
{
    /**
     * Store-Wide Autonomous Orphan Cleaner:
     * Audits all open orders in the tenant and instantly re-routes any order whose
     * currently assigned employee is not in landing_page_assignments for that order's landing page.
     *
     * @param PDO $pdo Database connection
     * @param int $tenantId Store tenant ID (strictly 2 for Misty Rani Shop)
     * @return int Number of orphaned orders resolved
     */
    public static function syncAllStoreOrphans(PDO $pdo, int $tenantId = 2): int
    {
        require_once dirname(__DIR__) . '/helpers/landing_order_assignment_helper.php';
        $ownerAdminId = LandingOrderAssignmentHelper::getTenantOwnerEmployeeId($pdo, $tenantId);
        $resolvedCount = 0;

        try {
            $stmt = $pdo->prepare("SELECT o.id, o.status, o.assigned_employee_id, o.source_landing_page_id, o.source_filename, o.order_source_type 
                                   FROM orders o 
                                   WHERE o.tenant_id = ? 
                                     AND o.deleted_at IS NULL
                                   ORDER BY o.id ASC");
            $stmt->execute([$tenantId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (empty($orders)) return 0;

            $lpStaffMap = [];
            $lpRows = $pdo->prepare("SELECT lpa.landing_page_id, lpa.employee_id 
                                     FROM landing_page_assignments lpa 
                                     JOIN employees e ON e.id = lpa.employee_id 
                                     JOIN landing_pages lp ON lp.id = lpa.landing_page_id 
                                     WHERE e.tenant_id = ? AND lp.tenant_id = ? AND e.is_active = 1 
                                     ORDER BY lpa.id ASC");
            $lpRows->execute([$tenantId, $tenantId]);
            foreach ($lpRows->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $pid = (int)$row['landing_page_id'];
                $lpStaffMap[$pid][] = (int)$row['employee_id'];
            }

            $fnMap = [];
            $fnStmt = $pdo->prepare("SELECT id, filename FROM landing_pages WHERE tenant_id = ?");
            $fnStmt->execute([$tenantId]);
            foreach ($fnStmt->fetchAll(PDO::FETCH_ASSOC) as $fnRow) {
                $fnMap[trim((string)$fnRow['filename'])] = (int)$fnRow['id'];
            }

            $updOrder = $pdo->prepare("UPDATE orders SET assigned_employee_id = ? WHERE id = ? AND tenant_id = ?");
            $delAssign = $pdo->prepare("DELETE FROM order_assignments WHERE order_id = ? AND tenant_id = ?");
            $insAssign = $pdo->prepare("INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?)");

            $rrIndexes = [];

            foreach ($orders as $ord) {
                $curEmpId = (int)($ord['assigned_employee_id'] ?? 0);
                $lpId = (int)($ord['source_landing_page_id'] ?? 0);
                $fn = trim((string)($ord['source_filename'] ?? ''));

                if ($lpId <= 0 && $fn !== '' && isset($fnMap[$fn])) {
                    $lpId = $fnMap[$fn];
                }

                $activeStaff = ($lpId > 0 && isset($lpStaffMap[$lpId])) ? $lpStaffMap[$lpId] : [];
                $st = strtolower((string)($ord['status'] ?? ''));
                $srcType = strtolower((string)($ord['order_source_type'] ?? ''));

                // Invariant: Never steal manual entries or already confirmed/processing orders!
                if ($srcType === 'manual' || $srcType === 'fb' || $srcType === 'facebook') {
                    continue;
                }
                if ($curEmpId > 0 && !in_array($st, ['new', 'pending'], true)) {
                    continue;
                }
                if ($curEmpId > 0 && in_array($curEmpId, $activeStaff, true)) {
                    continue;
                }

                if ($curEmpId === $ownerAdminId && empty($activeStaff)) {
                    continue;
                }

                if (!empty($activeStaff)) {
                    if (!isset($rrIndexes[$lpId])) $rrIndexes[$lpId] = 0;
                    $targetId = $activeStaff[$rrIndexes[$lpId] % count($activeStaff)];
                    $rrIndexes[$lpId]++;
                } else {
                    $targetId = $ownerAdminId;
                }

                if ($targetId > 0 && $targetId !== $curEmpId) {
                    $oid = (int)$ord['id'];
                    $updOrder->execute([$targetId, $oid, $tenantId]);
                    try {
                        $delAssign->execute([$oid, $tenantId]);
                        $insAssign->execute([$oid, $targetId, $tenantId]);
                    } catch (Throwable $e) {}
                    $resolvedCount++;
                }
            }

            if ($resolvedCount > 0) {
                require_once dirname(__DIR__) . '/services/fast_transient_cache.php';
                FastTransientCache::forgetTenant($tenantId);
            }
        } catch (Throwable $e) {
            error_log('[LandingOrderSyncService::syncAllStoreOrphans] ' . $e->getMessage());
        }

        return $resolvedCount;
    }

    /**
     * Synchronize orders for given landing page IDs based on current landing_page_assignments.
     */
    public static function syncOrdersForLandingPages(PDO $pdo, array $landingPageIds, int $tenantId = 2): int
    {
        return self::syncAllStoreOrphans($pdo, $tenantId);
    }

    /**
     * Autonomous Orphan Cleaner for a specific employee.
     */
    public static function syncOrphanedEmployeeOrders(PDO $pdo, int $employeeId, int $tenantId = 2): int
    {
        return self::syncAllStoreOrphans($pdo, $tenantId);
    }

    /**
     * Instantly purge assignments and reassign active orders when an employee is unassigned from landing pages.
     */
    public static function unassignEmployeeFromLandingPages(PDO $pdo, int $employeeId, array $removedLpIds, int $tenantId = 2): void
    {
        if (empty($removedLpIds)) return;
        require_once dirname(__DIR__) . '/helpers/landing_order_assignment_helper.php';
        $ownerAdminId = LandingOrderAssignmentHelper::getTenantOwnerEmployeeId($pdo, $tenantId);

        $ph = implode(',', array_fill(0, count($removedLpIds), '?'));
        
        // 1. Delete order_assignments for this employee on all open/new orders of these unassigned landing pages
        $delSql = "DELETE oa FROM order_assignments oa 
                   INNER JOIN orders o ON o.id = oa.order_id 
                   LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id
                   LEFT JOIN landing_pages lp_fb ON (
                       (o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) 
                       AND o.source_filename IS NOT NULL AND o.source_filename != '' 
                       AND lp_fb.filename = o.source_filename AND lp_fb.tenant_id = o.tenant_id
                   )
                   WHERE oa.employee_id = ? 
                     AND o.tenant_id = ? 
                     AND LOWER(o.status) IN ('new', 'pending')
                     AND (o.source_landing_page_id IN ($ph) OR lp.id IN ($ph) OR lp_fb.id IN ($ph))";
        $pdo->prepare($delSql)->execute(array_merge([$employeeId, $tenantId], $removedLpIds, $removedLpIds, $removedLpIds));

        // 2. Active staff map for these removed landing pages (excluding the unassigned employee)
        $lpStaffMap = [];
        $staffStmt = $pdo->prepare("SELECT lpa.landing_page_id, lpa.employee_id 
                                    FROM landing_page_assignments lpa 
                                    JOIN employees e ON e.id = lpa.employee_id 
                                    WHERE lpa.landing_page_id IN ($ph) AND e.is_active = 1 AND e.id != ?
                                    ORDER BY lpa.id ASC");
        $staffStmt->execute(array_merge($removedLpIds, [$employeeId]));
        foreach ($staffStmt->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
            $lpStaffMap[(int)$sRow['landing_page_id']][] = (int)$sRow['employee_id'];
        }

        $fnStmt = $pdo->prepare("SELECT id, filename FROM landing_pages WHERE tenant_id = ? AND id IN ($ph)");
        $fnStmt->execute(array_merge([$tenantId], $removedLpIds));
        $fnMap = [];
        foreach ($fnStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $fnMap[(int)$r['id']] = trim((string)$r['filename']);
        }

        foreach ($removedLpIds as $lpId) {
            $activeStaff = $lpStaffMap[$lpId] ?? [];
            $targetId = !empty($activeStaff) ? $activeStaff[0] : $ownerAdminId;
            $fn = $fnMap[$lpId] ?? '';
            $fnClause = ($fn !== '') ? "OR ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename = ?)" : "";
            $paramsUpd = ($fn !== '') ? [$targetId, $employeeId, $tenantId, $lpId, $fn] : [$targetId, $employeeId, $tenantId, $lpId];

            $updSql = "UPDATE orders o 
                       SET o.assigned_employee_id = ? 
                       WHERE o.assigned_employee_id = ? 
                         AND o.tenant_id = ? 
                         AND LOWER(o.status) IN ('new', 'pending')
                         AND (o.source_landing_page_id = ? {$fnClause})";
            $pdo->prepare($updSql)->execute($paramsUpd);

            if ($targetId > 0 && $targetId !== $employeeId) {
                $oaFnClause = ($fn !== '') ? " OR ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename = :fn)" : "";
                $ensureOaSql = "INSERT IGNORE INTO order_assignments (order_id, employee_id, tenant_id)
                                SELECT o.id, o.assigned_employee_id, o.tenant_id FROM orders o 
                                WHERE o.assigned_employee_id = :target_id AND o.tenant_id = :tenant_id 
                                  AND (o.source_landing_page_id = :lp_id{$oaFnClause})";
                $oaParams = [':target_id' => $targetId, ':tenant_id' => $tenantId, ':lp_id' => $lpId];
                if ($fn !== '') {
                    $oaParams[':fn'] = $fn;
                }
                $pdo->prepare($ensureOaSql)->execute($oaParams);
            }
        }

        require_once dirname(__DIR__) . '/services/fast_transient_cache.php';
        FastTransientCache::forgetTenant($tenantId);
    }
}
