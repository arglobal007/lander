<?php
declare(strict_types=1);

/**
 * Enterprise Franchise Branch & Sub-Staff Database Schema Helper
 * Establishes FAANG-grade multi-branch hierarchy, staff payroll & courier mapping.
 * Strictly < 160 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
class FranchiseBranchSchema
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) {
            return;
        }
        self::$ensured = true;

        try {
            // 1. Employees table extensions: phone, role_key, salary, mb allowance, parent partner
            $empCols = $pdo->query("SHOW COLUMNS FROM `employees`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            
            if (!in_array('phone', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `phone` VARCHAR(32) NULL AFTER `email`");
            }
            if (!in_array('role_key', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `role_key` VARCHAR(32) NOT NULL DEFAULT 'order_manager' AFTER `role_id`");
            }
            if (!in_array('monthly_salary', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `monthly_salary` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `profit_share_pct`");
            }
            if (!in_array('mb_allowance', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `mb_allowance` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monthly_salary`");
            }
            if (!in_array('parent_employee_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `parent_employee_id` INT UNSIGNED NULL AFTER `mb_allowance`, ADD INDEX `idx_emp_parent` (`parent_employee_id`)");
            }
            if (!in_array('branch_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `branch_id` INT NULL AFTER `parent_employee_id`, ADD INDEX `idx_emp_branch` (`branch_id`)");
            }
            if (!in_array('pathao_store_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `pathao_store_id` INT NULL DEFAULT NULL AFTER `branch_id`, ADD INDEX `idx_emp_pathao_store` (`pathao_store_id`)");
            }

            // 2. Business branches table extensions: partner_employee_id, profit_share_pct
            $branchCols = $pdo->query("SHOW COLUMNS FROM `business_branches`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('partner_employee_id', $branchCols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `partner_employee_id` INT UNSIGNED NULL AFTER `branch_name`, ADD INDEX `idx_branch_partner` (`partner_employee_id`)");
            }
            if (!in_array('profit_share_pct', $branchCols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `profit_share_pct` DECIMAL(5,2) NOT NULL DEFAULT 50.00 AFTER `partner_employee_id`");
            }

            // 3. Branch expenses table (Logs staff salary payouts, MB bills, snacks, transport)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `branch_expenses` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `branch_id` INT NULL,
                `partner_employee_id` INT UNSIGNED NOT NULL,
                `recipient_employee_id` INT UNSIGNED NULL,
                `category` VARCHAR(50) NOT NULL DEFAULT 'misc',
                `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `expense_date` DATE NOT NULL,
                `payment_method` VARCHAR(32) NOT NULL DEFAULT 'cash',
                `notes` VARCHAR(255) NULL,
                `receipt_url` VARCHAR(255) NULL,
                `created_by` VARCHAR(100) NOT NULL DEFAULT 'Partner',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_be_partner_date` (`partner_employee_id`, `expense_date`),
                INDEX `idx_be_branch` (`branch_id`),
                INDEX `idx_be_category` (`category`),
                INDEX `idx_be_recipient` (`recipient_employee_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 4. Ensure orders table has courier_store_id
            $orderCols = $pdo->query("SHOW COLUMNS FROM `orders`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('courier_store_id', $orderCols, true)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `courier_store_id` INT NULL DEFAULT NULL AFTER `branch_id`, ADD INDEX `idx_orders_courier_store` (`courier_store_id`)");
            }

            // 5. Anchor authentic Pathao Merchant stores for both Master (1) & Misty Rani Shop (2)
            $pdo->exec("INSERT INTO `business_branches` (`id`, `tenant_id`, `branch_code`, `branch_name`, `city_id`, `zone_id`, `hub_id`, `pathao_store_id`, `address`, `steadfast_address`, `is_active`)
                        VALUES 
                        (1, 1, 'jashore', 'Misty Rani Shop(Jashore)', 19, 600, 67, 258728, 'বাঘারপাড়া, যশোর', 'Jashore, Bagherpara, Khajura Bazar theke 4 km vitore Bondobila Bazar', 1),
                        (2, 1, 'dhaka', 'MISTY RANI SHOP(DHAKA)', 1, 12, 2, 245334, 'উত্তরখান, কুড়িপাড়া, ঢাকা', 'Dhaka, Uttarkhan, Kuripara', 1),
                        (65, 1, 'store_499113', 'কোঠুরাকান্দি ব্রাঞ্চ', 1, 14, 2, 499113, 'উত্তরখান, আটিপাড়া, ঢাকা', 'DHAKA,UTTORKHAN,ATIPARA', 1),
                        (66, 1, 'store_243848', 'Shadipur Branch', 19, 115, 67, 243848, 'উত্তরখান, আটিপাড়া, ঢাকা', 'dhaka uttorkhan atipara', 1),
                        (75, 2, 'jashore', 'Misty Rani Shop(Jashore)', 19, 600, 67, 258728, 'বাঘারপাড়া, যশোর', 'Jashore, Bagherpara, Khajura Bazar theke 4 km vitore Bondobila Bazar', 1),
                        (76, 2, 'dhaka', 'MISTY RANI SHOP(DHAKA)', 1, 12, 2, 245334, 'উত্তরখান, কুড়িপাড়া, ঢাকা', 'Dhaka, Uttarkhan, Kuripara', 1),
                        (74, 2, 'store_499113', 'কোঠুরাকান্দি ব্রাঞ্চ', 1, 14, 2, 499113, 'উত্তরখান, আটিপাড়া, ঢাকা', 'DHAKA,UTTORKHAN,ATIPARA', 1),
                        (77, 2, 'store_243848', 'Shadipur Branch', 19, 115, 67, 243848, 'উত্তরখান, আটিপাড়া, ঢাকা', 'dhaka uttorkhan atipara', 1)
                        ON DUPLICATE KEY UPDATE 
                        `pathao_store_id` = VALUES(`pathao_store_id`),
                        `branch_name` = VALUES(`branch_name`),
                        `city_id` = VALUES(`city_id`),
                        `zone_id` = VALUES(`zone_id`),
                        `hub_id` = VALUES(`hub_id`),
                        `address` = VALUES(`address`),
                        `steadfast_address` = VALUES(`steadfast_address`),
                        `is_active` = 1");

            // 6. Purge phantom dummy branches (Keep strictly real branches with Pathao Store or assigned Partner)
            $pdo->exec("DELETE FROM `business_branches` 
                        WHERE (pathao_store_id IS NULL OR pathao_store_id = 0) 
                          AND (partner_employee_id IS NULL OR partner_employee_id = 0)");

            // 7. Ensure Partner & Sub-Staff Hierarchy & Dedicated Courier Store Binding
            $pdo->exec("UPDATE `employees` SET `parent_employee_id` = NULL WHERE `is_partner` = 1");
            $pdo->exec("UPDATE `employees` SET `is_partner` = 1, `role_key` = 'partner_admin', `branch_id` = 71, `pathao_store_id` = 499113, `parent_employee_id` = NULL WHERE `id` = 19");
            $pdo->exec("UPDATE `employees` SET `parent_employee_id` = 19, `branch_id` = 71, `pathao_store_id` = 499113 WHERE `id` = 20");
            $pdo->exec("UPDATE `employees` SET `is_partner` = 1, `role_key` = 'partner_admin', `branch_id` = 72, `pathao_store_id` = 243848, `parent_employee_id` = NULL WHERE `id` = 28");
            $pdo->exec("UPDATE `employees` SET `parent_employee_id` = 28, `branch_id` = 72, `pathao_store_id` = 243848 WHERE `id` = 53");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `fb_page_assignments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `employee_id` INT UNSIGNED NOT NULL,
                `page_id` INT UNSIGNED NOT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_emp_page` (`employee_id`, `page_id`),
                INDEX `idx_fpa_emp` (`employee_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("INSERT IGNORE INTO `fb_page_assignments` (`employee_id`, `page_id`) VALUES (19, 4), (19, 28), (28, 12)");

            // 8. Ensure Branch Daily Stock Radar Schema
            try {
                require_once __DIR__ . '/branch_daily_stock_radar_service.php';
                BranchDailyStockRadarService::ensureSchema($pdo);
            } catch (Throwable) {}

        } catch (Throwable $e) {
            error_log('[FranchiseBranchSchema::ensure] ' . $e->getMessage());
        }
    }
}
