<?php
declare(strict_types=1);

/**
 * warehouse_inventory_service.php - Multi-Warehouse Inventory & Predictive Stock Radar Engine
 * Manages multi-depot stock allocations, inter-warehouse transfers, and runway forecasting.
 * Strictly Rule 3 Compliant (< 215 lines safe buffer)
 * 
 * @version 3.364.0
 */

class WarehouseInventoryService
{
    private static bool $schemaEnsured = false;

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
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `warehouses` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `name` VARCHAR(150) NOT NULL, `code` VARCHAR(50) NOT NULL, `address` VARCHAR(255) NULL, `phone` VARCHAR(25) NULL, `is_default` TINYINT(1) NOT NULL DEFAULT 0, `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant` (`tenant_id`), UNIQUE KEY `uk_tenant_code` (`tenant_id`, `code`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `warehouse_stocks` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `warehouse_id` INT UNSIGNED NOT NULL, `product_id` INT NOT NULL, `stock_qty` INT NOT NULL DEFAULT 0, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY `uk_wh_prod` (`warehouse_id`, `product_id`), INDEX `idx_wh` (`warehouse_id`), INDEX `idx_prod` (`product_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `warehouse_transfers` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `transfer_no` VARCHAR(50) NOT NULL UNIQUE, `from_warehouse_id` INT UNSIGNED NOT NULL, `to_warehouse_id` INT UNSIGNED NOT NULL, `product_id` INT NOT NULL, `quantity` INT NOT NULL DEFAULT 1, `status` ENUM('in_transit', 'completed', 'cancelled') NOT NULL DEFAULT 'in_transit', `notes` TEXT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `completed_at` DATETIME NULL, INDEX `idx_tenant` (`tenant_id`), INDEX `idx_status` (`status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if ((int)$pdo->query("SELECT COUNT(*) FROM `warehouses` WHERE `tenant_id` = 1")->fetchColumn() === 0) {
                $pdo->exec("INSERT INTO `warehouses` (`tenant_id`, `name`, `code`, `address`, `phone`, `is_default`, `status`) VALUES (1, 'মেইন হাব (ঢাকা কেন্দ্রীয় গোডাউন)', 'WH-DHAKA', 'মিরপুর ১০, ঢাকা', '01700000000', 1, 'active'), (1, 'চট্টগ্রাম হাব (আঞ্চলিক ডিপো)', 'WH-CTG', 'জিইসি মোড়, চট্টগ্রাম', '01800000000', 0, 'active')");
            }
        } catch (Throwable $e) { error_log('[WarehouseInventoryService::ensureSchema] ' . $e->getMessage()); }
    }

