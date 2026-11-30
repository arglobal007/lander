<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$wasAdmin = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_impersonator']) || !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['superadmin_logged_in']);

// Redirect safely back to Admin exit flow if impersonating
if ($wasAdmin) {
    header('Location: ../admin/switch_employee.php?exit=1');
    exit;
}

// Clear Employee and Partner impersonation context
unset(
    $_SESSION['employee_data'],
    $_SESSION['partner_data'],
    $_SESSION['admin_impersonating'],
    $_SESSION['admin_impersonator'],
    $_SESSION['employee_csrf_token'],
    $_SESSION['partner_csrf_token']
);

header('Location: login.php');
exit;
