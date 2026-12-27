<?php
declare(strict_types=1);

/**
 * FAANG-Grade PWA Web Push Gateway & VAPID Transport Engine
 * Handles W3C Push protocol transmission, VAPID key loading, schema, and payload caching.
 * Strictly adheres to FAANG Rule 3 (< 120 lines).
 * 
 * @version 3.401.0
 */

class PushNotificationGateway
{
    private const KEYS_PATH = __DIR__ . '/../../storage/vapid_keys.json';

    public static function ensureSchema(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `pwa_push_subscriptions` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_type` ENUM('employee', 'admin', 'customer') NOT NULL DEFAULT 'employee',
            `user_id` INT UNSIGNED NOT NULL,
            `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `endpoint` TEXT NOT NULL,
            `endpoint_hash` VARCHAR(64) NOT NULL UNIQUE,
            `p256dh` TEXT NULL,
            `auth` TEXT NULL,
            `user_agent` VARCHAR(255) NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_user_lookup` (`user_type`, `user_id`, `is_active`),
            INDEX `idx_tenant_active` (`tenant_id`, `is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($sql);

        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `pwa_push_subscriptions` LIKE 'tenant_id'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE `pwa_push_subscriptions` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `user_id`");
            }
            $idx = $pdo->query("SHOW INDEX FROM `pwa_push_subscriptions` WHERE Key_name = 'idx_tenant_active'")->fetchAll();
            if (empty($idx)) {
                $pdo->exec("ALTER TABLE `pwa_push_subscriptions` ADD INDEX `idx_tenant_active` (`tenant_id`, `is_active`)");
            }
        } catch (Throwable $e) {}
    }

    public static function getVapidPublicKey(): string
    {
        if (file_exists(self::KEYS_PATH)) {
            $data = json_decode((string)file_get_contents(self::KEYS_PATH), true);
            if (!empty($data['publicKey'])) {
                return (string)$data['publicKey'];
            }
        }
        return 'BPBFVQkUKWxb9mPidT3JSq3DzNB5zy7cwf2wPGcDn2u7NZkH30BCiCfPgZW13LcUV8MSPK1ZAoXrriaR-OXPpoY';
    }

    public static function sendWebPushRequest(string $endpoint, array $payload): bool
    {
        try {
            require_once __DIR__ . '/vapid_jwt_helper.php';
            $authHeader = VapidJwtHelper::buildAuthHeader($endpoint, self::KEYS_PATH);
            $headers = ['TTL: 86400', 'Urgency: high'];
            $body = '';

            if ($authHeader !== null) {
                // RFC 8292 tickle push: valid VAPID JWT wakes SW cleanly to fetch /api/latest_push.php
                $headers[] = 'Authorization: ' . $authHeader;
                $headers[] = 'Content-Length: 0';
            } else {
                $body = (string)json_encode($payload, JSON_UNESCAPED_UNICODE);
                $headers[] = 'Content-Type: application/json';
            }

            $ch = curl_init($endpoint);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($httpCode >= 200 && $httpCode < 300);
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function saveLatestNotification(array $payload, int $tenantId, int $userId): void
    {
        try {
            $dir = __DIR__ . "/../../storage";
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $cacheFile = "{$dir}/latest_push_{$tenantId}_{$userId}.json";
            file_put_contents($cacheFile, json_encode([
                'timestamp' => time(),
                'payload'   => $payload,
            ], JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {}
    }

    public static function getLatestNotification(int $tenantId, int $userId): ?array
    {
        $candidates = array_unique([
            __DIR__ . "/../../storage/latest_push_{$tenantId}_{$userId}.json",
            __DIR__ . "/../../storage/latest_push_{$tenantId}_0.json",
        ]);
        $best = null;
        $bestTs = 0;
        foreach ($candidates as $cacheFile) {
            if (!is_file($cacheFile)) continue;
            $data = json_decode((string)@file_get_contents($cacheFile), true);
            $ts = (int)($data['timestamp'] ?? 0);
            if (!empty($data['payload']) && (time() - $ts < 300) && $ts >= $bestTs) {
                $best = $data['payload'];
                $bestTs = $ts;
            }
        }
        return $best;
    }
}
