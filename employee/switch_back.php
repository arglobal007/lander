<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

// Clear Employee and Partner impersonation context
unset($_SESSION['employee_data']);
unset($_SESSION['partner_data']);
unset($_SESSION['admin_impersonating']);
unset($_SESSION['admin_impersonator']);
unset($_SESSION['employee_csrf_token']);
unset($_SESSION['partner_csrf_token']);

// Redirect safely back to Admin Employees Command Center
header('Location: ../admin/employees.php');
exit;
