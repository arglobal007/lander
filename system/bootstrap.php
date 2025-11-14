<?php
declare(strict_types=1);

if (defined('LANDER_BOOTSTRAP_LOADED')) {
    return;
}

$rootPath = dirname(__DIR__);

define('LANDER_ROOT_PATH', $rootPath);
define('LANDER_APP_START', microtime(true));

// Environment + application level configuration.
require_once $rootPath . '/includes/config.php';
require_once $rootPath . '/config.php';

// Database + helper layer.
require_once $rootPath . '/includes/db.php';
require_once $rootPath . '/includes/functions.php';
require_once $rootPath . '/tracking/helpers.php';

// Ensure PDO connection is initialized up front.
baby_katha_db();

define('LANDER_BOOTSTRAP_LOADED', true);
