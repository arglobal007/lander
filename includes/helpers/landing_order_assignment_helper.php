<?php
declare(strict_types=1);

/**
 * Landing Order Assignment Helper
 * Handles tenant scoping and autonomous employee round-robin assignment.
 * Strictly enforces Sukdeb Main Shop invariant protection.
 *
 * @version 1.0.0
 */
class LandingOrderAssignmentHelper
{
    /**
     * Resolve final tenant ID and assigned employee ID based on business rules.
     *
     * @return array{tenant_id: int, assigned_employee_id: ?int}
     */
    public static function resolveTenantAndEmployee(PDO $pdo, int $activeHostTenantId, ?int $checkoutProfileTenantId, ?int $sourceLandingPageId, string $sourceFilename): array
    {
        // 1. Determine base tenant from host domain or checkout profile
        $tenantId = $activeHostTenantId > 1 ? $activeHostTenantId : (!empty($checkoutProfileTenantId) ? (int)$checkoutProfileTenantId : 1);
        $assignedEmployeeId = null;

        // 2. If landing page is registered in DB, its tenant_id is authoritative
        if ($sourceLandingPageId > 0) {
            try {
                $lpTenantStmt = $pdo->prepare("SELECT tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                $lpTenantStmt->execute([$sourceLandingPageId]);
                $lpTenant = (int)$lpTenantStmt->fetchColumn();
                if ($lpTenant > 0) {
                    $tenantId = $lpTenant;
                }
            } catch (Throwable $e) {}
        } elseif (!empty($sourceFilename)) {
            try {
                $lpStmt = $pdo->prepare("SELECT tenant_id FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC, id DESC LIMIT 1");
                $lpStmt->execute([$sourceFilename, $tenantId]);
                $lpTenant = (int)$lpStmt->fetchColumn();
                if ($lpTenant > 0) {
                    $tenantId = $lpTenant;
                }
            } catch (Throwable $e) {}
        }

        // 3. Autonomous round-robin assignment among assigned active staff STRICTLY belonging to this tenant
        if ($sourceLandingPageId > 0) {
            try {
                $empStmt = $pdo->prepare("SELECT lpa.employee_id FROM landing_page_assignments lpa JOIN employees e ON e.id = lpa.employee_id WHERE lpa.landing_page_id = ? AND e.is_active = 1 AND e.tenant_id = ? ORDER BY lpa.id ASC");
                $empStmt->execute([$sourceLandingPageId, $tenantId]);
                $assignedList = array_map('intval', $empStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
                if (!empty($assignedList)) {
                    $lastEmpStmt = $pdo->prepare("SELECT assigned_employee_id FROM orders WHERE source_landing_page_id = ? AND tenant_id = ? AND assigned_employee_id IS NOT NULL ORDER BY id DESC LIMIT 1");
                    $lastEmpStmt->execute([$sourceLandingPageId, $tenantId]);
                    $lastEmpId = (int)$lastEmpStmt->fetchColumn();
                    $idx = array_search($lastEmpId, $assignedList, true);
                    $nextIdx = ($idx === false || $idx === count($assignedList) - 1) ? 0 : $idx + 1;
                    $assignedEmployeeId = $assignedList[$nextIdx];
                }
            } catch (Throwable $e) {}
        }

        // 4. Default fallback: In Tenant 1 only, assign Sukdeb Paul (#3) only for Sukdeb's own pages if no staff assigned
        if ($tenantId === 1 && $assignedEmployeeId === null && !empty($sourceFilename) && stripos($sourceFilename, 'sukdeb') !== false) {
            $assignedEmployeeId = 3;
        }

        // 5. Automatic Employer/Owner Assignment for Website & Unassigned Source Orders
        if ($assignedEmployeeId === null) {
            $assignedEmployeeId = self::getTenantOwnerEmployeeId($pdo, $tenantId);
        }

        return [
            'tenant_id' => $tenantId,
            'assigned_employee_id' => $assignedEmployeeId
        ];
    }

    /**
     * Get the designated Employer/Owner employee ID for a tenant.
     */
    public static function getTenantOwnerEmployeeId(PDO $pdo, int $tenantId): ?int
    {
        try {
            $t = $tenantId > 0 ? $tenantId : 1;
            $stmt = $pdo->prepare("SELECT e.id FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.tenant_id = ? AND e.is_active = 1 AND (LOWER(COALESCE(er.role_key, '')) IN ('owner', 'admin', 'business_owner', 'super_admin') OR LOWER(e.name) LIKE '%admin%' OR LOWER(e.name) LIKE '%owner%') ORDER BY (LOWER(COALESCE(er.role_key, '')) = 'owner') DESC, (LOWER(COALESCE(er.role_key, '')) = 'admin') DESC, e.id ASC LIMIT 1");
            $stmt->execute([$t]);
            $ownerId = (int)$stmt->fetchColumn();
            if ($ownerId > 0) return $ownerId;

            // Fallback: Primary active staff of this tenant
            $fbStmt = $pdo->prepare("SELECT id FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
            $fbStmt->execute([$t]);
            $fbId = (int)$fbStmt->fetchColumn();
            return $fbId > 0 ? $fbId : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}
