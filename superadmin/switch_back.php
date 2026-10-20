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

unset(
    $_SESSION['superadmin_impersonating'],
    $_SESSION['superadmin_role'],
    $_SESSION['active_tenant_id'],
    $_SESSION['employee_data'],
    $_SESSION['admin_user']
);

$target = $wasEmployee ? 'employees.php' : 'tenants.php';
header('Location: ' . $target);
exit;
