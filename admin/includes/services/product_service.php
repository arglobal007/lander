<?php
declare(strict_types=1);

/**
 * Product Service
 * Business logic and helper routines for products catalog, images, and formatting.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */

require_once __DIR__ . '/product_media_service.php';

if (!function_exists('lander_product_image_url')) {
    function lander_product_image_url(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim((string)$path);
        if ($clean === '') {
            return null;
        }

        $normalizedClean = str_replace('\\', '/', $clean);
        if (preg_match('#^https?://#i', $normalizedClean)) {
            return $normalizedClean;
        }

        $uploadsPrefix = 'storage/uploads/products/';
        $uploadsPrefixLower = strtolower($uploadsPrefix);

        static $projectRootNormalized = null;
        if ($projectRootNormalized === null) {
            $projectRoot = realpath(__DIR__ . '/../../..') ?: (__DIR__ . '/../../..');
            $projectRootNormalized = strtolower(str_replace('\\', '/', rtrim($projectRoot, '/')));
        }

        $candidateLower = strtolower($normalizedClean);
        if ($projectRootNormalized !== '' && strpos($candidateLower, $projectRootNormalized) === 0) {
            $normalizedClean = ltrim(substr($normalizedClean, strlen($projectRootNormalized)), '/');
            $candidateLower = strtolower($normalizedClean);
        }

        $pos = strpos($candidateLower, $uploadsPrefixLower);
        if ($pos !== false) {
            $normalizedClean = substr($normalizedClean, $pos);
        } elseif (preg_match('#^(storage/|uploads/|assets/)#i', ltrim($normalizedClean, '/'))) {
            $normalizedClean = ltrim($normalizedClean, '/');
        } elseif ($normalizedClean !== '') {
            $trimmedCandidate = ltrim($normalizedClean, '/');
            if (strpos($trimmedCandidate, '/') === false) {
                $prodFile = realpath(__DIR__ . '/../../../storage/uploads/products/' . $trimmedCandidate);
                $mediaFile = realpath(__DIR__ . '/../../../storage/uploads/media/' . $trimmedCandidate);
                if (!$prodFile && $mediaFile) {
                    $normalizedClean = 'storage/uploads/media/' . $trimmedCandidate;
                } else {
                    $normalizedClean = $uploadsPrefix . $trimmedCandidate;
                }
            } else {
                $normalizedClean = $uploadsPrefix . $trimmedCandidate;
            }
        }

        $normalizedClean = ltrim(str_replace('\\', '/', $normalizedClean), '/');
        if ($normalizedClean === '') {
            return null;
        }

        $segments = array_map(
            static fn(string $segment): string => rawurlencode($segment),
            array_filter(explode('/', $normalizedClean), static fn(string $segment): bool => $segment !== '')
        );

        if (empty($segments)) {
            return null;
        }

        return rtrim(BASE_URL, '/') . '/' . implode('/', $segments);
    }
}

if (!function_exists('lander_format_price')) {
    function lander_format_price(float $amount, string $currencyCode): string
    {
        $symbol = ($currencyCode === 'BDT' || $currencyCode === 'USD') ? '৳' : $currencyCode;
        return sprintf('%s %s', $symbol, number_format($amount, 2, '.', ','));
    }
}

if (!function_exists('lander_get_product_status_badges')) {
    function lander_get_product_status_badges(): array
    {
        return [
            'Published' => 'bg-green-100 text-green-800',
            'Draft' => 'bg-yellow-100 text-yellow-800',
            'Archived' => 'bg-gray-100 text-gray-600',
        ];
    }
}

if (!function_exists('lander_get_admin_products')) {
    function lander_get_admin_products(PDO $pdo, int $tenantId): array
    {
        require_once dirname(__DIR__, 2) . '/../includes/services/fast_transient_cache.php';
        return FastTransientCache::remember("admin_products_t{$tenantId}", 60, function() use ($pdo, $tenantId) {
            $stmt = $pdo->prepare(
                'SELECT p.id,
                        p.name,
                        p.sku,
                        p.description,
                        p.price,
                        p.stock_quantity,
                        p.status,
                        p.image_url,
                        p.size_options,
                        p.category_id,
                        c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NULL AND p.tenant_id = :tenant_id
                 ORDER BY p.created_at DESC'
            );
            $stmt->execute(['tenant_id' => $tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        });
    }
}

if (!function_exists('lander_get_admin_categories')) {
    function lander_get_admin_categories(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

if (!function_exists('lander_stock_label')) {
    /** 9999+ is the unlimited-stock placeholder used across tenants. */
    function lander_stock_label(int $qty): string
    {
        if ($qty >= 9999) return 'আনলিমিটেড স্টক (∞)';
        if ($qty > 0) return "ইন-স্টক ({$qty} টি)";
        return 'স্টক আউট';
    }
}

if (!function_exists('lander_suggest_category_name')) {
    /**
     * Keyword-based category suggestion from the product name (Bangla+English).
     * Suggestion only — never writes to DB. Returns null when unsure.
     */
    function lander_suggest_category_name(string $name): ?string
    {
        $n = mb_strtolower($name, 'UTF-8');
        $map = [
            'ডায়াপার' => ['diaper', 'ডায়াপার', 'ডাইপার'],
            'কাঁথা' => ['katha', 'কাঁথা', 'কাথা'],
            'বালিশ' => ['pillow', 'pellow', 'balish', 'বালিশ', 'সরিষা'],
            'বেডশিট' => ['bedsheet', 'bed sheet', 'bed-shit', 'বেডশিট', 'চাদর'],
            'বেবি সেফটি' => ['head guard', 'headguard', 'হেড গার্ড', 'safety'],
            'স্বাস্থ্য ও যত্ন' => ['hair oil', 'hair-oil', 'piles', 'protein', 'allergy', 'তেল', 'পাইলস', 'প্রোটিন', 'অ্যালার্জি', 'স্বাস্থ্য'],
            'খেলনা' => ['toy', 'খেলনা'],
            'পোশাক' => ['dress', 'পোশাক', 'জামা', 'romper', 'onesie'],
            'ফিডিং' => ['feeding', 'feeder', 'ফিডার', 'বোতল'],
        ];
        foreach ($map as $category => $keywords) {
            foreach ($keywords as $kw) {
                if (mb_strpos($n, $kw) !== false) return $category;
            }
        }
        return null;
    }
}

if (!function_exists('lander_category_health')) {
    /** Counts for the admin tidy-up banner: unassigned + non-toys filed under Toys. */
    function lander_category_health(array $products): array
    {
        $unassigned = 0; $toysNonToy = 0; $unlimited = 0;
        foreach ($products as $p) {
            $cat = trim((string)($p['category_name'] ?? ''));
            if (empty($p['category_id']) || $cat === '') $unassigned++;
            $suggested = lander_suggest_category_name((string)($p['name'] ?? ''));
            if ((stripos($cat, 'toy') !== false || mb_strpos($cat, 'খেলনা') !== false)
                && $suggested !== null && $suggested !== 'খেলনা') $toysNonToy++;
            if ((int)($p['stock_quantity'] ?? 0) >= 9999) $unlimited++;
        }
        return ['unassigned' => $unassigned, 'toys_non_toy' => $toysNonToy, 'unlimited' => $unlimited];
    }
}
