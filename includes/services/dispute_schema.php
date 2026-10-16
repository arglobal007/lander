<?php
declare(strict_types=1);

/**
 * Courier Dispute Database Schema Helper
 * Extracted from includes/services/dispute_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class DisputeSchema
{
    private static bool $schemaChecked = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) return;
        self::$schemaChecked = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS courier_disputes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT NOT NULL DEFAULT 1,
                consignment_id VARCHAR(64) DEFAULT NULL, order_id INT UNSIGNED DEFAULT NULL,
                provider VARCHAR(32) NOT NULL DEFAULT 'steadfast', kind VARCHAR(32) NOT NULL DEFAULT 'lost',
                status VARCHAR(32) NOT NULL DEFAULT 'open', amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                note TEXT DEFAULT NULL, follow_up_at DATE DEFAULT NULL, created_by VARCHAR(100) NOT NULL DEFAULT 'Admin',
                resolved_by VARCHAR(100) DEFAULT NULL, resolved_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cd_tenant (tenant_id), INDEX idx_cd_cid (consignment_id), INDEX idx_cd_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'courier_disputes', 'tenant_id')) {
                $pdo->exec("ALTER TABLE courier_disputes ADD COLUMN tenant_id INT NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_cd_tenant (tenant_id)");
            }
        } catch (Throwable $e) {
            error_log('[DisputeSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
