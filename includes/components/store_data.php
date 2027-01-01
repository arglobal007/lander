<?php
declare(strict_types=1);

/**
 * Dynamic Storefront Data Service for "কিনতে চাই শপ" (Kintecay Shop)
 * Connected dynamically to WebsiteProductService with fallback.
 * Strictly under 200 lines complying with modular guidelines (Rule 3).
 */

require_once __DIR__ . '/store_fallback_data.php';
require_once __DIR__ . '/store_info_helper.php';

if (!function_exists('kintecay_format_product')) {
    function kintecay_format_product(array $p): array
    {
        $price = (float)$p['price'];
        $prodTenantId = (int)($p['tenant_id'] ?? 0);
        $isMisty = in_array($prodTenantId, [2, 5], true);
        $regPrice = !empty($p['buying_price']) && (float)$p['buying_price'] > 0 ? round($price * 1.35) : round($price * 1.25);
        // Tenants 2 (Misty Rani) & 5 (Maya Moni): no invented regular
        // price/discount/rating. Only an explicit DB regular_price above
        // the sale price is shown.
        if ($isMisty) {
            $regPrice = (!empty($p['regular_price']) && (float)$p['regular_price'] > $price) ? (float)$p['regular_price'] : 0;
        }
        // Tenant 5 pant diaper: canonical previous price matches the
        // landing pages (800/950/1150/1300) on every surface.
        if ($prodTenantId === 5) {
            $pantAnchor = [499 => 800, 650 => 950, 799 => 1150, 899 => 1300];
            $pNameLow = mb_strtolower((string)($p['name'] ?? ''), 'UTF-8');
            if ((str_contains($pNameLow, 'প্যান্ট') || str_contains($pNameLow, 'pant'))
                && isset($pantAnchor[(int)round($price)])) {
                $regPrice = (float)$pantAnchor[(int)round($price)];
            }
        }
        $catVal = !empty($p['category']) ? (string)$p['category'] : 'বাচ্চাদের পণ্য';
        $stockQty = (int)($p['stock_quantity'] ?? 0);
        $imgUrl = trim((string)($p['image_url'] ?? ''));
        if ($imgUrl === '' || str_contains($imgUrl, 'photo-1594824813588-e25f826372d8')) {
            $imgUrl = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='600' height='600'><rect width='600' height='600' fill='%23f1f5f9'/><text x='50%25' y='52%25' font-family='sans-serif' font-size='28' fill='%2394a3b8' text-anchor='middle'>ছবি নেই</text></svg>";
        }
        return [
            'id' => (int)$p['id'], 'title' => $p['name'], 'slug' => $p['sku'] ?: 'item-' . $p['id'],
            'category' => $catVal, 'category_name' => $catVal, 'price' => $price, 'regular_price' => $regPrice,
            'discount' => $regPrice > $price ? (int)round((($regPrice - $price) / $regPrice) * 100) : ($isMisty ? 0 : 15),
            'stock_quantity' => $stockQty, 'is_out_of_stock' => ($stockQty <= 0),
            'image' => $imgUrl,
            'rating' => $isMisty ? 0 : 4.9, 'reviews' => $isMisty ? 0 : 120 + ((int)$p['id'] % 50), 'is_flash_sale' => 1,
            'badge' => $isMisty ? 'ক্যাশ অন ডেলিভারি' : 'হট অফার', 'description' => $p['description'] ?? '', 'landing_url' => 'product.php?id=' . (int)$p['id']
        ];
    }
}

