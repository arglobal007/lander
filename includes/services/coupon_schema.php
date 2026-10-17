<?php
declare(strict_types=1);

/**
 * CouponSchema - Database Migration & Table Scoping for Coupons
 * Modular Sub-Service for CouponService (< 70 lines, Global Rule 3).
 */

class CouponSchema
{
    private static bool $bootstrapped = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) {
            return;
        }
        self::$bootstrapped = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `coupons` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(50) NOT NULL,
                `discount_type` ENUM('percent', 'flat') NOT NULL DEFAULT 'percent',
                `discount_value` DECIMAL(10,2) NOT NULL,
                `min_order_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `max_discount` DECIMAL(10,2) NULL DEFAULT NULL,
                `usage_limit` INT UNSIGNED NULL DEFAULT NULL,
                `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `expires_at` DATETIME NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `deleted_at` DATETIME NULL DEFAULT NULL,
                INDEX `idx_coupons_code` (`code`),
                INDEX `idx_coupons_tenant` (`tenant_id`),
                INDEX `idx_coupons_active` (`is_active`, `deleted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'coupons', 'tenant_id')) {
                $pdo->exec("ALTER TABLE `coupons` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_coupons_tenant` (`tenant_id`)");
            }

            try {
                $chkIdx = $pdo->query("SHOW INDEX FROM `coupons` WHERE Key_name = 'code' AND Non_unique = 0");
                if ($chkIdx && $chkIdx->rowCount() > 0) {
                    $pdo->exec("ALTER TABLE `coupons` DROP INDEX `code`");
                }
            } catch (Throwable $e) {}

            try {
                $chkComp = $pdo->query("SHOW INDEX FROM `coupons` WHERE Key_name = 'idx_tenant_code'");
                if (!$chkComp || $chkComp->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE `coupons` ADD UNIQUE KEY `idx_tenant_code` (`tenant_id`, `code`)");
                }
            } catch (Throwable $e) {}

            $chkCol = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'coupon_code'");
            if (!$chkCol || $chkCol->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `coupon_code` VARCHAR(50) NULL DEFAULT NULL AFTER `total_amount`");
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `coupon_code`");
            }
        } catch (Throwable $e) {
            error_log('[CouponSchema::ensureSchema] ' . $e->getMessage());
        }
    }
}
