<?php
declare(strict_types=1);

/**
 * Product Research & Ad Intelligence Service (FAANG Modular Engine)
 * Manages winning product validation, unit economics, and saved winner vault.
 * Strictly modular (< 200 lines, Rule 3)
 */
class ProductResearchService
{
    public static function ensureTable(PDO $pdo): void
    {
        static $initialized = false;
        if ($initialized) return;

        $pdo->exec("CREATE TABLE IF NOT EXISTS `product_researches` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT NOT NULL DEFAULT 1,
            `product_name` VARCHAR(255) NOT NULL,
            `category` VARCHAR(100) DEFAULT '',
            `keyword` VARCHAR(255) NOT NULL,
            `target_buying_price` DECIMAL(10,2) DEFAULT 0,
            `target_selling_price` DECIMAL(10,2) DEFAULT 0,
            `target_cpa` DECIMAL(10,2) DEFAULT 0,
            `delivery_rate` INT DEFAULT 80,
            `winning_score` INT DEFAULT 50,
            `status` ENUM('idea','validated','testing','scaling','archived') DEFAULT 'idea',
            `competitor_notes` TEXT NULL,
            `ad_library_url` TEXT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`tenant_id`),
            INDEX (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $initialized = true;
    }

    public static function getResearches(PDO $pdo, int $tenantId, ?string $status = null): array
    {
        self::ensureTable($pdo);
        $sql = "SELECT * FROM `product_researches` WHERE `tenant_id` = ?";
        $params = [$tenantId];

        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= " AND `status` = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY `id` DESC LIMIT 100";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function saveResearch(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureTable($pdo);
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['product_name'] ?? ''));
        $keyword = trim((string)($data['keyword'] ?? $name));
        $category = trim((string)($data['category'] ?? 'General'));
        $buyPrice = (float)($data['target_buying_price'] ?? 0);
        $sellPrice = (float)($data['target_selling_price'] ?? 0);
        $cpa = (float)($data['target_cpa'] ?? 0);
        $deliveryRate = max(10, min(100, (int)($data['delivery_rate'] ?? 80)));
        $score = max(0, min(100, (int)($data['winning_score'] ?? 50)));
        $status = in_array($data['status'] ?? '', ['idea','validated','testing','scaling','archived'], true) ? $data['status'] : 'idea';
        $notes = trim((string)($data['competitor_notes'] ?? ''));
        $adUrl = trim((string)($data['ad_library_url'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Product name cannot be empty.');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE `product_researches` SET 
                `product_name` = ?, `category` = ?, `keyword` = ?, 
                `target_buying_price` = ?, `target_selling_price` = ?, `target_cpa` = ?, 
                `delivery_rate` = ?, `winning_score` = ?, `status` = ?, 
                `competitor_notes` = ?, `ad_library_url` = ? 
                WHERE `id` = ? AND `tenant_id` = ?");
            $stmt->execute([$name, $category, $keyword, $buyPrice, $sellPrice, $cpa, $deliveryRate, $score, $status, $notes, $adUrl, $id, $tenantId]);
            return $id;
        }

        $stmt = $pdo->prepare("INSERT INTO `product_researches` 
            (`tenant_id`, `product_name`, `category`, `keyword`, `target_buying_price`, `target_selling_price`, `target_cpa`, `delivery_rate`, `winning_score`, `status`, `competitor_notes`, `ad_library_url`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tenantId, $name, $category, $keyword, $buyPrice, $sellPrice, $cpa, $deliveryRate, $score, $status, $notes, $adUrl]);
        return (int)$pdo->lastInsertId();
    }

    public static function deleteResearch(PDO $pdo, int $tenantId, int $id): bool
    {
        self::ensureTable($pdo);
        $stmt = $pdo->prepare("DELETE FROM `product_researches` WHERE `id` = ? AND `tenant_id` = ?");
        return $stmt->execute([$id, $tenantId]);
    }

    public static function calculateUnitEconomics(float $buyPrice, float $sellPrice, float $targetCpa, int $deliveryRate = 80, float $delCharge = 120, float $pkgCost = 30): array
    {
        $delRateDec = max(0.1, min(1.0, $deliveryRate / 100));
        $rtoRateDec = 1.0 - $delRateDec;

        // Courier Loss per RTO return: two-way or return courier fee (approx ৳100 average in BD)
        $avgRtoLoss = 100.0 * $rtoRateDec;
        $totalCostPerDelivered = $buyPrice + $targetCpa + $pkgCost + $avgRtoLoss;
        $netProfit = $sellPrice - $totalCostPerDelivered;
        $marginPercent = $sellPrice > 0 ? round(($netProfit / $sellPrice) * 100, 1) : 0;
        $breakEvenCpa = max(0, $sellPrice - $buyPrice - $pkgCost - $avgRtoLoss);

        return [
            'sell_price' => round($sellPrice, 2),
            'buy_price' => round($buyPrice, 2),
            'target_cpa' => round($targetCpa, 2),
            'delivery_rate' => $deliveryRate,
            'rto_loss_cushion' => round($avgRtoLoss, 2),
            'net_profit' => round($netProfit, 2),
            'margin_percent' => $marginPercent,
            'break_even_cpa' => round($breakEvenCpa, 2),
            'is_profitable' => $netProfit > 0,
        ];
    }

    public static function getCategoryRtoBenchmarks(PDO $pdo, int $tenantId = 1): array
    {
        $overallDeliveryRate = 80;
        try {
            $stmt = $pdo->prepare("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(status) = 'delivered' THEN 1 ELSE 0 END) as delivered
                FROM orders 
                WHERE tenant_id = ? AND deleted_at IS NULL AND LOWER(status) IN ('delivered', 'returned', 'cancelled')");
            $stmt->execute([$tenantId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && (int)$row['total'] > 15) {
                $overallDeliveryRate = (int)round(((int)$row['delivered'] / (int)$row['total']) * 100);
                $overallDeliveryRate = max(50, min(95, $overallDeliveryRate));
            }
        } catch (Throwable $_) {}

        return [
            'Baby Care' => ['rate' => max(70, min(95, $overallDeliveryRate + 5)), 'label' => 'Baby Care (ডায়াপার/পোশাক)', 'pkg' => 30, 'avg_cpa' => 120],
            'Kitchen'   => ['rate' => max(60, min(90, $overallDeliveryRate - 2)), 'label' => 'Smart Kitchen (কিচেন গ্যাজেট)', 'pkg' => 40, 'avg_cpa' => 135],
            'Beauty'    => ['rate' => max(65, min(92, $overallDeliveryRate + 2)), 'label' => 'Beauty & Skincare (স্কিনকেয়ার)', 'pkg' => 25, 'avg_cpa' => 110],
            'Fashion'   => ['rate' => max(60, min(88, $overallDeliveryRate - 5)), 'label' => 'Trendy Fashion (সিজনাল পোশাক)', 'pkg' => 35, 'avg_cpa' => 130],
            'Gadget'    => ['rate' => max(55, min(85, $overallDeliveryRate - 8)), 'label' => 'Gadgets (বাইক ও টেক গ্যাজেট)', 'pkg' => 45, 'avg_cpa' => 140],
            'General'   => ['rate' => $overallDeliveryRate, 'label' => 'General (সাধারণ পণ্য)', 'pkg' => 30, 'avg_cpa' => 125],
        ];
    }
}
