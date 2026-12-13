<?php

declare(strict_types=1);

/**
 * Global Application Configuration Bootstrap
 * Initializes session management, environment secrets, and site constants.
 *
 * @package Khajurabazar
 * @version 3.126.0
 */

if (!function_exists('baby_katha_initialize_session_storage')) {
    function baby_katha_initialize_session_storage(): void
    {
        static $sessionStorageInitialized = false;

        if ($sessionStorageInitialized || session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }

        $sessionStorageInitialized = true;
        $sessionDirectory = __DIR__ . '/../storage/sessions';

        if (!is_dir($sessionDirectory)) {
            @mkdir($sessionDirectory, 0700, true);
        }

        if (is_dir($sessionDirectory) && is_writable($sessionDirectory)) {
            session_save_path($sessionDirectory);
            // FAANG-Grade Zero-Lag Session Janitor (non-blocking streaming tick, max 15ms budget)
            $janitorPath = __DIR__ . '/services/session_janitor_service.php';
            if (is_file($janitorPath)) {
                require_once $janitorPath;
                if (class_exists('SessionJanitorService')) {
                    SessionJanitorService::tick($sessionDirectory);
                    if (mt_rand(1, 100) <= 2) {
                        SessionJanitorService::rotateLog(__DIR__ . '/../logs/app.log');
                    }
                }
            }
        }
        @ini_set('session.gc_maxlifetime', '259200');
    }
}

if (!function_exists('baby_katha_session_cookie_options')) {
    function baby_katha_session_cookie_options(): array
    {
        $current = session_get_cookie_params();
        $domain = '';
        if (is_array($current) && isset($current['domain']) && is_string($current['domain'])) {
            $domain = $current['domain'];
        }

        $isSecure = false;
        $httpsFlag = $_SERVER['HTTPS'] ?? '';
        if ($httpsFlag !== '' && strtolower((string)$httpsFlag) !== 'off') {
            $isSecure = true;
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            foreach (explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO']) as $proto) {
                if (trim(strtolower($proto)) === 'https') {
                    $isSecure = true;
                    break;
                }
            }
        }

        return [
            'lifetime' => 2592000,
            'path' => '/',
            'domain' => $domain,
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    baby_katha_initialize_session_storage();
    session_set_cookie_params(baby_katha_session_cookie_options());
    session_start();
}

require_once __DIR__ . '/helpers/env_loader_helper.php';

if (!defined('BABY_KATHA_ENV_LOADED')) {
    baby_katha_bootstrap_env();
    define('BABY_KATHA_ENV_LOADED', true);
}

$logDirectory = __DIR__ . '/../logs';
if (!is_dir($logDirectory)) {
    @mkdir($logDirectory, 0775, true);
}

$appLogFile = $logDirectory . '/app.log';
if (!file_exists($appLogFile)) {
    @touch($appLogFile);
}

$appDebug = $_ENV['APP_DEBUG'] ?? '1';
$isDebugEnabled = in_array(strtolower((string)$appDebug), ['1', 'true', 'on', 'yes'], true);

ini_set('log_errors', '1');
ini_set('error_log', $appLogFile);
ini_set('display_errors', $isDebugEnabled ? '1' : '0');
error_reporting($isDebugEnabled ? E_ALL : E_ALL & ~E_NOTICE & ~E_STRICT);

define('APP_LOG_FILE', $appLogFile);
define('APP_LOG_DEBUG', $isDebugEnabled);

if (!function_exists('baby_katha_detect_base_url')) {
    function baby_katha_detect_base_url(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '' && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $forwardedHostParts = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST']);
            $host = trim($forwardedHostParts[0]);
        }
        if ($host === '') {
            $host = $_SERVER['SERVER_NAME'] ?? '';
        }

        if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
            $scheme = 'http';
            $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
            if ($forwardedProto !== '') {
                $parts = explode(',', $forwardedProto);
                $candidate = strtolower(trim($parts[0]));
                if ($candidate === 'https' || $candidate === 'http') {
                    $scheme = $candidate;
                }
            } elseif (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
                $scheme = 'https';
            }
            return rtrim($scheme . '://' . $host, '/');
        }

        $envUrl = $_ENV['BASE_URL'] ?? '';
        if ($envUrl !== '') {
            return rtrim($envUrl, '/');
        }

        $scheme = 'http';
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if ($forwardedProto !== '') {
            $parts = explode(',', $forwardedProto);
            $candidate = strtolower(trim($parts[0]));
            if ($candidate === 'https' || $candidate === 'http') {
                $scheme = $candidate;
            }
        } elseif (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            $scheme = 'https';
        }

        if ($host === '') {
            $host = 'localhost';
        }

        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $projectRootReal = realpath(__DIR__ . '/..');
        $basePath = '';

        if ($documentRoot !== '' && $projectRootReal !== false) {
            $normalizedDocRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
            $normalizedProjectRoot = str_replace('\\', '/', $projectRootReal);

            $docRootLower = strtolower($normalizedDocRoot);
            $projectRootLower = strtolower($normalizedProjectRoot);
            $docRootLength = strlen($docRootLower);

            if ($docRootLength > 0 && strncmp($projectRootLower, $docRootLower, $docRootLength) === 0) {
                $relativePath = substr($normalizedProjectRoot, $docRootLength);
                $basePath = trim($relativePath, '/');
            }
        }

        $url = $scheme . '://' . $host;
        if ($basePath !== '') {
            $url .= '/' . $basePath;
        }

        return rtrim($url, '/');
    }
}

define('APP_NAME', $_ENV['APP_NAME'] ?? 'Baby Katha');
define('BASE_URL', baby_katha_detect_base_url());

define('DB_HOST', $_ENV['DB_HOST'] ?? '127.0.0.1');
define('DB_PORT', (int)($_ENV['DB_PORT'] ?? 3306));
define('DB_NAME', $_ENV['DB_NAME'] ?? 'baby_katha');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

define('ADMIN_SESSION_KEY', $_ENV['ADMIN_SESSION_KEY'] ?? 'baby_katha_admin');

if (!defined('BABY_KATHA_APP_VER')) {
    $vFile = __DIR__ . '/../system/build_version.txt';
    $v = file_exists($vFile) ? trim((string)@file_get_contents($vFile)) : '';
    define('BABY_KATHA_APP_VER', $v !== '' ? $v : '3.738.0');
}

if (!defined('DEFAULT_USD_BDT_RATE')) {
    define('DEFAULT_USD_BDT_RATE', (float)($_ENV['DEFAULT_USD_BDT_RATE'] ?? 135.00));
}

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Dhaka');
