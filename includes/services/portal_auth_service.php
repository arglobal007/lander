<?php
declare(strict_types=1);

/**
 * Portal Authentication & Session Guard Service (Admin & Employee)
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_login_admin')) {
    function baby_katha_login_admin(array $admin): void
    {
        session_regenerate_id(true); 
        $_SESSION['user_id'] = $admin['id'] ?? null;
        $_SESSION['user_name'] = $admin['name'] ?? null;
        $_SESSION['user_email'] = $admin['email'] ?? null;
        $_SESSION['user_role'] = $admin['role'] ?? null;
        $_SESSION['user_tenant_id'] = (int)($admin['tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1));
        $_SESSION['active_tenant_id'] = (int)($admin['tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1));
        $_SESSION['is_admin'] = true;
    }
}

if (!function_exists('baby_katha_logout_admin')) {
    function baby_katha_logout_admin(): void
    {
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['user_email'],
            $_SESSION['user_role'],
            $_SESSION['user_tenant_id'],
            $_SESSION['is_admin'],
            $_SESSION['active_tenant_id']
        );
        if (defined('ADMIN_SESSION_KEY') && isset($_SESSION[ADMIN_SESSION_KEY])) {
            unset($_SESSION[ADMIN_SESSION_KEY]);
        }
    }
}

if (!function_exists('baby_katha_current_admin')) {
    function baby_katha_current_admin(): ?array
    {
        if (!empty($_SESSION['user_id']) && !empty($_SESSION['is_admin'])) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'role' => $_SESSION['user_role'],
                'tenant_id' => (int)($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)),
            ];
        }
        if (defined('ADMIN_SESSION_KEY') && !empty($_SESSION[ADMIN_SESSION_KEY])) {
            $legacy = $_SESSION[ADMIN_SESSION_KEY];
            if (is_array($legacy)) {
                $legacy['tenant_id'] = (int)($legacy['tenant_id'] ?? ($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)));
                return $legacy;
            }
        }
        return null;
    }
}

if (!function_exists('baby_katha_require_admin')) {
    function baby_katha_require_admin(): void
    {
        $admin = baby_katha_current_admin();
        if ($admin === null) {
            $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
            if ($requestUri !== '' && !preg_match('#/(?:login|logout)\.php#i', $requestUri)) {
                $_SESSION['admin_redirect_after_login'] = $requestUri;
            }
            if (function_exists('lander_redirect')) {
                lander_redirect('admin/login.php');
            }
        }

        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $adminTenantId = (int)($admin['tenant_id'] ?? ($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)));
        if ($activeHostTenantId > 1 && ($admin['role'] ?? '') !== 'super_admin' && $adminTenantId !== $activeHostTenantId) {
            baby_katha_logout_admin();
            if (function_exists('lander_redirect')) {
                lander_redirect('admin/login.php');
            }
        }
    }
}

if (!function_exists('baby_katha_consume_admin_redirect')) {
    function baby_katha_consume_admin_redirect(): ?string
    {
        $target = '';
        if (!empty($_SESSION['admin_redirect_after_login'])) {
            $target = (string)$_SESSION['admin_redirect_after_login'];
        }
        unset($_SESSION['admin_redirect_after_login']);

        $trimmed = trim($target);
        if ($trimmed === '' || preg_match('#/(?:login|logout)\.php#i', $trimmed)) {
            return null;
        }

        return $trimmed;
    }
}

if (!function_exists('baby_katha_require_admin_ajax')) {
    function baby_katha_require_admin_ajax(): void
    {
        $admin = baby_katha_current_admin();
        if ($admin === null) {
            if (function_exists('baby_katha_json_response')) {
                baby_katha_json_response(
                    ['status' => 'error', 'message' => 'Authentication required. Your session has expired.'],
                    401
                );
            }
            exit;
        }
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $adminTenantId = (int)($admin['tenant_id'] ?? ($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)));
        if ($activeHostTenantId > 1 && ($admin['role'] ?? '') !== 'super_admin' && $adminTenantId !== $activeHostTenantId) {
            if (function_exists('baby_katha_json_response')) {
                baby_katha_json_response(
                    ['status' => 'error', 'message' => 'Unauthorized for this store domain.'],
                    403
                );
            }
            exit;
        }
    }
}

if (!function_exists('baby_katha_current_employee')) {
    function baby_katha_current_employee(): ?array
    {
        $payload = $_SESSION['employee_data'] ?? null;
        if (!is_array($payload) || empty($payload['id'])) {
            return null;
        }

        return [
            'id' => (int)$payload['id'],
            'name' => (string)($payload['name'] ?? ''),
            'email' => (string)($payload['email'] ?? ''),
            'phone' => (string)($payload['phone'] ?? ''),
            'tenant_id' => (int)($payload['tenant_id'] ?? 1),
            'role_id' => (int)($payload['role_id'] ?? 1),
            'role_name' => (string)($payload['role_name'] ?? 'Order Manager'),
            'role_key' => (string)($payload['role_key'] ?? 'order_manager'),
        ];
    }
}

if (!function_exists('baby_katha_require_employee')) {
    function baby_katha_require_employee(): array
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
            header('Pragma: no-cache');
            header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
        }
        $employee = baby_katha_current_employee();
        if ($employee === null) {
            if (function_exists('lander_redirect')) {
                lander_redirect('employee/login.php');
            }
        }
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        if ($activeHostTenantId > 1 && (int)($employee['tenant_id'] ?? 1) !== $activeHostTenantId) {
            unset($_SESSION['employee_data']);
            if (function_exists('lander_redirect')) {
                lander_redirect('employee/login.php');
            }
        }
        return (array)$employee;
    }
}

if (!function_exists('baby_katha_require_employee_ajax')) {
    function baby_katha_require_employee_ajax(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
            header('Pragma: no-cache');
            header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
        }
        if (baby_katha_current_employee() === null) {
            if (function_exists('baby_katha_json_response')) {
                baby_katha_json_response(
                    ['success' => false, 'message' => 'Authentication required.'],
                    401
                );
            }
            exit;
        }
    }
}
