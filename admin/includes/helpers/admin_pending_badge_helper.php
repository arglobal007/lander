<?php
declare(strict_types=1);

/**
 * Admin Pending Orders Badge Count Helper
 * Extracted from admin/includes/header.php for FAANG Rule 3 compliance (< 60 lines).
 */

require_once dirname(__DIR__, 3) . '/includes/services/fast_transient_cache.php';

function admin_get_pending_badge_count(PDO $pdo, array $adminUser, int $activeTenantId): int
{
    try {
        $isPartnerAdmin = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');
        $isEmpWs = !empty($adminUser['is_employee']) || !empty($_SESSION['admin_impersonating']);

        if ($isPartnerAdmin) {
            $partnerId = (int)($adminUser['employee_id'] ?? ($adminUser['id'] ?? 0));
            require_once dirname(__DIR__, 3) . '/includes/services/branch_staff_service.php';
            $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
            $teamIds = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));
            $teamIn = implode(',', $teamIds);
            $pBranchId = (int)($adminUser['branch_id'] ?? 0);
            return (int)FastTransientCache::remember("pending_badge_t{$activeTenantId}_p{$partnerId}", 15, function() use ($pdo, $activeTenantId, $teamIn, $pBranchId) {
                $w = "LOWER(status) IN ('pending', 'new') AND tenant_id = ? AND deleted_at IS NULL AND (is_duplicate = 0 OR is_duplicate IS NULL) AND (assigned_employee_id IN ({$teamIn})";
                if ($pBranchId > 0) $w .= " OR (branch_id = {$pBranchId} AND (assigned_employee_id IS NULL OR assigned_employee_id = 0 OR assigned_employee_id IN ({$teamIn})))";
                $w .= ")";
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE {$w}");
                $stmt->execute([$activeTenantId]);
                return (int)$stmt->fetchColumn();
            });
        }

        if ($isEmpWs) {
            $empId = (int)($adminUser['employee_id'] ?? ($adminUser['id'] ?? 0));
            return (int)FastTransientCache::remember("pending_badge_t{$activeTenantId}_emp{$empId}", 5, function() use ($pdo, $activeTenantId, $empId) {
                $landingIds = $pdo->query("SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = {$empId}")->fetchAll(PDO::FETCH_COLUMN) ?: [];
                $lpIn = !empty($landingIds) ? implode(',', array_map('intval', $landingIds)) : '';
                $empOrs = ["o.assigned_employee_id = {$empId}", "EXISTS (SELECT 1 FROM order_assignments oa_h WHERE oa_h.order_id = o.id AND oa_h.employee_id = {$empId})"];
                if ($lpIn !== '') {
                    $empOrs[] = "o.source_landing_page_id IN ({$lpIn})";
                    $empOrs[] = "EXISTS (SELECT 1 FROM landing_pages lp_h WHERE lp_h.id IN ({$lpIn}) AND lp_h.filename IS NOT NULL AND lp_h.filename != '' AND (o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND LOWER(lp_h.filename) = LOWER(o.source_filename))";
                }
                $w = "LOWER(o.status) IN ('pending', 'new') AND o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND (" . implode(' OR ', $empOrs) . ")";
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE {$w}");
                $stmt->execute([$activeTenantId]);
                return (int)$stmt->fetchColumn();
            });
        }

        return (int)FastTransientCache::remember("pending_badge_t{$activeTenantId}", 15, function() use ($pdo, $activeTenantId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('pending', 'new') AND tenant_id = ? AND deleted_at IS NULL AND (is_duplicate = 0 OR is_duplicate IS NULL)");
            $stmt->execute([$activeTenantId]);
            return (int)$stmt->fetchColumn();
        });
    } catch (Throwable $e) {
        return 0;
    }
}
