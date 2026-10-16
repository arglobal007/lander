<?php
declare(strict_types=1);

/**
 * Trust Radar Schema & Database Migration Helper
 * Strictly under 45 lines (FAANG Modular Rule 3).
 */

class TrustScoreSchema
{
    private static bool $schemaEnsured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `customer_trust_cache` (
                `phone` VARCHAR(20) NOT NULL PRIMARY KEY, `courier_total` INT NOT NULL DEFAULT 0, `courier_delivered` INT NOT NULL DEFAULT 0, `courier_cancelled` INT NOT NULL DEFAULT 0,
                `success_rate` VARCHAR(30) NOT NULL DEFAULT '0%', `trust_badge` VARCHAR(30) NOT NULL DEFAULT 'new', `trust_guide` VARCHAR(255) NOT NULL DEFAULT '', `breakdown_json` TEXT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_trust_badge` (`trust_badge`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column')) {
                $cols = ['courier_total' => 'INT NOT NULL DEFAULT 0', 'courier_delivered' => 'INT NOT NULL DEFAULT 0', 'courier_cancelled' => 'INT NOT NULL DEFAULT 0', 'courier_rate' => "VARCHAR(30) NOT NULL DEFAULT 'New'", 'trust_badge' => "VARCHAR(30) NOT NULL DEFAULT 'new'", 'trust_guide' => "VARCHAR(255) NOT NULL DEFAULT ''", 'trust_checked_at' => 'DATETIME NULL'];
                foreach ($cols as $col => $def) {
                    if (!baby_katha_table_has_column($pdo, 'orders', $col)) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$col}` {$def}");
                }
            }
        } catch (Throwable $e) {}
    }
}
