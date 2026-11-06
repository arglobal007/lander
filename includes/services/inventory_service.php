<?php
declare(strict_types=1);

/**
 * Enterprise Inventory & Stock Alert Service
 * Realtime stock monitoring, 30-day sales velocity, and runway estimation with multi-tenant isolation.
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 * Line limit: < 200 lines (Strict Global Rule 3)
 */

class InventoryService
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
        return ($tenantId === 1) 
            ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" 
            : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        static $ensured = false;
        if ($ensured) return;
        $ensured = true;

        try {
            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'products', 'stock_alert_threshold')) {
                    $pdo->exec("ALTER TABLE `products` ADD COLUMN `stock_alert_threshold` INT NOT NULL DEFAULT 5");
                }
                if (!baby_katha_table_has_column($pdo, 'products', 'buying_price')) {
                    $pdo->exec("ALTER TABLE `products` ADD COLUMN `buying_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
                }
            }
        } catch (Throwable $e) {
            error_log('[InventoryService] Schema error: ' . $e->getMessage());
        }
    }

    public static function getKpis(PDO $pdo, ?int $tenantId = null): array
    {
        $t = self::resolveTenantId($tenantId);
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember("inventory_kpis_t{$t}", 60, function() use ($pdo, $t) {
            self::ensureSchema($pdo);
            $tcP = self::getTenantClause('', $t);

            $sql = "SELECT 
                COUNT(*) as total_skus,
                SUM(CASE WHEN COALESCE(stock_quantity, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN COALESCE(stock_quantity, 0) > 0 AND COALESCE(stock_quantity, 0) <= COALESCE(stock_alert_threshold, 5) THEN 1 ELSE 0 END) as low_stock,
                SUM(GREATEST(0, COALESCE(stock_quantity, 0))) as total_pieces,
                SUM(GREATEST(0, COALESCE(stock_quantity, 0)) * CASE WHEN buying_price > 0 THEN buying_price ELSE (price * 0.5) END) as cost_valuation,
                SUM(GREATEST(0, COALESCE(stock_quantity, 0)) * price) as retail_valuation
            FROM products WHERE deleted_at IS NULL AND {$tcP}";

            try {
                $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
                $cost = (float)($row['cost_valuation'] ?? 0.0);
                $retail = (float)($row['retail_valuation'] ?? 0.0);

                return [
                    'total_skus' => (int)($row['total_skus'] ?? 0),
                    'out_of_stock' => (int)($row['out_of_stock'] ?? 0),
                    'low_stock' => (int)($row['low_stock'] ?? 0),
                    'total_pieces' => (int)($row['total_pieces'] ?? 0),
                    'cost_valuation' => $cost,
                    'retail_valuation' => $retail,
                    'potential_profit' => max(0.0, $retail - $cost),
                ];
            } catch (Throwable $e) {
                error_log('[InventoryService] getKpis error: ' . $e->getMessage());
                return [];
            }
        });
    }

    public static function getList(PDO $pdo, string $tierFilter = 'all', string $search = '', ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('p', $t);
        $tcO = self::getTenantClause('o', $t);

        $where = "p.deleted_at IS NULL AND {$tcP}";
        $params = [];

        if ($search !== '') {
            $where .= ' AND (p.name LIKE :search OR p.sku LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $sql = "SELECT p.id, p.name, p.sku, p.price, p.buying_price, COALESCE(p.stock_quantity, 0) as stock, 
                       p.stock_alert_threshold, p.image_url as image,
                       c.name as category_name,
                       COALESCE(SUM(oi.quantity), 0) as sold_30
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                LEFT JOIN order_items oi ON oi.product_id = p.id
                LEFT JOIN orders o ON o.id = oi.order_id 
                                  AND {$tcO}
                                  AND o.order_date >= (NOW() - INTERVAL 30 DAY) 
                                  AND LOWER(o.status) NOT IN ('canceled', 'cancelled', 'returned')
                WHERE {$where}
                GROUP BY p.id
                ORDER BY p.stock_quantity ASC, p.name ASC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $items = [];
            foreach ($rows as $r) {
                $stock = (int)($r['stock'] ?? 0);
                $threshold = (int)($r['stock_alert_threshold'] ?? 5);
                $sold30 = (int)($r['sold_30'] ?? 0);
                $dailyVelocity = round($sold30 / 30.0, 2);
                $daysLeft = $dailyVelocity > 0 ? (int)floor($stock / $dailyVelocity) : null;

                if ($stock <= 0) {
                    $tier = 'out'; $tierLabel = 'স্টক শেষ'; $tierBadge = 'bg-rose-100 text-rose-800 border-rose-200';
                } elseif ($stock <= $threshold) {
                    $tier = 'low'; $tierLabel = 'সীমিত স্টক'; $tierBadge = 'bg-amber-100 text-amber-800 border-amber-200';
                } elseif ($stock <= ($threshold * 2)) {
                    $tier = 'early'; $tierLabel = 'শীঘ্রই শেষ'; $tierBadge = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                } else {
                    $tier = 'ok'; $tierLabel = 'পর্যাপ্ত স্টক'; $tierBadge = 'bg-emerald-100 text-emerald-800 border-emerald-200';
                }

                if ($tierFilter !== 'all' && $tier !== $tierFilter) continue;

                $items[] = [
                    'id' => (int)$r['id'],
                    'name' => (string)$r['name'],
                    'sku' => (string)($r['sku'] ?? '—'),
                    'price' => (float)$r['price'],
                    'buying_price' => (float)($r['buying_price'] ?? 0.0),
                    'stock' => $stock,
                    'threshold' => $threshold,
                    'image' => (string)($r['image'] ?? ''),
                    'category_name' => (string)($r['category_name'] ?? 'Uncategorized'),
                    'sold_30' => $sold30,
                    'daily_velocity' => $dailyVelocity,
                    'days_left' => $daysLeft,
                    'tier' => $tier,
                    'tier_label' => $tierLabel,
                    'tier_badge' => $tierBadge,
                ];
            }

            return $items;
        } catch (Throwable $e) {
            error_log('[InventoryService] getList error: ' . $e->getMessage());
            return [];
        }
    }

    public static function quickAddStock(PDO $pdo, int $productId, int $delta, ?int $tenantId = null): bool
    {
        $tid = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('', $tid);
        $stockCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'stock')) ? 'stock' : 'stock_quantity';
        $stmt = $pdo->prepare("UPDATE products SET {$stockCol} = GREATEST(0, {$stockCol} + :delta) WHERE id = :id AND {$tcP}");
        $ok = $stmt->execute(['delta' => $delta, 'id' => $productId]);
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("inventory_kpis_t{$tid}");
        }
        return $ok;
    }

    public static function updateStockAndCost(PDO $pdo, int $productId, int $stock, float $buyingPrice, int $threshold, ?int $tenantId = null): bool
    {
        $tid = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('', $tid);
        $stockCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'stock')) ? 'stock' : 'stock_quantity';
        $stmt = $pdo->prepare("UPDATE products SET {$stockCol} = :stock, buying_price = :bp, stock_alert_threshold = :th WHERE id = :id AND {$tcP}");
        $ok = $stmt->execute([
            'stock' => max(0, $stock),
            'bp' => max(0.0, $buyingPrice),
            'th' => max(1, $threshold),
            'id' => $productId,
        ]);
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("inventory_kpis_t{$tid}");
        }
        return $ok;
    }
}
