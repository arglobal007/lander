<?php
declare(strict_types=1);

/**
 * ReviewService - Enterprise Post-Delivery Customer Review & NPS Engine
 * Strict 200-300 lines limit enforced (FAANG Modular Rule 3).
 * Multi-Tenant, Tokenized Survey Dispatcher, Social Proof Feed & Ratings.
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/review_schema.php';
require_once __DIR__ . '/review_stats_helper.php';

class ReviewService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        ReviewSchema::ensure($pdo);
    }

    public static function generateToken(
        PDO $pdo,
        ?int $tenantId,
        int $orderId,
        string $orderNumber,
        string $customerName,
        string $customerPhone,
        string $productName = 'পণ্য'
    ): string {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $token = bin2hex(random_bytes(16));
        $tcReview = self::getTenantClause('', $t);

        $stmt = $pdo->prepare("SELECT `review_token` FROM `product_reviews` WHERE `order_id` = ? AND {$tcReview} LIMIT 1");
        $stmt->execute([$orderId]);
        $existing = $stmt->fetchColumn();
        if ($existing) return (string)$existing;

        $ins = $pdo->prepare("INSERT INTO `product_reviews`
            (`tenant_id`, `order_id`, `order_number`, `product_name`, `customer_name`, `customer_phone`, `rating`, `review_token`, `status`, `verified_buyer`, `created_at`)
            VALUES (?, ?, ?, ?, ?, ?, 5, ?, 'pending', 1, NOW())");
        $ins->execute([$t, $orderId, $orderNumber, $productName, $customerName, $customerPhone, $token]);

        return $token;
    }

    public static function getReviewByToken(PDO $pdo, string $token): ?array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `product_reviews` WHERE `review_token` = ? LIMIT 1");
        $stmt->execute([$token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function submitCustomerReview(
        PDO $pdo,
        string $token,
        int $rating,
        string $reviewText,
        ?string $photoUrl = null
    ): array {
        self::ensureSchema($pdo);
        $review = self::getReviewByToken($pdo, $token);
        if (!$review) return ['ok' => false, 'message' => 'রিভিউ লিংকটি অকার্যকর বা মেয়াদোত্তীর্ণ।'];

        $t = (int)($review['tenant_id'] ?? 1);
        $cleanRating = max(1, min(5, $rating));
        $cleanText = trim($reviewText);
        $status = ($cleanRating >= 4) ? 'published' : 'pending';

        $stmt = $pdo->prepare("UPDATE `product_reviews` 
            SET `rating` = ?, `review_text` = ?, `photo_url` = ?, `status` = ?, `created_at` = NOW()
            WHERE `review_token` = ?");
        $stmt->execute([$cleanRating, $cleanText, $photoUrl, $status, $token]);

        // Dynamically resolve store branded coupon reward
        $couponCode = ($t === 1) ? 'THANKYOU100' : ('SHOP' . $t . '100');
        if (function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($t);
            if (!empty($gs['site_name'])) {
                $brandSlug = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)$gs['site_name']));
                if (strlen($brandSlug) >= 3) $couponCode = substr($brandSlug, 0, 6) . '100';
            }
        }

        return [
            'ok' => true,
            'rating' => $cleanRating,
            'status' => $status,
            'coupon_code' => $couponCode,
            'message' => 'আপনার মূল্যবান মতামতের জন্য আন্তরিক ধন্যবাদ!'
        ];
    }

    public static function getReviews(PDO $pdo, ?int $tenantId = null, array $filters = [], int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcReview = self::getTenantClause('', $t);
        $sql = "SELECT * FROM `product_reviews` WHERE {$tcReview}";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND `status` = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['rating'])) {
            $sql .= " AND `rating` = ?";
            $params[] = (int)$filters['rating'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (`customer_name` LIKE ? OR `customer_phone` LIKE ? OR `review_text` LIKE ? OR `order_number` LIKE ?)";
            $q = '%' . $filters['search'] . '%';
            $params[] = $q; $params[] = $q; $params[] = $q; $params[] = $q;
        }

        $sql .= " ORDER BY `id` DESC LIMIT " . max(1, min(100, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getStats(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcReview = self::getTenantClause('', $t);
        return ReviewStatsHelper::getStats($pdo, $tcReview);
    }

    public static function updateStatus(PDO $pdo, ?int $tenantId, int $reviewId, string $status): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcReview = self::getTenantClause('', $t);
        $stmt = $pdo->prepare("UPDATE `product_reviews` SET `status` = ? WHERE `id` = ? AND {$tcReview}");
        $stmt->execute([$status, $reviewId]);
        return $stmt->rowCount() > 0;
    }

    public static function deleteReview(PDO $pdo, ?int $tenantId, int $reviewId): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcReview = self::getTenantClause('', $t);
        $stmt = $pdo->prepare("DELETE FROM `product_reviews` WHERE `id` = ? AND {$tcReview}");
        $stmt->execute([$reviewId]);
        return $stmt->rowCount() > 0;
    }

    public static function generateWhatsAppInviteMessage(string $customerName, string $orderNumber, string $reviewUrl, int $tenantId = 1): string
    {
        return ReviewStatsHelper::generateWhatsAppInviteMessage($customerName, $orderNumber, $reviewUrl, $tenantId);
    }
}
