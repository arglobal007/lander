<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Branch Inventory & Stock Collision Guard Service
 * Manages branch inventory quotas, restock requests, and prevents multi-branch overselling.
 * Strictly < 260 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class BranchInventoryService
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        if ($pdo->inTransaction()) return;
        self::$schemaEnsured = true;

        try {
            // 1. Ensure business_branches has warehouse_id
            $cols = $pdo->query("SHOW COLUMNS FROM `business_branches`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('warehouse_id', $cols, true)) {
                $pdo->exec("ALTER TABLE `business_branches` ADD COLUMN `warehouse_id` INT UNSIGNED NULL AFTER `pathao_store_id`");
            }

            // 2. Branch Stock Allocations Table (Regional quota & sold tracking)
            $pdo->exec("CREATE TABLE IF NOT EXISTS `branch_stock_allocations` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `branch_id` INT NOT NULL,
                `product_id` INT NOT NULL,
                `allocated_qty` INT NOT NULL DEFAULT 0,
                `sold_qty` INT NOT NULL DEFAULT 0,
                `alert_threshold` INT NOT NULL DEFAULT 5,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uk_branch_prod` (`branch_id`, `product_id`),
                INDEX `idx_branch` (`branch_id`),
                INDEX `idx_prod` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            // 3. Branch Stock Transfer & Restock Requests Table
            $pdo->exec("CREATE TABLE IF NOT EXISTS `branch_stock_transfer_requests` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `request_no` VARCHAR(50) NOT NULL UNIQUE,
                `branch_id` INT NOT NULL,
                `partner_employee_id` INT NOT NULL,
                `product_id` INT NOT NULL,
                `requested_qty` INT NOT NULL DEFAULT 10,
                `status` ENUM('pending', 'approved', 'rejected', 'dispatched') NOT NULL DEFAULT 'pending',
                `notes` VARCHAR(255) NULL,
                `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approved_at` DATETIME NULL,
                INDEX `idx_tenant_status` (`tenant_id`, `status`),
                INDEX `idx_bstr_branch` (`branch_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('[BranchInventoryService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getBranchInventory(PDO $pdo, int $branchId, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        $tCond = ($tenantId === 1) ? "(p.tenant_id = 1 OR p.tenant_id IS NULL OR p.tenant_id = 0)" : "p.tenant_id = {$tenantId}";

        $sql = "SELECT 
                    p.id as product_id,
                    p.name as product_name,
                    p.sku,
                    p.price,
                    COALESCE(p.stock_quantity, 0) as central_stock,
                    COALESCE(bsa.allocated_qty, 0) as allocated_qty,
                    COALESCE(bsa.sold_qty, 0) as sold_qty,
                    GREATEST(0, COALESCE(bsa.allocated_qty, 0) - COALESCE(bsa.sold_qty, 0)) as available_quota,
                    GREATEST(0, COALESCE(bsa.allocated_qty, 0) - COALESCE(bsa.sold_qty, 0)) as available_qty,
                    COALESCE(bsa.alert_threshold, 5) as alert_threshold,
                    CASE 
                        WHEN COALESCE(bsa.allocated_qty, 0) > 0 AND (COALESCE(bsa.allocated_qty, 0) - COALESCE(bsa.sold_qty, 0)) <= COALESCE(bsa.alert_threshold, 5) THEN 1 
                        ELSE 0 
                    END as is_low_stock
                FROM `products` p
                LEFT JOIN `branch_stock_allocations` bsa ON bsa.product_id = p.id AND bsa.branch_id = ?
                WHERE {$tCond} AND (p.status = 'Published' OR p.status = 'active' OR p.status IS NULL) AND p.deleted_at IS NULL
                ORDER BY is_low_stock DESC, allocated_qty DESC, p.id ASC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$branchId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[BranchInventoryService::getBranchInventory] ' . $e->getMessage());
            return [];
        }
    }

    public static function allocateStock(PDO $pdo, int $branchId, int $productId, int $qty, ?string $notes = null, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        if ($qty <= 0) return ['success' => false, 'message' => 'কোটা সংখ্যা ধনাত্মক হতে হবে।'];

        try {
            $stmt = $pdo->prepare("INSERT INTO `branch_stock_allocations` 
                (tenant_id, branch_id, product_id, allocated_qty, sold_qty, alert_threshold)
                VALUES (?, ?, ?, ?, 0, 5)
                ON DUPLICATE KEY UPDATE allocated_qty = allocated_qty + VALUES(allocated_qty)");
            $stmt->execute([$tenantId, $branchId, $productId, $qty]);

            // Log Inward Movement for Daily Radar
            try {
                require_once __DIR__ . '/branch_daily_stock_radar_service.php';
                BranchDailyStockRadarService::logInwardStock($pdo, $branchId, $productId, $qty, 'ALLOCATION', (string)($notes ?? 'Direct quota allocation'), $tenantId);
            } catch (Throwable) {}

            return ['success' => true, 'message' => "✓ সফলভাবে {$qty} পিস স্টক ব্রাঞ্চ কোটায় বরাদ্দ করা হয়েছে!"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'স্টক বরাদ্দ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function deductBranchSaleStock(PDO $pdo, int $branchId, int $productId, int $qty): array
    {
        self::ensureSchema($pdo);
        if ($qty <= 0) return ['success' => false, 'message' => 'কোয়ান্টিটি ধনাত্মক হতে হবে।'];

        try {
            $stmt = $pdo->prepare("SELECT allocated_qty, sold_qty FROM `branch_stock_allocations` WHERE branch_id = ? AND product_id = ?");
            $stmt->execute([$branchId, $productId]);
            $alloc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$alloc) {
                return ['success' => false, 'message' => 'এই ব্রাঞ্চে এই পণ্যের কোনো স্টক কোটা বরাদ্দ নেই।'];
            }

            $available = (int)$alloc['allocated_qty'] - (int)$alloc['sold_qty'];
            if ($available < $qty) {
                return [
                    'success' => false,
                    'message' => "স্টক সংঘর্ষ (Collision Guard): ব্রাঞ্চে অবশিষ্ট স্টক মাত্র {$available} পিস, অথচ {$qty} পিস চাওয়া হয়েছে!"
                ];
            }

            $upd = $pdo->prepare("UPDATE `branch_stock_allocations` SET sold_qty = sold_qty + ? WHERE branch_id = ? AND product_id = ? AND (allocated_qty - sold_qty) >= ?");
            $upd->execute([$qty, $branchId, $productId, $qty]);
            if ($upd->rowCount() === 0) {
                return ['success' => false, 'message' => 'স্টক সংঘর্ষ রোধ: একই সময়ে অন্য অর্ডার দ্বারা কোটা নিঃশেষিত হয়েছে।'];
            }

            return ['success' => true, 'message' => "✓ {$qty} পিস ব্রাঞ্চ স্টক সফলভাবে সমন্বয় হয়েছে।"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'স্টক কর্তন ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function restoreBranchSaleStock(PDO $pdo, int $branchId, int $productId, int $qty): array
    {
        self::ensureSchema($pdo);
        if ($qty <= 0) return ['success' => false, 'message' => 'কোয়ান্টিটি ধনাত্মক হতে হবে।'];

        try {
            $upd = $pdo->prepare("UPDATE `branch_stock_allocations` SET sold_qty = GREATEST(0, sold_qty - ?) WHERE branch_id = ? AND product_id = ?");
            $upd->execute([$qty, $branchId, $productId]);
            return ['success' => true, 'message' => "✓ {$qty} পিস স্টক সফলভাবে ব্রাঞ্চ কোটায় ফেরত এসেছে।"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'স্টক ফেরত ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function requestStockTransfer(PDO $pdo, int $partnerEmployeeId, int $branchId, int $productId, int $qty, ?string $notes = null, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        if ($qty <= 0) return ['success' => false, 'message' => 'অনুরোধকৃত স্টক সংখ্যা শূন্যের বেশি হতে হবে।'];

        $reqNo = 'TRQ-' . date('ymd') . '-' . rand(1000, 9999);
        try {
            $stmt = $pdo->prepare("INSERT INTO `branch_stock_transfer_requests` 
                (tenant_id, request_no, branch_id, partner_employee_id, product_id, requested_qty, status, notes, requested_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())");
            $stmt->execute([$tenantId, $reqNo, $branchId, $partnerEmployeeId, $productId, $qty, $notes]);

            return [
                'success' => true,
                'request_no' => $reqNo,
                'message' => "✓ রিস্টক আবেদন সফলভাবে জমা হয়েছে (আবেদন নং: {$reqNo})"
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'আবেদন ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function approveStockTransfer(PDO $pdo, int $requestId, int $adminEmployeeId = 1): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `branch_stock_transfer_requests` WHERE id = ? AND status = 'pending' LIMIT 1");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$req) {
            return ['success' => false, 'message' => 'পেন্ডিং রিস্টক আবেদন পাওয়া যায়নি।'];
        }

        $branchId = (int)$req['branch_id'];
        $prodId   = (int)$req['product_id'];
        $qty      = (int)$req['requested_qty'];
        $tid      = (int)$req['tenant_id'];

        $pdo->beginTransaction();
        try {
            // Allocate to branch stock
            self::allocateStock($pdo, $branchId, $prodId, $qty, 'Approved restock request ' . $req['request_no'], $tid);

            // Mark request approved
            $upd = $pdo->prepare("UPDATE `branch_stock_transfer_requests` SET status = 'approved', approved_at = NOW() WHERE id = ?");
            $upd->execute([$requestId]);

            $pdo->commit();
            return ['success' => true, 'message' => "✓ রিস্টক আবেদন ({$req['request_no']}) অনুমোদিত ও স্টক যুক্ত হয়েছে!"];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return ['success' => false, 'message' => 'অনুমোদন ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function getPendingTransferRequests(PDO $pdo, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        $tCond = ($tenantId === 1) ? "(r.tenant_id = 1 OR r.tenant_id IS NULL OR r.tenant_id = 0)" : "r.tenant_id = {$tenantId}";

        $sql = "SELECT 
                    r.id, r.request_no, r.branch_id, r.partner_employee_id, r.product_id, r.requested_qty, r.notes, r.requested_at,
                    b.branch_name, b.district_name,
                    p.name as partner_name, p.phone as partner_phone,
                    pr.name as product_name, pr.sku, pr.stock_quantity as central_stock
                FROM `branch_stock_transfer_requests` r
                JOIN `business_branches` b ON b.id = r.branch_id
                LEFT JOIN `employees` p ON p.id = r.partner_employee_id
                JOIN `products` pr ON pr.id = r.product_id
                WHERE {$tCond} AND r.status = 'pending'
                ORDER BY r.id DESC LIMIT 50";

        try {
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getLowStockAlertCount(PDO $pdo, int $branchId): int
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `branch_stock_allocations` 
                                   WHERE branch_id = ? AND allocated_qty > 0 AND (allocated_qty - sold_qty) <= alert_threshold");
            $stmt->execute([$branchId]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}
