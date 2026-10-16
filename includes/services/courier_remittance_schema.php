<?php
declare(strict_types=1);

/**
 * Courier Remittance Database Schema Migration Helper
 * Ensures courier_remittances table, indices, and foreign column associations.
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 *
 * @version 2.0.0
 */
class CourierRemittanceSchema
{
    public static function ensureSchema(PDO $pdo): void
    {
        static $schemaChecked = false;
        if ($schemaChecked) return;
        $schemaChecked = true;

        $sql = "CREATE TABLE IF NOT EXISTS `courier_remittances` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `courier_name` VARCHAR(50) NOT NULL DEFAULT 'steadfast', `remittance_number` VARCHAR(100) NOT NULL,
            `disbursement_date` DATE NOT NULL, `bank_account` VARCHAR(100) DEFAULT NULL, `total_orders_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `gross_cod_collected` DECIMAL(12,2) NOT NULL DEFAULT 0.00, `delivery_fee_deducted` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `cod_fee_deducted` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `net_bank_disbursed` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `system_expected_cod` DECIMAL(12,2) NOT NULL DEFAULT 0.00, `discrepancy_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `consignment_ids` MEDIUMTEXT DEFAULT NULL, `status` ENUM('pending', 'reconciled', 'discrepancy') NOT NULL DEFAULT 'pending',
            `notes` TEXT DEFAULT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_tenant_courier` (`tenant_id`, `courier_name`), INDEX `idx_remit_num` (`remittance_number`), INDEX `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        try {
            $pdo->exec($sql);
            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'courier_remittances', 'consignment_ids')) $pdo->exec("ALTER TABLE `courier_remittances` ADD COLUMN `consignment_ids` MEDIUMTEXT DEFAULT NULL");
                if (!baby_katha_table_has_column($pdo, 'courier_remittances', 'system_expected_cod')) $pdo->exec("ALTER TABLE `courier_remittances` ADD COLUMN `system_expected_cod` DECIMAL(12,2) NOT NULL DEFAULT 0.00");
                if (!baby_katha_table_has_column($pdo, 'orders', 'remittance_id')) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `remittance_id` INT UNSIGNED DEFAULT NULL, ADD COLUMN `remitted_at` DATETIME DEFAULT NULL");
            }
        } catch (Throwable $e) { error_log('[CourierRemittanceSchema::ensureSchema] ' . $e->getMessage()); }
    }
}
