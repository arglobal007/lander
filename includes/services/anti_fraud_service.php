<?php
declare(strict_types=1);

/**
 * KhajuraBazar Shield Armor: Central Anti-Fraud & Anti-Spam Service
 * Protects merchant against duplicate spam, bot honeypots & velocity attacks.
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 2.0.0
 */
class AntiFraudService
{
    private static bool $bootstrapped = false;

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function cleanPhone(string $phone): string
    {
        $clean = preg_replace('/\D+/', '', $phone);
        return (str_starts_with($clean, '880') && strlen($clean) === 13) ? substr($clean, 2) : $clean;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `fraud_blacklist` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `type` ENUM('ip', 'phone', 'device') NOT NULL,
                `value` VARCHAR(100) NOT NULL,
                `reason` VARCHAR(255) NULL,
                `blocked_by` VARCHAR(100) NOT NULL DEFAULT 'System',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_tenant_type_val` (`tenant_id`, `type`, `value`),
                INDEX `idx_tenant_id` (`tenant_id`), INDEX `idx_val` (`value`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'fraud_blacklist', 'tenant_id')) {
                    $pdo->exec("ALTER TABLE `fraud_blacklist` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
                }
                $cols = [
                    'ip_address' => 'VARCHAR(45) NULL AFTER `customer_phone`',
                    'device_fingerprint' => 'VARCHAR(64) NULL AFTER `ip_address`',
                    'is_suspicious' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `device_fingerprint`',
                    'fraud_flags' => 'VARCHAR(255) NULL AFTER `is_suspicious`'
                ];
                foreach ($cols as $c => $d) {
                    if (!baby_katha_table_has_column($pdo, 'orders', $c)) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$c}` {$d}");
                }
            }
        } catch (Throwable $e) {
            error_log('[AntiFraudService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getClientIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', (string)$_SERVER[$header]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public static function getDeviceFingerprint(?string $customFp = null): string
    {
        if ($customFp !== null && preg_match('/^[a-f0-9]{32,64}$/i', $customFp)) return strtolower($customFp);
        $cookieFp = $_COOKIE['_kb_did'] ?? $_POST['device_fingerprint'] ?? '';
        if (is_string($cookieFp) && preg_match('/^[a-f0-9]{32,64}$/i', $cookieFp)) return strtolower($cookieFp);
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $lang = (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        return hash('sha256', $ua . '|' . $lang . '|' . self::getClientIp());
    }

    public static function evaluate(PDO $pdo, string $phone, ?string $deviceFp = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tenantId);
        $ip = self::getClientIp();
        $device = self::getDeviceFingerprint($deviceFp);
        $cleanPhone = self::cleanPhone($phone);

        // 1. Honeypot check (Automated Bot Trap)
        if (!empty($_POST['website_url']) || !empty($_POST['honeypot_email'])) {
            return ['allowed' => false, 'reason' => 'bot_trap', 'message' => 'অস্বাভাবিক কার্যকলাপ শনাক্ত হয়েছে।'];
        }

        // 2. Store-scoped Blacklist check
        try {
            $stmt = $pdo->prepare("SELECT type, reason FROM `fraud_blacklist` WHERE {$tClause} AND ((type = 'ip' AND value = ?) OR (type = 'phone' AND value IN (?, ?)) OR (type = 'device' AND value = ?)) LIMIT 1");
            $stmt->execute([$ip, $cleanPhone, '88' . $cleanPhone, $device]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                return ['allowed' => false, 'reason' => 'blacklist', 'message' => 'দুঃখিত, এই মুহূর্ত থেকে আপনার অর্ডার গ্রহণ স্থগিত রাখা হয়েছে।'];
            }
        } catch (Throwable $e) {}

        // 3. Same Phone Velocity Lock (15-Minute Window)
        try {
            $hasCust = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', 'customer_phone') : false;
            $phoneCol = $hasCust ? 'customer_phone' : 'phone';
            $pStmt = $pdo->prepare("SELECT order_number FROM `orders` WHERE ({$phoneCol} = ? OR {$phoneCol} = ?) AND {$tClause} AND order_date >= (NOW() - INTERVAL 15 MINUTE) ORDER BY id DESC LIMIT 1");
            $pStmt->execute([$cleanPhone, '88' . $cleanPhone]);
            if ($recent = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                $ordNum = $recent['order_number'] ?? '';
                return ['allowed' => false, 'reason' => 'duplicate_phone', 'order_number' => $ordNum, 'message' => "আপনার নাম্বার থেকে কিছুক্ষণ আগেই এই শপে একটি অর্ডার জমা হয়েছে (অর্ডার নং: {$ordNum})।"];
            }
        } catch (Throwable $e) {
            error_log('[AntiFraudService::phoneVelocity] ' . $e->getMessage());
        }

        // 4. Same IP or Device Velocity (Anti-Flooding: max 3 orders/hour, auto-ban at 5+/24h)
        try {
            $velStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE (ip_address = :ip OR (device_fingerprint IS NOT NULL AND device_fingerprint != '' AND device_fingerprint = :device)) AND {$tClause} AND order_date >= (NOW() - INTERVAL 1 HOUR)");
            $velStmt->execute(['ip' => $ip, 'device' => $device]);
            if ((int)$velStmt->fetchColumn() >= 3) {
                $dayStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE (ip_address = :ip OR (device_fingerprint IS NOT NULL AND device_fingerprint != '' AND device_fingerprint = :device)) AND {$tClause} AND order_date >= (NOW() - INTERVAL 24 HOUR)");
                $dayStmt->execute(['ip' => $ip, 'device' => $device]);
                if ((int)$dayStmt->fetchColumn() >= 5) {
                    self::ban($pdo, 'ip', $ip, "Auto-banned: Repeated 5+ order spam attack on Store #{$tenantId}", 'Shield Armor Bot', $tenantId);
                }
                return ['allowed' => false, 'reason' => 'velocity_ip', 'message' => 'অতিরিক্ত অর্ডার প্রচেষ্টার কারণে আপনার অনুরোধ সাময়িকভাবে স্থগিত রাখা হয়েছে।'];
            }
        } catch (Throwable $e) {
            error_log('[AntiFraudService::ipVelocity] ' . $e->getMessage());
        }

        return ['allowed' => true, 'ip' => $ip, 'device' => $device, 'tenant_id' => $tenantId];
    }

    public static function ban(PDO $pdo, string $type, string $value, string $reason = '', string $by = 'Admin', ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $type = in_array($type, ['ip', 'phone', 'device'], true) ? $type : 'ip';
        $value = trim($value);
        if ($type === 'phone') $value = self::cleanPhone($value);
        if ($value === '') return false;
        try {
            $stmt = $pdo->prepare("INSERT INTO `fraud_blacklist` (`tenant_id`, `type`, `value`, `reason`, `blocked_by`, `created_at`) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE `reason` = VALUES(`reason`), `blocked_by` = VALUES(`blocked_by`)");
            return $stmt->execute([$tid, $type, $value, $reason, $by]);
        } catch (Throwable $e) {
            error_log('[AntiFraudService::ban] ' . $e->getMessage());
            return false;
        }
    }

    public static function unban(PDO $pdo, string $type, string $value, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        $value = trim($value);
        if ($type === 'phone') $value = self::cleanPhone($value);
        try {
            $stmt = $pdo->prepare("DELETE FROM `fraud_blacklist` WHERE {$tClause} AND `type` = ? AND `value` = ?");
            $stmt->execute([$type, $value]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function unbanById(PDO $pdo, int $id, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        try {
            $stmt = $pdo->prepare("DELETE FROM `fraud_blacklist` WHERE `id` = ? AND {$tClause}");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function getBlacklistCount(PDO $pdo, ?int $tenantId = null): int
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        return (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE {$tClause}")->fetchColumn();
    }
}
