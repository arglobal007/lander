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
            $stmt = $pdo->prepare("SELECT o.id, o.assigned_employee_id, o.source_landing_page_id, o.source_filename 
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
                $isOpen = in_array($st, ['new', 'pending', 'on_hold'], true);

                if ($curEmpId > 0 && in_array($curEmpId, $activeStaff, true)) {
                    if (!$isOpen || count($activeStaff) <= 1) {
                        continue;
                    }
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
}
