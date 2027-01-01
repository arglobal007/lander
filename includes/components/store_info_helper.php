<?php
declare(strict_types=1);

/**
 * Store Info & Taxonomy Helper
 * Strictly under 200 lines (FAANG Modular Rule 3).
 */

if (!function_exists('kintecay_store_info')) {
    function kintecay_store_info(): array
    {
        $tenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : [];
        if (!empty($tenant) && !empty($tenant['name']) && (int)($tenant['id'] ?? 1) > 1) {
            $tId = (int)$tenant['id'];
            $gen = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tId) : [];
            // Tenant 5 display branding: customer-facing name is Maya Moni Shop
            // (landing pages already use মায়ামনি শপ). DB tenant/company name is
            // left untouched (Pathao/invoice may depend on it).
            $isMayaMoni = $tId === 5;
            return [
                'id'              => $tId,
                'name'            => $isMayaMoni ? 'Maya Moni Shop' : (!empty($gen['site_name']) ? (string)$gen['site_name'] : (string)$tenant['name']),
                'tagline'         => $isMayaMoni ? 'মায়ামনি শপ — বাচ্চাদের যত্নের পণ্য' : (!empty($tenant['company_name']) ? (string)$tenant['company_name'] : 'অফিসিয়াল অনলাইন স্টোর'),
                'phone'           => !empty($gen['support_phone']) ? (string)$gen['support_phone'] : (!empty($tenant['phone']) && (string)$tenant['phone'] !== '01700000000' ? (string)$tenant['phone'] : ($isMayaMoni ? '01777239330' : '')),
                'facebook'        => !empty($gen['facebook_url']) ? (string)$gen['facebook_url'] : '',
                'currency'        => '৳',
                'currency_symbol' => '৳',
                'currency_code'   => 'BDT',
                'theme_color'     => !empty($gen['brand_color']) ? (string)$gen['brand_color'] : (!empty($tenant['brand_color']) ? (string)$tenant['brand_color'] : '#E11D48'),
                'is_custom'       => true,
                'subdomain'       => (string)($tenant['subdomain'] ?? ''),
                'domain'          => (string)($tenant['custom_domain'] ?? ''),
            ];
        }

        $gen1 = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(1) : [];
        $rawSite1 = trim((string)($gen1['site_name'] ?? ''));
        $reqHost1 = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'bebshabd.com'));
        if ($rawSite1 === '' || (!str_contains($reqHost1, 'khajurabazar') && stripos($rawSite1, 'khajura') !== false)) {
            $rawSite1 = 'BebshaBD';
        }
        return [
            'id'              => 1,
            'name'            => $rawSite1,
            'tagline'         => 'খাঁটি ও প্রাকৃতিক পণ্য এবং প্রিমিয়াম লাইফস্টাইল সামগ্রী',
            'phone'           => !empty($gen1['support_phone']) ? (string)$gen1['support_phone'] : '01783764675',
            'facebook'        => !empty($gen1['facebook_url']) ? (string)$gen1['facebook_url'] : '',
            'currency'        => '৳',
            'currency_symbol' => '৳',
            'currency_code'   => 'BDT',
            'theme_color'     => !empty($gen1['brand_color']) ? (string)$gen1['brand_color'] : '#E11D48',
            'is_custom'       => false,
            'subdomain'       => '',
            'domain'          => function_exists('baby_katha_master_domain') ? baby_katha_master_domain() : ($_SERVER['HTTP_HOST'] ?? 'localhost'),
        ];
    }
}

if (!function_exists('kintecay_categories')) {
    function kintecay_categories(): array
    {
        $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

        if ($tenantId > 1) {
            try {
                $pdo = baby_katha_db();
                $stmt = $pdo->prepare("SELECT DISTINCT category FROM `products` WHERE `tenant_id` = ? AND `deleted_at` IS NULL AND `category` IS NOT NULL AND `category` != ''");
                $stmt->execute([$tenantId]);
                $cats = $stmt->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($cats)) {
                    $list = [['id' => 'all', 'name' => 'সকল পণ্য', 'icon' => 'package-search']];
                    foreach ($cats as $catName) {
                        $low = mb_strtolower((string)$catName, 'UTF-8');
                        $icon = 'package-search';
                        if (str_contains($low, 'পিলো') || str_contains($low, 'pillow') || str_contains($low, 'baby') || str_contains($low, 'বাচ্চা')) {
                            $icon = 'baby';
                        } elseif (str_contains($low, 'কাঁথা') || str_contains($low, 'পোশাক') || str_contains($low, 'ড্রেস') || str_contains($low, 'dress')) {
                            $icon = 'shirt';
                        } elseif (str_contains($low, 'ডায়াপার') || str_contains($low, 'diaper')) {
                            $icon = 'shopping-basket';
                        }
                        $list[] = ['id' => (string)$catName, 'name' => (string)$catName, 'icon' => $icon];
                    }
                    return $list;
                }
            } catch (Throwable $e) {}

            return [
                ['id' => 'all', 'name' => 'সকল পণ্য', 'icon' => 'package-search'],
                ['id' => 'baby-items', 'name' => 'বাচ্চাদের পণ্য', 'icon' => 'baby'],
                ['id' => 'offers', 'name' => 'বিশেষ অফার', 'icon' => 'gift'],
            ];
        }

        $default = [
            ['id' => 'all', 'name' => 'সকল পণ্য', 'icon' => 'package-search'],
            ['id' => 'kids-item', 'name' => 'বাচ্চাদের পণ্য', 'icon' => 'baby'],
            ['id' => 'groceries', 'name' => 'খাদ্য ও মুদি', 'icon' => 'shopping-basket'],
            ['id' => 'fashion', 'name' => 'পোশাক ও ফ্যাশন', 'icon' => 'shirt'],
            ['id' => 'health', 'name' => 'স্বাস্থ্য ও অর্গানিক', 'icon' => 'heart-pulse'],
            ['id' => 'home-appliances', 'name' => 'ঘরের জিনিসপত্র', 'icon' => 'sofa'],
            ['id' => 'electronics', 'name' => 'ইলেকট্রনিক্স', 'icon' => 'smartphone'],
        ];

        try {
            if (class_exists('WebsiteProductService') || file_exists(__DIR__ . '/../services/website_product_service.php')) {
                require_once __DIR__ . '/../services/website_product_service.php';
                $cats = WebsiteProductService::getCategories(true);
                if (!empty($cats)) {
                    $list = [['id' => 'all', 'name' => 'সকল পণ্য', 'icon' => 'package-search']];
                    foreach ($cats as $c) {
                        $list[] = ['id' => $c['slug'], 'name' => $c['name'], 'icon' => $c['icon'] ?: 'package-search'];
                    }
                    return $list;
                }
            }
        } catch (Throwable $e) {}

        return $default;
    }
}
