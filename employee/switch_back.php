<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$wasAdmin = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['superadmin_logged_in']);

// Clear Employee and Partner impersonation context
unset($_SESSION['employee_data']);
unset($_SESSION['partner_data']);
unset($_SESSION['admin_impersonating']);
unset($_SESSION['admin_impersonator']);
unset($_SESSION['employee_csrf_token']);
unset($_SESSION['partner_csrf_token']);

// Redirect safely back to Admin if impersonating, otherwise employee login
if ($wasAdmin) {
    header('Location: ../admin/employees.php');
} else {
    header('Location: login.php');
}
exit;
