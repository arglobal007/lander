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
        $tenantId = $activeHostTenantId > 1 ? $activeHostTenantId : (!empty($checkoutProfileTenantId) ? (int)$checkoutProfileTenantId : 1);
        $assignedEmployeeId = null;

        if ($tenantId === 1 && $sourceLandingPageId > 0) {
            try {
                $lpTenantStmt = $pdo->prepare("SELECT tenant_id FROM landing_pages WHERE id = ? LIMIT 1");
                $lpTenantStmt->execute([$sourceLandingPageId]);
                $lpTenant = (int)$lpTenantStmt->fetchColumn();
                if ($lpTenant > 0) $tenantId = $lpTenant;
            } catch (Throwable $e) {}
        }

        if ($tenantId === 1 && !empty($sourceFilename) && preg_match('/^misty[-_]/i', $sourceFilename)) {
            $tenantId = 2;
        }

        // Autonomous round-robin assignment among assigned active staff
        if ($sourceLandingPageId > 0) {
            try {
                $empStmt = $pdo->prepare("SELECT lpa.employee_id FROM landing_page_assignments lpa JOIN employees e ON e.id = lpa.employee_id WHERE lpa.landing_page_id = ? AND (e.is_active = 1) ORDER BY lpa.id ASC");
                $empStmt->execute([$sourceLandingPageId]);
                $assignedList = array_map('intval', $empStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
                if (!empty($assignedList)) {
                    $lastEmpStmt = $pdo->prepare("SELECT assigned_employee_id FROM orders WHERE source_landing_page_id = ? AND assigned_employee_id IS NOT NULL ORDER BY id DESC LIMIT 1");
                    $lastEmpStmt->execute([$sourceLandingPageId]);
                    $lastEmpId = (int)$lastEmpStmt->fetchColumn();
                    $idx = array_search($lastEmpId, $assignedList, true);
                    $nextIdx = ($idx === false || $idx === count($assignedList) - 1) ? 0 : $idx + 1;
                    $assignedEmployeeId = $assignedList[$nextIdx];
                }
            } catch (Throwable $e) {}
        }

        // Ironclad Sukdeb Protection Invariant: Any Sukdeb order ALWAYS pins to Main Shop (tenant_id = 1) and assigns to Sukdeb Paul (employee_id = 3)
        if (!empty($sourceFilename) && stripos($sourceFilename, 'sukdeb') !== false) {
            $tenantId = 1;
            $assignedEmployeeId = 3;
        } elseif ($assignedEmployeeId === 3 || $tenantId === 3) {
            // Fallback JS Kids Mart (Shop 3 inactive) to Main Shop (Tenant 1)
            $tenantId = 1;
        }

        return [
            'tenant_id' => $tenantId,
            'assigned_employee_id' => $assignedEmployeeId
        ];
    }
}
