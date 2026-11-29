<?php
declare(strict_types=1);

/**
 * Product & Order Processing Utilities
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_slugify')) {
    function baby_katha_slugify(string $value, string $separator = '-'): string
    {
        $slug = trim($value);
        if ($slug === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
            if ($transliterated !== false) {
                $slug = $transliterated;
            }
        }

        $slug = preg_replace('/[^A-Za-z0-9]+/', $separator, $slug);
        $slug = preg_replace('/' . preg_quote($separator, '/') . '+/', $separator, $slug);
        $slug = trim($slug, $separator);

        return strtolower($slug);
    }
}

require_once __DIR__ . '/product_size_helper.php';


if (!function_exists('baby_katha_unique_slug')) {
    function baby_katha_unique_slug(PDO $pdo, string $baseSlug, ?int $ignoreProfileId = null): string
    {
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'profile';
        $candidate = $baseSlug;
        $suffix = 1;

        while (true) {
            $sql = "SELECT COUNT(*) FROM checkout_profiles WHERE slug = ?";
            $params = [$candidate];

            if ($ignoreProfileId !== null) {
                $sql .= " AND id != ?";
                $params[] = $ignoreProfileId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ((int)$stmt->fetchColumn() === 0) {
                return $candidate;
            }

            $candidate = $baseSlug . '-' . $suffix;
            $suffix++;
        }
    }
}

if (!function_exists('baby_katha_generate_order_number')) {
    function baby_katha_generate_order_number(?PDO $pdo = null, ?int $tenantId = null): string
    {
        if (!$pdo && function_exists('baby_katha_db')) {
            try {
                $pdo = baby_katha_db();
            } catch (\Throwable $e) {}
        }

        $tId = $tenantId;
        if ($tId === null && function_exists('baby_katha_current_tenant_id')) {
            try { $tId = (int)baby_katha_current_tenant_id(); } catch (\Throwable) {}
        }
        $prefix = match ($tId) {
            6 => 'AS-',
            3 => 'JS-',
            5 => 'MM-',
            2 => 'MR-',
            default => 'AR-',
        };

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM orders");
                $maxId = (int)$stmt->fetchColumn();
                $candidate = $prefix . ($maxId + 1);

                $chk = $pdo->prepare("SELECT 1 FROM orders WHERE order_number = ? LIMIT 1");
                $chk->execute([$candidate]);
                if (!$chk->fetchColumn()) {
                    return $candidate;
                }
                for ($i = 2; $i <= 50; $i++) {
                    $cand = $prefix . ($maxId + $i);
                    $chk->execute([$cand]);
                    if (!$chk->fetchColumn()) {
                        return $cand;
                    }
                }
            } catch (\Throwable $e) {}
        }

        return $prefix . time() . '-' . mt_rand(100, 999);
    }
}
