<?php
declare(strict_types=1);

/**
 * Anti-Fraud Blacklist & Schema Helper
 * Manages fraud_blacklist table schema, store-scoped banning, and blacklist counter.
 * FAANG Modular Rule 3 Compliant (< 100 lines).
 * 
 * @version 2.0.0
 */
class AntiFraudBlacklistHelper
{
    private static bool $bootstrapped = false;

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
            error_log('[AntiFraudBlacklistHelper::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function ban(PDO $pdo, string $type, string $value, string $reason, string $by, int $tid): bool
    {
        self::ensureSchema($pdo);
        $type = in_array($type, ['ip', 'phone', 'device'], true) ? $type : 'ip';
        $value = trim($value);
        if ($type === 'phone') $value = AntiFraudService::cleanPhone($value);
        if ($value === '') return false;
        try {
            $stmt = $pdo->prepare("INSERT INTO `fraud_blacklist` (`tenant_id`, `type`, `value`, `reason`, `blocked_by`, `created_at`) VALUES (?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE `reason` = VALUES(`reason`), `blocked_by` = VALUES(`blocked_by`)");
            return $stmt->execute([$tid, $type, $value, $reason, $by]);
        } catch (Throwable $e) {
            error_log('[AntiFraudBlacklistHelper::ban] ' . $e->getMessage());
            return false;
        }
    }

    public static function unban(PDO $pdo, string $type, string $value, int $tid, string $tClause): bool
    {
        self::ensureSchema($pdo);
        $value = trim($value);
        if ($type === 'phone') $value = AntiFraudService::cleanPhone($value);
        try {
            $stmt = $pdo->prepare("DELETE FROM `fraud_blacklist` WHERE {$tClause} AND `type` = ? AND `value` = ?");
            $stmt->execute([$type, $value]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function unbanById(PDO $pdo, int $id, string $tClause): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("DELETE FROM `fraud_blacklist` WHERE `id` = ? AND {$tClause}");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function getBlacklistCount(PDO $pdo, string $tClause): int
    {
        self::ensureSchema($pdo);
        return (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE {$tClause}")->fetchColumn();
    }
}
