<?php
declare(strict_types=1);

/**
 * Bulk Order Import & Audit Service
 * Handles batch parsing, employee assignment, courier push, and audit logging.
 * Strictly Rule 3 Compliant (< 155 lines safe buffer)
 * 
 * @version 3.376.0
 */

require_once __DIR__ . '/order_parser_service.php';
require_once __DIR__ . '/trash_service.php';
require_once __DIR__ . '/courier_dispatch_service.php';
require_once __DIR__ . '/bulk_order_importer.php';

class BulkOrderService
{
    public static function ensureSchema(PDO $pdo): void
    {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS bulk_import_logs (id INT AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, batch_code VARCHAR(32) NOT NULL, actor_type VARCHAR(20) NOT NULL DEFAULT 'admin', actor_id INT NOT NULL DEFAULT 0, actor_name VARCHAR(100) NOT NULL DEFAULT '', total_rows INT NOT NULL DEFAULT 0, created_count INT NOT NULL DEFAULT 0, skipped_count INT NOT NULL DEFAULT 0, failed_count INT NOT NULL DEFAULT 0, source_landing_page_id INT NULL, source_label VARCHAR(120) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_tenant (tenant_id), INDEX idx_batch (batch_code), INDEX idx_actor (actor_type, actor_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (!baby_katha_table_has_column($pdo, 'bulk_import_logs', 'tenant_id')) {
                $pdo->exec("ALTER TABLE bulk_import_logs ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_tenant (tenant_id)");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'assigned_employee_id')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN assigned_employee_id INT NULL DEFAULT NULL");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'fb_page_id')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN fb_page_id VARCHAR(100) NULL DEFAULT NULL AFTER assigned_employee_id");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'fb_page_name')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN fb_page_name VARCHAR(191) NULL DEFAULT NULL AFTER fb_page_id");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'is_recall')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN is_recall TINYINT(1) NOT NULL DEFAULT 0 AFTER fb_page_name, ADD INDEX idx_orders_recall (is_recall)");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'order_source_type')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN order_source_type VARCHAR(32) NOT NULL DEFAULT 'regular' AFTER is_recall, ADD INDEX idx_orders_source_type (order_source_type)");
            }
            if (!baby_katha_table_has_column($pdo, 'orders', 'courier_store_id')) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN courier_store_id INT NULL DEFAULT NULL AFTER courier_provider, ADD INDEX idx_orders_courier_store (courier_store_id)");
            }
            $pdo->exec("ALTER TABLE orders MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'new'");
            $pdo->exec("CREATE TABLE IF NOT EXISTS order_notes (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, admin_id INT, note TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        } catch (Throwable) {}
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function resolveActiveTenant(PDO $pdo, ?int $employeeId = null, ?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if ($employeeId !== null && $employeeId > 0) {
            try {
                $tStmt = $pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
                $tStmt->execute([$employeeId]);
                $tid = (int)$tStmt->fetchColumn();
                if ($tid > 0) return $tid;
            } catch (Throwable) {}
        }
        return function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    }

    public static function getOptions(PDO $pdo, ?int $employeeId = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $products = []; $landingPages = []; $employees = []; $fbPages = []; $branches = [];
        $activeTenantId = self::resolveActiveTenant($pdo, $employeeId, $tenantId);
        $tCond = self::getTenantClause('', $activeTenantId);

        try {
            $hasImg = baby_katha_table_has_column($pdo, 'products', 'image_url');
            $hasStock = baby_katha_table_has_column($pdo, 'products', 'stock_quantity');
            $hasSku = baby_katha_table_has_column($pdo, 'products', 'sku');
            $imgCol = $hasImg ? "COALESCE(image_url, '') AS image_url" : "'' AS image_url";
            $stockCol = $hasStock ? "COALESCE(stock_quantity, 0) AS stock" : "0 AS stock";
            $skuCol = $hasSku ? "COALESCE(sku, '') AS sku" : "'' AS sku";

            $stmt = $pdo->query("SELECT id, name, price, {$imgCol}, {$stockCol}, {$skuCol} FROM products WHERE {$tCond} AND deleted_at IS NULL AND status = 'Published' ORDER BY name ASC LIMIT 250");
            $products = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            if ($employeeId !== null && $employeeId > 0) {
                require_once dirname(__DIR__, 2) . '/admin/includes/services/orders/order_filter_helper.php';
                $landingPages = lander_orders_collect_landing_pages($pdo, $activeTenantId, $employeeId);
                if (empty($landingPages)) {
                    $landingPages = [['id' => 0, 'title' => 'সরাসরি ম্যানুয়াল অর্ডার (Direct Store)', 'filename' => 'bulk_wizard']];
                }
            } else {
                $landingPages = $pdo->query("SELECT id, COALESCE(NULLIF(title, ''), filename) AS title, filename FROM landing_pages WHERE {$tCond} ORDER BY id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                if (empty($landingPages)) $landingPages[] = ['id' => 0, 'title' => 'সরাসরি ম্যানুয়াল অর্ডার', 'filename' => 'bulk_wizard'];
            }

            if ($employeeId !== null && $employeeId > 0) {
                $empRow = $pdo->query("SELECT id, name, is_partner, parent_employee_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                $subStaff = [];
                try {
                    $stSub = $pdo->prepare("SELECT id, name FROM employees WHERE parent_employee_id = ? AND is_active = 1 ORDER BY name ASC");
                    $stSub->execute([$employeeId]);
                    $subStaff = $stSub->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable) {}
                $curName = (string)($empRow['name'] ?? 'Staff');
                $employees = array_merge([['id' => $employeeId, 'name' => $curName]], $subStaff);
            } else {
                $stmtEmp = $pdo->query("SELECT id, name FROM employees WHERE {$tCond} AND is_active = 1 ORDER BY name ASC");
                $employees = $stmtEmp ? ($stmtEmp->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            }

            require_once __DIR__ . '/manual_order_service.php';
            $fbPages = ManualOrderService::getFbPages($pdo, $activeTenantId, $employeeId);
            $branches = ManualOrderService::getBranches($pdo, $activeTenantId, $employeeId);
        } catch (Throwable) {}

        return ['products' => $products, 'landing_pages' => $landingPages, 'employees' => $employees, 'fb_pages' => $fbPages, 'branches' => $branches, 'active_tenant_id' => $activeTenantId];
    }

    public static function parseAndEnrich(PDO $pdo, string $rawText, ?int $defaultProductId = null, ?int $employeeId = null, ?int $tenantId = null): array
    {
        $opts = self::getOptions($pdo, $employeeId, $tenantId);
        $products = $opts['products'];
        $blocks = OrderParserService::splitPasteRecords($rawText);
        $rows = []; $phones = []; $seenInBatch = [];

        foreach ($blocks as $idx => $block) {
            $parsed = OrderParserService::parseSingleBlock($block, $products, $defaultProductId);
            $parsed['row_index'] = $idx + 1;
            $ph = $parsed['customer_phone'];
            $parsed['in_batch_dup'] = false;
            if ($ph !== '') {
                if (isset($seenInBatch[$ph])) $parsed['in_batch_dup'] = true;
                $seenInBatch[$ph] = true;
                $phones[] = $ph;
            }
            $parsed['existing_dup'] = null;
            $rows[] = $parsed;
        }

        $uniquePhones = array_values(array_unique(array_filter($phones)));
        $existingMap = [];
        if (!empty($uniquePhones)) {
            try {
                $activeTenantId = self::resolveActiveTenant($pdo, $employeeId, $tenantId);
                $tCond = self::getTenantClause('', $activeTenantId);
                $del = TrashService::hasDeletedAtColumn($pdo) ? ' AND deleted_at IS NULL ' : '';
                $phSql = implode(',', array_fill(0, count($uniquePhones), '?'));
                $stmt = $pdo->prepare("SELECT customer_phone, COUNT(*) AS cnt, MAX(order_number) AS last_order_number, MAX(status) AS last_status, MAX(order_date) AS last_date FROM orders WHERE customer_phone IN ($phSql) AND {$tCond} {$del} GROUP BY customer_phone");
                $stmt->execute($uniquePhones);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $existingMap[$r['customer_phone']] = ['count' => (int)$r['cnt'], 'order_number' => (string)$r['last_order_number'], 'status' => (string)$r['last_status'], 'order_date' => (string)$r['last_date']];
                }
            } catch (Throwable) {}
        }

        foreach ($rows as &$r) {
            $ph = $r['customer_phone'];
            if ($ph !== '' && isset($existingMap[$ph])) $r['existing_dup'] = $existingMap[$ph];
        }
        unset($r);

        return ['rows' => $rows, 'options' => $opts];
    }

    public static function importBatch(PDO $pdo, array $rows, array $batchMeta = [], array $actor = []): array
    {
        return BulkOrderImporter::importBatch($pdo, $rows, $batchMeta, $actor);
    }

    public static function getHistory(PDO $pdo, ?int $employeeId = null, int $limit = 15, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveActiveTenant($pdo, $employeeId, $tenantId));
        try {
            $stmt = ($employeeId !== null && $employeeId > 0)
                ? $pdo->prepare("SELECT * FROM bulk_import_logs WHERE actor_type = 'employee' AND actor_id = ? AND {$tCond} ORDER BY id DESC LIMIT " . (int)$limit)
                : $pdo->query("SELECT * FROM bulk_import_logs WHERE {$tCond} ORDER BY id DESC LIMIT " . (int)$limit);
            if ($employeeId !== null && $employeeId > 0) $stmt->execute([$employeeId]);
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable) { return []; }
    }
}
