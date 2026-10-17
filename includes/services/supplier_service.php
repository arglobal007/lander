<?php
declare(strict_types=1);

/**
 * KhajuraBazar Enterprise Supplier & Procurement Service Layer
 * 
 * @version 2.1.0 (SemVer 2.0.0)
 * Line limit: < 200 lines (Strict Global Rule 3)
 */

class SupplierService
{
    private static bool $bootstrapped = false;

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
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `suppliers` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `name` VARCHAR(150) NOT NULL,
                `phone` VARCHAR(30) NOT NULL,
                `company_name` VARCHAR(150) NULL,
                `address` VARCHAR(255) NULL,
                `notes` TEXT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant` (`tenant_id`),
                INDEX `idx_phone` (`phone`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `suppliers` LIKE 'tenant_id'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `suppliers` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
                }
            } catch (Throwable $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS `purchase_orders` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `supplier_id` INT UNSIGNED NOT NULL,
                `product_id` INT UNSIGNED NULL,
                `product_name` VARCHAR(255) NOT NULL,
                `quantity` INT NOT NULL DEFAULT 1,
                `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `payment_status` ENUM('paid', 'due', 'partial') NOT NULL DEFAULT 'paid',
                `purchase_date` DATE NOT NULL,
                `notes` VARCHAR(255) NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant` (`tenant_id`),
                INDEX `idx_supp` (`supplier_id`),
                INDEX `idx_prod` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `purchase_orders` LIKE 'tenant_id'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `purchase_orders` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('[SupplierService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getKpis(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcS = self::getTenantClause('', $t);
        $tcPo = self::getTenantClause('', $t);

        $totalSuppliers = (int)$pdo->query("SELECT COUNT(*) FROM `suppliers` WHERE {$tcS}")->fetchColumn();
        $totalPOs = (int)$pdo->query("SELECT COUNT(*) FROM `purchase_orders` WHERE {$tcPo}")->fetchColumn();
        $totalSpent = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `purchase_orders` WHERE {$tcPo}")->fetchColumn();

        return [
            'total_suppliers' => $totalSuppliers,
            'total_pos' => $totalPOs,
            'total_spent' => $totalSpent,
        ];
    }

    public static function getSuppliers(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcS = self::getTenantClause('s', $t);
        $tcPo = self::getTenantClause('po', $t);

        $sql = "SELECT s.*, 
                (SELECT COUNT(*) FROM purchase_orders po WHERE po.supplier_id = s.id AND {$tcPo}) as orders_count, 
                (SELECT COALESCE(SUM(total_amount), 0) FROM purchase_orders po WHERE po.supplier_id = s.id AND {$tcPo}) as total_bought 
                FROM suppliers s 
                WHERE {$tcS} 
                ORDER BY s.id DESC";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getRecentPurchases(PDO $pdo, int $limit = 50, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcPo = self::getTenantClause('po', $t);
        $limit = max(1, min(100, $limit));

        $stmt = $pdo->prepare("SELECT po.*, s.name as supplier_name, s.phone as supplier_phone 
                               FROM purchase_orders po 
                               LEFT JOIN suppliers s ON s.id = po.supplier_id 
                               WHERE {$tcPo}
                               ORDER BY po.id DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function addSupplier(PDO $pdo, string $name, string $phone, string $company = '', string $address = '', string $notes = '', ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $stmt = $pdo->prepare("INSERT INTO suppliers (tenant_id, name, phone, company_name, address, notes) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$t, $name, $phone, $company, $address, $notes]);
    }

    public static function deleteSupplier(PDO $pdo, int $id, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $tcS = self::getTenantClause('', $t);
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ? AND {$tcS}");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public static function recordPurchase(PDO $pdo, int $supId, int $prodId, string $prodName, int $qty, float $unitCost, string $payStatus, string $pDate, string $notes = '', ?int $tenantId = null): int|bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $totalAmount = $qty * $unitCost;
        $stmt = $pdo->prepare("INSERT INTO purchase_orders (tenant_id, supplier_id, product_id, product_name, quantity, unit_cost, total_amount, payment_status, purchase_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ok = $stmt->execute([$t, $supId, $prodId > 0 ? $prodId : null, $prodName, $qty, $unitCost, $totalAmount, $payStatus, $pDate, $notes]);
        $poId = $ok ? (int)$pdo->lastInsertId() : 0;

        if ($ok && $prodId > 0) {
            $tcP = self::getTenantClause('', $t);
            try {
                $up = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, buying_price = ? WHERE id = ? AND {$tcP}");
                $up->execute([$qty, $unitCost, $prodId]);
            } catch (Throwable $e) {
                try {
                    $up = $pdo->prepare("UPDATE products SET stock = stock + ?, buying_price = ? WHERE id = ? AND {$tcP}");
                    $up->execute([$qty, $unitCost, $prodId]);
                } catch (Throwable $e2) {}
            }
        }
        return $poId > 0 ? $poId : $ok;
    }
}
