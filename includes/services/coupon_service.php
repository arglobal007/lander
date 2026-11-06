<?php
declare(strict_types=1);

/**
 * Coupon & Promotional Discount Service
 * Manages promotional vouchers, percentage & flat discounts, usage caps, and checkout validation.
 * Multi-Tenant Isolated & Strict Courier Invariant Compliant
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */
class CouponService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        require_once __DIR__ . '/coupon_schema.php';
        CouponSchema::ensureSchema($pdo);
    }


    public static function getCoupons(PDO $pdo, string $filter = 'all', ?int $activeTenantId = null): array
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $cacheKey = "coupons_t{$tenantId}_" . $filter;
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 60, function() use ($pdo, $filter, $tenantId) {
            self::ensureSchema($pdo);
            $tcCoupon = self::getTenantClause('c', $tenantId);
            $tcOrder = self::getTenantClause('o', $tenantId);

            $sql = "SELECT c.*, 
                        COALESCE(SUM(o.discount_amount), 0) AS total_discount_given
                    FROM `coupons` c
                    LEFT JOIN `orders` o ON UPPER(o.coupon_code) = c.code AND {$tcOrder}
                    WHERE c.deleted_at IS NULL AND {$tcCoupon}
                    GROUP BY c.id
                    ORDER BY c.created_at DESC";

            try {
                $stmt = $pdo->query($sql);
                $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e) {
                error_log('[CouponService::getCoupons] ' . $e->getMessage());
                return [];
            }

            $now = time();
            $list = [];
            foreach ($rows as $r) {
                $isExpired = !empty($r['expires_at']) && strtotime($r['expires_at']) < $now;
                $isUsedUp = !empty($r['usage_limit']) && (int)$r['used_count'] >= (int)$r['usage_limit'];
                $isActive = (bool)$r['is_active'];

                $statusKey = match (true) {
                    !$isActive => 'disabled',
                    $isExpired => 'expired',
                    $isUsedUp  => 'used_up',
                    default    => 'active',
                };

                if ($filter !== 'all' && $statusKey !== $filter) continue;

                $r['status_key'] = $statusKey;
                $r['is_expired'] = $isExpired;
                $r['is_used_up'] = $isUsedUp;
                $list[] = $r;
            }

            return $list;
        });
    }

    public static function createCoupon(PDO $pdo, array $data, ?int $activeTenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($activeTenantId);
        $tcCoupon = self::getTenantClause('', $tenantId);
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        if ($code === '') throw new InvalidArgumentException('কুপন কোড খালি রাখা যাবে না।');

        $dupStmt = $pdo->prepare("SELECT id FROM `coupons` WHERE `code` = ? AND {$tcCoupon} AND `deleted_at` IS NULL LIMIT 1");
        $dupStmt->execute([$code]);
        if ($dupStmt->fetchColumn()) throw new InvalidArgumentException('এই কুপন কোডটি আপনার শপে ইতিমধ্যে সক্রিয় রয়েছে।');

        $type = ($data['discount_type'] ?? 'percent') === 'flat' ? 'flat' : 'percent';
        $val = (float)($data['discount_value'] ?? 0);
        if ($val <= 0) throw new InvalidArgumentException('সঠিক ডিসকাউন্টের পরিমাণ লিখুন।');
        if ($type === 'percent' && $val > 100) throw new InvalidArgumentException('শতকরা ছাড় ১০০% এর বেশি হতে পারে না।');

        $minOrder = max(0, (float)($data['min_order_amount'] ?? 0));
        $maxDiscount = !empty($data['max_discount']) ? (float)$data['max_discount'] : null;
        $usageLimit = !empty($data['usage_limit']) ? (int)$data['usage_limit'] : null;
        $expiresAt = !empty($data['expires_at']) ? date('Y-m-d H:i:s', strtotime($data['expires_at'])) : null;

        $stmt = $pdo->prepare("INSERT INTO `coupons` 
            (`tenant_id`, `code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `usage_limit`, `expires_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $ok = $stmt->execute([$tenantId, $code, $type, $val, $minOrder, $maxDiscount, $usageLimit, $expiresAt]);
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId);
        }
        return $ok;
    }

    public static function toggleActive(PDO $pdo, int $id, ?int $activeTenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($activeTenantId);
        $tcCoupon = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `coupons` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = ? AND {$tcCoupon}");
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId);
        }
        return $ok;
    }

    public static function deleteCoupon(PDO $pdo, int $id, ?int $activeTenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($activeTenantId);
        $tcCoupon = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `coupons` SET `deleted_at` = NOW() WHERE `id` = ? AND {$tcCoupon}");
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId);
        }
        return $ok;
    }

    public static function applyCoupon(PDO $pdo, string $code, float $subtotal, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $clean = strtoupper(trim($code));
        $isEn = function_exists('lander_current_lang') && lander_current_lang() === 'en';
        if ($clean === '') return ['ok' => false, 'error' => $isEn ? 'Please enter a coupon code.' : 'কুপন কোড প্রদান করুন।'];

        $tenantId = self::resolveTenantId($activeTenantId);
        $tcCoupon = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `coupons` WHERE `code` = ? AND {$tcCoupon} AND `deleted_at` IS NULL LIMIT 1");
        $stmt->execute([$clean]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$c) return ['ok' => false, 'error' => $isEn ? 'Invalid coupon code.' : 'কুপন কোডটি সঠিক নয়।'];
        if (!(bool)$c['is_active']) return ['ok' => false, 'error' => $isEn ? 'Coupon is currently inactive.' : 'কুপনটি বর্তমানে সাময়িকভাবে বন্ধ রয়েছে।'];
        if (!empty($c['expires_at']) && strtotime($c['expires_at']) < time()) return ['ok' => false, 'error' => $isEn ? 'Coupon has expired.' : 'কুপনটির মেয়াদ শেষ হয়ে গেছে।'];
        if (!empty($c['usage_limit']) && (int)$c['used_count'] >= (int)$c['usage_limit']) return ['ok' => false, 'error' => $isEn ? 'Coupon usage limit reached.' : 'এই কুপনের সর্বোচ্চ ব্যবহারের সীমা শেষ।'];
        if ($subtotal < (float)$c['min_order_amount']) {
            $minFormatted = number_format((float)$c['min_order_amount']);
            return ['ok' => false, 'error' => $isEn ? "Minimum order of ৳{$minFormatted} required for this coupon." : "এই কুপন ব্যবহারের জন্য সর্বনিম্ন ৳{$minFormatted} এর অর্ডার প্রয়োজন।"];
        }

        $discount = $c['discount_type'] === 'flat' ? (float)$c['discount_value'] : ($subtotal * (float)$c['discount_value']) / 100.0;
        if (!empty($c['max_discount']) && (float)$c['max_discount'] > 0) $discount = min($discount, (float)$c['max_discount']);
        $discount = round(min($discount, $subtotal), 2);
        $finalTotal = round(max(0, $subtotal - $discount), 2);
        $discFormatted = number_format($discount);

        return [
            'ok' => true,
            'code' => $clean,
            'discount' => $discount,
            'subtotal' => $subtotal,
            'final_total' => $finalTotal,
            'type' => $c['discount_type'],
            'value' => (float)$c['discount_value'],
            'tenant_id' => $tenantId,
            'message' => $isEn ? "Congratulations! ৳{$discFormatted} discount applied." : "অভিনন্দন! ৳{$discFormatted} ডিসকাউন্ট যোগ হয়েছে।",
        ];
    }

    public static function recordCouponUsage(PDO $pdo, string $code, ?int $activeTenantId = null): void
    {
        $clean = strtoupper(trim($code));
        if ($clean === '') return;
        $tenantId = self::resolveTenantId($activeTenantId);
        try {
            $tcCoupon = self::getTenantClause('', $tenantId);
            $pdo->prepare("UPDATE `coupons` SET `used_count` = `used_count` + 1 WHERE `code` = ? AND {$tcCoupon}")->execute([$clean]);
        } catch (Throwable $e) {
            error_log('[CouponService::recordCouponUsage] ' . $e->getMessage());
        }
    }
}
