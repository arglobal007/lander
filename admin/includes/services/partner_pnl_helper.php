<?php
declare(strict_types=1);

/**
 * Partner Profit & Loss Scoping Helper
 * Restricts P&L reporting and filter options for franchise partners and their sub-staff.
 * FAANG Modular Architecture (Strictly Rule 3 Compliant: < 60 lines).
 *
 * @version 1.0.0
 */

class PartnerPnlHelper
{
    public static function applyScope(PDO $pdo, array $currentAdmin, int &$employeeId, array &$filterOptions): bool
    {
        $isPartner = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
        if (!$isPartner) {
            return false;
        }

        $partnerId = (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']);
        require_once dirname(__DIR__, 3) . '/includes/services/branch_staff_service.php';
        $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
        $allowedStaffIds = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));

        if ($employeeId <= 0 || !in_array($employeeId, $allowedStaffIds, true)) {
            $employeeId = $partnerId;
        }

        if (!empty($filterOptions['employees'])) {
            $filterOptions['employees'] = array_values(array_filter($filterOptions['employees'], static fn($e) => in_array((int)$e['id'], $allowedStaffIds, true)));
        }

        require_once dirname(__DIR__, 3) . '/includes/services/employee_page_assignment_service.php';
        $activeTenantId = (int)($currentAdmin['tenant_id'] ?? 2);
        $allowedFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, $activeTenantId);
        $allowedFbIds = array_map(static fn($f) => (int)$f['id'], $allowedFbs);

        if (!empty($filterOptions['fb_pages'])) {
            $filterOptions['fb_pages'] = array_values(array_filter($filterOptions['fb_pages'], static fn($f) => in_array((int)$f['id'], $allowedFbIds, true)));
        }
        $filterOptions['landing_pages'] = [];

        return true;
    }
}
