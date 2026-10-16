<?php
declare(strict_types=1);

/**
 * Employee Performance Schema Migration
 * Ensures employee_daily_targets table and order confirmation columns.
 * FAANG Modular Rule 3 Compliant (< 40 lines).
 *
 * @version 2.0.0
 */

class EmployeePerformanceSchema
{
    private static bool $schemaChecked = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked || $pdo->inTransaction()) return;
        self::$schemaChecked = true;
        try {
            if (!$pdo->query("SHOW COLUMNS FROM `orders` LIKE 'confirmed_by_employee_id'")->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `confirmed_by_employee_id` INT UNSIGNED NULL DEFAULT NULL");
            }
            if (!$pdo->query("SHOW COLUMNS FROM `orders` LIKE 'confirmed_at'")->fetch(PDO::FETCH_ASSOC)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `confirmed_at` DATETIME NULL DEFAULT NULL");
            }
            $pdo->exec("CREATE TABLE IF NOT EXISTS `employee_daily_targets` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `employee_id` INT UNSIGNED NOT NULL, `target_date` DATE NOT NULL,
                `target_count` INT UNSIGNED NOT NULL DEFAULT 50, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_emp_target_date` (`employee_id`, `target_date`), INDEX `idx_edt_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $colT = $pdo->query("SHOW COLUMNS FROM `employee_daily_targets` LIKE 'tenant_id'");
            if ($colT && $colT->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `employee_daily_targets` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_edt_tenant` (`tenant_id`)");
            }
        } catch (Throwable $e) {}
    }
}
