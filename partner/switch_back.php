<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$wasAdmin = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['superadmin_logged_in']);

// Clear Partner & Employee impersonation context
unset($_SESSION['partner_data']);
unset($_SESSION['employee_data']);
unset($_SESSION['admin_impersonating']);
unset($_SESSION['admin_impersonator']);
unset($_SESSION['employee_csrf_token']);
unset($_SESSION['partner_csrf_token']);

// Redirect safely back to Admin Franchise Hub if impersonating, otherwise partner login
if ($wasAdmin) {
    header('Location: ../admin/district_franchise_hub.php');
} else {
    header('Location: login.php');
}
exit;
