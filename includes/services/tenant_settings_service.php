<?php
declare(strict_types=1);

/**
 * Tenant Isolated General Settings Service
 * Handles brand identity, support phone, and logo isolation per tenant.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 150 lines
 */

class TenantSettingsService
{
    private static array $cache = [];

    public static function getStoragePath(int $tenantId): string
    {
        $dir = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 2);
        if ($tenantId <= 1) {
            return $dir . '/storage/general_settings.json';
        }
        return $dir . '/storage/general_settings_' . $tenantId . '.json';
    }

    public static function getDefaultSettings(): array
    {
        return [
            'site_name'        => 'KhajuraBazar',
            'site_logo'        => '',
            'support_phone'    => $_ENV['SUPPORT_PHONE'] ?? '',
            'support_whatsapp' => $_ENV['SUPPORT_WHATSAPP'] ?? '',
            'default_currency' => 'BDT',
            'default_timezone' => 'Asia/Dhaka',
            'password_policy'  => [
                'min_length'      => 8,
                'require_special' => true,
            ],
        ];
    }

    public static function getSettings(int $tenantId, ?PDO $pdo = null): array
    {
        if (isset(self::$cache[$tenantId])) {
            return self::$cache[$tenantId];
        }

        $defaults = self::getDefaultSettings();
        $path = self::getStoragePath($tenantId);

        if (file_exists($path) && is_readable($path)) {
            $raw = file_get_contents($path);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $res = array_merge($defaults, $decoded);
                    self::$cache[$tenantId] = $res;
                    return $res;
                }
            }
        }

        // Fallback: Populate initial tenant data from DB if isolated file doesn't exist yet
        if ($tenantId > 1) {
            try {
                if ($pdo === null && function_exists('baby_katha_db')) {
                    $pdo = baby_katha_db();
                }
                if ($pdo !== null) {
                    $stmt = $pdo->prepare("SELECT name, phone, logo_url FROM `tenants` WHERE id = ? LIMIT 1");
                    $stmt->execute([$tenantId]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $defaults['site_name'] = !empty($row['name']) ? (string)$row['name'] : $defaults['site_name'];
                        $defaults['site_logo'] = !empty($row['logo_url']) ? (string)$row['logo_url'] : '';
                        $defaults['support_phone'] = !empty($row['phone']) ? (string)$row['phone'] : $defaults['support_phone'];
                        $defaults['support_whatsapp'] = !empty($row['phone']) ? (string)$row['phone'] : $defaults['support_whatsapp'];
                    }
                }
            } catch (Throwable $e) {}
        }

        self::$cache[$tenantId] = $defaults;
        return $defaults;
    }

    public static function saveSettings(int $tenantId, array $data, ?PDO $pdo = null): bool
    {
        $existing = self::getSettings($tenantId, $pdo);
        $merged = array_merge($existing, $data);
        $path = self::getStoragePath($tenantId);

        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $json = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        $saved = (file_put_contents($path, $json, LOCK_EX) !== false);

        if ($saved && $tenantId > 1) {
            try {
                if ($pdo === null && function_exists('baby_katha_db')) {
                    $pdo = baby_katha_db();
                }
                if ($pdo !== null) {
                    $uStmt = $pdo->prepare("UPDATE `tenants` SET `name` = :name, `phone` = :phone, `logo_url` = :logo, `updated_at` = NOW() WHERE `id` = :id");
                    $uStmt->execute([
                        'name'  => $merged['site_name'] ?? '',
                        'phone' => $merged['support_phone'] ?? '',
                        'logo'  => $merged['site_logo'] ?? '',
                        'id'    => $tenantId,
                    ]);
                }
            } catch (Throwable $e) {
                error_log('[TenantSettingsService] DB sync warning: ' . $e->getMessage());
            }
        }

        self::$cache[$tenantId] = $merged;
        return $saved;
    }

    public static function getSetting(int $tenantId, string $key, mixed $default = null): mixed
    {
        $settings = self::getSettings($tenantId);
        return $settings[$key] ?? $default;
    }
}