if (!function_exists('kintecay_products')) {
    function kintecay_products(?string $filterCategory = null): array
    {
        $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

        if ($tenantId > 1) {
            try {
                $pdo = baby_katha_db();
                $stmt = $pdo->prepare("SELECT * FROM `products` WHERE `tenant_id` = ? AND `deleted_at` IS NULL AND `status` = 'Published' AND (`is_landing_only` = 0 OR `is_landing_only` IS NULL) ORDER BY (`stock_quantity` > 0) DESC, `id` DESC");
                $stmt->execute([$tenantId]);
                $dbItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($dbItems) && file_exists(__DIR__ . '/../services/tenant_demo_seeder.php')) {
                    require_once __DIR__ . '/../services/tenant_demo_seeder.php';
                    TenantDemoSeeder::seedTenantProducts($pdo, $tenantId);
                    $stmt->execute([$tenantId]);
                    $dbItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                $list = [];
                foreach ($dbItems as $p) {
                    $item = kintecay_format_product($p);
                    if ($filterCategory === null || $filterCategory === 'all' || $item['category'] === $filterCategory || $item['category_name'] === $filterCategory) {
                        $list[] = $item;
                    }
                }
                if ($tenantId === 2) {
                    // Misty Rani: baby core products first, other items after.
                    $babyKeys = ['ডায়াপার','ডায়পার','diaper','কাঁথা','katha','ব্ল্যাংকেট','blanket','বালিশ','pillow','pellow','head guard'];
                    usort($list, static function ($a, $b) use ($babyKeys) {
                        $score = static function ($item) use ($babyKeys) {
                            $hay = mb_strtolower((string)$item['title'] . ' ' . (string)$item['category'], 'UTF-8');
                            foreach ($babyKeys as $k) { if (str_contains($hay, $k)) return 0; }
                            return 1;
                        };
                        return $score($a) <=> $score($b);
                    });
                }
                return $list;
            } catch (Throwable $e) { return []; }
        }

        try {
            if (class_exists('WebsiteProductService') || file_exists(__DIR__ . '/../services/website_product_service.php')) {
                require_once __DIR__ . '/../services/website_product_service.php';
                $dbProducts = WebsiteProductService::getProducts(['status' => 'Published']);
                if (!empty($dbProducts)) {
                    $formatted = [];
                    foreach ($dbProducts as $p) {
                        $regPrice = (float)$p['regular_price'];
                        $salePrice = !empty($p['sale_price']) ? (float)$p['sale_price'] : $regPrice;
                        $discount = ($regPrice > $salePrice && $regPrice > 0) ? (int)round((($regPrice - $salePrice) / $regPrice) * 100) : 0;
                        $catSlug = $p['category_slug'] ?? (string)($p['category_id'] ?? 'general');

                        $thumbUrl = trim((string)($p['thumbnail_url'] ?? ''));
                        if ($thumbUrl === '' || str_contains($thumbUrl, 'photo-1594824813588-e25f826372d8')) {
                            $thumbUrl = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='600' height='600'><rect width='600' height='600' fill='%23f1f5f9'/><text x='50%25' y='52%25' font-family='sans-serif' font-size='28' fill='%2394a3b8' text-anchor='middle'>ছবি নেই</text></svg>";
                        }

                        $item = [
                            'id' => (int)$p['id'], 'title' => $p['name'], 'slug' => $p['slug'],
                            'category' => $catSlug, 'category_name' => $p['category_name'] ?? 'সাধারণ',
                            'price' => $salePrice, 'regular_price' => $regPrice, 'discount' => $discount,
                            'image' => $thumbUrl,
                            'rating' => 4.9, 'reviews' => 100 + ((int)$p['id'] % 150),
                            'is_flash_sale' => !empty($p['is_flash_sale']),
                            'badge' => $p['badge'] ?: (!empty($p['is_flash_sale']) ? 'হট ডিল' : 'বেস্ট সেলার'),
                            'description' => $p['short_description'] ?: ($p['description'] ?? ''),
                            'landing_url' => 'product.php?id=' . (int)$p['id']
                        ];

                        if ($filterCategory === null || $filterCategory === 'all' || $item['category'] === $filterCategory || ($p['category_name'] ?? '') === $filterCategory) {
                            $formatted[] = $item;
                        }
                    }
                    if (!empty($formatted)) return $formatted;
                }
            }
        } catch (Throwable $e) {}

        $curated = kintecay_fallback_products();
        return ($filterCategory !== null && $filterCategory !== 'all')
            ? array_values(array_filter($curated, static fn($p) => $p['category'] === $filterCategory))
            : $curated;
    }
}

if (!function_exists('kintecay_get_product_by_id')) {
    function kintecay_get_product_by_id(int $id): ?array
    {
        foreach (kintecay_products() as $item) {
            if ($item['id'] === $id) return $item;
        }

        $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
        try {
            $pdo = baby_katha_db();
            $stmt = $pdo->prepare("SELECT * FROM `products` WHERE `id` = ? AND `tenant_id` = ? AND `deleted_at` IS NULL AND `status` = 'Published' LIMIT 1");
            $stmt->execute([$id, $tenantId]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($p) return kintecay_format_product($p);
        } catch (Throwable $e) {}

        return null;
    }
}
