<?php
declare(strict_types=1);

/**
 * B2B Wholesale & Dropshipping Core Service
 * Manages central factory inventory, wholesale margins, and 1-click product sync to tenant stores.
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (Strictly < 200 lines).
 * @version 2.0.0
 */

require_once __DIR__ . '/b2b_wholesale_schema.php';
require_once __DIR__ . '/b2b_pricing_helper.php';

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
        return B2BPricingHelper::getStats($pdo, $tenantId);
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
        require_once __DIR__ . '/b2b_import_engine.php';
        return B2BImportEngine::pushToTenant($pdo, $b2bId, $tenantId, $customPrice);
    }

    public static function pushToAllTenants(PDO $pdo, int $b2bId): int
    {
        require_once __DIR__ . '/b2b_import_engine.php';
        return B2BImportEngine::pushToAllTenants($pdo, $b2bId);
    }

    public static function unimportProduct(PDO $pdo, int $b2bId, int $tenantId = 0): bool
    {
        require_once __DIR__ . '/b2b_import_engine.php';
        return B2BImportEngine::unimportProduct($pdo, $b2bId, $tenantId);
    }

    public static function calculateTieredPrice(PDO $pdo, int $b2bId, int $quantity): array
    {
        self::ensureSchema($pdo);
        return B2BPricingHelper::calculateTieredPrice($pdo, $b2bId, $quantity);
    }
}
