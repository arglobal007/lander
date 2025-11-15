<?php

/**
 * Global application configuration bootstrap.
 */

if (!function_exists('baby_katha_initialize_session_storage')) {
    function baby_katha_initialize_session_storage(): void
    {
        static $sessionStorageInitialized = false;

        if ($sessionStorageInitialized || session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $sessionStorageInitialized = true;
        $sessionDirectory = __DIR__ . '/../storage/sessions';

        if (!is_dir($sessionDirectory)) {
            @mkdir($sessionDirectory, 0700, true);
        }

        if (is_dir($sessionDirectory) && is_writable($sessionDirectory)) {
            session_save_path($sessionDirectory);
        }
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
            'lifetime' => 0,
            'path' => '/',
            'domain' => $domain,
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }
}

if (session_status() === PHP_SESSION_NONE) {
    baby_katha_initialize_session_storage();
    session_set_cookie_params(baby_katha_session_cookie_options());
    session_start();
}

/**
 * Very small .env loader so we can keep secrets out of version control.
 *
 * Supports simple KEY=VALUE lines with optional quotes and ignores comments.
 *
 * @param string $path
 * @return void
 */
function baby_katha_load_env(string $path): void
{
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }

        if (strpos($line, '=') === false) {
            continue;
        }

        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");

        if ($name === '') {
            continue;
        }

        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

if (!function_exists('baby_katha_env_persistent_path')) {
    function baby_katha_env_persistent_path(): string
    {
        return __DIR__ . '/../storage/.env.persistent';
    }
}

if (!function_exists('baby_katha_seed_env_from_persistent')) {
    function baby_katha_seed_env_from_persistent(string $primary, string $persistent): void
    {
        if (file_exists($primary) || !is_readable($persistent)) {
            return;
        }

        @copy($persistent, $primary);
        @chmod($primary, 0640);
    }
}

if (!function_exists('baby_katha_env_candidate_paths')) {
    function baby_katha_env_candidate_paths(): array
    {
        $base = realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
        $primary = $base . '/.env';
        $localOverride = $base . '/.env.local';
        $persistent = baby_katha_env_persistent_path();
        $deployed = $base . '/.env.deployed';

        baby_katha_seed_env_from_persistent($primary, $persistent);

        $paths = [];
        $hasLocalOverride = is_readable($localOverride);

        if ($hasLocalOverride) {
            // Load shared defaults first, then let .env.local override locally.
            $paths[] = $primary;
            $paths[] = $localOverride;
        } else {
            // No local override present (e.g., production), so fall back to .env only.
            $paths[] = $primary;
        }

        $paths[] = $deployed;
        $paths[] = $persistent;

        $customPath = getenv('LANDER_ENV_PATH') ?: ($_SERVER['LANDER_ENV_PATH'] ?? $_ENV['LANDER_ENV_PATH'] ?? '');
        if ($customPath !== '') {
            $paths[] = $customPath;
        }

        return array_values(array_unique(array_filter($paths, static function ($path) {
            return is_string($path) && $path !== '';
        })));
    }
}

if (!function_exists('baby_katha_bootstrap_env')) {
    function baby_katha_bootstrap_env(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        foreach (baby_katha_env_candidate_paths() as $path) {
            baby_katha_load_env($path);
        }
    }
}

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

        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '' && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $forwardedHostParts = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST']);
            $host = trim($forwardedHostParts[0]);
        }
        if ($host === '') {
            $host = $_SERVER['SERVER_NAME'] ?? '';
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

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Dhaka');
