<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$wasAdmin = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_impersonator']);

// Restore original Master Admin session via switch_employee.php?exit=1
if ($wasAdmin) {
    header('Location: ../admin/switch_employee.php?exit=1');
    exit;
}

// Clear Partner & Employee context
unset(
    $_SESSION['partner_data'],
    $_SESSION['employee_data'],
    $_SESSION['admin_impersonating'],
    $_SESSION['admin_impersonator'],
    $_SESSION['employee_csrf_token'],
    $_SESSION['partner_csrf_token']
);

header('Location: login.php');
exit;
