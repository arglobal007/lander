<?php
declare(strict_types=1);

/**
 * Landing Order Sync Service
 * Automatically synchronizes order ownership whenever landing page assignments change.
 * Ensures orders of newly assigned landing pages immediately reflect in the assigned employee's dashboard.
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 150 lines).
 * 
 * @version 1.0.0
 */
class LandingOrderSyncService
{
    /**
     * Synchronize orders for given landing page IDs based on current landing_page_assignments.
     *
     * @param PDO $pdo Database connection
     * @param array<int> $landingPageIds List of landing page IDs
     * @param int|null $tenantId Optional tenant ID
     * @return int Number of orders reassigned / synced
     */
    public static function syncOrdersForLandingPages(PDO $pdo, array $landingPageIds, ?int $tenantId = null): int
    {
        $cleanPageIds = array_values(array_unique(array_filter(
            array_map('intval', $landingPageIds),
            static fn(int $id): bool => $id > 0
        )));

        if (empty($cleanPageIds)) {
            return 0;
        }

        $totalSynced = 0;

        foreach ($cleanPageIds as $lpId) {
            try {
                // 1. Get landing page details
                $lpStmt = $pdo->prepare("SELECT id, filename, tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                $lpStmt->execute([$lpId]);
                $lp = $lpStmt->fetch(PDO::FETCH_ASSOC);
                if (!$lp) {
                    continue;
                }

                $filename = trim((string)($lp['filename'] ?? ''));
                $effectiveTenantId = ($tenantId !== null && $tenantId > 0) ? $tenantId : (int)($lp['tenant_id'] ?? 1);

                // 2. Get assigned active employees for this landing page
                $assignStmt = $pdo->prepare("SELECT lpa.employee_id 
                                             FROM landing_page_assignments lpa 
                                             JOIN employees e ON e.id = lpa.employee_id 
                                             WHERE lpa.landing_page_id = ? AND e.is_active = 1 
                                             ORDER BY lpa.id ASC");
                $assignStmt->execute([$lpId]);
                $assignedEmpIds = array_map('intval', $assignStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

                if (empty($assignedEmpIds)) {
                    continue;
                }

                // 3. Find orders for this landing page that require reassignment:
                // - Orders where assigned_employee_id IS NULL or 0
                // - Orders assigned to Admin / Owner (role_id = 99 or id = 44)
                // - Orders whose currently assigned employee is NO LONGER assigned to this page, and order is open (pending, new, processing, on_hold)
                $phAssigned = implode(',', array_fill(0, count($assignedEmpIds), '?'));

                $sql = "SELECT o.id, o.assigned_employee_id, o.status, e.role_id, er.role_key 
                        FROM orders o 
                        LEFT JOIN employees e ON e.id = o.assigned_employee_id 
                        LEFT JOIN employee_roles er ON er.id = e.role_id 
                        WHERE (o.source_landing_page_id = ? OR (o.source_filename IS NOT NULL AND o.source_filename != '' AND (o.source_filename = ? OR REPLACE(o.source_filename, '.php', '') = REPLACE(?, '.php', ''))))
                          AND o.deleted_at IS NULL
                          AND (
                              o.assigned_employee_id IS NULL 
                              OR o.assigned_employee_id = 0 
                              OR o.assigned_employee_id = 44
                              OR e.role_id = 99
                              OR LOWER(COALESCE(er.role_key, '')) IN ('owner', 'admin', 'business_owner', 'super_admin')
                              OR (
                                  o.assigned_employee_id NOT IN ($phAssigned) 
                                  AND LOWER(o.status) IN ('pending', 'new', 'processing', 'on_hold', 'hold')
                              )
                          )
                        ORDER BY o.id ASC";

                $params = array_merge([$lpId, $filename, $filename], $assignedEmpIds);
                $orderStmt = $pdo->prepare($sql);
                $orderStmt->execute($params);
                $ordersToSync = $orderStmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($ordersToSync)) {
                    continue;
                }

                $numStaff = count($assignedEmpIds);
                $idx = 0;

                $updOrder = $pdo->prepare("UPDATE orders SET assigned_employee_id = ? WHERE id = ?");
                $updAssign = $pdo->prepare("INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE employee_id = VALUES(employee_id)");

                foreach ($ordersToSync as $ord) {
                    $targetEmpId = $assignedEmpIds[$idx % $numStaff];
                    $idx++;

                    $updOrder->execute([$targetEmpId, $ord['id']]);
                    try {
                        $updAssign->execute([$ord['id'], $targetEmpId, $effectiveTenantId]);
                    } catch (Throwable $e) {}

                    $totalSynced++;
                }
            } catch (Throwable $e) {
                error_log('[LandingOrderSyncService::syncOrdersForLandingPages] ' . $e->getMessage());
            }
        }

        return $totalSynced;
    }
}
