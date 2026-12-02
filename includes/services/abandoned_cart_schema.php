<?php
declare(strict_types=1);

/**
 * Abandoned Cart Schema Migration
 * Ensures abandoned_checkouts table, columns, and indices for cart drop-off recovery.
 * FAANG Modular Rule 3 Compliant (< 45 lines).
 *
 * @version 2.0.0
 */

class AbandonedCartSchema
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `abandoned_checkouts` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `session_id` VARCHAR(100) NOT NULL,
                `customer_name` VARCHAR(150) NULL,
                `customer_phone` VARCHAR(25) NOT NULL,
                `customer_address` TEXT NULL,
                `product_name` VARCHAR(255) NULL,
                `cart_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `source_url` VARCHAR(255) NULL,
                `recovery_status` ENUM('abandoned', 'contacted', 'recovered', 'dismissed') NOT NULL DEFAULT 'abandoned',
                `recovery_token` VARCHAR(64) NOT NULL UNIQUE,
                `contacted_at` DATETIME NULL,
                `last_drip_at` DATETIME NULL,
                `recovery_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
                `recovered_at` DATETIME NULL,
                `order_id` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_tenant_id` (`tenant_id`),
                INDEX `idx_phone` (`customer_phone`),
                INDEX `idx_status` (`recovery_status`),
                INDEX `idx_token` (`recovery_token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $colNames = array_column($pdo->query("SHOW COLUMNS FROM `abandoned_checkouts`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
            if (!in_array('tenant_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
            }
            if (!in_array('last_drip_at', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `last_drip_at` DATETIME NULL AFTER `contacted_at`");
            }
            if (!in_array('recovery_attempts', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `recovery_attempts` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `last_drip_at`");
            }
            if (!in_array('assigned_employee_id', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `assigned_employee_id` INT UNSIGNED NULL AFTER `tenant_id`, ADD INDEX `idx_assigned_emp` (`assigned_employee_id`)");
            }
            if (!in_array('assigned_by', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `assigned_by` INT UNSIGNED NULL AFTER `assigned_employee_id`");
            }
            if (!in_array('assigned_at', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `assigned_at` DATETIME NULL AFTER `assigned_by`");
            }
            if (!in_array('task_note', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `task_note` VARCHAR(255) NULL AFTER `assigned_at`");
            }
            if (!in_array('follow_up_outcome', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `follow_up_outcome` VARCHAR(50) NULL AFTER `recovery_attempts`");
            }
            if (!in_array('last_called_at', $colNames, true)) {
                $pdo->exec("ALTER TABLE `abandoned_checkouts` ADD COLUMN `last_called_at` DATETIME NULL AFTER `follow_up_outcome`");
            }
        } catch (Throwable $e) {
            error_log('[AbandonedCartSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
