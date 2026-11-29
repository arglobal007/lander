<?php
declare(strict_types=1);

/**
 * Superadmin Platform Global Settings & Governance Service
 * Central configuration for billing collection numbers, rates, and merchant broadcasts.
 * 
 * @version 1.0.0
 * Line limit: < 160 lines (Strict FAANG Rule)
 */
class PlatformSettingsService
{
    private static bool $bootstrapped = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) {
            return;
        }
        self::$bootstrapped = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `platform_settings` (
                `key_name` VARCHAR(100) NOT NULL PRIMARY KEY,
                `value` TEXT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $defaults = [
                'superadmin_name'     => 'Aminur Rahman',
                'superadmin_phone'    => '01783764675',
                'superadmin_bkash'    => '01783764675',
                'superadmin_nagad'    => '01783764675',
                'superadmin_whatsapp' => '01783764675',
                'default_monthly_fee' => '2000.00',
                'default_sms_rate'    => '0.50',
                'inside_dhaka_rate'   => '60.00',
                'sub_dhaka_rate'      => '88.00',
                'outside_dhaka_rate'  => '115.00',
                'broadcast_notice'    => '',
                'broadcast_active'    => '0',
                'ai_gemini_keys_pool' => '',
                'ai_gemini_model'     => 'gemini-1.5-flash',
                'ai_openai_key'       => $_ENV['AI_OPENAI_KEY'] ?? getenv('AI_OPENAI_KEY') ?: '',
                'ai_openai_model'     => 'gpt-4o-mini',
                'ai_failover_enabled' => '1',
                'ai_primary_provider' => 'gemini',
                'ai_last_failover_at' => '',
                'ai_last_failover_reason' => '',
            ];

            $checkStmt = $pdo->prepare("SELECT `key_name` FROM `platform_settings` WHERE `key_name` = ? LIMIT 1");
            $insStmt = $pdo->prepare("INSERT INTO `platform_settings` (`key_name`, `value`) VALUES (?, ?)");

            foreach ($defaults as $k => $v) {
                $checkStmt->execute([$k]);
                if (!$checkStmt->fetch()) {
                    $insStmt->execute([$k, $v]);
                }
            }
        } catch (Throwable $e) {
            error_log('[PlatformSettingsService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getAll(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        try {
            $rows = $pdo->query("SELECT `key_name`, `value` FROM `platform_settings`")->fetchAll(PDO::FETCH_KEY_PAIR);
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function get(PDO $pdo, string $key, string $default = ''): string
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("SELECT `value` FROM `platform_settings` WHERE `key_name` = ? LIMIT 1");
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return $val !== false && $val !== null ? (string)$val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public static function set(PDO $pdo, string $key, string $value): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("INSERT INTO `platform_settings` (`key_name`, `value`) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = NOW()");
            return $stmt->execute([$key, $value]);
        } catch (Throwable $e) {
            error_log('[PlatformSettingsService::set] ' . $e->getMessage());
            return false;
        }
    }

    public static function setMultiple(PDO $pdo, array $settings): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("INSERT INTO `platform_settings` (`key_name`, `value`) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = NOW()");
            foreach ($settings as $k => $v) {
                $stmt->execute([(string)$k, (string)$v]);
            }
            return true;
        } catch (Throwable $e) {
            error_log('[PlatformSettingsService::setMultiple] ' . $e->getMessage());
            return false;
        }
    }

    public static function getBroadcast(PDO $pdo): ?array
    {
        self::ensureSchema($pdo);
        try {
            $all = self::getAll($pdo);
            if (!empty($all['broadcast_active']) && $all['broadcast_active'] === '1' && !empty($all['broadcast_notice'])) {
                return [
                    'active' => true,
                    'notice' => (string)$all['broadcast_notice'],
                ];
            }
            return null;
        } catch (Throwable $e) {
            return null;
        }
    }
}
