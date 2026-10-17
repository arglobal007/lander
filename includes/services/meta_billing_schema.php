<?php
declare(strict_types=1);

/**
 * Meta Billing Schema DDL Migrations Helper
 * Sector: Ad Account Cards & Threshold Database Isolation
 * Multi-Tenant Isolated with store-level card vault partitions.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 */

class MetaBillingSchema
{
    private static bool $schemaReady = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$schemaReady) return;
        self::$schemaReady = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS meta_ad_cards (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                ad_account_id VARCHAR(100) NOT NULL,
                account_name VARCHAR(150) NOT NULL,
                card_brand VARCHAR(50) NOT NULL DEFAULT 'Visa',
                last4 VARCHAR(4) NOT NULL,
                cardholder_name VARCHAR(150) NOT NULL,
                expiry VARCHAR(10) NOT NULL DEFAULT '12/28',
                issuing_bank VARCHAR(100) NOT NULL DEFAULT 'Virtual Card',
                available_limit DECIMAL(10,2) NOT NULL DEFAULT 500.00,
                is_primary TINYINT(1) NOT NULL DEFAULT 1,
                status VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
                notes TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mac_tenant (tenant_id),
                INDEX idx_mac_account (ad_account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `meta_ad_cards` LIKE 'tenant_id'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `meta_ad_cards` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_mac_tenant` (`tenant_id`)");
                }
            } catch (Throwable $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS meta_ad_thresholds (
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                ad_account_id VARCHAR(100) NOT NULL,
                threshold_amount DECIMAL(10,2) NOT NULL DEFAULT 25.00,
                next_bill_date VARCHAR(50) NOT NULL DEFAULT 'Monthly Cycle',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (tenant_id, ad_account_id),
                INDEX idx_thresh_tenant (tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $colsTh = $pdo->query("SHOW COLUMNS FROM `meta_ad_thresholds` LIKE 'tenant_id'")->fetchAll();
                if (empty($colsTh)) {
                    $pdo->exec("ALTER TABLE `meta_ad_thresholds` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 FIRST");
                    try { $pdo->exec("ALTER TABLE `meta_ad_thresholds` DROP PRIMARY KEY"); } catch (Throwable $e) {}
                    try { $pdo->exec("ALTER TABLE `meta_ad_thresholds` ADD PRIMARY KEY (tenant_id, ad_account_id)"); } catch (Throwable $e) {}
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('[MetaBillingSchema::ensure] ' . $e->getMessage());
        }
    }
}
