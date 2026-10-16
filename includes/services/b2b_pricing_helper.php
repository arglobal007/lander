<?php
declare(strict_types=1);

/**
 * B2B Wholesale Pricing & Stats Helper
 * Handles tiered volume discount calculations and multi-tenant catalog statistics.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 * 
 * @version 2.0.0
 */
class B2BPricingHelper
{
    public static function getStats(PDO $pdo, int $tenantId = 0): array
    {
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

    public static function calculateTieredPrice(PDO $pdo, int $b2bId, int $quantity): array
    {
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
