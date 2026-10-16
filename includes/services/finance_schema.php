<?php
declare(strict_types=1);

/**
 * Finance Database Schema Helper
 * Strictly under 60 lines (FAANG Modular Rule 3).
 */

class FinanceSchema
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) return;
        self::$ensured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `ad_spends` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `spend_date` DATE NOT NULL,
                `platform` VARCHAR(50) NOT NULL DEFAULT 'facebook',
                `amount_bdt` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `amount_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `notes` VARCHAR(255) NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_spend_date` (`spend_date`),
                INDEX `idx_ad_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $colT = $pdo->query("SHOW COLUMNS FROM `ad_spends` LIKE 'tenant_id'");
            if ($colT && $colT->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `ad_spends` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_ad_tenant` (`tenant_id`)");
            }

            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'products', 'buying_price')) {
                    $pdo->exec("ALTER TABLE `products` ADD COLUMN `buying_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `price`");
                }
            }
        } catch (Throwable $e) {
            error_log('[FinanceSchema::ensure] ' . $e->getMessage());
        }
    }
}
