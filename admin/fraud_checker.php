<?php
declare(strict_types=1);

/**
 * Route Alias: fraud_checker.php -> fraud_manager.php
 * Backward-compatibility bridge preventing 404s.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Location: fraud_manager.php', true, 301);
exit;
