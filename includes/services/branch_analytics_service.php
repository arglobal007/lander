<?php
declare(strict_types=1);

/**
 * Enterprise Branch Analytics, P&L & Anti-Fraud Radar Service
 * Computes multi-store financial profitability, delivery quality, and catches operational fraud.
 * Strictly < 200 lines (FAANG modular architecture).
 */

require_once __DIR__ . '/branch_service.php';
require_once __DIR__ . '/branch_fraud_radar.php';

class BranchAnalyticsService
{
    /**
     * Compute P&L and delivery metrics for a specific branch or collection of linked IDs.
     */
    public static function getBranchPnlSummary(
        PDO $pdo,
        ?int $branchId = null,
        string $startDate = '',
        string $endDate = '',
        int $tenantId = 1,
        bool $isDefault = false,
        array $linkedIds = []
    ): array {
        BranchService::ensureSchema($pdo);
        
        $where = ["o.deleted_at IS NULL", "(o.is_duplicate = 0 OR o.is_duplicate IS NULL)"];
        $params = [];

        // Strict tenant isolation
        if ($tenantId === 1) {
            $where[] = "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
        } else {
            $where[] = "o.tenant_id = :tenant";
            $params['tenant'] = $tenantId;
        }

        if (empty($linkedIds) && $branchId !== null && $branchId > 0) {
            $linkedIds = [$branchId];
        }

        if (!empty($linkedIds)) {
            $cleanIds = array_map('intval', $linkedIds);
            $inList = implode(',', $cleanIds);
            if ($isDefault) {
                $where[] = "(o.branch_id IN ({$inList}) OR (o.branch_id IS NULL AND (e.branch_id IN ({$inList}) OR e.branch_id IS NULL)))";
            } else {
                $where[] = "(o.branch_id IN ({$inList}) OR (o.branch_id IS NULL AND e.branch_id IN ({$inList})))";
            }
        }

        if ($startDate !== '') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) >= :sdate";
            $params['sdate'] = $startDate;
        }
        if ($endDate !== '') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) <= :edate";
            $params['edate'] = $endDate;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT
                    COUNT(DISTINCT o.id) AS total_orders,
                    SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END) AS gross_revenue,
                    SUM(CASE WHEN LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery') THEN o.total_amount ELSE 0 END) AS in_transit_volume,
                    SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 60.0 ELSE 120.0 END) ELSE 0 END) AS delivery_fees_paid,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 50.0 ELSE 100.0 END) ELSE 0 END) AS return_logistics_loss,
                    SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) AS delivered_count,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN 1 ELSE 0 END) AS returned_count,
                    SUM(CASE WHEN LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery') THEN 1 ELSE 0 END) AS in_transit_count,
                    SUM(CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') THEN 1 ELSE 0 END) AS cancelled_count
                FROM orders o
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE {$whereSql}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $totalOrders = (int)($row['total_orders'] ?? 0);
            $grossRevenue = (float)($row['gross_revenue'] ?? 0);
            $deliveryFees = (float)($row['delivery_fees_paid'] ?? 0);
            $returnFees = (float)($row['return_logistics_loss'] ?? 0);
            $deliveredCount = (int)($row['delivered_count'] ?? 0);
            $returnedCount = (int)($row['returned_count'] ?? 0);
            $inTransitCount = (int)($row['in_transit_count'] ?? 0);
            $inTransitVolume = (float)($row['in_transit_volume'] ?? 0);

            // Real Product COGS from order_items + products.buying_price (bundle-aware, 50% fallback)
            $cogs = round($grossRevenue * 0.50, 2);
            try {
                $cogsSql = "SELECT SUM(CASE WHEN p.buying_price > 0 THEN (CASE WHEN (oi.quantity * p.buying_price) > (o.total_amount * 0.75) THEN p.buying_price ELSE (oi.quantity * p.buying_price) END) ELSE (oi.price_per_unit * 0.50) END)
                            FROM order_items oi
                            JOIN orders o ON o.id = oi.order_id
                            LEFT JOIN employees e ON e.id = o.assigned_employee_id
                            LEFT JOIN products p ON p.id = oi.product_id
                            WHERE LOWER(o.status) IN ('delivered', 'complete', 'completed') AND {$whereSql}";
                $cStmt = $pdo->prepare($cogsSql);
                $cStmt->execute($params);
                $realCogs = (float)($cStmt->fetchColumn() ?: 0.0);
                $noItemsSql = "SELECT SUM(o.total_amount * 0.50)
                               FROM orders o
                               LEFT JOIN employees e ON e.id = o.assigned_employee_id
                               LEFT JOIN order_items oi ON oi.order_id = o.id
                               WHERE LOWER(o.status) IN ('delivered', 'complete', 'completed') AND {$whereSql} AND oi.id IS NULL";
                $nStmt = $pdo->prepare($noItemsSql);
                $nStmt->execute($params);
                $realCogs += (float)($nStmt->fetchColumn() ?: 0.0);
                if ($realCogs > 0.0) {
                    $cogs = round($realCogs, 2);
                }
            } catch (Throwable) {}
            $adSpend = 0.0;
            $branchExpenses = 0.0;
            try {
                $adWhere = [($tenantId === 1 ? "(a.tenant_id = 1 OR a.tenant_id IS NULL OR a.tenant_id = 0)" : "a.tenant_id = :ad_tenant")];
                $adParams = $tenantId === 1 ? [] : ['ad_tenant' => $tenantId];
                if (!empty($linkedIds)) {
                    $inList = implode(',', array_map('intval', $linkedIds));
                    $adWhere[] = $isDefault ? "(e.branch_id IN ({$inList}) OR e.branch_id IS NULL)" : "e.branch_id IN ({$inList})";
                }
                if ($startDate !== '') { $adWhere[] = "a.spend_date >= :ad_sdate"; $adParams['ad_sdate'] = $startDate; }
                if ($endDate !== '') { $adWhere[] = "a.spend_date <= :ad_edate"; $adParams['ad_edate'] = $endDate; }
                $adStmt = $pdo->prepare("SELECT COALESCE(SUM(a.amount), 0) FROM ad_spend_entries a LEFT JOIN employees e ON e.id = a.employee_id WHERE " . implode(' AND ', $adWhere));
                $adStmt->execute($adParams);
                $adSpend = round((float)$adStmt->fetchColumn(), 2);
            } catch (Throwable) {}
            try {
                if (!empty($linkedIds)) {
                    $inList = implode(',', array_map('intval', $linkedIds));
                    $exWhere = ["branch_id IN ({$inList})"];
                    $exParams = [];
                    if ($startDate !== '') { $exWhere[] = "expense_date >= :ex_sdate"; $exParams['ex_sdate'] = $startDate; }
                    if ($endDate !== '') { $exWhere[] = "expense_date <= :ex_edate"; $exParams['ex_edate'] = $endDate; }
                    $exStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM branch_expenses WHERE " . implode(' AND ', $exWhere));
                    $exStmt->execute($exParams);
                    $branchExpenses = round((float)$exStmt->fetchColumn(), 2);
                }
            } catch (Throwable) {}

            $totalCosts = $cogs + $deliveryFees + $returnFees + $adSpend + $branchExpenses;
            $netProfit = $grossRevenue - $totalCosts;
            $profitMargin = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0.0;

            $dispatchedTotal = $deliveredCount + $returnedCount + $inTransitCount;
            $decidedTotal = $deliveredCount + $returnedCount;
            $successRate = $decidedTotal > 0 ? round(($deliveredCount / $decidedTotal) * 100, 1) : 0.0;
            $returnRate = $decidedTotal > 0 ? round(($returnedCount / $decidedTotal) * 100, 1) : 0.0;

            return [
                'total_orders'       => $totalOrders,
                'gross_revenue'      => $grossRevenue,
                'in_transit_volume'  => $inTransitVolume,
                'estimated_cogs'     => $cogs,
                'delivery_fees'      => $deliveryFees,
                'return_loss'        => $returnFees,
                'ad_spend'           => $adSpend,
                'branch_expenses'    => $branchExpenses,
                'total_costs'        => $totalCosts,
                'net_profit'         => $netProfit,
                'profit_margin'      => $profitMargin,
                'delivered_count'    => $deliveredCount,
                'returned_count'     => $returnedCount,
                'in_transit_count'   => $inTransitCount,
                'dispatched_total'   => $dispatchedTotal,
                'success_rate'       => $successRate,
                'return_rate'        => $returnRate,
            ];
        } catch (Throwable $e) {
            error_log('[BranchAnalyticsService::getBranchPnlSummary] ' . $e->getMessage());
            return [];
        }
    }

    public static function getSideBySideComparison(PDO $pdo, string $startDate = '', string $endDate = '', int $tenantId = 1): array
    {
        $branches = BranchService::getAllBranches($pdo, $tenantId);
        $stActive = $pdo->prepare("SELECT id, tenant_id, branch_name, branch_code, pathao_store_id FROM business_branches WHERE tenant_id = ? AND is_active = 1");
        $stActive->execute([$tenantId]);
        $allActive = $stActive->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
        $storeMap = [];
        foreach ($allActive as $ab) {
            $key = !empty($ab['pathao_store_id']) ? 'store_' . $ab['pathao_store_id'] : strtolower(trim((string)$ab['branch_code']));
            $storeMap[$key][] = (int)$ab['id'];
        }

        $cards = [];
        foreach ($branches as $b) {
            $key = !empty($b['pathao_store_id']) ? 'store_' . $b['pathao_store_id'] : strtolower(trim((string)$b['branch_code']));
            $linkedIds = $storeMap[$key] ?? [(int)$b['id']];
            $isDefault = !empty($b['is_default']) || stripos($b['branch_code'], 'jashore') !== false;

            $pnl = self::getBranchPnlSummary($pdo, (int)$b['id'], $startDate, $endDate, $tenantId, $isDefault, $linkedIds);
            $cards[] = [
                'branch'  => $b,
                'metrics' => $pnl,
            ];
        }

        return $cards;
    }

    public static function getDailyClearanceRadar(PDO $pdo, int $tenantId = 1): array
    {
        return BranchFraudRadar::getDailyClearanceRadar($pdo, $tenantId);
    }

    public static function getAntiFraudAlerts(PDO $pdo, int $tenantId = 1): array
    {
        return BranchFraudRadar::getAntiFraudAlerts($pdo, $tenantId);
    }
}
