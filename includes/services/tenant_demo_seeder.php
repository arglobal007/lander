<?php
declare(strict_types=1);

/**
 * Tenant Demo Product Seeder for Maya Moni Shop (Tenant #5) & Multi-Tenant Ecosystem
 * Seeds high-converting, out-of-stock demo products for isolated tenants.
 * Strictly complies with Rule 3 (< 220 lines, SemVer 2.0.0).
 * 
 * @version 1.0.0
 */

class TenantDemoSeeder
{
    public static function seedTenantProducts(PDO $pdo, int $tenantId = 5): void
    {
        try {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM `products` WHERE `tenant_id` = ? AND `deleted_at` IS NULL");
            $chk->execute([$tenantId]);
            if ((int)$chk->fetchColumn() > 0) return;

            if ($tenantId === 6) self::seedAyanShopProducts($pdo, 6);
            else self::seedMayaMoniProducts($pdo, $tenantId);
        } catch (Throwable $e) { error_log('[TenantDemoSeeder] Seeding error: ' . $e->getMessage()); }
    }

    public static function activateTenantStock(PDO $pdo, int $tenantId, int $stock = 50): int
    {
        try {
            $stmt = $pdo->prepare("UPDATE `products` SET `stock_quantity` = :stk, `status` = 'Published', `updated_at` = NOW() WHERE `tenant_id` = :tid AND `deleted_at` IS NULL");
            $stmt->execute(['stk' => $stock, 'tid' => $tenantId]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('[TenantDemoSeeder] Activate stock error: ' . $e->getMessage());
            return 0;
        }
    }

    private static function seedMayaMoniProducts(PDO $pdo, int $tenantId = 5): void
    {
        $products = [
            ['name' => 'প্রিমিয়াম বেবি স্লিপিং বেড ও মস্কিটো নেট সেট', 'sku' => 'MM-BED-01', 'category' => 'বাচ্চাদের বিছানা',
             'description' => '১০০% পিওর কটন ফেব্রিক দিয়ে তৈরি নবজাতক ও শিশুদের জন্য নরম ও আরামদায়ক স্লিপিং বেড সেট। সাথে রয়েছে প্রোটেক্টিভ মস্কিটো নেট ও কিউট পিলো।',
             'price' => 1250.00, 'buying_price' => 950.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1519689680058-324335c77eba?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'হ্যান্ডমেড বেবি সুতি নকশিকাঁথা (৪ পিস কম্বো সেট)', 'sku' => 'MM-KATHA-02', 'category' => 'বেবি নকশিকাঁথা',
             'description' => 'গ্রামবাংলার দক্ষ কারিগরদের নিখুঁত সুঁই-সুতার কারুকাজে তৈরি প্রিমিয়াম সফট সুতি নকশিকাঁথা। শিশুদের কোমল ত্বকের জন্য সম্পূর্ণ নিরাপদ ও আরামদায়ক।',
             'price' => 990.00, 'buying_price' => 750.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'বেবি উইন্টার সফট হুডি জ্যাকেট ও প্যান্ট সেট', 'sku' => 'MM-JACKET-03', 'category' => 'বাচ্চাদের পোশাক',
             'description' => 'শীতের দিনে বাচ্চাদের উষ্ণ ও স্টাইলিশ রাখতে প্রিমিয়াম ফ্লিস ম্যাটেরিয়ালে তৈরি কিউট হুডি জ্যাকেট ও ম্যাচিং ট্রাউজার সেট।',
             'price' => 850.00, 'buying_price' => 600.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'মাল্টিফাংশনাল ওয়াটারপ্রুফ ডায়াপার ব্যাকপ্যাক', 'sku' => 'MM-BAG-04', 'category' => 'ডায়াপার ও ব্যাগ',
             'description' => 'মায়ের সুবিধার জন্য বিশেষ থার্মাল মিল্ক বোতল পকেট, ডায়াপার কম্পার্টমেন্ট এবং ওয়াটারপ্রুফ ম্যাটেরিয়ালে তৈরি স্টাইলিশ মম ব্যাগ।',
             'price' => 1450.00, 'buying_price' => 1100.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'কিউট বেবি র্যাটল ও সেফটি টিথিং খেলনা সেট', 'sku' => 'MM-TOY-05', 'category' => 'খেলনা সামগ্রী',
             'description' => 'বিপিএ-মুক্ত ও নন-টক্সিক ফুড গ্রেড সিলিকন উপাদান দিয়ে তৈরি আকর্ষণীয় কালারফুল টিথিং ও র্যাটল সেট। শিশুদের দাঁত উঠার সময়ের সেরা সঙ্গী।',
             'price' => 650.00, 'buying_price' => 450.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'অর্গানিক বেবি কেয়ার স্কিন ওয়াশ ও লোশন কম্বো', 'sku' => 'MM-CARE-06', 'category' => 'বেবি কেয়ার',
             'description' => '১০০% প্রাকৃতিক ভেষজ নির্যাস দিয়ে তৈরি মাইল্ড ও সুবাসিত বেবি শ্যাম্পু, বডি ওয়াশ ও ময়শ্চারাইজিং লোশন প্যাক। সেনসিটিভ স্কিনের জন্য সার্টিফায়েড।',
             'price' => 1100.00, 'buying_price' => 850.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80']
        ];
        self::insertProducts($pdo, $tenantId, $products);
    }

    private static function seedAyanShopProducts(PDO $pdo, int $tenantId = 6): void
    {
        $products = [
            ['name' => 'প্রাকৃতিক সরিষার দানা বেবি হেড গার্ড পিলো', 'sku' => 'AYAN-PILLOW-01', 'category' => 'বাচ্চাদের পণ্য',
             'description' => 'নবজাতক শিশুদের মাথার সঠিক ও সুন্দর গড়ন নিশ্চিত করতে ১০০% খাঁটি প্রাকৃতিক সরিষার দানা দিয়ে তৈরি নিরাপদ হেড শেপিং পিলো।',
             'price' => 690.00, 'buying_price' => 450.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1519689680058-324335c77eba?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'প্রিমিয়াম বেবি স্লিপিং বেড ও মস্কিটো নেট সেট', 'sku' => 'AYAN-BED-02', 'category' => 'বাচ্চাদের বিছানা',
             'description' => 'মশার উপদ্রব ও ধুলাবালি থেকে শিশুকে সুরক্ষিত রাখতে মশারিসহ সম্পূর্ণ কমফোর্টেবল বেবি বেডিং ম্যাট্রেস সেট। সহজে ফোল্ডেবল ও বহনে সুবিধাজনক।',
             'price' => 1250.00, 'buying_price' => 900.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'সফট অর্গানিক কটন বেবি নকশিকাঁথা (৪ পিস কম্বো সেট)', 'sku' => 'AYAN-KATHA-03', 'category' => 'বেবি নকশিকাঁথা',
             'description' => '১০০% খাঁটি নরম সুতি কাপড়ে তৈরি ঐতিহ্যবাহী হাতে সেলাই করা বেবি নকশিকাঁথা সেট। শিশুদের কোমল ত্বকের জন্য সম্পূর্ণ আরামদায়ক।',
             'price' => 890.00, 'buying_price' => 650.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'মাল্টিফাংশনাল ওয়াটারপ্রুফ ডায়াপার ব্যাগ ও ব্যাকপ্যাক', 'sku' => 'AYAN-BAG-04', 'category' => 'ডায়াপার ও ব্যাগ',
             'description' => 'মায়ের সার্বিক সুবিধার জন্য বিশেষ থার্মাল মিল্ক বোতল চেম্বার, ওয়াইপস পকেট এবং ওয়াটারপ্রুফ কাপড়ে তৈরি স্টাইলিশ মম ট্রাভেল ব্যাকপ্যাক।',
             'price' => 1350.00, 'buying_price' => 950.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'ফুড-গ্রেড সিলিকন বেবি টিথিং খেলনা ও র্যাটল সেট', 'sku' => 'AYAN-TOY-05', 'category' => 'খেলনা সামগ্রী',
             'description' => 'BPA-মুক্ত এবং ১০০% ফুড-গ্রেড নন-টক্সিক সিলিকন ম্যাটেরিয়ালে তৈরি কালারফুল টিথিং ও র্যাটল সেট। শিশুর দাঁত উঠার সময়ের সেরা সঙ্গী।',
             'price' => 590.00, 'buying_price' => 380.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?w=800&auto=format&fit=crop&q=80'],
            ['name' => 'সেফটি ইলেকট্রিক বেবি নেইল ট্রিমার ও গ্রুমার কিট', 'sku' => 'AYAN-TRIMMER-06', 'category' => 'বেবি কেয়ার',
             'description' => 'নবজাতক ও বাচ্চাদের কোমল নখ নির্ভয়ে ট্রিম করতে আল্ট্রা-সাইলেন্ট মোটর ও নাইট এলইডি লাইট সহ নিরাপদ ৬-ইন-১ ইলেকট্রিক নেইল ফাইলার কিট।',
             'price' => 750.00, 'buying_price' => 520.00, 'stock_quantity' => 0, 'image_url' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80']
        ];
        self::insertProducts($pdo, $tenantId, $products);
    }

    private static function insertProducts(PDO $pdo, int $tenantId, array $products): void
    {
        $hasCat = function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'category');
        $hasBuy = function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'buying_price');

        foreach ($products as $p) {
            // Demo products stay out of stock and unpublished until a human
            // activates them; never invent sellable stock on a read path.
            $stock = isset($p['stock_quantity']) ? max(0, (int)$p['stock_quantity']) : 0;
            $cols = ['tenant_id', 'name', 'sku', 'description', 'price', 'stock_quantity', 'status', 'image_url', 'created_at', 'updated_at'];
            $vals = [$tenantId, $p['name'], $p['sku'], $p['description'], $p['price'], $stock, 'Draft', $p['image_url'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s')];
            if ($hasCat) { $cols[] = 'category'; $vals[] = $p['category']; }
            if ($hasBuy) { $cols[] = 'buying_price'; $vals[] = $p['buying_price']; }

            $ph = implode(', ', array_fill(0, count($cols), '?'));
            $colStr = implode('`, `', $cols);
            $pdo->prepare("INSERT INTO `products` (`{$colStr}`) VALUES ({$ph})")->execute($vals);
        }
    }

    public static function repairTenantOrders(PDO $pdo, int $tenantId = 5): void
    {
        try {
            self::seedTenantProducts($pdo, $tenantId);
            require_once __DIR__ . '/order_modification_service.php';
            OrderModificationService::ensureSchema($pdo);

            $pStmt = $pdo->prepare("SELECT id, name, price FROM `products` WHERE `tenant_id` = ? AND `deleted_at` IS NULL ORDER BY `id` ASC");
            $pStmt->execute([$tenantId]);
            $prods = $pStmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($prods)) return;

            $oStmt = $pdo->prepare("SELECT id, order_number, status, consignment_id FROM `orders` WHERE `tenant_id` = ? AND `deleted_at` IS NULL ORDER BY `id` ASC");
            $oStmt->execute([$tenantId]);
            $orders = $oStmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($orders)) return;

            $pCount = count($prods);
            foreach ($orders as $idx => $ord) {
                $orderId = (int)$ord['id'];
                $selectedProd = $prods[$idx % $pCount];
                $st = strtolower((string)$ord['status']);

                if (in_array($st, ['pending', 'processing', 'hold'], true)) {
                    $pdo->prepare("UPDATE `orders` SET `consignment_id` = NULL, `courier_tracking_code` = NULL, `courier_status` = NULL WHERE `id` = ? AND (`consignment_id` LIKE '%DEMO%' OR `consignment_id` LIKE '%MM-%' OR `consignment_id` LIKE '%TEST%' OR `consignment_id` = '12345' OR `consignment_id` IS NOT NULL)")->execute([$orderId]);
                }

                $itemsStmt = $pdo->prepare("SELECT id, product_id, product_name FROM `order_items` WHERE `order_id` = ?");
                $itemsStmt->execute([$orderId]);
                $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($items)) {
                    $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `quantity`, `price_per_unit`) VALUES (?, ?, ?, 1, ?)")
                        ->execute([$orderId, $selectedProd['id'], $selectedProd['name'], $selectedProd['price']]);
                } else {
                    foreach ($items as $item) {
                        $pName = trim((string)($item['product_name'] ?? ''));
                        if ($pName === '' || $pName === 'Product' || empty($item['product_id'])) {
                            $pdo->prepare("UPDATE `order_items` SET `product_id` = ?, `product_name` = ? WHERE `id` = ?")
                                ->execute([$selectedProd['id'], $selectedProd['name'], $item['id']]);
                        }
                    }
                }
            }
        } catch (Throwable $e) { error_log('[TenantDemoSeeder::repairTenantOrders] ' . $e->getMessage()); }
    }
}
