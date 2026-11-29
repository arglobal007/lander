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
        
        $where = ["o.deleted_at IS NULL"];
        $params = [];

        // Unified multi-tenant support for Misty Rani Shop & historical records
        if ($tenantId === 2 || $tenantId === 1) {
            $where[] = "(o.tenant_id = 2 OR o.tenant_id = 1)";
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
            $where[] = "DATE(o.order_date) >= :sdate";
            $params['sdate'] = $startDate;
        }
        if ($endDate !== '') {
            $where[] = "DATE(o.order_date) <= :edate";
            $params['edate'] = $endDate;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT
                    COUNT(DISTINCT o.id) AS total_orders,
                    SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END) AS gross_revenue,
                    SUM(CASE WHEN LOWER(o.status) IN ('courier', 'shipped', 'processing') THEN o.total_amount ELSE 0 END) AS in_transit_volume,
                    SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN COALESCE(o.courier_fee, 120) ELSE 0 END) AS delivery_fees_paid,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN COALESCE(o.courier_fee, 120) ELSE 0 END) AS return_logistics_loss,
                    SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN 1 ELSE 0 END) AS delivered_count,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN 1 ELSE 0 END) AS returned_count,
                    SUM(CASE WHEN LOWER(o.status) IN ('courier', 'shipped') THEN 1 ELSE 0 END) AS in_transit_count,
                    SUM(CASE WHEN LOWER(o.status) = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count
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

            // Estimated Product COGS (default ~55% of delivered retail value)
            $cogs = round($grossRevenue * 0.55, 2);
            $totalCosts = $cogs + $deliveryFees + $returnFees;
            $netProfit = $grossRevenue - $totalCosts;
            $profitMargin = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0.0;

            $dispatchedTotal = $deliveredCount + $returnedCount + $inTransitCount;
            $successRate = $dispatchedTotal > 0 ? round(($deliveredCount / $dispatchedTotal) * 100, 1) : 0.0;
            $returnRate = $dispatchedTotal > 0 ? round(($returnedCount / $dispatchedTotal) * 100, 1) : 0.0;

            return [
                'total_orders'       => $totalOrders,
                'gross_revenue'      => $grossRevenue,
                'in_transit_volume'  => $inTransitVolume,
                'estimated_cogs'     => $cogs,
                'delivery_fees'      => $deliveryFees,
                'return_loss'        => $returnFees,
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
        $allActive = $pdo->query("SELECT id, tenant_id, branch_name, branch_code, pathao_store_id FROM business_branches WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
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
