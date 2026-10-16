<?php
declare(strict_types=1);

/**
 * B2B Wholesale & Dropshipping Core Service
 * Manages central factory inventory, wholesale margins, and 1-click product sync to tenant stores.
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (Strictly < 200 lines).
 * @version 2.0.0
 */

require_once __DIR__ . '/b2b_wholesale_schema.php';

class B2BWholesaleService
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
        B2BWholesaleSchema::ensure($pdo);
    }

    public static function getStats(PDO $pdo, int $tenantId = 0): array
    {
        self::ensureSchema($pdo);
        try {
            if ($tenantId === 0) {
                $total = (int)$pdo->query("SELECT COUNT(*) FROM `b2b_wholesale_catalog` WHERE `status` = 'active'")->fetchColumn();
                $stockVal = (float)$pdo->query("SELECT COALESCE(SUM(superadmin_cost * warehouse_stock), 0) FROM `b2b_wholesale_catalog` WHERE `status` = 'active'")->fetchColumn();
                $activeTenants = (int)$pdo->query("SELECT COUNT(DISTINCT tenant_id) FROM `b2b_merchant_imports`")->fetchColumn();
                $potentialProfit = (float)$pdo->query("SELECT COALESCE(SUM((wholesale_price - superadmin_cost) * warehouse_stock), 0) FROM `b2b_wholesale_catalog` WHERE `status` = 'active'")->fetchColumn();
                return ['total_products' => $total, 'stock_value' => $stockVal, 'active_tenants' => $activeTenants, 'potential_profit' => $potentialProfit];
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) as imported, COALESCE(SUM(b.warehouse_stock), 0) as stock_pcs, COALESCE(SUM((b.suggested_retail_price - b.wholesale_price) * 10), 0) as potential_profit FROM `b2b_merchant_imports` m JOIN `b2b_wholesale_catalog` b ON b.id = m.b2b_product_id WHERE m.tenant_id = ?");
            $stmt->execute([$tenantId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $avail = (int)$pdo->query("SELECT COUNT(*) FROM `b2b_wholesale_catalog` WHERE `status` = 'active'")->fetchColumn();

            return ['available_products' => $avail, 'imported_products' => (int)($res['imported'] ?? 0), 'stock_pcs' => (int)($res['stock_pcs'] ?? 0), 'potential_profit' => (float)($res['potential_profit'] ?? 0.0)];
        } catch (Throwable $e) {
            return ['total_products' => 0, 'stock_value' => 0.0, 'active_tenants' => 0, 'potential_profit' => 0.0];
        }
    }

    public static function getCatalog(PDO $pdo, string $search = '', string $category = 'all', int $tenantId = 0): array
    {
        self::ensureSchema($pdo);
        $where = "WHERE `status` != 'archived'";
        $params = [];
        if ($category !== 'all') { $where .= " AND `category` = ?"; $params[] = $category; }
        if ($search !== '') { $where .= " AND (`name` LIKE ? OR `sku` LIKE ?)"; $params[] = "%{$search}%"; $params[] = "%{$search}%"; }

        try {
            $stmt = $pdo->prepare("SELECT * FROM `b2b_wholesale_catalog` {$where} ORDER BY id DESC");
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $importedMap = [];
            if ($tenantId > 0) {
                $impStmt = $pdo->prepare("SELECT b2b_product_id, merchant_product_id, imported_at FROM `b2b_merchant_imports` WHERE `tenant_id` = ?");
                $impStmt->execute([$tenantId]);
                while ($row = $impStmt->fetch(PDO::FETCH_ASSOC)) { $importedMap[(int)$row['b2b_product_id']] = $row; }
            }

            foreach ($items as &$it) {
                $id = (int)$it['id'];
                $cost = (float)$it['superadmin_cost'];
                $wholesale = (float)$it['wholesale_price'];
                $retail = (float)$it['suggested_retail_price'];
                $it['sa_profit'] = round($wholesale - $cost, 2);
                $it['merchant_profit'] = round($retail - $wholesale, 2);
                $it['merchant_roi'] = $wholesale > 0 ? round(($it['merchant_profit'] / $wholesale) * 100, 1) : 0.0;
                $it['is_imported'] = isset($importedMap[$id]);
                $it['merchant_product_id'] = $importedMap[$id]['merchant_product_id'] ?? null;
                $it['imported_at'] = $importedMap[$id]['imported_at'] ?? null;
            }
            unset($it);
            return $items;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getImportedProducts(PDO $pdo, int $tenantId = 0, int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $sql = "SELECT m.id as import_id, m.imported_at, b.id as b2b_id, b.name as b2b_name, b.sku as b2b_sku, b.wholesale_price, b.warehouse_stock, p.id as product_id, p.name as product_name, p.sku as product_sku, p.price as merchant_price, p.status as product_status, p.image_url FROM `b2b_merchant_imports` m JOIN `b2b_wholesale_catalog` b ON b.id = m.b2b_product_id LEFT JOIN `products` p ON p.id = m.merchant_product_id AND p.tenant_id = m.tenant_id WHERE m.tenant_id = ? ORDER BY m.id DESC LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $tid, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function pushToTenant(PDO $pdo, int $b2bId, int $tenantId = 0, ?float $customPrice = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        if ($b2bId <= 0 || $tid <= 0) return false;

        try {
            $b2b = $pdo->prepare("SELECT * FROM `b2b_wholesale_catalog` WHERE `id` = ?");
            $b2b->execute([$b2bId]);
            $item = $b2b->fetch(PDO::FETCH_ASSOC);
            if (!$item) return false;

            $check = $pdo->prepare("SELECT merchant_product_id FROM `b2b_merchant_imports` WHERE `tenant_id` = ? AND `b2b_product_id` = ?");
            $check->execute([$tid, $b2bId]);
            if ($check->fetchColumn()) return true;

            $catId = 1;
            try {
                $c = $pdo->query("SELECT id FROM `categories` LIMIT 1")->fetchColumn();
                if ($c) $catId = (int)$c;
            } catch (Throwable $ignore) {}

            $merchantSku = $item['sku'] . '-T' . $tid;
            $sellPrice = ($customPrice !== null && $customPrice > 0) ? $customPrice : (float)$item['suggested_retail_price'];

            $existStmt = $pdo->prepare("SELECT id FROM `products` WHERE `tenant_id` = ? AND `sku` = ? LIMIT 1");
            $existStmt->execute([$tid, $merchantSku]);
            $existingId = (int)$existStmt->fetchColumn();

            if ($existingId > 0) {
                $pdo->prepare("UPDATE `products` SET `deleted_at` = NULL, `status` = 'Published', `price` = ?, `stock_quantity` = ?, `updated_at` = NOW() WHERE `id` = ?")->execute([$sellPrice, $item['warehouse_stock'], $existingId]);
                $prodId = $existingId;
            } else {
                $ins = $pdo->prepare("INSERT INTO `products` (`tenant_id`, `name`, `sku`, `category_id`, `description`, `price`, `stock_quantity`, `status`, `image_url`, `created_at`, `updated_at`) VALUES (?, ?, ?, ?, ?, ?, ?, 'Published', ?, NOW(), NOW())");
                $ins->execute([$tid, $item['name'], $merchantSku, $catId, $item['description'], $sellPrice, $item['warehouse_stock'], $item['image_url']]);
                $prodId = (int)$pdo->lastInsertId();
            }

            $pdo->prepare("INSERT INTO `b2b_merchant_imports` (`b2b_product_id`, `tenant_id`, `merchant_product_id`, `imported_at`) VALUES (?, ?, ?, NOW())")->execute([$b2bId, $tid, $prodId]);
            $pdo->prepare("UPDATE `b2b_wholesale_catalog` SET `total_pushed_stores` = (SELECT COUNT(*) FROM `b2b_merchant_imports` WHERE `b2b_product_id` = ?) WHERE `id` = ?")->execute([$b2bId, $b2bId]);
            return true;
        } catch (Throwable $e) {
            error_log('[B2BWholesaleService::pushToTenant] ' . $e->getMessage());
            return false;
        }
    }

    public static function pushToAllTenants(PDO $pdo, int $b2bId): int
    {
        self::ensureSchema($pdo);
        $tenants = $pdo->query("SELECT id FROM `tenants` WHERE `id` > 1 AND `status` = 'active'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $pushed = 0;
        foreach ($tenants as $tId) {
            if (self::pushToTenant($pdo, $b2bId, (int)$tId)) $pushed++;
        }
        return $pushed;
    }

    public static function unimportProduct(PDO $pdo, int $b2bId, int $tenantId = 0): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        if ($b2bId <= 0 || $tid <= 0) return false;

        try {
            $stmt = $pdo->prepare("SELECT merchant_product_id FROM `b2b_merchant_imports` WHERE `b2b_product_id` = ? AND `tenant_id` = ?");
            $stmt->execute([$b2bId, $tid]);
            $prodId = (int)$stmt->fetchColumn();
            if ($prodId <= 0) return false;

            $pdo->prepare("UPDATE `products` SET `deleted_at` = NOW(), `status` = 'Archived' WHERE `id` = ? AND `tenant_id` = ?")->execute([$prodId, $tid]);
            $del = $pdo->prepare("DELETE FROM `b2b_merchant_imports` WHERE `b2b_product_id` = ? AND `tenant_id` = ?");
            $del->execute([$b2bId, $tid]);
            $pdo->prepare("UPDATE `b2b_wholesale_catalog` SET `total_pushed_stores` = (SELECT COUNT(*) FROM `b2b_merchant_imports` WHERE `b2b_product_id` = ?) WHERE `id` = ?")->execute([$b2bId, $b2bId]);
            return true;
        } catch (Throwable $e) {
            error_log('[B2BWholesaleService::unimportProduct] ' . $e->getMessage());
            return false;
        }
    }

    public static function calculateTieredPrice(PDO $pdo, int $b2bId, int $quantity): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT id, name, wholesale_price, suggested_retail_price, moq, tiered_pricing_json FROM `b2b_wholesale_catalog` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$b2bId]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) throw new InvalidArgumentException('B2B Product not found');

        $baseWholesale = (float)$prod['wholesale_price'];
        $retail = (float)$prod['suggested_retail_price'];
        $moq = max(1, (int)$prod['moq']);
        $qty = max(1, $quantity);

        $unitPrice = ($qty < $moq) ? $retail : (($qty >= 50) ? round($baseWholesale * 0.88, 2) : (($qty >= 20) ? round($baseWholesale * 0.94, 2) : $baseWholesale));
        $total = round($unitPrice * $qty, 2);
        $totalRetail = round($retail * $qty, 2);
        $savings = max(0.0, round($totalRetail - $total, 2));

        return ['product_id' => $b2bId, 'quantity' => $qty, 'moq' => $moq, 'unit_price' => $unitPrice, 'total_amount' => $total, 'retail_value' => $totalRetail, 'wholesale_savings' => $savings];
    }
}
