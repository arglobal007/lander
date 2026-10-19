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
        $limitedRoles = ['order_manager', 'ops_manager', 'ops_agent', 'fulfillment_agent'];
        $restricted = in_array($role, $limitedRoles, true);

        $scope = [
            'restricted' => $restricted,
            'role' => $role,
            'employee_id' => null,
            'landing_page_ids' => [],
            'warning' => null,
            'is_admin' => !$restricted,
        ];

        if (!$restricted) {
            return $scope;
        }

        $email = trim((string)($adminUser['email'] ?? ''));
        if ($email === '') {
            $scope['warning'] = 'Admin profile is missing an email address. Please update your account to unlock order access.';
            return $scope;
        }

        $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $employeeStmt = $pdo->prepare('SELECT id FROM employees WHERE email = :email AND tenant_id = :tid LIMIT 1');
        $employeeStmt->execute(['email' => $email, 'tid' => $activeTenantId]);
        $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$employee) {
            $scope['warning'] = 'No employee profile linked.';
            return $scope;
        }

        $scope['employee_id'] = (int)$employee['id'];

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
    function lander_orders_collect_employees(PDO $pdo, ?int $tenantId = null): array
    {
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
    function lander_orders_collect_landing_pages(PDO $pdo, ?int $tenantId = null): array
    {
        $tid = ($tenantId !== null && $tenantId > 0) ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $stmt = $pdo->prepare(
            "SELECT id, COALESCE(NULLIF(title, ''), filename) AS title
             FROM landing_pages
             WHERE tenant_id = :tenant_id
             ORDER BY title ASC"
        );
        $stmt->execute(['tenant_id' => $tid]);
        return array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'title' => $row['title'] ?? 'Landing Page',
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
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
