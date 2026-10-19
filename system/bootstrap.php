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
require_once $rootPath . '/includes/services/db_schema_inspector.php';
require_once $rootPath . '/tracking/helpers.php';
require_once $rootPath . '/includes/services/tenant_resolver_service.php';
require_once $rootPath . '/includes/i18n_helper.php';

// Ensure PDO connection is initialized up front.
baby_katha_db();

// Guarantee dynamic PHP responses are never cached by client browsers or proxies
if (!headers_sent() && php_sapi_name() !== 'cli') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

if (!empty($_GET['ref']) && !headers_sent()) {
    $refCode = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string)$_GET['ref']));
    if ($refCode !== '') {
        setcookie('_kb_affiliate', $refCode, time() + (30 * 86400), '/');
        $_COOKIE['_kb_affiliate'] = $refCode;
    }
}

if (!function_exists('baby_katha_app_version')) {
    function baby_katha_app_version(): string {
        static $cachedVer = null;
        if ($cachedVer !== null) {
            return $cachedVer;
        }
        $vFile = __DIR__ . '/build_version.txt';
        if (file_exists($vFile)) {
            $c = trim((string)@file_get_contents($vFile));
            if ($c !== '') {
                $cachedVer = $c;
                return $cachedVer;
            }
        }
        $cachedVer = (string)time();
        return $cachedVer;
    }
}

if (!defined('BABY_KATHA_APP_VER')) {
    define('BABY_KATHA_APP_VER', baby_katha_app_version());
}

if (!function_exists('baby_katha_table_has_column')) {
    function baby_katha_table_has_column(PDO $pdo, string $table, string $column): bool {
        static $columnCache = [];
        $key = "{$table}.{$column}";
        if (isset($columnCache[$key])) {
            return $columnCache[$key];
        }
        try {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            $exists = (bool)$stmt->fetchColumn();
            $columnCache[$key] = $exists;
            return $exists;
        } catch (Throwable $e) {
            return false;
        }
    }
}

// Autonomous 24/7/365 Auto-Healing Background Sync Worker (0ms visitor perception via shutdown hook)
if (!defined('LANDER_AUTONOMOUS_WORKER_LOADED')) {
    define('LANDER_AUTONOMOUS_WORKER_LOADED', true);
    require_once $rootPath . '/includes/services/autonomous_sync_worker.php';
    AutonomousSyncWorker::sweepIfNeeded(baby_katha_db());
}

define('LANDER_BOOTSTRAP_LOADED', true);
