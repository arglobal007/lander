<?php
declare(strict_types=1);

/**
 * Review Schema & Table Migration Helper
 * Strictly under 60 lines (FAANG Modular Rule 3).
 */

class ReviewSchema
{
    private static bool $schemaEnsured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        $sql = "CREATE TABLE IF NOT EXISTS `product_reviews` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `order_number` VARCHAR(64) NOT NULL DEFAULT '',
            `product_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `product_name` VARCHAR(255) DEFAULT 'পণ্য',
            `customer_name` VARCHAR(150) NOT NULL DEFAULT 'সম্মানিত ক্রেতা',
            `customer_phone` VARCHAR(30) NOT NULL DEFAULT '',
            `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `review_title` VARCHAR(255) DEFAULT NULL,
            `review_text` TEXT DEFAULT NULL,
            `photo_url` VARCHAR(255) DEFAULT NULL,
            `review_token` VARCHAR(64) DEFAULT NULL,
            `status` ENUM('published', 'pending', 'hidden') NOT NULL DEFAULT 'published',
            `verified_buyer` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_review_token` (`review_token`),
            INDEX `idx_tenant_status` (`tenant_id`, `status`),
            INDEX `idx_tenant_rating` (`tenant_id`, `rating`),
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log('[ReviewSchema::ensure] ' . $e->getMessage());
        }
    }
}
