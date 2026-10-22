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
        // 1. Resolve Initial Tenant:
        // If active host is dedicated tenant (> 1), it has authority.
        // Otherwise, allow dedicated checkout profile or landing page to determine tenant.
        $tenantId = $activeHostTenantId > 1 ? $activeHostTenantId : (!empty($checkoutProfileTenantId) && (int)$checkoutProfileTenantId > 1 ? (int)$checkoutProfileTenantId : 1);
        $assignedEmployeeId = null;

        // Auto-route Sukdeb / JS Kids Mart dedicated landing pages strictly to Tenant 3
        if ($tenantId === 1 && !empty($sourceFilename)) {
            try {
                $t3LpCheck = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND tenant_id = 3 ORDER BY id DESC LIMIT 1");
                $t3LpCheck->execute([$sourceFilename]);
                $t3LpId = (int)$t3LpCheck->fetchColumn();
                if ($t3LpId > 0) {
                    $tenantId = 3;
                    $sourceLandingPageId = $t3LpId;
                }
            } catch (Throwable $e) {}
        }

        // 2. Strict Tenant Alignment for Landing Page ID
        if ($sourceLandingPageId > 0) {
            try {
                $lpCheck = $pdo->prepare("SELECT id, tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                $lpCheck->execute([$sourceLandingPageId]);
                $lpRow = $lpCheck->fetch(PDO::FETCH_ASSOC);
                $lpTenant = $lpRow ? (int)$lpRow['tenant_id'] : 0;
                
                if ($tenantId === 1 && $lpTenant > 1) {
                    $tenantId = $lpTenant;
                } elseif ($lpTenant !== $tenantId && !empty($sourceFilename)) {
                    $tCond = ($tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = ' . $tenantId;
                    $corrStmt = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND {$tCond} ORDER BY (tenant_id = ?) DESC, id DESC LIMIT 1");
                    $corrStmt->execute([$sourceFilename, $tenantId]);
                    $corrId = (int)$corrStmt->fetchColumn();
                    if ($corrId > 0) {
                        $sourceLandingPageId = $corrId;
                    }
                }
            } catch (Throwable $e) {}
        } elseif (!empty($sourceFilename)) {
            try {
                $tCond = ($tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = ' . $tenantId;
                $lpStmt = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND {$tCond} ORDER BY (tenant_id = ?) DESC, id DESC LIMIT 1");
                $lpStmt->execute([$sourceFilename, $tenantId]);
                $matchedId = (int)$lpStmt->fetchColumn();
                if ($matchedId > 0) {
                    $sourceLandingPageId = $matchedId;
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

        // 4. Sukdeb specific assignment strictly partitioned by tenant
        if ($assignedEmployeeId === null && !empty($sourceFilename) && (stripos($sourceFilename, 'sukdeb') !== false || stripos($sourceFilename, 'pello') !== false || stripos($sourceFilename, 'katha') !== false || $tenantId === 3)) {
            if ($tenantId === 3) {
                // Tenant 3 (JS Kids Mart): Assign Sukdeb (#55 / #52)
                $sukdebT3Stmt = $pdo->prepare("SELECT id FROM employees WHERE tenant_id = 3 AND is_active = 1 AND (email LIKE '%sukdeb%' OR name LIKE '%sukdeb%') ORDER BY (role_id = 1) DESC, id ASC LIMIT 1");
                $sukdebT3Stmt->execute();
                $sId = (int)$sukdebT3Stmt->fetchColumn();
                $assignedEmployeeId = $sId > 0 ? $sId : 55;
            } else {
                $assignedEmployeeId = self::getTenantOwnerEmployeeId($pdo, $tenantId);
            }
        }

        // 5. Automatic Employer/Owner Assignment for Website & Unassigned Source Orders
        if ($assignedEmployeeId === null) {
            $assignedEmployeeId = self::getTenantOwnerEmployeeId($pdo, $tenantId);
        }

        return [
            'tenant_id' => $tenantId,
            'assigned_employee_id' => $assignedEmployeeId,
            'source_landing_page_id' => $sourceLandingPageId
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
