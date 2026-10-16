<?php
declare(strict_types=1);

/**
 * Employee Order Items Loader
 * Loads batched ordered products summary strings for order table display.
 *
 * @version 1.0.0
 */
class EmployeeOrderItemsLoader
{
    public static function load(PDO $pdo, array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = [];
        $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $hasProdNameCol = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'order_items', 'product_name') : false;
        $prodNameExpr = $hasProdNameCol ? "COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product')" : "COALESCE(p.name, 'Product')";
        try {
            $stmt = $pdo->prepare("SELECT oi.order_id, oi.quantity, {$prodNameExpr} as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC");
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $map[(int)$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
            }
            foreach ($map as $oid => $items) {
                $map[$oid] = array_values(array_unique($items));
            }
        } catch (Throwable $e) {}
        return $map;
    }
}
