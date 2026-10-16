<?php
declare(strict_types=1);

/**
 * Marketing ROI Database Schema & Migration Helper
 * Modular sub-service extracted from marketing_roi_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class MarketingRoiSchema
{
    private static bool $checked = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$checked) return;
        self::$checked = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS ad_spend_entries (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, spend_date DATE NOT NULL,
                campaign_name VARCHAR(150) NOT NULL DEFAULT 'Facebook Ads', platform VARCHAR(50) NOT NULL DEFAULT 'facebook',
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00, amount_usd DECIMAL(10,2) NOT NULL DEFAULT 0.00, exchange_rate DECIMAL(10,2) NOT NULL DEFAULT 123.00,
                currency VARCHAR(10) NOT NULL DEFAULT 'BDT', landing_page_id INT UNSIGNED DEFAULT NULL, employee_id INT UNSIGNED DEFAULT NULL,
                channel_type VARCHAR(50) NOT NULL DEFAULT 'landing_page', channel_name VARCHAR(150) DEFAULT NULL, date_mode VARCHAR(20) NOT NULL DEFAULT 'single',
                date_range_label VARCHAR(100) DEFAULT NULL, batch_id VARCHAR(50) DEFAULT NULL, impressions INT UNSIGNED NOT NULL DEFAULT 0,
                clicks INT UNSIGNED NOT NULL DEFAULT 0, notes TEXT DEFAULT NULL, created_by VARCHAR(100) NOT NULL DEFAULT 'Admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_ase_date (spend_date), INDEX idx_ase_tenant (tenant_id), INDEX idx_ase_emp (employee_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS ad_spends (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, spend_date DATE NOT NULL,
                platform VARCHAR(50) NOT NULL DEFAULT 'facebook', amount_bdt DECIMAL(10,2) NOT NULL DEFAULT 0.00, amount_usd DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                notes TEXT DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_spend_tenant (tenant_id), INDEX idx_spend_date (spend_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $cols = $pdo->query("SHOW COLUMNS FROM ad_spend_entries");
            $existing = [];
            while ($c = $cols->fetch(PDO::FETCH_ASSOC)) { $existing[$c['Field']] = true; }

            $migrations = [
                'tenant_id' => "ALTER TABLE ad_spend_entries ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_ase_tenant (tenant_id)",
                'amount_usd' => "ALTER TABLE ad_spend_entries ADD COLUMN amount_usd DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER amount",
                'exchange_rate' => "ALTER TABLE ad_spend_entries ADD COLUMN exchange_rate DECIMAL(10,2) NOT NULL DEFAULT 123.00 AFTER amount_usd",
                'employee_id' => "ALTER TABLE ad_spend_entries ADD COLUMN employee_id INT UNSIGNED DEFAULT NULL AFTER landing_page_id",
                'channel_type' => "ALTER TABLE ad_spend_entries ADD COLUMN channel_type VARCHAR(50) NOT NULL DEFAULT 'landing_page'",
                'channel_name' => "ALTER TABLE ad_spend_entries ADD COLUMN channel_name VARCHAR(150) DEFAULT NULL",
                'date_mode' => "ALTER TABLE ad_spend_entries ADD COLUMN date_mode VARCHAR(20) NOT NULL DEFAULT 'single'",
                'date_range_label' => "ALTER TABLE ad_spend_entries ADD COLUMN date_range_label VARCHAR(100) DEFAULT NULL",
                'batch_id' => "ALTER TABLE ad_spend_entries ADD COLUMN batch_id VARCHAR(50) DEFAULT NULL"
            ];
            foreach ($migrations as $col => $sql) {
                if (empty($existing[$col])) { try { $pdo->exec($sql); } catch (Throwable $e) {} }
            }
        } catch (Throwable $e) {
            error_log('[MarketingRoiSchema::ensure] ' . $e->getMessage());
        }
    }
}
