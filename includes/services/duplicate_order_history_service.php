<?php
declare(strict_types=1);

/**
 * Duplicate Order Lifetime History & Items Inspection Service
 * Modular component extracted from includes/services/duplicate_order_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class DuplicateOrderHistoryService
{
    /**
     * Fetch complete lifetime order comparison history for a specific phone number.
     * Supports optional strict tenant scoping or cross-tenant audit view.
     */
    public static function getFullHistoryForPhone(PDO $pdo, string $phone, ?int $currentOrderId = null, ?int $tenantId = null): array
    {
        $clean = function_exists('baby_katha_clean_phone_for_dupe') 
            ? baby_katha_clean_phone_for_dupe($phone) 
            : preg_replace('/\D+/', '', $phone);
            
        if ($clean === '') {
            return ['orders' => [], 'summary' => []];
        }

        $tail = substr($clean, -10);
        $tWhere = ($tenantId !== null && $tenantId > 0) ? " AND " . DuplicateOrderService::getTenantClause('o', $tenantId) : "";

        $sql = "SELECT o.id, o.order_number, o.order_date, o.customer_name, o.customer_phone,
                       o.shipping_address, o.total_amount, o.status, o.tenant_id,
                       o.source_filename, o.source_landing_page_id, o.assigned_employee_id,
                       o.courier_provider, o.consignment_id,
                       COALESCE(lp.title, lp.filename, o.source_filename, 'Direct Store') AS landing_title,
                       e.name AS assigned_employee_name,
                       CASE
                           WHEN o.tenant_id = 2 THEN 'Misty Rani Shop'
                           WHEN o.tenant_id = 3 THEN 'JS Kids Mart'
                           WHEN o.tenant_id = 5 THEN 'Maya Moni Shop'
                           WHEN o.tenant_id = 6 THEN 'Ayan Shop'
                           ELSE 'KhajuraBazar'
                       END AS store_name
                FROM orders o
                LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE (o.customer_phone = :p1 OR o.customer_phone = :p2 OR o.customer_phone LIKE :p3){$tWhere}
                ORDER BY o.id DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'p1' => $clean,
                'p2' => '0' . $tail,
                'p3' => '%' . $tail,
            ]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[DuplicateOrderHistoryService::getFullHistoryForPhone] ' . $e->getMessage());
            return ['orders' => [], 'summary' => []];
        }

        $orderIds = array_column($rows, 'id');
        $itemsMap = [];
        if (!empty($orderIds)) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            try {
                $itemSql = "SELECT oi.order_id, oi.quantity, oi.price_per_unit, COALESCE(p.name, 'Product') as product_name
                            FROM order_items oi
                            LEFT JOIN products p ON p.id = oi.product_id
                            WHERE oi.order_id IN ({$placeholders})";
                $iStmt = $pdo->prepare($itemSql);
                $iStmt->execute($orderIds);
                while ($iRow = $iStmt->fetch(PDO::FETCH_ASSOC)) {
                    $oid = (int)$iRow['order_id'];
                    $itemsMap[$oid][] = [
                        'name'     => (string)$iRow['product_name'],
                        'quantity' => (int)$iRow['quantity'],
                        'price'    => (float)$iRow['price_per_unit'],
                    ];
                }
            } catch (Throwable $e) {}
        }

        $orders = [];
        $hasActive = 0;
        foreach ($rows as $r) {
            $oid = (int)$r['id'];
            $isCurrent = ($currentOrderId !== null && $oid === $currentOrderId);
            $items = $itemsMap[$oid] ?? [];
            $itemSummaries = [];
            foreach ($items as $it) {
                $itemSummaries[] = "{$it['name']} × {$it['quantity']}";
            }
            $productSummary = !empty($itemSummaries) ? implode(', ', $itemSummaries) : 'সরিষা বালিশ / প্রোডাক্ট';
            $status = strtolower((string)($r['status'] ?? 'pending'));
            if (in_array($status, ['pending', 'processing', 'on_hold', 'courier', 'shipped'], true)) {
                $hasActive++;
            }

            $orders[] = [
                'id'                     => $oid,
                'order_number'           => (string)($r['order_number'] ?? "AR-{$oid}"),
                'order_date'             => (string)($r['order_date'] ?? ''),
                'customer_name'          => (string)($r['customer_name'] ?? ''),
                'customer_phone'         => (string)($r['customer_phone'] ?? ''),
                'shipping_address'       => (string)($r['shipping_address'] ?? ''),
                'total_amount'           => (float)($r['total_amount'] ?? 0),
                'status'                 => $status,
                'tenant_id'              => (int)($r['tenant_id'] ?? 1),
                'store_name'             => (string)($r['store_name'] ?? 'KhajuraBazar'),
                'landing_title'          => (string)($r['landing_title'] ?? 'Direct'),
                'assigned_employee_name' => (string)($r['assigned_employee_name'] ?? 'None'),
                'courier_provider'       => (string)($r['courier_provider'] ?? ''),
                'consignment_id'         => (string)($r['consignment_id'] ?? ''),
                'is_deleted'             => ($status === 'trash'),
                'is_current'             => $isCurrent,
                'product_summary'        => $productSummary,
                'items'                  => $items,
            ];
        }

        return [
            'orders'  => $orders,
            'summary' => [
                'total_orders'  => count($orders),
                'active_orders' => $hasActive,
                'clean_phone'   => $clean,
            ]
        ];
    }
}
