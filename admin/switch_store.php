<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Tenant Store Switcher Deprecation Guard
 * Strictly < 30 lines (FAANG Rule 3).
 * Store switching is exclusively handled by superadmin/switch_tenant.php.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

if (!empty($_SESSION['superadmin_logged_in'])) {
    header('Location: ../superadmin/tenants.php');
} else {
    header('Location: index.php');
}
exit;
