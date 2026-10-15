<?php
declare(strict_types=1);

if (defined('LANDER_FUNCTIONS_LOADED')) {
    return;
}

/**
 * Core Application Functions & Modular Service Bridge
 * Rule 3 Compliant: Modularized architecture (< 300 lines)
 */

require_once __DIR__ . '/helpers/env_loader_helper.php';
require_once __DIR__ . '/services/schema_migration_service.php';
require_once __DIR__ . '/services/landing_repository_service.php';
require_once __DIR__ . '/services/portal_auth_service.php';
require_once __DIR__ . '/services/ai_gateway_service.php';
require_once __DIR__ . '/services/security_vault_service.php';
require_once __DIR__ . '/helpers/product_order_helper.php';
require_once __DIR__ . '/services/employee_dashboard_service.php';

function baby_katha_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (headers_sent($sentFile, $sentLine)) {
        error_log(sprintf('baby_katha_start_session(): Cannot start session; headers sent in %s:%d', (string)$sentFile, (int)$sentLine));
        return;
    }
    if (function_exists('baby_katha_session_cookie_options')) {
        session_set_cookie_params(baby_katha_session_cookie_options());
    }
    session_start();
}

baby_katha_start_session();

if (!function_exists('baby_katha_general_settings_path')) {
    function baby_katha_general_settings_path(?int $tenantId = null): string
    {
        $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }
        $tId = (int)($tenantId ?? 1);
        if ($tId > 1) {
            $isolatedPath = $root . '/storage/general_settings_' . $tId . '.json';
            if (file_exists($isolatedPath)) {
                return $isolatedPath;
            }
        }
        return $root . '/storage/general_settings.json';
    }
}

if (!function_exists('baby_katha_general_settings_defaults')) {
    function baby_katha_general_settings_defaults(): array
    {
        return ['support_phone' => $_ENV['SUPPORT_PHONE'] ?? '', 'support_whatsapp' => $_ENV['SUPPORT_WHATSAPP'] ?? ''];
    }
}

if (!function_exists('baby_katha_general_settings')) {
    function baby_katha_general_settings(?int $tenantId = null): array
    {
        $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }
        $tId = (int)($tenantId ?? 1);

        if (class_exists('TenantSettingsService')) {
            return TenantSettingsService::getSettings($tId);
        }

        $settings = baby_katha_general_settings_defaults();
        $path = baby_katha_general_settings_path($tId);

        if (is_readable($path)) {
            $decoded = json_decode((string)file_get_contents($path), true);
            if (is_array($decoded)) {
                $settings = array_merge($settings, $decoded);
            }
        }
        return $settings;
    }
}

if (!function_exists('baby_katha_general_setting')) {
    function baby_katha_general_setting(string $key, $default = null)
    {
        $settings = baby_katha_general_settings();
        return $settings[$key] ?? $default;
    }
}

