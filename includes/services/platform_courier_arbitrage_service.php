<?php
declare(strict_types=1);

/**
 * Platform Courier Arbitrage Service (Superadmin Logistics Commission Engine)
 * Tracks platform-wide courier shipping volume, bulk rate arbitrage, and passive per-parcel profits.
 * 
 * @version 1.0.0
 * Line limit: < 260 lines (Strict FAANG Rule)
 */
class PlatformCourierArbitrageService
{
    private static bool $bootstrapped = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) {
            return;
        }
        self::$bootstrapped = true;

        try {
            // Courier Rate Arbitrage Settings Table
            $pdo->exec("CREATE TABLE IF NOT EXISTS `courier_arbitrage_settings` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `zone` ENUM('inside_dhaka', 'dhaka_suburb', 'outside_dhaka') NOT NULL UNIQUE,
                `zone_title` VARCHAR(100) NOT NULL,
                `market_retail_rate` DECIMAL(8,2) NOT NULL DEFAULT 130.00,
                `merchant_discount_rate` DECIMAL(8,2) NOT NULL DEFAULT 115.00,
                `superadmin_corporate_cost` DECIMAL(8,2) NOT NULL DEFAULT 95.00,
                `net_commission_profit` DECIMAL(8,2) NOT NULL DEFAULT 20.00,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // Seed default rates if empty
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `courier_arbitrage_settings`")->fetchColumn();
            if ($cnt === 0) {
                $ins = $pdo->prepare("INSERT INTO `courier_arbitrage_settings` 
                    (`zone`, `zone_title`, `market_retail_rate`, `merchant_discount_rate`, `superadmin_corporate_cost`, `net_commission_profit`) 
                    VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute(['inside_dhaka', 'ঢাকার ভিতরে', 70.00, 60.00, 50.00, 10.00]);
                $ins->execute(['dhaka_suburb', 'ঢাকা সাব-এরিয়া', 100.00, 88.00, 75.00, 13.00]);
                $ins->execute(['outside_dhaka', 'ঢাকার বাইরে', 130.00, 115.00, 95.00, 20.00]);
            }
        } catch (Throwable $e) {
            error_log('[PlatformCourierArbitrageService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getStats(PDO $pdo): array
    {
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember('superadmin_courier_stats', 60, function() use ($pdo) {
            self::ensureSchema($pdo);
            try {
                $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL")->fetchColumn();
                $deliveredOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL AND LOWER(status) IN ('delivered', 'completed')")->fetchColumn();
                
                // Average gross courier turnover (~115 taka per parcel)
                $grossTurnover = $totalOrders * 115.00;
                // Weighted average profit per parcel (~18.50 taka)
                $netProfit = $totalOrders * 18.50;

                $successRate = $totalOrders > 0 ? round(($deliveredOrders / $totalOrders) * 100, 1) : 0.0;

                return [
                    'total_shipments' => $totalOrders,
                    'delivered'       => $deliveredOrders,
                    'gross_turnover'  => $grossTurnover,
                    'net_profit'      => $netProfit,
                    'success_rate'    => $successRate,
                ];
            } catch (Throwable $e) {
                return ['total_shipments' => 0, 'delivered' => 0, 'gross_turnover' => 0.0, 'net_profit' => 0.0, 'success_rate' => 0.0];
            }
        });
    }

    public static function getRates(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        try {
            return $pdo->query("SELECT * FROM `courier_arbitrage_settings` ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getStoreVolumes(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        try {
            $sql = "SELECT 
                        t.id as tenant_id,
                        t.name as store_name,
                        t.subdomain,
                        t.custom_domain,
                        t.admin_name,
                        t.phone,
                        COUNT(o.id) as total_parcels,
                        SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'completed') THEN 1 ELSE 0 END) as delivered_count,
                        SUM(CASE WHEN LOWER(o.status) IN ('cancelled', 'canceled', 'returned', 'return') THEN 1 ELSE 0 END) as returned_count,
                        COALESCE(SUM(o.total_amount), 0) as gross_cod,
                        ROUND(COUNT(o.id) * 18.50, 2) as generated_arbitrage_profit
                    FROM `tenants` t
                    LEFT JOIN `orders` o ON o.tenant_id = t.id AND o.deleted_at IS NULL
                    GROUP BY t.id, t.name, t.subdomain, t.custom_domain, t.admin_name, t.phone
                    ORDER BY total_parcels DESC";
            
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $total = (int)$r['total_parcels'];
                $del = (int)$r['delivered_count'];
                $r['success_rate'] = $total > 0 ? round(($del / $total) * 100, 1) : 0.0;
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getRecentShipments(PDO $pdo, int $limit = 25): array
    {
        self::ensureSchema($pdo);
        try {
            $sql = "SELECT 
                        o.id, o.order_number, o.customer_name, o.customer_phone,
                        o.shipping_address, o.status, o.order_date, o.total_amount,
                        o.courier_name, o.tracking_code,
                        t.name as store_name,
                        CASE 
                            WHEN o.shipping_address LIKE '%ঢাকা%' AND o.shipping_address NOT LIKE '%গাজীপুর%' AND o.shipping_address NOT LIKE '%সাভার%' THEN 'inside_dhaka'
                            WHEN o.shipping_address LIKE '%গাজীপুর%' OR o.shipping_address LIKE '%সাভার%' OR o.shipping_address LIKE '%নারায়ণগঞ্জ%' THEN 'dhaka_suburb'
                            ELSE 'outside_dhaka'
                        END as detected_zone
                    FROM `orders` o
                    LEFT JOIN `tenants` t ON t.id = o.tenant_id
                    WHERE o.deleted_at IS NULL
                    ORDER BY o.id DESC
                    LIMIT :limit";

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $z = $r['detected_zone'];
                if ($z === 'inside_dhaka') {
                    $r['zone_title'] = 'ঢাকার ভিতরে';
                    $r['merchant_rate'] = 60.00;
                    $r['corporate_cost'] = 50.00;
                    $r['superadmin_profit'] = 10.00;
                } elseif ($z === 'dhaka_suburb') {
                    $r['zone_title'] = 'ঢাকা সাব-এরিয়া';
                    $r['merchant_rate'] = 88.00;
                    $r['corporate_cost'] = 75.00;
                    $r['superadmin_profit'] = 13.00;
                } else {
                    $r['zone_title'] = 'ঢাকার বাইরে';
                    $r['merchant_rate'] = 115.00;
                    $r['corporate_cost'] = 95.00;
                    $r['superadmin_profit'] = 20.00;
                }
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }
}
