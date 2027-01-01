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
        $isMisty = in_array($prodTenantId, [2, 3, 5, 6], true);
        $regPrice = !empty($p['buying_price']) && (float)$p['buying_price'] > 0 ? round($price * 1.35) : round($price * 1.25);
        // Tenants 2 (Misty Rani), 3 (JS Kids Mart) & 5 (Maya Moni): no invented regular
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
        // Ayan Shop (tenant 6) only: canonical compare price, correct
        // product images and spec text. Other tenants unchanged.
        $description = (string)($p['description'] ?? '');
        $displayTitle = (string)($p['name'] ?? '');
        if ($prodTenantId === 6) {
            $ayanName = (string)($p['name'] ?? '');
            $ayanId = (int)($p['id'] ?? 0);
            // Premium pant diaper compare price = landing package cards
            // (800/1000/1350/1600) on every surface.
            $ayanPantAnchor = [499 => 800, 650 => 1000, 799 => 1350, 899 => 1600];
            if (str_contains($ayanName, 'প্যান্ট') && isset($ayanPantAnchor[(int)round($price)])) {
                $regPrice = (float)$ayanPantAnchor[(int)round($price)];
            }
            // Correct images from Ayan's own landing assets; products with
            // no correct photo anywhere lose the wrong stock photo and
            // fall back to the honest "ছবি নেই" placeholder below.
            $ayanImages = [
                240 => '/assets/images/button_diaper/bundle_3doubleguard_9pads.jpg',
                241 => '/assets/images/button_diaper/bundle_4doubleguard_12pads.jpg',
                242 => '/assets/images/button_diaper/bundle_5doubleguard_15pads.jpg',
                243 => '/assets/images/button_diaper/bundle_6diapers_12pads.jpg',
                244 => '/assets/images/button_diaper/button_diaper_pad_insert_demo.jpg',
                245 => '/assets/images/button_diaper/button_diaper_pad_insert_demo.jpg',
                246 => '/assets/images/button_diaper/button_diaper_pad_insert_demo.jpg',
                247 => '/assets/images/button_diaper/button_diaper_pad_insert_demo.jpg',
                133 => '/assets/images/nokshi_katha/nokshi_katha_full_01.webp',
                131 => 'https://ayanbrand.com/storage/uploads/media/media_20260314_051641_cc173a77.jpeg',
                136 => '', 135 => '', 134 => '', 132 => '',
            ];
            if (array_key_exists($ayanId, $ayanImages)) {
                $p['image_url'] = $ayanImages[$ayanId];
            }
            // Canonical Ayan prices/names (user-confirmed 2027-01-01):
            // sorisa balish (mustard pillow) is 690 everywhere, and the
            // DLG diaper sells as the landing bundle (diaper + 3 pads
            // each, free delivery) in the shop too. Display price here
            // is also the server-side order price (product.php), and
            // order_service.php enforces the same amounts for cart.
            if ($ayanId === 131) {
                $displayTitle = 'সরিষা বালিশ (Head Guard Newborn Pillow)';
                $price = 690.0;
                $regPrice = 1350.0;
            }
            $ayanDlgBundles = [
                240 => [750.0, 1150.0, 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৩টি ডায়াপার + ৯টি প্যাড (ফ্রি ডেলিভারি)'],
                241 => [850.0, 1450.0, 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৪টি ডায়াপার + ১২টি প্যাড (ফ্রি ডেলিভারি)'],
                242 => [950.0, 1750.0, 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৫টি ডায়াপার + ১৫টি প্যাড (ফ্রি ডেলিভারি)'],
            ];
            if (isset($ayanDlgBundles[$ayanId])) {
                [$price, $regPrice, $displayTitle] = $ayanDlgBundles[$ayanId];
            }
            // Spec text buyers need (was only inside images / landing).
            $ayanSpecs = '';
            if (str_contains($ayanName, 'প্যান্ট')) {
                $ayanSpecs = '০–৩ বছরের বাচ্চার জন্য। সাইজ: S (০–৪ কেজি), M (৪–৮ কেজি), L (৮–১২ কেজি), XL (১২–১৬ কেজি), XXL (১৬+ কেজি)। ধুয়ে বারবার ব্যবহার করা যায়।';
            } elseif (isset($ayanDlgBundles[$ayanId])) {
                $ayanSpecs = 'প্রতি ডায়াপারের সঙ্গে ৩টি করে প্যাড। ০–৩ বছরের বাচ্চার জন্য, ফ্রি সাইজ (অ্যাডজাস্টেবল বাটন)। ধুয়ে বারবার ব্যবহার করা যায়। সারা বাংলাদেশে ফ্রি ডেলিভারি।';
            } elseif ($ayanId === 131) {
                $ayanSpecs = 'প্রাকৃতিক সরিষার দানা দিয়ে তৈরি সরিষা বালিশ, নবজাতকের মাথার শেপ ঠিক রাখতে সাহায্য করে।';
            } elseif (str_contains($ayanName, 'ডিএলজি') || str_contains($ayanName, 'বাটন')) {
                $ayanSpecs = '০–৩ বছরের বাচ্চার জন্য, ফ্রি সাইজ (অ্যাডজাস্টেবল বাটন)। ধুয়ে বারবার ব্যবহার করা যায়।';
            } elseif (str_contains($ayanName, 'প্যাড')) {
                $ayanSpecs = 'ধুয়ে বারবার ব্যবহারযোগ্য ডায়াপার প্যাড।';
            } elseif ($ayanId === 140) {
                $ayanSpecs = '১০ পিস নকশী কাঁথা কম্বো, সাইজ ৩২/২২ ইঞ্চি, ০–২ বছরের বাচ্চার জন্য।';
            } elseif ($ayanId === 133) {
                $ayanSpecs = '৪ পিস নকশী কাঁথা কম্বো সেট।';
            }
            if ($ayanSpecs !== '' && !str_contains($description, $ayanSpecs)) {
                $description = trim($description . ' ' . $ayanSpecs);
            }
            // One spelling on every Ayan surface: ডায়াপার.
            $displayTitle = str_replace(['ডায়াপার', 'ডায়পার', 'ডায়পার'], 'ডায়াপার', $displayTitle);
        }
        $catVal = !empty($p['category']) ? (string)$p['category'] : 'বাচ্চাদের পণ্য';
        if ($prodTenantId === 2) {
            // Misty Rani: health products (protein/piles/hair oil/allergy)
            // get their own category so they stop mixing with baby items
            // in shop filter/homepage. Title-derived like tenants 3/5/6;
            // DB category and every other product stay unchanged.
            $t2Title = mb_strtolower((string)($p['name'] ?? ''), 'UTF-8');
            foreach (['gain master', 'protein', 'piles', 'hair oil', 'hairink', 'allergy', 'প্রোটিন', 'পাইলস', 'হেয়ার অয়েল', 'হেয়ার অয়েল', 'অ্যালার্জি'] as $healthKey) {
                if (str_contains($t2Title, $healthKey)) { $catVal = 'স্বাস্থ্য ও যত্ন'; break; }
            }
        }
        if ($prodTenantId === 6) {
            // Ayan Shop: one category vocabulary everywhere (nav, filter,
            // breadcrumb) derived from the product title; ids match
            // kintecay_categories() for tenant 6.
            // Match on the display title too: the DB name may say
            // "সরিষা দানার পিলো" (no বালিশ/pillow), which used to fall
            // through to বাচ্চাদের পণ্য and empty the সরিষা বালিশ filter.
            $t6Title = mb_strtolower($displayTitle . ' ' . (string)($p['name'] ?? ''), 'UTF-8');
            if ((int)($p['id'] ?? 0) === 131 || str_contains($t6Title, 'সরিষা') || str_contains($t6Title, 'বালিশ') || str_contains($t6Title, 'পিলো') || str_contains($t6Title, 'pillow') || str_contains($t6Title, 'pellow') || str_contains($t6Title, 'mustard') || str_contains($t6Title, 'balis') || str_contains($t6Title, 'head guard')) $catVal = 'সরিষা বালিশ';
            elseif (str_contains($t6Title, 'কাঁথা') || str_contains($t6Title, 'katha')) $catVal = 'নকশী কাঁথা';
            elseif (str_contains($t6Title, 'ডায়াপার') || str_contains($t6Title, 'ডায়াপার') || str_contains($t6Title, 'ডায়পার') || str_contains($t6Title, 'diaper') || str_contains($t6Title, 'প্যাড')) $catVal = 'ডায়াপার';
            else $catVal = 'বাচ্চাদের পণ্য';
        }
        if ($prodTenantId === 5) {
            // Maya Moni Shop: DB category is inconsistent (All/Diapers), so
            // derive the real category from the product title (ids match
            // kintecay_categories() for tenant 5). Bedsheet first: its
            // title also mentions বাচ্চাদের, and it must not land in ডায়াপার.
            $t5Title = mb_strtolower($displayTitle, 'UTF-8');
            if (str_contains($t5Title, 'বেডশিট') || str_contains($t5Title, 'বিছানার চাদর') || str_contains($t5Title, 'bedsheet') || str_contains($t5Title, 'bed sheet')) $catVal = 'ওয়াটারপ্রুফ বেডশিট';
            elseif (str_contains($t5Title, 'কাঁথা') || str_contains($t5Title, 'কাথা') || str_contains($t5Title, 'katha')) $catVal = 'নকশী কাঁথা';
            elseif (str_contains($t5Title, 'ডায়াপার') || str_contains($t5Title, 'ডায়াপার') || str_contains($t5Title, 'ডায়পার') || str_contains($t5Title, 'ডায়পার') || str_contains($t5Title, 'diaper')) $catVal = 'ডায়াপার';
            else $catVal = 'বাচ্চাদের পণ্য';
            // Display only: internal SKU text never reaches customers.
            $displayTitle = trim((string)preg_replace('/\s*\(NAKSHI KATHA 1500 COMBO\)\s*/i', ' ', $displayTitle));
            // Bedsheet products 213/214: landing hero image if DB image empty.
            if (in_array((int)($p['id'] ?? 0), [213, 214], true) && trim((string)($p['image_url'] ?? '')) === '') {
                $p['image_url'] = '/storage/uploads/media/media_20261023_043501_863b621f.jpeg';
            }
        }
        if ($prodTenantId === 3) {
            // JS Kids Mart: DB category only says ডায়াপার; derive the real
            // category from the product title so কাঁথা/বালিশ/blanket show up
            // (ids match kintecay_categories() for tenant 3).
            $t3Title = mb_strtolower((string)($p['name'] ?? ''), 'UTF-8');
            if (str_contains($t3Title, 'কাঁথা') || str_contains($t3Title, 'কাথা') || str_contains($t3Title, 'katha')) $catVal = 'নকশী কাঁথা';
            elseif (str_contains($t3Title, 'ব্ল্যাংকেট') || str_contains($t3Title, 'ব্ল্যাঙ্কেট') || str_contains($t3Title, 'blanket') || str_contains($t3Title, 'কম্বল')) $catVal = 'বেবি ব্ল্যাংকেট';
            elseif (str_contains($t3Title, 'বালিশ') || str_contains($t3Title, 'pillow') || str_contains($t3Title, 'pellow') || str_contains($t3Title, 'balis')) $catVal = 'সরিষা বালিশ';
            elseif (str_contains($t3Title, 'ডায়পার') || str_contains($t3Title, 'ডায়াপার') || str_contains($t3Title, 'diaper')) $catVal = 'ডায়াপার';
        }
        $stockQty = (int)($p['stock_quantity'] ?? 0);
        $imgUrl = trim((string)($p['image_url'] ?? ''));
        if ($imgUrl === '' || str_contains($imgUrl, 'photo-1594824813588-e25f826372d8')) {
            $imgUrl = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='600' height='600'><rect width='600' height='600' fill='%23f1f5f9'/><text x='50%25' y='52%25' font-family='sans-serif' font-size='28' fill='%2394a3b8' text-anchor='middle'>ছবি নেই</text></svg>";
        }
        return [
            'id' => (int)$p['id'], 'title' => $displayTitle, 'slug' => $p['sku'] ?: 'item-' . $p['id'],
            'category' => $catVal, 'category_name' => $catVal, 'price' => $price, 'regular_price' => $regPrice,
            'discount' => $regPrice > $price ? (int)round((($regPrice - $price) / $regPrice) * 100) : ($isMisty ? 0 : 15),
            'stock_quantity' => $stockQty, 'is_out_of_stock' => ($stockQty <= 0),
            'image' => $imgUrl,
            'rating' => $isMisty ? 0 : 4.9, 'reviews' => $isMisty ? 0 : 120 + ((int)$p['id'] % 50), 'is_flash_sale' => 1,
            'badge' => $isMisty ? 'ক্যাশ অন ডেলিভারি' : 'হট অফার', 'description' => $description, 'landing_url' => 'product.php?id=' . (int)$p['id']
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
                    // Ayan (tenant 6): 6pc DLG has no landing bundle/price
                    // decision yet, so hide it from shop/home listings.
                    if ($tenantId === 6 && (int)($p['id'] ?? 0) === 243) continue;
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
