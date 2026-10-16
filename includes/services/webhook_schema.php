<?php
declare(strict_types=1);

/**
 * Webhook Event Database Schema Helper
 * Extracted from includes/services/webhook_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class WebhookSchema
{
    public static function ensureSchema(PDO $pdo): void
    {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `webhook_event_logs` (
                `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `source` VARCHAR(32) NOT NULL DEFAULT 'meta', `channel` VARCHAR(32) NOT NULL DEFAULT 'messenger',
                `event_type` VARCHAR(64) NOT NULL DEFAULT 'message', `event_id` VARCHAR(128) DEFAULT NULL,
                `sender_id` VARCHAR(128) DEFAULT NULL, `sender_name` VARCHAR(128) DEFAULT NULL,
                `payload_json` MEDIUMTEXT DEFAULT NULL, `status` ENUM('received', 'processed', 'duplicate', 'failed') NOT NULL DEFAULT 'received',
                `error_message` TEXT DEFAULT NULL, `ip_address` VARCHAR(45) DEFAULT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant_src` (`tenant_id`, `source`), INDEX `idx_event_id` (`event_id`), INDEX `idx_status` (`status`), INDEX `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            if (empty($pdo->query("SHOW COLUMNS FROM `webhook_event_logs` LIKE 'tenant_id'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `webhook_event_logs` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`");
            }
            if (empty($pdo->query("SHOW INDEX FROM `webhook_event_logs` WHERE Key_name = 'idx_tenant_src'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `webhook_event_logs` ADD INDEX `idx_tenant_src` (`tenant_id`, `source`)");
            }
        } catch (Throwable $e) {
            error_log('[WebhookSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
