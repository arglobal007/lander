<?php
declare(strict_types=1);

/**
 * Route Alias: Forward edit_employee.php to employees.php
 * Strictly < 15 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Location: employees.php', true, 302);
exit;
