<?php
declare(strict_types=1);

/**
 * FAANG-Grade Website Product Schema & Variant Storage Engine
 * Manages DDL definitions, default category seeds, and product variant sync.
 * Strictly adheres to FAANG Rule 3 (< 100 lines).
 * 
 * @version 3.401.0
 */

class WebsiteProductSchema
{
    public static function ensureTables(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;

        $pdo->exec("CREATE TABLE IF NOT EXISTS `website_categories` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(191) NOT NULL, `slug` VARCHAR(191) NOT NULL UNIQUE, `icon` VARCHAR(100) NULL DEFAULT 'fa-solid fa-box', `image_url` VARCHAR(255) NULL, `sort_order` INT NOT NULL DEFAULT 0, `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active', `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `website_subcategories` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `category_id` INT UNSIGNED NOT NULL, `name` VARCHAR(191) NOT NULL, `slug` VARCHAR(191) NOT NULL, `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active', `sort_order` INT NOT NULL DEFAULT 0, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_subcat_category` (`category_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `website_brands` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(191) NOT NULL, `slug` VARCHAR(191) NOT NULL UNIQUE, `logo_url` VARCHAR(255) NULL, `description` TEXT NULL, `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active', `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `website_products` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(255) NOT NULL, `slug` VARCHAR(255) NOT NULL UNIQUE, `sku` VARCHAR(100) NULL, `category_id` INT UNSIGNED NULL, `subcategory_id` INT UNSIGNED NULL, `brand_id` INT UNSIGNED NULL, `regular_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `sale_price` DECIMAL(10,2) NULL DEFAULT NULL, `stock_quantity` INT NOT NULL DEFAULT 0, `is_flash_sale` TINYINT(1) NOT NULL DEFAULT 0, `badge` VARCHAR(50) NULL DEFAULT NULL, `short_description` TEXT NULL, `description` LONGTEXT NULL, `thumbnail_url` VARCHAR(255) NULL, `gallery_images` TEXT NULL, `status` ENUM('Published', 'Draft', 'Archived') NOT NULL DEFAULT 'Published', `is_website_product` TINYINT(1) NOT NULL DEFAULT 1, `deleted_at` DATETIME NULL DEFAULT NULL, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_wp_category` (`category_id`), INDEX `idx_wp_brand` (`brand_id`), INDEX `idx_wp_status` (`status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS `website_product_variants` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `product_id` INT UNSIGNED NOT NULL, `variant_type` VARCHAR(50) NOT NULL DEFAULT 'color', `variant_name` VARCHAR(100) NOT NULL, `variant_sku` VARCHAR(100) NULL, `additional_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `stock_quantity` INT NOT NULL DEFAULT 0, `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active', `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_wpv_product` (`product_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        self::seedDefaultsIfEmpty($pdo);
        if (file_exists(__DIR__ . '/website_demo_seeder.php')) {
            require_once __DIR__ . '/website_demo_seeder.php';
            WebsiteDemoSeeder::seedIfMissing($pdo);
        }
    }

    private static function seedDefaultsIfEmpty(PDO $pdo): void
    {
        $catCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_categories`")->fetchColumn();
        if ($catCount === 0) {
            $initialCats = [
                ['বাচ্চাদের পণ্য', 'kids-item', 'fa-solid fa-baby', 1],
                ['খাদ্য ও মুদি', 'groceries', 'fa-solid fa-basket-shopping', 2],
                ['পোশাক ও ফ্যাশন', 'fashion', 'fa-solid fa-shirt', 3],
                ['স্বাস্থ্য ও অর্গানিক', 'health', 'fa-solid fa-leaf', 4],
                ['ঘরের জিনিসপত্র', 'home-appliances', 'fa-solid fa-couch', 5],
                ['ইলেকট্রনিক্স', 'electronics', 'fa-solid fa-mobile-screen', 6],
            ];
            $stmt = $pdo->prepare("INSERT INTO `website_categories` (`name`, `slug`, `icon`, `sort_order`, `status`) VALUES (?, ?, ?, ?, 'active')");
            foreach ($initialCats as $c) {
                $stmt->execute($c);
            }
        }
    }

    public static function saveVariants(PDO $db, int $productId, array $variants): void
    {
        $db->prepare("DELETE FROM `website_product_variants` WHERE product_id = ?")->execute([$productId]);
        $vIns = $db->prepare("INSERT INTO `website_product_variants` (`product_id`, `variant_type`, `variant_name`, `variant_sku`, `additional_price`, `stock_quantity`, `status`) VALUES (?, ?, ?, ?, ?, ?, 'active')");
        foreach ($variants as $v) {
            if (empty($v['variant_name'])) continue;
            $vIns->execute([
                $productId,
                $v['variant_type'] ?? 'color',
                trim($v['variant_name']),
                $v['variant_sku'] ?? null,
                (float)($v['additional_price'] ?? 0),
                (int)($v['stock_quantity'] ?? 0)
            ]);
        }
    }
}