    public static function getWarehouses(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tc = self::getTenantClause('', self::resolveTenantId($tenantId));
        return $pdo->query("SELECT * FROM `warehouses` WHERE {$tc} ORDER BY `is_default` DESC, `id` ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function saveWarehouse(PDO $pdo, array $d, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $name = trim((string)($d['name'] ?? ''));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string)($d['code'] ?? '')));
        if ($name === '' || $code === '') return ['success' => false, 'message' => 'নাম ও কোড আবশ্যক।'];

        try {
            $stmt = $pdo->prepare("INSERT INTO `warehouses` (`tenant_id`, `name`, `code`, `address`, `phone`, `status`) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->execute([$t, $name, $code, trim((string)($d['address'] ?? '')), trim((string)($d['phone'] ?? ''))]);
            return ['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'ওয়্যারহাউস সফলভাবে তৈরি হয়েছে!'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'এই কোডের গোডাউন ইতিমধ্যে বিদ্যমান রয়েছে বা ডাটাবেজ ত্রুটি।'];
        }
    }

    public static function getStockRadar(PDO $pdo, string $tier = 'all', string $search = '', ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcP = self::getTenantClause('p', $t);
        $tcO = self::getTenantClause('o', $t);

        $stockCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'stock')) ? 'COALESCE(p.stock, p.stock_quantity, 0)' : 'COALESCE(p.stock_quantity, 0)';
        $bpCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'buying_price')) ? 'COALESCE(p.buying_price, 0.00)' : '0.00';
        $thCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'stock_alert_threshold')) ? 'COALESCE(p.stock_alert_threshold, 5)' : '5';

        $sql = "SELECT p.id, p.name, p.sku, p.price, {$bpCol} as buying_price, {$stockCol} as stock_qty, {$thCol} as alert_th, COALESCE(SUM(oi.quantity), 0) as sold_30 FROM products p LEFT JOIN order_items oi ON oi.product_id = p.id LEFT JOIN orders o ON o.id = oi.order_id AND {$tcO} AND o.order_date >= (NOW() - INTERVAL 30 DAY) AND LOWER(o.status) NOT IN ('cancelled', 'canceled', 'returned') WHERE {$tcP} AND p.deleted_at IS NULL" . ($search !== '' ? " AND (p.name LIKE ? OR p.sku LIKE ?)" : "") . " GROUP BY p.id ORDER BY stock_qty ASC, p.name ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($search !== '' ? ["%{$search}%", "%{$search}%"] : []);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $radar = []; $tcW = self::getTenantClause('w', $t);
        foreach ($products as $p) {
            $stock = (int)$p['stock_qty'];
            $velocity = round((int)$p['sold_30'] / 30.0, 2);
            $daysLeft = ($velocity > 0) ? (int)floor($stock / $velocity) : ($stock > 0 ? 99 : 0);

            if ($stock <= 0) {
                $statusTier = 'critical'; $tierText = 'স্টক শেষ (০ পিস)'; $tierBadge = 'bg-rose-100 text-rose-800 border-rose-200';
            } elseif ($daysLeft <= 3 || $stock <= (int)$p['alert_th']) {
                $statusTier = 'critical'; $tierText = '🚨 সংকটজনক (' . $daysLeft . ' দিন বাকি)'; $tierBadge = 'bg-rose-50 text-rose-700 border-rose-300 font-black';
            } elseif ($daysLeft <= 7) {
                $statusTier = 'warning'; $tierText = '⚠️ সীমিত (' . $daysLeft . ' দিন বাকি)'; $tierBadge = 'bg-amber-50 text-amber-700 border-amber-200 font-bold';
            } else {
                $statusTier = 'healthy'; $tierText = '✓ পর্যাপ্ত (' . ($daysLeft === 99 ? 'পর্যাপ্ত' : $daysLeft . ' দিন') . ')'; $tierBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            }
            if ($tier !== 'all' && $statusTier !== $tier) continue;

            $stStmt = $pdo->prepare("SELECT w.name, w.code, ws.stock_qty FROM warehouses w LEFT JOIN warehouse_stocks ws ON ws.warehouse_id = w.id AND ws.product_id = ? WHERE {$tcW} ORDER BY w.id ASC");
            $stStmt->execute([(int)$p['id']]);
            $whAllocations = $stStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $reorderQty = max(20, (int)ceil($velocity * 30));

            $p['stock_qty'] = $stock; $p['daily_velocity'] = $velocity; $p['days_left'] = $daysLeft;
            $p['tier'] = $statusTier; $p['tier_text'] = $tierText; $p['tier_badge'] = $tierBadge;
            $p['wh_allocations'] = $whAllocations; $p['reorder_qty'] = $reorderQty;
            $p['supplier_pitch'] = self::buildSupplierPoText((string)$p['name'], (string)$p['sku'], $stock, $reorderQty, $t);
            $radar[] = $p;
        }
        return $radar;
    }

    public static function createTransfer(PDO $pdo, int $fromWh, int $toWh, int $productId, int $qty, string $notes, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        if ($fromWh === $toWh || $productId <= 0 || $qty <= 0) return ['success' => false, 'message' => 'সঠিক উৎস, গন্তব্য এবং পরিমাণ নির্বাচন করুন।'];

        $tcW = self::getTenantClause('', $t);
        if ((int)$pdo->query("SELECT COUNT(*) FROM warehouses WHERE id IN ({$fromWh}, {$toWh}) AND {$tcW}")->fetchColumn() < 2) {
            return ['success' => false, 'message' => 'নির্বাচিত গোডাউন অনুমোদিত নয় বা অন্য স্টোরের আওতাধীন।'];
        }

        $chk = $pdo->prepare("SELECT stock_qty FROM `warehouse_stocks` WHERE `warehouse_id` = ? AND `product_id` = ?");
        $chk->execute([$fromWh, $productId]);
        if ((int)$chk->fetchColumn() < $qty) {
            $stockCol = (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'products', 'stock')) ? 'stock' : 'stock_quantity';
            if ((int)$pdo->query("SELECT {$stockCol} FROM `products` WHERE id = {$productId} AND " . self::getTenantClause('', $t))->fetchColumn() < $qty) {
                return ['success' => false, 'message' => "উৎস গোডাউনে পর্যাপ্ত স্টক নেই।"];
            }
        }

        $pdo->prepare("INSERT INTO `warehouse_stocks` (`warehouse_id`, `product_id`, `stock_qty`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `stock_qty` = GREATEST(0, `stock_qty` - ?)")->execute([$fromWh, $productId, 0, $qty]);
        $trNo = 'TR-' . strtoupper(dechex(time())) . rand(10, 99);
        $pdo->prepare("INSERT INTO `warehouse_transfers` (`tenant_id`, `transfer_no`, `from_warehouse_id`, `to_warehouse_id`, `product_id`, `quantity`, `status`, `notes`) VALUES (?, ?, ?, ?, ?, ?, 'in_transit', ?)")
            ->execute([$t, $trNo, $fromWh, $toWh, $productId, $qty, $notes]);
        return ['success' => true, 'transfer_no' => $trNo, 'message' => 'স্টক সফলভাবে ট্রানজিটে পাঠানো হয়েছে!'];
    }

    public static function completeTransfer(PDO $pdo, int $transferId, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tcT = self::getTenantClause('', self::resolveTenantId($tenantId));
        $stmt = $pdo->prepare("SELECT * FROM `warehouse_transfers` WHERE id = ? AND {$tcT} AND status = 'in_transit' LIMIT 1");
        $stmt->execute([$transferId]);
        $tr = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tr) return false;

        $pdo->prepare("INSERT INTO `warehouse_stocks` (`warehouse_id`, `product_id`, `stock_qty`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `stock_qty` = `stock_qty` + ?")->execute([(int)$tr['to_warehouse_id'], (int)$tr['product_id'], (int)$tr['quantity'], (int)$tr['quantity']]);
        return $pdo->prepare("UPDATE `warehouse_transfers` SET `status` = 'completed', `completed_at` = NOW() WHERE id = ? AND {$tcT}")->execute([$transferId]);
    }

    public static function getTransfers(PDO $pdo, int $limit = 20, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tcT = self::getTenantClause('t', self::resolveTenantId($tenantId));
        return $pdo->query("SELECT t.*, p.name as product_name, w1.name as from_wh_name, w2.name as to_wh_name FROM `warehouse_transfers` t JOIN `products` p ON p.id = t.product_id JOIN `warehouses` w1 ON w1.id = t.from_warehouse_id JOIN `warehouses` w2 ON w2.id = t.to_warehouse_id WHERE {$tcT} ORDER BY t.id DESC LIMIT " . (int)$limit)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getMetrics(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tc = self::getTenantClause('', $t);
        $totalWh = (int)$pdo->query("SELECT COUNT(*) FROM `warehouses` WHERE `status` = 'active' AND {$tc}")->fetchColumn();
        $inTransit = (int)$pdo->query("SELECT COUNT(*) FROM `warehouse_transfers` WHERE `status` = 'in_transit' AND {$tc}")->fetchColumn();
        
        $radar = self::getStockRadar($pdo, 'all', '', $t);
        $critical = 0; $totalVal = 0.0;
        foreach ($radar as $r) {
            if ($r['tier'] === 'critical') $critical++;
            $totalVal += ((float)$r['buying_price'] > 0 ? (float)$r['buying_price'] : ((float)$r['price'] * 0.5)) * (int)$r['stock_qty'];
        }
        return ['total_warehouses' => $totalWh, 'critical_skus' => $critical, 'in_transit_count' => $inTransit, 'stock_valuation' => $totalVal];
    }

    private static function buildSupplierPoText(string $name, string $sku, int $currStock, int $reorderQty, int $tenantId = 1): string
    {
        $brandName = (function_exists('baby_katha_general_settings')) ? trim((string)(baby_katha_general_settings($tenantId)['site_name'] ?? 'KhajuraBazar')) : 'KhajuraBazar';
        return "সম্মানিত সাপ্লায়ার মহোদয়,\n\n{$brandName} ওয়্যারহাউস থেকে জরুরি পারচেজ রিকোয়েস্ট:\n📦 পণ্য: {$name}\n🏷️ SKU: {$sku}\n📊 বর্তমান গোডাউন স্টক: {$currStock} পিস (সংকটজনক)\n🚚 প্রস্তাবিত রিকোয়ার্ড রিঅর্ডার: {$reorderQty} পিস\n\nঅনুগ্রহ করে চালানের ডেলিভারি তারিখ ও আপডেট জানিয়ে রিপ্লাই দিন। ধন্যবাদ!";
    }
}
