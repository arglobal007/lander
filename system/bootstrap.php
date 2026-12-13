<?php
declare(strict_types=1);

if (defined('LANDER_BOOTSTRAP_LOADED')) {
    return;
}
date_default_timezone_set('Asia/Dhaka');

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
require_once $rootPath . '/includes/services/warehouse_godown_deduction_service.php';
require_once $rootPath . '/includes/i18n_helper.php';
baby_katha_db(); // Ensure PDO connection is initialized up front.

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

// Enterprise Ad-Tracking Click ID Persistence (fbclid, _fbc, ttclid, gclid)
if (!headers_sent() && php_sapi_name() !== 'cli') {
    if (!empty($_GET['fbclid'])) {
        $cleanFbclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['fbclid']);
        if ($cleanFbclid !== '') {
            $fbcVal = 'fb.1.' . (int)round(microtime(true) * 1000) . '.' . $cleanFbclid;
            setcookie('fbclid', $cleanFbclid, time() + (90 * 86400), '/', '', true, false);
            setcookie('_fbc', $fbcVal, time() + (90 * 86400), '/', '', true, false);
            $_COOKIE['fbclid'] = $cleanFbclid;
            $_COOKIE['_fbc'] = $fbcVal;
        }
    }
    if (!empty($_GET['ttclid'])) {
        $cleanTtclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['ttclid']);
        if ($cleanTtclid !== '') {
            setcookie('ttclid', $cleanTtclid, time() + (30 * 86400), '/', '', true, false);
            $_COOKIE['ttclid'] = $cleanTtclid;
        }
    }
    if (!empty($_GET['gclid'])) {
        $cleanGclid = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['gclid']);
        if ($cleanGclid !== '') {
            setcookie('gclid', $cleanGclid, time() + (90 * 86400), '/', '', true, false);
            $_COOKIE['gclid'] = $cleanGclid;
        }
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
        if (isset($columnCache[$key])) return $columnCache[$key];
        try {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            $exists = (bool)$stmt->fetchColumn();
            $columnCache[$key] = $exists;
            return $exists;
        } catch (Throwable $e) { return false; }
    }
}

// Autonomous 24/7/365 Auto-Healing Background Sync Worker
if (!defined('LANDER_AUTONOMOUS_WORKER_LOADED')) {
    define('LANDER_AUTONOMOUS_WORKER_LOADED', true);
    $isAjaxOrApi = (function_exists('baby_katha_request_is_ajax') && baby_katha_request_is_ajax()) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || preg_match('#/(?:ajax_|api_|api/|worker_)#i', (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''));
    $isStaffOrCli = (php_sapi_name() === 'cli') || preg_match('#/(?:admin|employee|superadmin|staff)#i', (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['SCRIPT_NAME'] ?? ''));
    if (!$isAjaxOrApi && $isStaffOrCli) {
        require_once $rootPath . '/includes/services/autonomous_sync_worker.php';
        AutonomousSyncWorker::sweepIfNeeded(baby_katha_db());
    }
}

define('LANDER_BOOTSTRAP_LOADED', true);
