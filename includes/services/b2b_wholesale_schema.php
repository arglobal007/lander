<?php
declare(strict_types=1);

/**
 * B2B Wholesale & Dropshipping Schema & Seeder
 * Modular schema helper extracted from b2b_wholesale_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class B2BWholesaleSchema
{
    private static bool $bootstrapped = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `b2b_wholesale_catalog` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `name` VARCHAR(255) NOT NULL, `sku` VARCHAR(100) NOT NULL UNIQUE, `image_url` VARCHAR(255) NULL,
                `description` TEXT NULL, `superadmin_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `wholesale_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `suggested_retail_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `warehouse_stock` INT NOT NULL DEFAULT 1000, `moq` INT UNSIGNED NOT NULL DEFAULT 5,
                `tiered_pricing_json` JSON NULL, `category` VARCHAR(100) NOT NULL DEFAULT 'Baby Care',
                `status` ENUM('active', 'out_of_stock', 'archived') NOT NULL DEFAULT 'active',
                `total_pushed_stores` INT NOT NULL DEFAULT 0, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_status` (`status`), INDEX `idx_tenant_status` (`tenant_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col1 = $pdo->query("SHOW COLUMNS FROM `b2b_wholesale_catalog` LIKE 'tenant_id'");
            if ($col1 && $col1->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `b2b_wholesale_catalog` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_status` (`tenant_id`, `status`)");
            }
            $colMoq = $pdo->query("SHOW COLUMNS FROM `b2b_wholesale_catalog` LIKE 'moq'");
            if ($colMoq && $colMoq->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `b2b_wholesale_catalog` ADD COLUMN `moq` INT UNSIGNED NOT NULL DEFAULT 5 AFTER `warehouse_stock`, ADD COLUMN `tiered_pricing_json` JSON NULL AFTER `moq`");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `b2b_merchant_imports` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `b2b_product_id` INT UNSIGNED NOT NULL,
                `tenant_id` INT UNSIGNED NOT NULL, `merchant_product_id` INT UNSIGNED NOT NULL,
                `imported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_tenant_b2b` (`tenant_id`, `b2b_product_id`), INDEX `idx_tenant` (`tenant_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $count = (int)$pdo->query("SELECT COUNT(*) FROM `b2b_wholesale_catalog`")->fetchColumn();
            if ($count === 0) {
                $seed = $pdo->prepare("INSERT INTO `b2b_wholesale_catalog` (`tenant_id`, `name`, `sku`, `image_url`, `description`, `superadmin_cost`, `wholesale_price`, `suggested_retail_price`, `warehouse_stock`, `moq`, `category`) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $seed->execute(['🎁 Head Guard Newborn Pillow - সরিষার দানা', 'B2B-PLW-690', 'https://khajurabazar.store/uploads/combo.png', 'শিশুর মাথার শেপ ঠিক রাখার প্রিমিয়াম সরিষা দানা বালিশ।', 280.00, 420.00, 690.00, 1500, 5, 'Baby Care']);
                $seed->execute(['Doble Side Pellow - ডুয়েল সাইড কমফোর্ট বেবি পিলো', 'B2B-DSP-890', 'https://khajurabazar.store/uploads/combo.png', 'উভয় দিকে ব্যবহার উপযোগী সফট কটন বেবি পিলো।', 350.00, 520.00, 890.00, 1200, 5, 'Bedding']);
                $seed->execute(['নকশী কাঁথা প্রিমিয়াম কম্বো সেট (1500 COMBO)', 'B2B-KTH-1500', 'https://khajurabazar.store/uploads/combo.png', 'হাতে সেলাই করা ঐতিহ্যবাহী আরামদায়ক নকশী কাঁথা কম্বো।', 650.00, 950.00, 1500.00, 800, 3, 'Traditional']);
            } else {
                $pdo->exec("UPDATE `b2b_wholesale_catalog` SET `image_url` = 'https://khajurabazar.store/uploads/combo.png' WHERE `image_url` LIKE '%headguard.png' OR `image_url` LIKE '%doubleside.png'");
            }
        } catch (Throwable $e) {
            error_log('[B2BWholesaleSchema::ensure] ' . $e->getMessage());
        }
    }
}
