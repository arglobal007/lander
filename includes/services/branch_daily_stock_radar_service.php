<?php
declare(strict_types=1);

/**
 * Enterprise Branch Daily Stock & Push Radar Service
 * Tracks daily inward pieces, dispatched courier pieces, and piece shortages.
 * Strictly < 260 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class BranchDailyStockRadarService
{
    private static bool $schemaChecked = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) return;
        self::$schemaChecked = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `branch_stock_logs` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `branch_id` INT NOT NULL,
                `product_id` INT NOT NULL,
                `type` ENUM('inward', 'pushed', 'return', 'adjustment') NOT NULL,
                `quantity` INT NOT NULL,
                `balance_after` INT NOT NULL DEFAULT 0,
                `reference_no` VARCHAR(100) NULL,
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_bsl_branch_date` (`branch_id`, `created_at`),
                INDEX `idx_bsl_type` (`type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('[BranchDailyStockRadarService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function logInwardStock(
        PDO $pdo,
        int $branchId,
        int $productId,
        int $qty,
        string $ref = '',
        string $notes = '',
        int $tenantId = 1
    ): void {
        self::ensureSchema($pdo);
        if ($qty <= 0) return;

        try {
            $balStmt = $pdo->prepare("SELECT GREATEST(0, allocated_qty - sold_qty) FROM `branch_stock_allocations` WHERE branch_id = ? AND product_id = ? LIMIT 1");
            $balStmt->execute([$branchId, $productId]);
            $currentBal = (int)$balStmt->fetchColumn();

            $stmt = $pdo->prepare("INSERT INTO `branch_stock_logs` 
                (tenant_id, branch_id, product_id, type, quantity, balance_after, reference_no, notes, created_at)
                VALUES (?, ?, ?, 'inward', ?, ?, ?, ?, NOW())");
            $stmt->execute([$tenantId, $branchId, $productId, $qty, $currentBal + $qty, $ref, $notes]);
        } catch (Throwable $e) {
            error_log('[BranchDailyStockRadarService::logInwardStock] ' . $e->getMessage());
        }
    }

    public static function getDailyRadar(
        PDO $pdo,
        int $branchId,
        ?int $storeId = null,
        ?string $date = null,
        int $tenantId = 1
    ): array {
        self::ensureSchema($pdo);
        if ($date === null || trim($date) === '') {
            $date = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        }

        // 1. Inward Pieces Today (Logged inwards + Approved restock requests in Asia/Dhaka +06:00)
        $inwardPieces = 0;
        try {
            $stmtIn = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM `branch_stock_logs` 
                                     WHERE branch_id = ? AND type = 'inward' AND DATE(CONVERT_TZ(created_at, '+00:00', '+06:00')) = ?");
            $stmtIn->execute([$branchId, $date]);
            $inwardPieces = (int)$stmtIn->fetchColumn();

            // Also check approved transfer requests if not logged in branch_stock_logs
            $stmtReq = $pdo->prepare("SELECT COALESCE(SUM(requested_qty), 0) FROM `branch_stock_transfer_requests` 
                                      WHERE branch_id = ? AND status = 'approved' AND DATE(CONVERT_TZ(approved_at, '+00:00', '+06:00')) = ?");
            $stmtReq->execute([$branchId, $date]);
            $reqInward = (int)$stmtReq->fetchColumn();
            if ($reqInward > $inwardPieces) {
                $inwardPieces = $reqInward;
            }
        } catch (Throwable) {}

        $tenantClause = ($tenantId <= 1) ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)" : ("o.tenant_id = " . (int)$tenantId);

        // 2. Courier Pushed Pieces (Dispatched today for this branch)
        $pushedItems = [];
        $totalPushedPieces = 0;
        $totalPushedOrders = 0;
        try {
            $storeCond = ($storeId !== null && $storeId > 0) ? " OR o.courier_store_id = ?" : "";
            $sqlPush = "SELECT 
                            COALESCE(p.id, oi.product_id, 0) as product_id,
                            MAX(COALESCE(p.name, oi.product_name, 'Unknown Item')) as product_name,
                            MAX(COALESCE(p.sku, 'NO-SKU')) as sku,
                            COUNT(DISTINCT o.id) as orders_count,
                            COALESCE(SUM(oi.quantity), 0) as pieces_count
                        FROM `orders` o
                        JOIN `order_items` oi ON oi.order_id = o.id
                        LEFT JOIN `products` p ON p.id = oi.product_id
                        WHERE {$tenantClause}
                          AND (o.branch_id = ?{$storeCond})
                          AND o.status IN ('courier', 'in_transit', 'delivered')
                          AND DATE(CONVERT_TZ(COALESCE(o.dispatched_at, o.order_date), '+00:00', '+06:00')) = ?
                        GROUP BY COALESCE(p.id, oi.product_id, 0)
                        ORDER BY pieces_count DESC";

            $stmtPush = $pdo->prepare($sqlPush);
            $params = ($storeId !== null && $storeId > 0) ? [$branchId, $storeId, $date] : [$branchId, $date];
            $stmtPush->execute($params);
            $pushedItems = $stmtPush->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($pushedItems as $pi) {
                $totalPushedPieces += (int)$pi['pieces_count'];
                $totalPushedOrders += (int)$pi['orders_count'];
            }
        } catch (Throwable $e) {
            error_log('[BranchDailyStockRadarService::getDailyRadar push] ' . $e->getMessage());
        }

        // 3. Shortage Pieces (Pending order demand vs Current available stock)
        $shortageItems = [];
        $totalShortagePieces = 0;
        try {
            $storeCond = ($storeId !== null && $storeId > 0) ? " OR o.courier_store_id = ?" : "";
            $sqlDemand = "SELECT 
                            COALESCE(p.id, oi.product_id, 0) as product_id,
                            MAX(COALESCE(p.name, oi.product_name, 'Unknown Item')) as product_name,
                            MAX(COALESCE(p.sku, 'NO-SKU')) as sku,
                            MAX(COALESCE(p.stock_quantity, 0)) as central_stock,
                            MAX(COALESCE(bsa.allocated_qty, 0)) as allocated_qty,
                            MAX(COALESCE(bsa.sold_qty, 0)) as sold_qty,
                            COUNT(DISTINCT o.id) as pending_orders,
                            COALESCE(SUM(oi.quantity), 0) as required_pieces
                          FROM `orders` o
                          JOIN `order_items` oi ON oi.order_id = o.id
                          LEFT JOIN `products` p ON p.id = oi.product_id
                          LEFT JOIN `branch_stock_allocations` bsa ON bsa.product_id = p.id AND bsa.branch_id = ?
                          WHERE {$tenantClause}
                            AND (o.branch_id = ?{$storeCond})
                            AND o.status IN ('new', 'pending', 'processing', 'confirmed')
                          GROUP BY COALESCE(p.id, oi.product_id, 0)
                          ORDER BY required_pieces DESC";

            $stmtDemand = $pdo->prepare($sqlDemand);
            $demandParams = ($storeId !== null && $storeId > 0) ? [$branchId, $branchId, $storeId] : [$branchId, $branchId];
            $stmtDemand->execute($demandParams);
            $pendingDemand = $stmtDemand->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($pendingDemand as $d) {
                $alloc = (int)$d['allocated_qty'];
                $sold = (int)$d['sold_qty'];
                $availBranch = max(0, $alloc - $sold);
                $central = (int)$d['central_stock'];
                $effectiveStock = ($alloc > 0) ? $availBranch : $central;
                $reqPieces = (int)$d['required_pieces'];
                $deficit = max(0, $reqPieces - $effectiveStock);

                if ($deficit > 0 || $effectiveStock <= 5) {
                    $shortageItems[] = [
                        'product_id' => (int)$d['product_id'],
                        'product_name' => (string)$d['product_name'],
                        'sku' => (string)$d['sku'],
                        'pending_orders' => (int)$d['pending_orders'],
                        'required_pieces' => $reqPieces,
                        'effective_stock' => $effectiveStock,
                        'is_allocated' => ($alloc > 0),
                        'shortage_pieces' => $deficit,
                        'is_critical' => ($deficit > 0 || $effectiveStock === 0),
                    ];
                    $totalShortagePieces += $deficit;
                }
            }
        } catch (Throwable $e) {
            error_log('[BranchDailyStockRadarService::getDailyRadar shortage] ' . $e->getMessage());
        }

        // 4. Current Available Dedicated Stock
        $availablePieces = 0;
        try {
            $stmtAvail = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(0, allocated_qty - sold_qty)), 0) 
                                        FROM `branch_stock_allocations` WHERE branch_id = ?");
            $stmtAvail->execute([$branchId]);
            $availablePieces = (int)$stmtAvail->fetchColumn();
        } catch (Throwable) {}

        return [
            'target_date' => $date,
            'is_today' => ($date === (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d')),
            'inward_pieces' => $inwardPieces,
            'pushed_pieces' => $totalPushedPieces,
            'pushed_orders' => $totalPushedOrders,
            'shortage_pieces' => $totalShortagePieces,
            'shortage_count' => count($shortageItems),
            'available_pieces' => $availablePieces,
            'pushed_items' => $pushedItems,
            'shortage_items' => $shortageItems,
        ];
    }
}
