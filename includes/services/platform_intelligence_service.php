<?php
declare(strict_types=1);

/**
 * Platform Intelligence Service (Superadmin Data Engine)
 * Cross-Store Winning Product Radar, Central Customer Data Lake & Meta Ads Exporter
 * 
 * @version 1.0.0
 * Line limit: < 280 lines (FAANG Rule)
 */

require_once __DIR__ . '/platform_data_lake_service.php';

class PlatformIntelligenceService
{
    /**
     * Get winning products across all stores in the last N days
     */
    public static function getWinningProducts(PDO $pdo, int $days = 30, int $limit = 20): array
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $sql = "SELECT 
                    COALESCE(p.name, 'Unlinked Product') AS product_name,
                    p.id AS product_id,
                    COUNT(DISTINCT o.id) AS total_orders,
                    SUM(oi.quantity) AS total_units_sold,
                    SUM(oi.quantity * oi.price_per_unit) AS gross_revenue,
                    AVG(oi.price_per_unit) AS avg_price,
                    COUNT(DISTINCT o.tenant_id) AS store_count,
                    GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') AS store_names,
                    SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'completed') THEN 1 ELSE 0 END) AS delivered_count,
                    SUM(CASE WHEN LOWER(o.status) IN ('cancelled', 'returned') THEN 1 ELSE 0 END) AS cancelled_count
                FROM `order_items` oi
                INNER JOIN `orders` o ON o.id = oi.order_id
                LEFT JOIN `products` p ON p.id = oi.product_id
                LEFT JOIN `tenants` t ON t.id = o.tenant_id
                WHERE o.deleted_at IS NULL 
                  AND o.order_date >= :since
                GROUP BY COALESCE(p.name, 'Unlinked Product'), p.id
                HAVING total_orders > 0
                ORDER BY total_orders DESC, gross_revenue DESC
                LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':since', $since, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];

        foreach ($rows as $r) {
            $orders = (int)($r['total_orders'] ?? 0);
            $del = (int)($r['delivered_count'] ?? 0);
            $deliveryRate = $orders > 0 ? round(($del / $orders) * 100, 1) : 0.0;

            $results[] = [
                'product_id'        => (int)($r['product_id'] ?? 0),
                'product_name'      => (string)($r['product_name'] ?? 'Unknown'),
                'total_orders'      => $orders,
                'total_units_sold'  => (int)($r['total_units_sold'] ?? 0),
                'gross_revenue'     => (float)($r['gross_revenue'] ?? 0),
                'avg_price'         => round((float)($r['avg_price'] ?? 0), 2),
                'store_count'       => (int)($r['store_count'] ?? 1),
                'store_names'       => (string)($r['store_names'] ?? 'Master Store'),
                'delivery_rate'     => $deliveryRate,
            ];
        }

        return $results;
    }

    /**
     * Get platform trend overview KPIs
     */
    public static function getTrendKpis(PDO $pdo, int $days = 30): array
    {
        $since = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $stmt = $pdo->prepare("SELECT 
            COUNT(DISTINCT id) as total_orders,
            COALESCE(SUM(total_amount), 0) as total_revenue,
            COUNT(DISTINCT customer_phone) as unique_buyers,
            COUNT(DISTINCT tenant_id) as active_tenants
            FROM `orders`
            WHERE deleted_at IS NULL AND order_date >= ?");
        $stmt->execute([$since]);
        $kpi = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_orders'   => (int)($kpi['total_orders'] ?? 0),
            'total_revenue'  => (float)($kpi['total_revenue'] ?? 0),
            'unique_buyers'  => (int)($kpi['unique_buyers'] ?? 0),
            'active_tenants' => (int)($kpi['active_tenants'] ?? 0),
        ];
    }

    /**
     * Customer Data Lake list aggregation
     */
    public static function getCustomerDataLake(PDO $pdo, string $search = '', string $tier = 'all', int $limit = 50, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        $where = "WHERE o.deleted_at IS NULL AND o.customer_phone IS NOT NULL AND o.customer_phone != ''";
        $params = [];

        if ($search !== '') {
            $where .= " AND (o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.shipping_address LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $having = "";
        if ($tier === 'vip') {
            $having = "HAVING lifetime_spent >= 3000 OR lifetime_orders >= 3";
        } elseif ($tier === 'frequent') {
            $having = "HAVING lifetime_orders >= 2";
        } elseif ($tier === 'cross_store') {
            $having = "HAVING stores_shopped >= 2";
        }

        $sql = "SELECT 
                    o.customer_phone,
                    MAX(o.customer_name) AS customer_name,
                    MAX(o.shipping_address) AS last_address,
                    COUNT(o.id) AS lifetime_orders,
                    SUM(o.total_amount) AS lifetime_spent,
                    COUNT(DISTINCT o.tenant_id) AS stores_shopped,
                    GROUP_CONCAT(DISTINCT t.name SEPARATOR ', ') AS stores_list,
                    MAX(o.order_date) AS last_order_date,
                    MAX(o.trust_badge) AS trust_badge
                FROM `orders` o
                LEFT JOIN `tenants` t ON t.id = o.tenant_id
                {$where}
                GROUP BY o.customer_phone
                {$having}
                ORDER BY lifetime_spent DESC, lifetime_orders DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Customer Data Lake high-level metrics
     */
    public static function getCustomerLakeStats(PDO $pdo): array
    {
        return PlatformDataLakeService::getCustomerLakeStats($pdo);
    }

    /**
     * Stream Meta Ads Custom Audience CSV
     */
    public static function streamMetaAudienceCsv(PDO $pdo, string $tier = 'all'): void
    {
        PlatformDataLakeService::streamMetaAudienceCsv($pdo, $tier);
    }
}
