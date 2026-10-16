<?php
declare(strict_types=1);

/**
 * RTO Prevention Schema & Database Migrations
 * Extracted from rto_prevention_service.php respecting Rule 3.
 *
 * @version 1.0.0
 */
class RtoPreventionSchema
{
    private static bool $schemaEnsured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $cols = [
                'rto_risk_score' => 'INT NOT NULL DEFAULT 0',
                'rto_risk_tier' => "VARCHAR(20) NOT NULL DEFAULT 'safe'",
                'rto_hold_status' => "VARCHAR(30) NOT NULL DEFAULT 'none'",
                'rto_advance_required' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'rto_advance_paid' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'rto_advance_trxid' => 'VARCHAR(100) NULL',
                'rto_advance_method' => 'VARCHAR(30) NULL',
                'rto_advance_token' => 'VARCHAR(64) NULL',
                'rto_hold_reason' => 'VARCHAR(255) NULL',
                'rto_evaluated_at' => 'DATETIME NULL',
            ];
            foreach ($cols as $col => $def) {
                if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'orders', $col)) {
                    $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$col}` {$def}");
                }
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `rto_advance_logs` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `order_id` INT NOT NULL,
                `phone` VARCHAR(25) NOT NULL,
                `action` VARCHAR(50) NOT NULL,
                `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `trxid` VARCHAR(100) NULL,
                `notes` TEXT NULL,
                `actor` VARCHAR(100) NOT NULL DEFAULT 'system',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant_id` (`tenant_id`),
                INDEX `idx_order_id` (`order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'rto_advance_logs', 'tenant_id')) {
                $pdo->exec("ALTER TABLE `rto_advance_logs` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
            }
        } catch (Throwable $e) {
            error_log('[RtoPreventionSchema::ensure] ' . $e->getMessage());
        }
    }
}
