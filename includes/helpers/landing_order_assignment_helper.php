<?php
declare(strict_types=1);

/**
 * Landing Order Assignment Helper
 * Handles tenant scoping and autonomous employee round-robin assignment.
 * Strictly enforces landing page tenant priority and Sukdeb / Ayan Shop invariants.
 *
 * @version 2.0.0
 */

require_once __DIR__ . '/tenant3_landing_guard.php';

class LandingOrderAssignmentHelper
{
    /**
     * Resolve final tenant ID and assigned employee ID based on business rules.
     *
     * @return array{tenant_id: int, assigned_employee_id: ?int, source_landing_page_id: ?int}
     */
    public static function resolveTenantAndEmployee(PDO $pdo, int $activeHostTenantId, ?int $checkoutProfileTenantId, ?int $sourceLandingPageId, string $sourceFilename): array
    {
        $tenantId = 1;
        $assignedEmployeeId = null;
        $resolvedLandingPageId = $sourceLandingPageId > 0 ? $sourceLandingPageId : null;

        // 0. Supreme Priority: Active Host Domain Tenant. An order placed on
        // a merchant's own domain belongs to that merchant, even if a
        // duplicate landing filename exists under another tenant. Master
        // host (tenant 1) falls through to page/filename resolution below.
        if ($activeHostTenantId > 1) {
            $tenantId = $activeHostTenantId;
        }

        // 1. Explicit Landing Page ID (only decides tenant on master host;
        // on a merchant domain a mismatched page id is discarded so employee
        // assignment cannot leak across tenants).
        if ($resolvedLandingPageId !== null && $resolvedLandingPageId > 0) {
            try {
                $lpCheck = $pdo->prepare("SELECT id, tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                $lpCheck->execute([$resolvedLandingPageId]);
                $lpRow = $lpCheck->fetch(PDO::FETCH_ASSOC);
                if ($lpRow && !empty($lpRow['tenant_id']) && (int)$lpRow['tenant_id'] > 0) {
                    if ($activeHostTenantId > 1 && (int)$lpRow['tenant_id'] !== $activeHostTenantId) {
                        $resolvedLandingPageId = null;
                    } elseif ($tenantId <= 1) {
                        $tenantId = (int)$lpRow['tenant_id'];
                    }
                }
            } catch (Throwable) {}
        }

        // 1.5. Tenant-3 allowlist: the 26 JS Kids Mart landing filenames
        // always assign to tenant 3 on the master host or jskidsmart.com,
        // whatever a landing_pages row or checkout profile claims. On
        // another merchant's domain the host tenant above still wins, so a
        // spoofed source_filename cannot pull an order across tenants.
        $cleanFilename = trim($sourceFilename);
        $isTenant3Allowlisted = is_tenant3_landing_filename($cleanFilename)
            && ($activeHostTenantId === 1 || $activeHostTenantId === 3);
        if ($isTenant3Allowlisted) {
            $tenantId = 3;
            if ($resolvedLandingPageId !== null && $resolvedLandingPageId > 0) {
                try {
                    $lpTenantStmt = $pdo->prepare("SELECT tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                    $lpTenantStmt->execute([$resolvedLandingPageId]);
                    if ((int)$lpTenantStmt->fetchColumn() !== 3) {
                        $resolvedLandingPageId = null;
                    }
                } catch (Throwable) {
                    $resolvedLandingPageId = null;
                }
            }
        }

        // 2. Second Priority: Filename Matching against Registered Landing Pages
        if ($tenantId <= 1 && $cleanFilename !== '') {
            try {
                // Check if filename belongs to a dedicated tenant (> 1)
                $lpStmt = $pdo->prepare("SELECT id, tenant_id FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC, (tenant_id > 1) DESC, (tenant_id = 5) DESC, (tenant_id = 3) DESC, (tenant_id = 2) DESC, (tenant_id = 6) DESC, id DESC LIMIT 1");
                $lpStmt->execute([$cleanFilename, $activeHostTenantId]);
                $matched = $lpStmt->fetch(PDO::FETCH_ASSOC);
                if ($matched) {
                    $mTenant = (int)($matched['tenant_id'] ?? 1);
                    if ($mTenant > 1) {
                        $tenantId = $mTenant;
                    }
                    if (!$resolvedLandingPageId) {
                        $resolvedLandingPageId = (int)$matched['id'];
                    }
                }
            } catch (Throwable) {}
        }

        // Dedicated Keyword Checks (Sukdeb/JS Kids Mart -> Tenant 3, Ayan Shop -> Tenant 6)
        if ($tenantId <= 1 && $cleanFilename !== '') {
            if (stripos($cleanFilename, 'sukdeb') !== false || stripos($cleanFilename, 'ariyan-balis') !== false || stripos($cleanFilename, 'jskidsmart') !== false) {
                $tenantId = 3;
            } elseif (stripos($cleanFilename, 'ayan-baby') !== false || stripos($cleanFilename, 'ayan-pant') !== false || stripos($cleanFilename, 'ayanshop') !== false) {
                $tenantId = 6;
            } elseif (stripos($cleanFilename, 'misty-') !== false || stripos($cleanFilename, 'ma-baby') !== false) {
                $tenantId = 2;
            } elseif (stripos($cleanFilename, 'mayamoni') !== false || stripos($cleanFilename, 'hasibul-pant') !== false || stripos($cleanFilename, 'rabeya') !== false || stripos($cleanFilename, 'janis-pant') !== false) {
                $tenantId = 5;
            }
        }

        // 3. Third Priority: Checkout Profile Dedicated Tenant
        if ($tenantId <= 1 && !empty($checkoutProfileTenantId) && (int)$checkoutProfileTenantId > 1) {
            $tenantId = (int)$checkoutProfileTenantId;
        }

        // 4. Fourth Priority: Active Host Domain Tenant (Only if dedicated)
        if ($tenantId <= 1 && $activeHostTenantId > 1) {
            $tenantId = $activeHostTenantId;
        }

        // 5. Sync Landing Page ID to match resolved tenant if needed
        if ($cleanFilename !== '' && (!$resolvedLandingPageId || $resolvedLandingPageId <= 0 || $activeHostTenantId > 1)) {
            try {
                $tCond = ($tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : 'tenant_id = ' . $tenantId;
                $corrStmt = $pdo->prepare("SELECT id FROM landing_pages WHERE filename = ? AND {$tCond} ORDER BY (tenant_id = ?) DESC, id DESC LIMIT 1");
                $corrStmt->execute([$cleanFilename, $tenantId]);
                $cId = (int)$corrStmt->fetchColumn();
                if ($cId > 0) {
                    $resolvedLandingPageId = $cId;
                } elseif ($activeHostTenantId > 1) {
                    // No page row for this tenant: never attribute the order
                    // to another tenant's landing page / employees.
                    $resolvedLandingPageId = null;
                }
            } catch (Throwable) {}
        }

        require_once __DIR__ . '/employee_reroute_helper.php';

        // 6. Autonomous round-robin assignment among assigned active staff strictly in this tenant
        if ($resolvedLandingPageId !== null && $resolvedLandingPageId > 0) {
            try {
                $empStmt = $pdo->prepare("SELECT lpa.employee_id FROM landing_page_assignments lpa JOIN employees e ON e.id = lpa.employee_id WHERE lpa.landing_page_id = ? AND e.is_active = 1 AND e.tenant_id = ? ORDER BY lpa.id ASC");
                $empStmt->execute([$resolvedLandingPageId, $tenantId]);
                $rawAssigned = array_map('intval', $empStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
                $assignedList = array_values(array_unique(array_map(
                    static fn(int $eid): int => (int)EmployeeRerouteHelper::rerouteAssignedEmployee($pdo, $tenantId, $eid),
                    $rawAssigned
                )));
                if (!empty($assignedList)) {
                    $lastEmpStmt = $pdo->prepare("SELECT assigned_employee_id FROM orders WHERE source_landing_page_id = ? AND tenant_id = ? AND assigned_employee_id IS NOT NULL ORDER BY id DESC LIMIT 1");
                    $lastEmpStmt->execute([$resolvedLandingPageId, $tenantId]);
                    $lastEmpId = (int)$lastEmpStmt->fetchColumn();
                    $idx = array_search($lastEmpId, $assignedList, true);
                    $nextIdx = ($idx === false || $idx === count($assignedList) - 1) ? 0 : $idx + 1;
                    $assignedEmployeeId = $assignedList[$nextIdx];
                }
            } catch (Throwable) {}
        }

        // 7. Sukdeb specific assignment strictly partitioned by tenant for landing pages.
        // No hardcoded employee fallback: when no tenant-3 sukdeb employee
        // exists, step 8 tries the tenant-3 owner/staff, and the order
        // stays unassigned (null) rather than going to another tenant's
        // employee.
        if ($assignedEmployeeId === null && $tenantId === 3 && $cleanFilename !== '') {
            try {
                $sukdebT3Stmt = $pdo->prepare("SELECT id FROM employees WHERE tenant_id = 3 AND is_active = 1 AND (email LIKE '%sukdeb%' OR name LIKE '%sukdeb%') ORDER BY (role_id = 1) DESC, id ASC LIMIT 1");
                $sukdebT3Stmt->execute();
                $sId = (int)$sukdebT3Stmt->fetchColumn();
                $assignedEmployeeId = $sId > 0 ? $sId : null;
            } catch (Throwable) {}
        }

        // 8. Automatic Employer/Owner Assignment for Website & Unassigned Source Orders
        if ($assignedEmployeeId === null) {
            $assignedEmployeeId = self::getTenantOwnerEmployeeId($pdo, $tenantId);
        }
        $assignedEmployeeId = EmployeeRerouteHelper::rerouteAssignedEmployee($pdo, $tenantId, $assignedEmployeeId);

        $defaultBranch = self::getTenantDefaultBranch($pdo, $tenantId);

        return [
            'tenant_id' => $tenantId,
            'assigned_employee_id' => $assignedEmployeeId,
            'source_landing_page_id' => $resolvedLandingPageId,
            'branch_id' => $defaultBranch['branch_id'],
            'branch_code' => $defaultBranch['branch_code'],
            'courier_store_id' => $defaultBranch['courier_store_id'],
        ];
    }

    /**
     * Get the active default branch and courier store ID for a tenant.
     *
     * @return array{branch_id: ?int, branch_code: ?string, courier_store_id: ?string}
     */
    public static function getTenantDefaultBranch(PDO $pdo, int $tenantId): array
    {
        try {
            $t = $tenantId > 0 ? $tenantId : 1;
            $stmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE tenant_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1");
            $stmt->execute([$t]);
            $b = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($b) {
                return [
                    'branch_id' => (int)$b['id'],
                    'branch_code' => $b['branch_code'] ?? null,
                    'courier_store_id' => !empty($b['pathao_store_id']) ? (string)$b['pathao_store_id'] : null,
                ];
            }
        } catch (Throwable) {}
        return ['branch_id' => null, 'branch_code' => null, 'courier_store_id' => null];
    }

    /**
     * Get the designated Employer/Owner employee ID for a tenant.
     */
    public static function getTenantOwnerEmployeeId(PDO $pdo, int $tenantId): ?int
    {
        try {
            $t = $tenantId > 0 ? $tenantId : 1;
            require_once __DIR__ . '/employee_reroute_helper.php';
            $ownerFallback = EmployeeRerouteHelper::resolveTenantOwnerFallback($pdo, $t);
            if ($ownerFallback !== null && $ownerFallback > 0) {
                return $ownerFallback;
            }
            $stmt = $pdo->prepare("SELECT e.id FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.tenant_id = ? AND e.is_active = 1 AND (LOWER(COALESCE(er.role_key, '')) IN ('owner', 'admin', 'business_owner', 'super_admin') OR LOWER(e.name) LIKE '%admin%' OR LOWER(e.name) LIKE '%owner%') ORDER BY (LOWER(COALESCE(er.role_key, '')) = 'owner') DESC, (LOWER(COALESCE(er.role_key, '')) = 'admin') DESC, e.id ASC LIMIT 1");
            $stmt->execute([$t]);
            $ownerId = (int)$stmt->fetchColumn();
            if ($ownerId > 0) return $ownerId;

            // Fallback: Primary active staff of this tenant
            $fbStmt = $pdo->prepare("SELECT id FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY id ASC LIMIT 1");
            $fbStmt->execute([$t]);
            $fbId = (int)$fbStmt->fetchColumn();
            return $fbId > 0 ? $fbId : null;
        } catch (Throwable) {
            return null;
        }
    }
}
