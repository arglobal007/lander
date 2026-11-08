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
        $_SESSION['is_partner'] = !empty($admin['is_partner']);
        $_SESSION['is_employee'] = !empty($admin['is_employee']);
        $_SESSION['employee_id'] = (int)($admin['employee_id'] ?? ($admin['id'] ?? 0));
        $_SESSION['branch_id'] = (int)($admin['branch_id'] ?? 0);
        $_SESSION['pathao_store_id'] = (int)($admin['pathao_store_id'] ?? 0);
    }
}

if (!function_exists('baby_katha_logout_admin')) {
    function baby_katha_logout_admin(): void
    {
        unset(
            $_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_role'],
            $_SESSION['user_tenant_id'], $_SESSION['is_admin'], $_SESSION['active_tenant_id'],
            $_SESSION['is_partner'], $_SESSION['is_employee'], $_SESSION['employee_id'],
            $_SESSION['branch_id'], $_SESSION['pathao_store_id']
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
                'id'              => $_SESSION['user_id'],
                'name'            => $_SESSION['user_name'] ?? 'Admin',
                'email'           => $_SESSION['user_email'] ?? '',
                'role'            => $_SESSION['user_role'] ?? 'super_admin',
                'tenant_id'       => (int)($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)),
                'is_partner'      => !empty($_SESSION['is_partner']),
                'is_employee'     => !empty($_SESSION['is_employee']),
                'employee_id'     => (int)($_SESSION['employee_id'] ?? 0),
                'branch_id'       => (int)($_SESSION['branch_id'] ?? 0),
                'pathao_store_id' => (int)($_SESSION['pathao_store_id'] ?? 0),
            ];
        }
        if (defined('ADMIN_SESSION_KEY') && !empty($_SESSION[ADMIN_SESSION_KEY])) {
            $legacy = $_SESSION[ADMIN_SESSION_KEY];
            if (is_array($legacy)) {
                $legacy['tenant_id'] = (int)($legacy['tenant_id'] ?? ($_SESSION['user_tenant_id'] ?? ($_SESSION['active_tenant_id'] ?? 1)));
                $legacy['is_partner'] = !empty($legacy['is_partner']);
                $legacy['is_employee'] = !empty($legacy['is_employee']);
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
            $isAjax = (function_exists('baby_katha_request_is_ajax') && baby_katha_request_is_ajax())
                || preg_match('#/(?:ajax_|api_|api/)#i', (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''));
            if ($isAjax) {
                if (function_exists('baby_katha_json_response')) {
                    baby_katha_json_response(
                        ['status' => 'error', 'success' => false, 'auth_expired' => true, 'message' => 'Authentication required. Your session has expired.'],
                        401
                    );
                } else {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['status' => 'error', 'success' => false, 'auth_expired' => true, 'message' => 'Authentication required. Your session has expired.']);
                    exit;
                }
            }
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
        $isOwnerOrSuper = in_array(strtolower((string)($admin['role'] ?? '')), ['super_admin', 'owner', 'admin'], true) || (int)($admin['tenant_id'] ?? 1) === 1;
        if ($activeHostTenantId > 1 && !$isOwnerOrSuper && $adminTenantId !== $activeHostTenantId) {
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
        $isOwnerOrSuper = in_array(strtolower((string)($admin['role'] ?? '')), ['super_admin', 'owner', 'admin'], true) || (int)($admin['tenant_id'] ?? 1) === 1;
        if ($activeHostTenantId > 1 && !$isOwnerOrSuper && $adminTenantId !== $activeHostTenantId) {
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

require_once __DIR__ . '/employee_designation_service.php';

if (!function_exists('baby_katha_current_employee')) {
    function baby_katha_current_employee(): ?array
    {
        $payload = $_SESSION['employee_data'] ?? null;
        if (is_array($payload) && !empty($payload['id'])) {
            $designation = (string)($payload['designation'] ?? '');
            if ($designation === '') {
                $designation = function_exists('baby_katha_resolve_employee_designation')
                    ? baby_katha_resolve_employee_designation($payload)
                    : ((!empty($payload['is_partner']) && (int)$payload['is_partner'] === 1) ? 'ব্রাঞ্চ ম্যানেজার' : 'অর্ডার ম্যানেজার');
            }

            return [
                'id' => (int)$payload['id'],
                'name' => (string)($payload['name'] ?? ''),
                'email' => (string)($payload['email'] ?? ''),
                'phone' => (string)($payload['phone'] ?? ''),
                'avatar' => (string)($payload['avatar'] ?? ''),
                'tenant_id' => (int)($payload['tenant_id'] ?? 1),
                'role_id' => (int)($payload['role_id'] ?? 1),
                'role_name' => $designation,
                'role_key' => (string)($payload['role_key'] ?? 'order_manager'),
                'is_partner' => (int)($payload['is_partner'] ?? 0),
                'profit_share_pct' => (float)($payload['profit_share_pct'] ?? 50.0),
                'pathao_store_id' => (int)($payload['pathao_store_id'] ?? 0),
                'branch_id' => (int)($payload['branch_id'] ?? 0),
                'branch_name' => (string)($payload['branch_name'] ?? ''),
                'district_name' => (string)($payload['district_name'] ?? ''),
                'designation' => $designation,
            ];
        }

        $admin = baby_katha_current_admin();
        if ($admin !== null) {
            return [
                'id' => (int)($admin['id'] ?? 1),
                'name' => (string)($admin['name'] ?? 'Administrator'),
                'email' => (string)($admin['email'] ?? 'admin@system.local'),
                'phone' => '',
                'avatar' => (string)($admin['avatar'] ?? ''),
                'tenant_id' => (int)($admin['tenant_id'] ?? 1),
                'role_id' => 99,
                'role' => 'admin',
                'role_name' => 'Administrator',
                'role_key' => 'admin',
            ];
        }

        return null;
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
        $admin = baby_katha_current_admin();
        $isAdmin = !empty($_SESSION['admin_logged_in']) 
            || !empty($_SESSION['admin_user']) 
            || !empty($_SESSION['is_admin']) 
            || !empty($_SESSION['admin_impersonating'])
            || (($employee['role'] ?? '') === 'admin')
            || ($admin !== null);

        if ($employee === null) {
            if ($isAdmin) {
                return [
                    'id' => (int)($admin['id'] ?? 1),
                    'name' => (string)($admin['name'] ?? 'Administrator'),
                    'email' => (string)($admin['email'] ?? 'admin@system.local'),
                    'role_id' => 99,
                    'role' => 'admin',
                    'role_name' => 'Administrator',
                    'tenant_id' => (int)($admin['tenant_id'] ?? 1)
                ];
            }
            $isAjax = (function_exists('baby_katha_request_is_ajax') && baby_katha_request_is_ajax())
                || preg_match('#/(?:ajax_|api_|api/)#i', (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''));
            if ($isAjax) {
                if (function_exists('baby_katha_json_response')) {
                    baby_katha_json_response(
                        ['success' => false, 'auth_expired' => true, 'message' => 'লগইন মেয়াদোত্তীর্ণ। পুনরায় লগইন করুন।'],
                        401
                    );
                } else {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'লগইন মেয়াদোত্তীর্ণ। পুনরায় লগইন করুন।'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            if (function_exists('lander_redirect')) {
                lander_redirect('employee/login.php');
            }
        }
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        if ($activeHostTenantId > 1 && (int)($employee['tenant_id'] ?? 1) !== $activeHostTenantId && !$isAdmin) {
            unset($_SESSION['employee_data']);
            if (function_exists('lander_redirect')) {
                lander_redirect('employee/login.php');
            }
        }
        return (array)$employee;
    }
}

if (!function_exists('baby_katha_require_employee_ajax')) {
    function baby_katha_require_employee_ajax(): array
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        }
        $employee = baby_katha_current_employee();
        $admin = baby_katha_current_admin();
        $isAdmin = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['is_admin']) || ($admin !== null);

        if ($employee === null) {
            if ($isAdmin) {
                return [
                    'id' => (int)($admin['id'] ?? 1),
                    'name' => (string)($admin['name'] ?? 'Administrator'),
                    'email' => (string)($admin['email'] ?? 'admin@system.local'),
                    'role_id' => 99,
                    'role' => 'admin',
                    'role_name' => 'Administrator',
                    'tenant_id' => (int)($admin['tenant_id'] ?? 1)
                ];
            }
            if (function_exists('baby_katha_json_response')) {
                baby_katha_json_response(['success' => false, 'auth_expired' => true, 'message' => 'লগইন মেয়াদোত্তীর্ণ। পুনরায় লগইন করুন।'], 401);
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'লগইন মেয়াদোত্তীর্ণ। পুনরায় লগইন করুন।'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        return (array)$employee;
    }
}
