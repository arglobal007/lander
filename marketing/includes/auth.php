<?php
declare(strict_types=1);

/**
 * Marketing Portal Auth & Session Guard
 * Supports Admin auto-pass, Marketer session, and CSRF protection.
 * Strictly < 100 lines.
 */

require_once __DIR__ . '/../../system/bootstrap.php';

if (!function_exists('marketing_current_user')) {
    function marketing_current_user(): ?array
    {
        // 1. Check if logged in as Admin
        if (function_exists('baby_katha_current_admin')) {
            $admin = baby_katha_current_admin();
            if (!empty($admin['id'])) {
                return [
                    'id'        => (int)$admin['id'],
                    'name'      => $admin['name'] ?? 'Super Admin',
                    'email'     => $admin['email'] ?? 'admin@store',
                    'role'      => 'admin',
                    'badge'     => 'Admin Boss',
                    'tenant_id' => (int)($admin['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1)),
                ];
            }
        }

        // 2. Check dedicated marketing session
        if (!empty($_SESSION['marketing_user']['id'])) {
            $mUser = $_SESSION['marketing_user'];
            if (empty($mUser['tenant_id'])) {
                $mUser['tenant_id'] = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            }
            return $mUser;
        }

        // 3. Check Employee session
        if (!empty($_SESSION['employee_data']['id'])) {
            $emp = $_SESSION['employee_data'];
            return [
                'id'        => (int)$emp['id'],
                'name'      => $emp['name'] ?? 'Team Member',
                'email'     => $emp['email'] ?? 'emp@store',
                'role'      => 'marketer',
                'badge'     => 'Growth Marketer',
                'tenant_id' => (int)($emp['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1)),
            ];
        }

        return null;
    }
}

if (!function_exists('marketing_require_auth')) {
    function marketing_require_auth(): array
    {
        $user = marketing_current_user();
        if ($user === null) {
            $currentUrl = urlencode($_SERVER['REQUEST_URI'] ?? 'index.php');
            header('Location: login.php?redirect=' . $currentUrl);
            exit;
        }
        return $user;
    }
}

if (!function_exists('marketing_csrf_token')) {
    function marketing_csrf_token(): string
    {
        if (empty($_SESSION['marketing_csrf'])) {
            $_SESSION['marketing_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['marketing_csrf'];
    }
}

if (!function_exists('marketing_verify_csrf')) {
    function marketing_verify_csrf(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['marketing_csrf'])) {
            return false;
        }
        return hash_equals($_SESSION['marketing_csrf'], $token);
    }
}
