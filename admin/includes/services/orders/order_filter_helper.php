<?php
declare(strict_types=1);

/**
 * Order Filter & Scope Helper
 * Provides metadata, scope authorization, token security, and collection lookups for Orders Hub.
 *
 * @package Khajurabazar
 * @version 3.384.0
 */

require_once __DIR__ . '/order_status_options_helper.php';

if (!function_exists('lander_orders_scope')) {
    function lander_orders_scope(PDO $pdo, array $adminUser): array
    {
        $role = strtolower((string)($adminUser['role'] ?? ''));
        $isPartner = !empty($adminUser['is_partner']) || $role === 'partner_admin';
        $limitedRoles = ['order_manager', 'ops_manager', 'ops_agent', 'fulfillment_agent', 'tele_sales'];
        $restricted = in_array($role, $limitedRoles, true) && !$isPartner;

        $switchedTenant = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
        $activeTenantId = ($switchedTenant > 0) ? $switchedTenant : (!empty($adminUser['tenant_id']) ? (int)$adminUser['tenant_id'] : 1);

        $scope = [
            'restricted' => $restricted,
            'role' => $role,
            'employee_id' => null,
            'landing_page_ids' => [],
            'warning' => null,
            'is_admin' => !$restricted,
            'is_partner' => $isPartner,
            'tenant_id' => $activeTenantId,
        ];

        if ($isPartner) {
            $partnerId = (int)($adminUser['employee_id'] ?? $adminUser['id']);
            require_once dirname(__DIR__, 4) . '/includes/services/branch_staff_service.php';
            require_once dirname(__DIR__, 4) . '/includes/services/employee_page_assignment_service.php';
            
            $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
            $staffIds = array_column($subStaff, 'id');
            $teamIds = array_merge([$partnerId], array_map('intval', $staffIds));

            $branchId = (int)($adminUser['branch_id'] ?? 0);
            $storeId = (int)($adminUser['pathao_store_id'] ?? 0);
            $tenantId = (int)($adminUser['tenant_id'] ?? 1);
            if ($branchId <= 0 || $storeId <= 0) {
                $pBranch = BranchStaffService::getPartnerBranch($pdo, $partnerId);
                if ($pBranch) {
                    if ($branchId <= 0) $branchId = (int)($pBranch['id'] ?? 0);
                    if ($storeId <= 0) $storeId = (int)($pBranch['pathao_store_id'] ?? 0);
                }
            }
            $allowedFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, $tenantId);
            $fbIds = array_column($allowedFbs, 'id');

            $scope['is_admin'] = true;
            $scope['partner_id'] = $partnerId;
            $scope['team_ids'] = $teamIds;
            $scope['branch_id'] = $branchId;
            $scope['store_id'] = $storeId;
            $scope['fb_page_ids'] = $fbIds;
            return $scope;
        }

        if (!$restricted) {
            return $scope;
        }

        $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($adminUser['tenant_id'] ?? 1);
        $employee = null;
        if (!empty($adminUser['employee_id'])) {
            $employee = $pdo->query("SELECT id, branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = " . (int)$adminUser['employee_id'])->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$employee && !empty($adminUser['id']) && !empty($adminUser['is_employee'])) {
            $employee = $pdo->query("SELECT id, branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = " . (int)$adminUser['id'])->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$employee) {
            $email = trim((string)($adminUser['email'] ?? ''));
            if ($email !== '') {
                $employeeStmt = $pdo->prepare('SELECT id, branch_id, pathao_store_id, parent_employee_id FROM employees WHERE email = :email LIMIT 1');
                $employeeStmt->execute(['email' => $email]);
                $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        }

        if (!$employee) {
            $scope['warning'] = 'No employee profile linked.';
            return $scope;
        }

        $scope['employee_id'] = (int)$employee['id'];
        $bId = (int)($employee['branch_id'] ?? ($adminUser['branch_id'] ?? 0));
        $stId = (int)($employee['pathao_store_id'] ?? ($adminUser['pathao_store_id'] ?? 0));
        if (!$bId && !empty($employee['parent_employee_id'])) {
            $pe = $pdo->query("SELECT branch_id, pathao_store_id FROM employees WHERE id = " . (int)$employee['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
            $bId = (int)($pe['branch_id'] ?? 0);
            $stId = (int)($pe['pathao_store_id'] ?? 0);
        }
        $scope['branch_id'] = $bId;
        $scope['store_id'] = $stId;

        try {
            require_once dirname(__DIR__, 4) . '/includes/services/manual_order_service.php';
            $fbs = ManualOrderService::getFbPages($pdo, $activeTenantId, $scope['employee_id']);
            $scope['fb_page_ids'] = array_column($fbs, 'id');
        } catch (Throwable) { $scope['fb_page_ids'] = []; }

        $landingStmt = $pdo->prepare('SELECT lpa.landing_page_id FROM landing_page_assignments lpa JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :employee_id AND lp.tenant_id = :tid');
        $landingStmt->execute(['employee_id' => $scope['employee_id'], 'tid' => $activeTenantId]);
        $landingIds = array_map('intval', $landingStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $scope['landing_page_ids'] = $landingIds;

        if (empty($landingIds)) {
            $scope['warning'] = 'No landing pages assigned.';
        }

        return $scope;
    }
}

if (!function_exists('lander_orders_collect_employees')) {
    function lander_orders_collect_employees(PDO $pdo, ?int $tenantId = null, ?array $scope = null): array
    {
        if (!empty($scope['is_partner']) && !empty($scope['team_ids'])) {
            $inSql = implode(',', array_map('intval', $scope['team_ids']));
            $stmt = $pdo->query("SELECT id, name FROM employees WHERE id IN ({$inSql}) AND is_active = 1 ORDER BY (is_partner = 1) DESC, name ASC");
            return array_map(static fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'] ?? 'Staff'], $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : []);
        }
        $tid = ($tenantId !== null && $tenantId > 0) ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $stmt = $pdo->prepare('SELECT id, name FROM employees WHERE is_active = 1 AND tenant_id = :tenant_id ORDER BY name ASC');
        $stmt->execute(['tenant_id' => $tid]);
        return array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'name' => $row['name'] ?? 'Employee',
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }
}

if (!function_exists('lander_orders_collect_landing_pages')) {
    function lander_orders_collect_landing_pages(PDO $pdo, ?int $tenantId = null, ?int $employeeId = null): array
    {
        $tid = ($tenantId !== null && $tenantId > 0) ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $tCond = ($tid === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . (int)$tid;

        $formatTitle = static function (array $r): string {
            $t = trim((string)($r['title'] ?? ''));
            $fn = trim((string)($r['filename'] ?? ''));
            if ($t === '') return $fn !== '' ? $fn : 'Landing Page';
            if ($fn !== '' && !str_contains($t, $fn)) {
                return "{$t} — {$fn}";
            }
            return $t;
        };

        if ($employeeId !== null && $employeeId > 0) {
            try {
                $e = $pdo->query("SELECT id, role_id, role_key, parent_employee_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                $rid = (int)($e['role_id'] ?? 0);
                $rk = strtolower(trim((string)($e['role_key'] ?? '')));
                $isRestricted = ($rid !== 99 && !in_array($rk, ['owner', 'business_owner', 'super_admin', 'admin'], true));

                if ($isRestricted) {
                    $st = $pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = ? AND {$tCond} ORDER BY title ASC");
                    $st->execute([$employeeId]);
                    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

                    if (empty($rows) && !empty($e['parent_employee_id'])) {
                        $st->execute([(int)$e['parent_employee_id']]);
                        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    return array_map(static fn($r) => ['id' => (int)$r['id'], 'title' => $formatTitle($r), 'filename' => $r['filename'] ?? ''], $rows);
                }
            } catch (Throwable) {}
        }

        $stmt = $pdo->prepare("SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename FROM landing_pages lp WHERE {$tCond} ORDER BY title ASC");
        $stmt->execute();
        return array_map(static fn($r) => ['id' => (int)$r['id'], 'title' => $formatTitle($r), 'filename' => $r['filename'] ?? ''], $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }
}

if (!function_exists('lander_orders_collect_products')) {
    function lander_orders_collect_products(PDO $pdo, ?int $tenantId = null): array
    {
        try {
            $tid = ($tenantId !== null && $tenantId > 0) ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $stmt = $pdo->prepare("SELECT id, name FROM products WHERE deleted_at IS NULL AND tenant_id = :tenant_id ORDER BY name ASC");
            $stmt->execute(['tenant_id' => $tid]);
            return array_map(static function (array $row): array {
                return [
                    'id' => (int)$row['id'],
                    'name' => $row['name'] ?? 'Product',
                ];
            }, $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : []);
        } catch (Throwable $e) {
            return [];
        }
    }
}