if (!function_exists('log_admin_activity')) {
    function log_admin_activity(PDO $pdo, int $adminId, string $adminName, string $action, array $meta = []): void
    {
        if (function_exists('ensure_activity_logs_table')) {
            ensure_activity_logs_table($pdo);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO admin_activity_logs (admin_id, actor_name, action, ip_address, meta)
             VALUES (:admin_id, :actor_name, :action, :ip_address, :meta)'
        );
        $stmt->execute([
            'admin_id' => $adminId > 0 ? $adminId : null,
            'actor_name' => $adminName !== '' ? $adminName : 'System',
            'action' => $action,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}

if (!function_exists('baby_katha_db')) {
    function baby_katha_db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $constant) {
            if (!defined($constant)) {
                throw new RuntimeException(sprintf('Database constant %s is not defined.', $constant));
            }
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        return $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}

function baby_katha_array_string(array $source, string $key, string $default = '', bool $trim = true): string
{
    if (!array_key_exists($key, $source)) {
        return $default;
    }
    $value = $source[$key];
    if (is_object($value) && method_exists($value, '__toString')) {
        $value = (string)$value;
    }
    return !is_string($value) ? $default : ($trim ? trim($value) : $value);
}

function baby_katha_request_is_https(): bool
{
    if (php_sapi_name() === 'cli') {
        return true;
    }
    if (defined('BASE_URL') && str_starts_with(strtolower((string)BASE_URL), 'http://')) {
        $baseHost = parse_url((string)BASE_URL, PHP_URL_HOST);
        if ($baseHost === null || $baseHost === false || $baseHost === '' || in_array($baseHost, ['localhost', '127.0.0.1'], true)) {
            return true;
        }
    }
    if (($_ENV['ALLOW_INSECURE_TRACKING_ENDPOINTS'] ?? '0') === '1') {
        return true;
    }
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    if ($host !== '' && str_contains($host, ':')) {
        $host = explode(':', $host, 2)[0];
    }
    if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        return true;
    }
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        foreach (explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO']) as $proto) {
            if (trim(strtolower($proto)) === 'https') {
                return true;
            }
        }
    }
    return false;
}

function baby_katha_request_is_ajax(): bool
{
    $requestedWith = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return $requestedWith === 'xmlhttprequest' || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
}

function baby_katha_should_enforce_https(): bool
{
    if (php_sapi_name() === 'cli') {
        return false;
    }
    $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? ''));
    if ($appEnv === '' || in_array($appEnv, ['local', 'development'], true)) {
        return false;
    }
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    if ($host !== '' && str_contains($host, ':')) {
        $host = explode(':', $host, 2)[0];
    }
    return !in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function baby_katha_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function lander_redirect(string $path)
{
    $destination = trim($path);
    $baseUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
    if ($destination === '') {
        $destination = $baseUrl !== '' ? $baseUrl : '/';
    }

    if (!preg_match('#^(?:https?:)?//#i', $destination)) {
        $baseParts = parse_url($baseUrl);
        $scheme = $baseParts['scheme'] ?? 'http';
        $host = $baseParts['host'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (isset($baseParts['port'])) {
            $host .= ':' . $baseParts['port'];
        }
        $origin = "$scheme://$host";
        $basePath = isset($baseParts['path']) ? rtrim($baseParts['path'], '/') : '';

        if (str_starts_with($destination, '/')) {
            $destination = ($basePath !== '' && str_starts_with($destination, $basePath))
                ? $origin . $destination
                : $origin . $basePath . $destination;
        } else {
            $destination = rtrim($baseUrl, '/') . '/' . $destination;
        }
    }

    if (!headers_sent($sentFile, $sentLine)) {
        header('Location: ' . $destination);
        exit;
    }

    $escaped = htmlspecialchars($destination, ENT_QUOTES, 'UTF-8');
    $jsDest = json_encode($destination, JSON_UNESCAPED_SLASHES) ?: json_encode((string)$destination);
    echo '<script>window.location.replace(' . $jsDest . ');</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escaped . '"><p>Redirecting to <a href="' . $escaped . '">' . $escaped . '</a></p></noscript>';
    exit;
}

function baby_katha_redirect(string $path)
{
    lander_redirect($path);
}

function baby_katha_set_flash(string $namespace, string $message, string $variant = 'info'): void
{
    baby_katha_start_session();
    $_SESSION['flash'][$namespace][] = ['message' => $message, 'variant' => $variant];
}

function baby_katha_get_flash(string $namespace, ?string $variant = null): array|string|null
{
    baby_katha_start_session();
    if (empty($_SESSION['flash'][$namespace])) {
        return null;
    }
    $items = $_SESSION['flash'][$namespace];
    unset($_SESSION['flash'][$namespace]);
    if ($variant === null) {
        return $items;
    }
    $filtered = array_filter($items, static fn(array $item): bool => ($item['variant'] ?? '') === $variant);
    return !empty($filtered) ? end($filtered)['message'] : null;
}

function baby_katha_tracking_settings(): array
{
    static $settings = null;
    return $settings ??= (function_exists('baby_katha_read_tracking_settings') ? baby_katha_read_tracking_settings() : []);
}

function baby_katha_tracking_levels_meta(): array
{
    return [
        'essential' => ['slug' => 'essential', 'title' => 'Essential', 'description' => 'Meta Pixel browser events only.'],
        'robust' => ['slug' => 'robust', 'title' => 'Robust', 'description' => 'Pixel + CAPI for browser/server parity.'],
        'elite' => ['slug' => 'elite', 'title' => 'Elite', 'description' => 'Full stack with GTM, GA4, and data layer.'],
    ];
}

define('LANDER_FUNCTIONS_LOADED', true);
