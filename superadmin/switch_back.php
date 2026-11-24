<?php
declare(strict_types=1);

/**
 * Universal Return to Superadmin Command Center Handler (Exit God Mode)
 * 
 * @version 1.2.0 (SemVer 2.0.0)
 * Line limit: < 45 lines (FAANG Rule 3 compliant)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (superadmin_current() === null) {
    header('Location: login.php');
    exit;
}

$role = (string)($_SESSION['superadmin_role'] ?? '');
$wasEmployeeOrPartner = in_array($role, ['employee', 'partner'], true);

if (function_exists('baby_katha_logout_admin')) {
    baby_katha_logout_admin();
}

unset(
    $_SESSION['superadmin_impersonating'],
    $_SESSION['superadmin_role'],
    $_SESSION['active_tenant_id'],
    $_SESSION['employee_data'],
    $_SESSION['partner_data'],
    $_SESSION['employee_user'],
    $_SESSION['partner_user'],
    $_SESSION['admin_user'],
    $_SESSION['admin_impersonating'],
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_email'],
    $_SESSION['user_role'],
    $_SESSION['user_tenant_id'],
    $_SESSION['is_admin']
);

$target = $wasEmployeeOrPartner ? 'employees.php' : 'tenants.php';
header('Location: ' . $target);
exit;
