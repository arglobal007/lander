<?php
declare(strict_types=1);

/**
 * Voice Order Database Schema Helper
 * Extracted from includes/services/voice_order_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class VoiceOrderSchema
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `voice_orders` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `customer_name` VARCHAR(150) NULL,
                `customer_phone` VARCHAR(25) NULL,
                `audio_url` VARCHAR(255) NOT NULL,
                `audio_duration` INT NOT NULL DEFAULT 0,
                `transcript_text` TEXT NULL,
                `detected_product` VARCHAR(200) NULL,
                `delivery_address` TEXT NULL,
                `status` ENUM('pending', 'converted', 'rejected') NOT NULL DEFAULT 'pending',
                `order_id` INT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_tenant_id` (`tenant_id`),
                INDEX `idx_phone` (`customer_phone`),
                INDEX `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'voice_orders', 'tenant_id')) {
                $pdo->exec("ALTER TABLE `voice_orders` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
            }
        } catch (Throwable $e) {
            error_log('[VoiceOrderSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
