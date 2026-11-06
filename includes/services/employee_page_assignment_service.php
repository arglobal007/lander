<?php
declare(strict_types=1);

/**
 * Hierarchical Employee & Partner Page Assignment Service
 * Manages dual delegation of Landing Pages and Facebook Pages:
 * Level 1: Owner -> Partner
 * Level 2: Partner -> Sub-Staff
 * FAANG Modular Architecture - Strictly < 240 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class EmployeePageAssignmentService
{
    /**
     * Get all active Facebook Pages for a tenant (or global tenant 1).
     */
    public static function getAvailableFbPages(PDO $pdo, int $tenantId = 1): array
    {
        $stmt = $pdo->prepare(
            "SELECT id, fb_page_id, name, is_active 
             FROM fb_pages 
             WHERE (tenant_id = :tid OR tenant_id = 1 OR tenant_id IS NULL) 
               AND is_active = 1 
             ORDER BY name ASC"
        );
        $stmt->execute(['tid' => $tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get assigned Facebook Page IDs for an employee.
     * @return int[]
     */
    public static function getAssignedFbPageIds(PDO $pdo, int $employeeId): array
    {
        if ($employeeId <= 0) return [];
        $stmt = $pdo->prepare("SELECT page_id FROM fb_page_assignments WHERE employee_id = :emp_id");
        $stmt->execute(['emp_id' => $employeeId]);
        return array_values(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
    }

    /**
     * Get assigned Landing Page IDs for an employee.
     * @return int[]
     */
    public static function getAssignedLandingPageIds(PDO $pdo, int $employeeId): array
    {
        if ($employeeId <= 0) return [];
        $stmt = $pdo->prepare("SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = :emp_id");
        $stmt->execute(['emp_id' => $employeeId]);
        return array_values(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
    }

    /**
     * Synchronize assigned Facebook Pages for an employee.
     */
    public static function syncFbPages(PDO $pdo, int $employeeId, array $fbPageIds, int $tenantId = 1): void
    {
        if ($employeeId <= 0) return;

        $validIds = array_values(array_unique(array_filter(array_map('intval', $fbPageIds), static fn($v) => $v > 0)));

        $prevIds = self::getAssignedFbPageIds($pdo, $employeeId);
        $normPrev = $prevIds; sort($normPrev);
        $normNew = $validIds; sort($normNew);
        if ($normPrev === $normNew) return;

        $del = $pdo->prepare("DELETE FROM fb_page_assignments WHERE employee_id = :emp_id");
        $del->execute(['emp_id' => $employeeId]);

        if (!empty($validIds)) {
            $ins = $pdo->prepare("INSERT INTO fb_page_assignments (tenant_id, page_id, employee_id, role) VALUES (:tid, :pid, :eid, 'operator') ON DUPLICATE KEY UPDATE role = 'operator'");
            foreach ($validIds as $pId) {
                $ins->execute(['tid' => $tenantId, 'pid' => $pId, 'eid' => $employeeId]);
            }
        }
    }

    /**
     * Get Landing Pages assigned to a Partner by the Owner.
     */
    public static function getPartnerAllowedLandingPages(PDO $pdo, int $partnerId, int $tenantId = 1): array
    {
        if ($partnerId <= 0) return [];
        $stmt = $pdo->prepare(
            "SELECT lp.id, lp.title, lp.filename 
             FROM landing_pages lp 
             INNER JOIN landing_page_assignments lpa ON lpa.landing_page_id = lp.id 
             WHERE lpa.employee_id = :pid 
             ORDER BY lp.title ASC"
        );
        $stmt->execute(['pid' => $partnerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get Facebook Pages assigned to a Partner by the Owner.
     */
    public static function getPartnerAllowedFbPages(PDO $pdo, int $partnerId, int $tenantId = 1): array
    {
        if ($partnerId <= 0) return [];
        $stmt = $pdo->prepare(
            "SELECT p.id, p.name, p.fb_page_id 
             FROM fb_pages p 
             INNER JOIN fb_page_assignments fpa ON fpa.page_id = p.id 
             WHERE fpa.employee_id = :pid AND p.is_active = 1 
             ORDER BY p.name ASC"
        );
        $stmt->execute(['pid' => $partnerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Partner delegates Landing & Facebook Pages to their Sub-Staff.
     * Enforces strict perimeter isolation: sub-staff can ONLY receive pages already assigned to the partner.
     */
    public static function syncSubStaffDelegations(
        PDO $pdo,
        int $partnerId,
        int $subStaffId,
        array $requestedLpIds,
        array $requestedFbIds,
        int $tenantId = 1
    ): array {
        // 1. Verify that target sub-staff actually belongs to this partner
        $chk = $pdo->prepare(
            "SELECT id, branch_id FROM employees 
             WHERE id = :staff_id AND (parent_employee_id = :pid OR branch_id = (SELECT branch_id FROM employees WHERE id = :pid2)) 
             LIMIT 1"
        );
        $chk->execute(['staff_id' => $subStaffId, 'pid' => $partnerId, 'pid2' => $partnerId]);
        if (!$chk->fetch(PDO::FETCH_ASSOC)) {
            return ['success' => false, 'message' => 'অননুমোদিত এক্সেস। এই কর্মী আপনার সাব-টিমের অন্তর্ভুক্ত নয়।'];
        }

        // 2. Fetch Partner's allowed page perimeters
        $allowedLpRows = self::getPartnerAllowedLandingPages($pdo, $partnerId, $tenantId);
        $allowedLpMap = array_flip(array_column($allowedLpRows, 'id'));

        $allowedFbRows = self::getPartnerAllowedFbPages($pdo, $partnerId, $tenantId);
        $allowedFbMap = array_flip(array_column($allowedFbRows, 'id'));

        // 3. Filter requested pages to strictly allowed subset
        $filteredLpIds = array_values(array_filter(
            array_map('intval', $requestedLpIds),
            static fn($id) => isset($allowedLpMap[$id])
        ));

        $filteredFbIds = array_values(array_filter(
            array_map('intval', $requestedFbIds),
            static fn($id) => isset($allowedFbMap[$id])
        ));

        // 4. Update Landing Page assignments
        $pdo->prepare("DELETE FROM landing_page_assignments WHERE employee_id = :sid")->execute(['sid' => $subStaffId]);
        if (!empty($filteredLpIds)) {
            $insLp = $pdo->prepare("INSERT INTO landing_page_assignments (employee_id, landing_page_id) VALUES (:eid, :lpid)");
            foreach ($filteredLpIds as $lpId) {
                $insLp->execute(['eid' => $subStaffId, 'lpid' => $lpId]);
            }
            // Trigger landing order sync so sub-staff sees existing unfulfilled orders immediately
            require_once dirname(__DIR__, 2) . '/includes/services/landing_order_sync_service.php';
            LandingOrderSyncService::syncOrdersForLandingPages($pdo, $filteredLpIds, $tenantId);
        }

        // 5. Update Facebook Page assignments
        $pdo->prepare("DELETE FROM fb_page_assignments WHERE employee_id = :sid")->execute(['sid' => $subStaffId]);
        if (!empty($filteredFbIds)) {
            $insFb = $pdo->prepare("INSERT INTO fb_page_assignments (tenant_id, page_id, employee_id, role) VALUES (:tid, :pid, :eid, 'operator') ON DUPLICATE KEY UPDATE role = 'operator'");
            foreach ($filteredFbIds as $fbId) {
                $insFb->execute(['tid' => $tenantId, 'pid' => $fbId, 'eid' => $subStaffId]);
            }
        }

        return [
            'success' => true,
            'message' => 'পেজ পারমিশন সফলভাবে আপডেট করা হয়েছে!',
            'assigned_landing_page_ids' => $filteredLpIds,
            'assigned_fb_page_ids' => $filteredFbIds
        ];
    }
}
