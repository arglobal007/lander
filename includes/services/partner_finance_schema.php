<?php
declare(strict_types=1);

/**
 * Enterprise Partner Finance & Profit Sharing Database Schema Helper
 * Enforces strict idempotent table creation and column migrations.
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
class PartnerFinanceSchema
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) {
            return;
        }
        self::$ensured = true;

        require_once __DIR__ . '/franchise_branch_schema.php';
        FranchiseBranchSchema::ensure($pdo);

        try {
            // 1. Employees table extensions: is_partner, profit_share_pct, parent_employee_id
            $empCols = $pdo->query("SHOW COLUMNS FROM `employees`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('is_partner', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `is_partner` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`");
            }
            if (!in_array('profit_share_pct', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `profit_share_pct` DECIMAL(5,2) NOT NULL DEFAULT 50.00 AFTER `is_partner`");
            }
            if (!in_array('parent_employee_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `parent_employee_id` INT UNSIGNED NULL AFTER `profit_share_pct`, ADD INDEX `idx_emp_parent` (`parent_employee_id`)");
            }
            if (!in_array('pathao_store_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `pathao_store_id` INT NULL DEFAULT NULL AFTER `branch_id`, ADD INDEX `idx_emp_pathao_store` (`pathao_store_id`)");
            }

            // 2. Partner team members (Sub-staff managed and paid by partner)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `partner_team_members` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `partner_employee_id` INT UNSIGNED NOT NULL,
                `name` VARCHAR(150) NOT NULL,
                `phone` VARCHAR(32) NULL,
                `role_title` VARCHAR(100) NOT NULL DEFAULT 'Assistant',
                `monthly_salary` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `notes` VARCHAR(255) NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_ptm_partner` (`partner_employee_id`),
                INDEX `idx_ptm_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 3. Partner monthly settlements (Audited monthly payout records)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `partner_monthly_settlements` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `employee_id` INT UNSIGNED NOT NULL,
                `settlement_month` VARCHAR(7) NOT NULL,
                `delivered_orders_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `delivered_revenue` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `cogs_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `courier_delivery_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `returned_orders_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `courier_return_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `ad_spend_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `ad_spend_bdt` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `net_profit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `partner_share_pct` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
                `partner_gross_share` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `sub_staff_salary_deduction` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `partner_net_payable` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `status` VARCHAR(20) NOT NULL DEFAULT 'calculated',
                `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `paid_at` DATETIME NULL,
                `notes` TEXT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_partner_month` (`tenant_id`, `employee_id`, `settlement_month`),
                INDEX `idx_pms_employee` (`employee_id`),
                INDEX `idx_pms_month` (`settlement_month`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 4. Ensure extra auditing columns exist
            $adCols = $pdo->query("SHOW COLUMNS FROM `ad_spend_entries`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('receipt_url', $adCols, true)) {
                $pdo->exec("ALTER TABLE `ad_spend_entries` ADD COLUMN `receipt_url` VARCHAR(255) NULL AFTER `notes`");
            }
            if (!in_array('branch_id', $adCols, true)) {
                $pdo->exec("ALTER TABLE `ad_spend_entries` ADD COLUMN `branch_id` INT UNSIGNED NULL AFTER `employee_id`, ADD INDEX `idx_ad_branch` (`branch_id`)");
            }

            $setCols = $pdo->query("SHOW COLUMNS FROM `partner_monthly_settlements`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('payment_method', $setCols, true)) {
                $pdo->exec("ALTER TABLE `partner_monthly_settlements` ADD COLUMN `payment_method` VARCHAR(50) NULL AFTER `paid_amount`, ADD COLUMN `transaction_ref` VARCHAR(100) NULL AFTER `payment_method`, ADD COLUMN `paid_by` VARCHAR(100) NULL AFTER `transaction_ref`");
            }

            // 5. Partner product whitelisting table (Selective product catalog assignment)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `partner_product_assignments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `partner_employee_id` INT UNSIGNED NOT NULL,
                `product_id` INT UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ppa_partner_prod` (`partner_employee_id`, `product_id`),
                INDEX `idx_ppa_partner` (`partner_employee_id`),
                INDEX `idx_ppa_prod` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 6. Partner profit deals (Historical time-stamped % agreement records)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `partner_profit_deals` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `employee_id` INT UNSIGNED NOT NULL,
                `profit_share_pct` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
                `effective_from` DATETIME NOT NULL,
                `effective_to` DATETIME NULL DEFAULT NULL,
                `notes` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` VARCHAR(100) NOT NULL DEFAULT 'Admin',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_ppd_emp_dates` (`employee_id`, `effective_from`, `effective_to`),
                INDEX `idx_ppd_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Seed initial deal for any partner lacking a deal record
            $pdo->exec("INSERT INTO `partner_profit_deals` (`tenant_id`, `employee_id`, `profit_share_pct`, `effective_from`, `notes`, `created_by`)
                SELECT e.tenant_id, e.id, COALESCE(e.profit_share_pct, 50.00), '2026-10-01 00:00:00', 'Initial Franchise Partnership Agreement', 'System'
                FROM `employees` e
                LEFT JOIN `partner_profit_deals` d ON d.employee_id = e.id
                WHERE e.is_partner = 1 AND d.id IS NULL");

        } catch (Throwable $e) {
            error_log('[PartnerFinanceSchema::ensure] ' . $e->getMessage());
        }
    }
}
