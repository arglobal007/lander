<?php
declare(strict_types=1);

/**
 * FAANG-Grade Website Demo Catalog Seeder
 * Populates realistic demo products, brands, sub-categories and variants.
 * Strictly adheres to <250 lines rule.
 */

class WebsiteDemoSeeder
{
    public static function seedIfMissing(PDO $pdo): void
    {
        static $seeded = false;
        if ($seeded) return;
        $seeded = true;

        self::seedBrands($pdo);
        self::seedSubcategories($pdo);
        self::seedDemoProducts($pdo);
    }

    private static function seedBrands(PDO $pdo): void
    {
        $brands = [
            ['খাঁটি বাজার', 'khajurabazar', 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=120&auto=format&fit=crop&q=80', 'খাঁটি ও প্রাকৃতিক পণ্যের নির্ভরযোগ্য ব্র্যান্ড'],
            ['বেবি কেয়ার প্রিমিয়াম', 'baby-care-premium', 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=120&auto=format&fit=crop&q=80', 'শিশুদের কোমল ও নিরাপদ সামগ্রী'],
            ['সুন্দরবন পিওর', 'sundarban-pure', 'https://images.unsplash.com/photo-1587049352846-4a222e784d38?w=120&auto=format&fit=crop&q=80', 'বনজ প্রাকৃতিক মধু ও বনজ সামগ্রী'],
            ['রয়্যাল ক্রাফট', 'royal-craft', 'https://images.unsplash.com/photo-1596870230751-ebdfce98ec42?w=120&auto=format&fit=crop&q=80', 'ঐতিহ্যবাহী দেশীয় হস্তশিল্প ও পোশাক'],
        ];

        $ins = $pdo->prepare("INSERT INTO `website_brands` (`name`, `slug`, `logo_url`, `description`, `status`) VALUES (?, ?, ?, ?, 'active') ON DUPLICATE KEY UPDATE `name`=VALUES(`name`)");
        foreach ($brands as $b) {
            $ins->execute($b);
        }
    }

    private static function seedSubcategories(PDO $pdo): void
    {
        $catMap = $pdo->query("SELECT slug, id FROM `website_categories`")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        $subcats = [
            ['kids-item', 'বেবি নকশিকাঁথা ও বেডিং', 'baby-nakshikantha'],
            ['kids-item', 'ডায়াপার ও টাওয়েল', 'diaper-towel'],
            ['groceries', 'খাঁটি মধু ও ঘি', 'honey-ghee'],
            ['groceries', 'ঘানির সরিষার তেল ও মশলা', 'mustard-oil-spices'],
            ['fashion', 'হাতের কাজের কাঁথা ও পোশাক', 'handcrafted-apparel'],
            ['health', 'অর্গানিক স্কিনকেয়ার ও ভেষজ', 'organic-skincare'],
            ['home-appliances', 'হোম ডেকর ও কুশন', 'home-decor'],
            ['electronics', 'স্মার্ট ও পোর্টেবল গ্যাজেটস', 'smart-gadgets'],
        ];

        $ins = $pdo->prepare("INSERT INTO `website_subcategories` (`category_id`, `name`, `slug`, `status`) VALUES (?, ?, ?, 'active')");
        foreach ($subcats as $s) {
            $catId = $catMap[$s[0]] ?? null;
            if (!$catId) continue;
            $chk = $pdo->prepare("SELECT id FROM `website_subcategories` WHERE slug = ? LIMIT 1");
            $chk->execute([$s[2]]);
            if (!$chk->fetch()) {
                $ins->execute([$catId, $s[1], $s[2]]);
            }
        }
    }

    private static function seedDemoProducts(PDO $pdo): void
    {
        $catMap = $pdo->query("SELECT slug, id FROM `website_categories`")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        $subMap = $pdo->query("SELECT slug, id FROM `website_subcategories`")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        $brandMap = $pdo->query("SELECT slug, id FROM `website_brands`")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        require_once __DIR__ . '/website_demo_dataset.php';
        $demoItems = WebsiteDemoDataset::getDemoProducts();

        $insProd = $pdo->prepare("INSERT INTO `website_products` (`name`, `slug`, `sku`, `category_id`, `subcategory_id`, `brand_id`, `regular_price`, `sale_price`, `stock_quantity`, `is_flash_sale`, `badge`, `short_description`, `description`, `thumbnail_url`, `status`, `is_website_product`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Published', 1)");
        $insVar = $pdo->prepare("INSERT INTO `website_product_variants` (`product_id`, `variant_type`, `variant_name`, `additional_price`, `stock_quantity`, `status`) VALUES (?, ?, ?, ?, ?, 'active')");

        foreach ($demoItems as $item) {
            $chk = $pdo->prepare("SELECT id FROM `website_products` WHERE slug = ? LIMIT 1");
            $chk->execute([$item['slug']]);
            if ($chk->fetch()) continue;

            $catId = $catMap[$item['category_slug']] ?? null;
            $subId = $subMap[$item['subcategory_slug']] ?? null;
            $brandId = $brandMap[$item['brand_slug']] ?? null;

            $insProd->execute([
                $item['name'], $item['slug'], $item['sku'], $catId, $subId, $brandId,
                $item['regular_price'], $item['sale_price'], $item['stock'],
                $item['is_flash_sale'], $item['badge'], $item['short'], $item['short'], $item['thumb']
            ]);
            $newId = (int)$pdo->lastInsertId();

            if (!empty($item['variants']) && $newId > 0) {
                foreach ($item['variants'] as $v) {
                    $insVar->execute([$newId, $v['variant_type'], $v['variant_name'], $v['additional_price'], $v['stock_quantity']]);
                }
            }
        }
    }
}
