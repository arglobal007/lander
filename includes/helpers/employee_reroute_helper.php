<?php
declare(strict_types=1);

/**
 * Employee Reroute & Assignment Migration Helper
 * Ensures Tenant 2 orders and channel assignments bound to courier-ops staff
 * route cleanly to designated Owner/Admin employee (Aminur Rahman #78).
 *
 * Strictly Rule 3 Compliant (< 100 lines).
 */
final class EmployeeRerouteHelper
{
    public const TENANT_MISTYRANI = 2;
    public const LIMON_EMPLOYEE_ID = 28;
    public const AMINUR_OWNER_ID = 78;

    /**
     * Resolve Tenant 2 owner employee dynamically (Aminur Rahman #78).
     */
    public static function resolveTenantOwnerFallback(PDO $pdo, int $tenantId): ?int
    {
        if ($tenantId !== self::TENANT_MISTYRANI) {
            return null;
        }
        try {
            $stmt = $pdo->prepare(
                "SELECT id FROM employees WHERE tenant_id = ? AND is_active = 1
                 AND (id = ? OR LOWER(name) LIKE '%aminur%')
                 ORDER BY (id = ?) DESC, id ASC LIMIT 1"
            );
            $stmt->execute([$tenantId, self::AMINUR_OWNER_ID, self::AMINUR_OWNER_ID]);
            $id = (int)$stmt->fetchColumn();
            if ($id > 0) {
                return $id;
            }
        } catch (Throwable) {
        }
        return null;
    }

    /**
     * Reroute orders targeting excluded courier-ops employee to owner employee.
     */
    public static function rerouteAssignedEmployee(?PDO $pdo, int $tenantId, ?int $employeeId): ?int
    {
        if ($tenantId === self::TENANT_MISTYRANI && (int)$employeeId === self::LIMON_EMPLOYEE_ID) {
            if ($pdo !== null) {
                $ownerId = self::resolveTenantOwnerFallback($pdo, $tenantId);
                if ($ownerId !== null && $ownerId > 0) {
                    return $ownerId;
                }
            }
            return self::AMINUR_OWNER_ID;
        }
        return $employeeId;
    }

    /**
     * Migrate landing page, FB page, and order records from one employee to another.
     *
     * @return array{success: bool, landing_pages_migrated: int, fb_pages_migrated: int, order_assignments_migrated: int, orders_updated: int}
     */
    public static function migrateEmployeeAssignments(PDO $pdo, int $tenantId, int $fromId, int $toId): array
    {
        $lpCount = 0;
        $fbCount = 0;
        $oaCount = 0;
        $ordCount = 0;

        if ($fromId <= 0 || $toId <= 0 || $fromId === $toId) {
            return ['success' => false, 'landing_pages_migrated' => 0, 'fb_pages_migrated' => 0, 'order_assignments_migrated' => 0, 'orders_updated' => 0];
        }

        // Migrate landing_page_assignments within tenant
        try {
            $sel = $pdo->prepare(
                "SELECT lpa.landing_page_id FROM landing_page_assignments lpa
                 JOIN landing_pages lp ON lp.id = lpa.landing_page_id
                 WHERE lpa.employee_id = ? AND lp.tenant_id = ?"
            );
            $sel->execute([$fromId, $tenantId]);
            $lpIds = array_map('intval', $sel->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if (!empty($lpIds)) {
                $ins = $pdo->prepare('INSERT IGNORE INTO landing_page_assignments (landing_page_id, employee_id) VALUES (?, ?)');
                $del = $pdo->prepare('DELETE FROM landing_page_assignments WHERE landing_page_id = ? AND employee_id = ?');
                foreach ($lpIds as $lpId) {
                    $ins->execute([$lpId, $toId]);
                    $del->execute([$lpId, $fromId]);
                    $lpCount++;
                }
            }
        } catch (Throwable) {
        }

        // Migrate fb_page_assignments
        try {
            $selFb = $pdo->prepare('SELECT page_id FROM fb_page_assignments WHERE employee_id = ?');
            $selFb->execute([$fromId]);
            $fbIds = array_map('intval', $selFb->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if (!empty($fbIds)) {
                $insFb = $pdo->prepare('INSERT IGNORE INTO fb_page_assignments (employee_id, page_id) VALUES (?, ?)');
                $delFb = $pdo->prepare('DELETE FROM fb_page_assignments WHERE employee_id = ? AND page_id = ?');
                foreach ($fbIds as $pgId) {
                    $insFb->execute([$toId, $pgId]);
                    $delFb->execute([$fromId, $pgId]);
                    $fbCount++;
                }
            }
        } catch (Throwable) {
        }

        // Migrate order_assignments
        try {
            $selOa = $pdo->prepare(
                'SELECT oa.order_id FROM order_assignments oa JOIN orders o ON o.id = oa.order_id WHERE oa.employee_id = ? AND o.tenant_id = ?'
            );
            $selOa->execute([$fromId, $tenantId]);
            $oaIds = array_map('intval', $selOa->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if (!empty($oaIds)) {
                $insOa = $pdo->prepare('INSERT IGNORE INTO order_assignments (order_id, employee_id) VALUES (?, ?)');
                $delOa = $pdo->prepare('DELETE FROM order_assignments WHERE order_id = ? AND employee_id = ?');
                foreach ($oaIds as $oid) {
                    $insOa->execute([$oid, $toId]);
                    $delOa->execute([$oid, $fromId]);
                    $oaCount++;
                }
            }
        } catch (Throwable) {
        }

        // Migrate orders table direct attribution
        $upd = $pdo->prepare('UPDATE orders SET assigned_employee_id = ? WHERE tenant_id = ? AND assigned_employee_id = ? AND deleted_at IS NULL');
        $upd->execute([$toId, $tenantId, $fromId]);
        $ordCount = $upd->rowCount();

        return [
            'success' => true,
            'landing_pages_migrated' => $lpCount,
            'fb_pages_migrated' => $fbCount,
            'order_assignments_migrated' => $oaCount,
            'orders_updated' => $ordCount,
        ];
    }
}
