<?php
declare(strict_types=1);

if (defined('LANDER_FUNCTIONS_LOADED')) {
    return;
}

/**
 * Core Application Functions & Modular Service Bridge
 * 
 * @version 3.319.0
 * Rule 3 Compliant: Modularized architecture (< 260 lines safe buffer)
 */

require_once __DIR__ . '/helpers/env_loader_helper.php';
require_once __DIR__ . '/services/schema_migration_service.php';
require_once __DIR__ . '/services/landing_repository_service.php';
require_once __DIR__ . '/services/portal_auth_service.php';
require_once __DIR__ . '/helpers/csrf_guard_helper.php';
require_once __DIR__ . '/services/ai_gateway_service.php';
require_once __DIR__ . '/services/security_vault_service.php';
require_once __DIR__ . '/helpers/product_order_helper.php';
require_once __DIR__ . '/helpers/http_helper.php';
require_once __DIR__ . '/services/employee_dashboard_service.php';

function baby_katha_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) return;
    if (function_exists('baby_katha_session_cookie_options')) {
        session_set_cookie_params(baby_katha_session_cookie_options());
    }
    @session_start();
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
        if ($tId > 1 && file_exists($iso = $root . '/storage/general_settings_' . $tId . '.json')) {
            return $iso;
        }
        // Maya Moni (tenant 5): never fall back to the master settings
        // file — her own (possibly missing) file path is returned, so a
        // missing file yields defaults below, not another shop's identity.
        if ($tId === 5) {
            return $root . '/storage/general_settings_5.json';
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
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }
        $tId = (int)($tenantId ?? 1);
        if (class_exists('TenantSettingsService')) return TenantSettingsService::getSettings($tId);

        $settings = baby_katha_general_settings_defaults();
        $path = baby_katha_general_settings_path($tId);
        if (is_readable($path) && ($dec = json_decode((string)file_get_contents($path), true)) && is_array($dec)) {
            $settings = array_merge($settings, $dec);
        } elseif ($tId === 5) {
            // No Maya Moni settings file: her own number, never env/master.
            $settings['support_phone'] = '01777239330';
            $settings['support_whatsapp'] = '01777239330';
            $settings['site_name'] = 'Maya Moni Shop';
        }
        return $settings;
    }
}

if (!function_exists('baby_katha_general_setting')) {
    function baby_katha_general_setting(string $key, $default = null)
    {
        return baby_katha_general_settings()[$key] ?? $default;
    }
}

if (!function_exists('log_admin_activity')) {
    function log_admin_activity(PDO $pdo, int $adminId, string $adminName, string $action, array $meta = []): void
    {
        if (function_exists('ensure_activity_logs_table')) ensure_activity_logs_table($pdo);
        $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, actor_name, action, ip_address, meta) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                $adminId > 0 ? $adminId : null,
                $adminName !== '' ? $adminName : 'System',
                $action,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ]);
    }
}

if (!function_exists('baby_katha_db')) {
    function baby_katha_db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) return $pdo;

        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $constant) {
            if (!defined($constant)) throw new RuntimeException("Database constant {$constant} is not defined.");
        }

        return $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
}

function baby_katha_array_string(array $source, string $key, string $default = '', bool $trim = true): string
{
    if (!array_key_exists($key, $source)) return $default;
    $v = $source[$key];
    if (is_object($v) && method_exists($v, '__toString')) $v = (string)$v;
    return !is_string($v) ? $default : ($trim ? trim($v) : $v);
}

function baby_katha_set_flash(string $namespace, string $message, string $variant = 'info'): void
{
    baby_katha_start_session();
    $_SESSION['flash'][$namespace][] = ['message' => $message, 'variant' => $variant];
}

function baby_katha_get_flash(string $namespace, ?string $variant = null): array|string|null
{
    baby_katha_start_session();
    if (empty($_SESSION['flash'][$namespace])) return null;
    $items = $_SESSION['flash'][$namespace];
    unset($_SESSION['flash'][$namespace]);
    if ($variant === null) return $items;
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
