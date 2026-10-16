<?php
declare(strict_types=1);

/**
 * KhajuraBazar Omnichannel Social Inbox - Database Schema Migrator
 * Ensures inbox_conversations and inbox_messages tables exist with tenant isolation.
 * Strictly < 50 lines (Rule 3 compliant).
 */

class InboxSchema
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) return;
        self::$ensured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `inbox_conversations` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `channel` ENUM('messenger', 'instagram', 'whatsapp', 'website', 'comment') NOT NULL DEFAULT 'messenger', `external_sender_id` VARCHAR(150) NOT NULL, `customer_name` VARCHAR(150) NOT NULL DEFAULT 'Customer', `customer_phone` VARCHAR(30) NULL, `customer_avatar` VARCHAR(255) NULL, `status` ENUM('waiting', 'unread', 'open', 'done', 'snoozed') NOT NULL DEFAULT 'open', `assigned_employee_id` INT UNSIGNED NULL, `ai_mode` ENUM('ai_active', 'human_takeover', 'disabled') NOT NULL DEFAULT 'ai_active', `snoozed_until` DATETIME NULL, `snooze_reason` VARCHAR(255) NULL, `team_note` TEXT NULL, `last_message_text` TEXT NULL, `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_tenant_status` (`tenant_id`, `status`), INDEX `idx_tenant_channel` (`tenant_id`, `channel`), INDEX `idx_last_msg` (`last_message_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col1 = $pdo->query("SHOW COLUMNS FROM `inbox_conversations` LIKE 'tenant_id'");
            if ($col1 && $col1->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `inbox_conversations` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_status` (`tenant_id`, `status`)");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `inbox_messages` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `conversation_id` INT UNSIGNED NOT NULL, `sender_type` ENUM('customer', 'ai', 'agent') NOT NULL, `sender_name` VARCHAR(100) NULL, `message_type` ENUM('text', 'image', 'audio', 'card', 'receipt', 'system') NOT NULL DEFAULT 'text', `message_text` TEXT NULL, `metadata_json` JSON NULL, `is_read` TINYINT(1) NOT NULL DEFAULT 0, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_conv_time` (`conversation_id`, `created_at`), INDEX `idx_tenant` (`tenant_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col2 = $pdo->query("SHOW COLUMNS FROM `inbox_messages` LIKE 'tenant_id'");
            if ($col2 && $col2->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `inbox_messages` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
            }
        } catch (Throwable $e) {
            error_log('[InboxSchema::ensure] ' . $e->getMessage());
        }
    }
}
