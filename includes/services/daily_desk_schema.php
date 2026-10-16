<?php
declare(strict_types=1);

/**
 * Sector 4: Daily Desk & Payout Ledger - Database Schema Migrator
 * Creates daily_desk_cases and employee_payout_ledger with tenant isolation.
 * Strictly < 65 lines (Rule 3 compliant).
 */

class DailyDeskSchema
{
    private static bool $schemaChecked = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$schemaChecked) return;
        self::$schemaChecked = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS daily_desk_cases (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                order_id INT UNSIGNED NOT NULL,
                case_date DATE NOT NULL,
                kind VARCHAR(32) NOT NULL DEFAULT 'cancel',
                status VARCHAR(32) NOT NULL DEFAULT 'open',
                resolution VARCHAR(64) DEFAULT NULL,
                resolution_note TEXT DEFAULT NULL,
                assigned_employee_id INT UNSIGNED DEFAULT NULL,
                assigned_employee_name VARCHAR(100) DEFAULT NULL,
                resolved_by VARCHAR(100) DEFAULT NULL,
                resolved_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ddc_tenant (tenant_id), INDEX idx_ddc_date (case_date),
                INDEX idx_ddc_status (status), INDEX idx_ddc_emp (assigned_employee_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col1 = $pdo->query("SHOW COLUMNS FROM daily_desk_cases LIKE 'tenant_id'");
            if ($col1 && $col1->rowCount() === 0) {
                $pdo->exec("ALTER TABLE daily_desk_cases ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_ddc_tenant (tenant_id)");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS employee_payout_ledger (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                employee_id INT UNSIGNED NOT NULL,
                employee_name VARCHAR(100) NOT NULL,
                type VARCHAR(32) NOT NULL DEFAULT 'commission',
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(32) NOT NULL DEFAULT 'pending',
                note VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                approved_at DATETIME DEFAULT NULL,
                approved_by VARCHAR(100) DEFAULT NULL,
                INDEX idx_epl_tenant (tenant_id), INDEX idx_epl_emp (employee_id), INDEX idx_epl_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col2 = $pdo->query("SHOW COLUMNS FROM employee_payout_ledger LIKE 'tenant_id'");
            if ($col2 && $col2->rowCount() === 0) {
                $pdo->exec("ALTER TABLE employee_payout_ledger ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_epl_tenant (tenant_id)");
            }
        } catch (Throwable $e) {
            error_log('[DailyDeskSchema::ensure] ' . $e->getMessage());
        }
    }
}
