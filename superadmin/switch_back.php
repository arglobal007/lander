<?php
declare(strict_types=1);

/**
 * Universal Return to Superadmin Command Center Handler (Exit God Mode)
 * 
 * @version 1.1.0
 * Line limit: < 35 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$wasEmployee = !empty($_SESSION['superadmin_role']) && $_SESSION['superadmin_role'] === 'employee';

if (function_exists('baby_katha_logout_admin')) {
    baby_katha_logout_admin();
}

unset(
    $_SESSION['superadmin_impersonating'],
    $_SESSION['superadmin_role'],
    $_SESSION['active_tenant_id'],
    $_SESSION['employee_data'],
    $_SESSION['admin_user'],
    $_SESSION['admin_impersonating'],
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_email'],
    $_SESSION['user_role'],
    $_SESSION['user_tenant_id'],
    $_SESSION['is_admin']
);

$target = $wasEmployee ? 'employees.php' : 'tenants.php';
header('Location: ' . $target);
exit;
