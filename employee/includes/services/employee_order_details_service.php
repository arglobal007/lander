<?php
declare(strict_types=1);

/**
 * Employee Order Details Service
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 200 lines (FAANG Modular Rule 3)
 */
require_once __DIR__ . '/employee_order_service.php';

class EmployeeOrderDetailsService
{
    /**
     * Format BDT currency.
     */
    public static function formatBdt(float $amount): string
    {
        return '৳' . number_format($amount, 2);
    }

    /**
     * Fetch single order details with employee access scope.
     */
    public static function getOrderDetails(PDO $pdo, int $orderId, int $employeeId, bool $isAdmin = false): ?array
    {
        if ($orderId <= 0 || ($employeeId <= 0 && !$isAdmin)) {
            return null;
        }

        try {
            $activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
            $tCond = ($activeTenantId === 1) ? '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)' : "o.tenant_id = {$activeTenantId}";

            if ($isAdmin) {
                $orderSql = "
                    SELECT
                        o.*,
                        COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Direct Store') AS landing_page_title
                    FROM orders AS o
                    LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
                    LEFT JOIN landing_pages AS lp_fallback ON (o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fallback.filename = o.source_filename)
                    WHERE o.id = ? AND o.deleted_at IS NULL
                    LIMIT 1
                ";
                $orderStmt = $pdo->prepare($orderSql);
                $orderStmt->execute([$orderId]);
            } else {
                $orderService = new EmployeeOrderService($pdo, $employeeId);

                if ($orderService->isOwnerOrAdmin()) {
                    $orderSql = "
                        SELECT
                            o.*,
                            COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Direct Store') AS landing_page_title
                        FROM orders AS o
                        LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
                        LEFT JOIN landing_pages AS lp_fallback ON (o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fallback.filename = o.source_filename)
                        WHERE o.id = ? AND o.deleted_at IS NULL AND {$tCond}
                        LIMIT 1
                    ";
                    $orderStmt = $pdo->prepare($orderSql);
                    $orderStmt->execute([$orderId]);
                } else {
                    $assignedPages = $orderService->getAssignedPages();
                    $assignedPageIds = array_column($assignedPages, 'id');

                    if (!empty($assignedPageIds)) {
                        $placeholders = implode(',', array_fill(0, count($assignedPageIds), '?'));
                        $orderSql = "
                            SELECT
                                o.*,
                                COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Assigned Page') AS landing_page_title
                            FROM orders AS o
                            LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
                            LEFT JOIN landing_pages AS lp_fallback ON (o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fallback.filename = o.source_filename)
                            WHERE o.id = ?
                              AND o.deleted_at IS NULL
                              AND (o.assigned_employee_id = ? OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.order_id = o.id AND oa.employee_id = ?) OR ({$tCond} AND (o.source_landing_page_id IN ($placeholders) OR lp_fallback.id IN ($placeholders))))
                            LIMIT 1
                        ";
                        $params = array_merge([$orderId, $employeeId, $employeeId], $assignedPageIds, $assignedPageIds);
                    } else {
                        $orderSql = "
                            SELECT
                                o.*,
                                COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Assigned Page') AS landing_page_title
                            FROM orders AS o
                            LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
                            LEFT JOIN landing_pages AS lp_fallback ON (o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fallback.filename = o.source_filename)
                            WHERE o.id = ?
                              AND o.deleted_at IS NULL
                              AND (o.assigned_employee_id = ? OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.order_id = o.id AND oa.employee_id = ?))
                            LIMIT 1
                        ";
                        $params = [$orderId, $employeeId, $employeeId];
                    }

                    $orderStmt = $pdo->prepare($orderSql);
                    $orderStmt->execute($params);
                }
            }

            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                return null;
            }

            // Fetch order items
            $itemsSql = "
                SELECT
                    oi.id, oi.quantity, oi.price_per_unit,
                    COALESCE(p.name, 'Unknown Product') AS product_name,
                    p.image_url
                FROM order_items AS oi
                LEFT JOIN products AS p
                    ON p.id = oi.product_id
                WHERE oi.order_id = :order_id
                ORDER BY oi.id ASC
            ";
            $itemsStmt = $pdo->prepare($itemsSql);
            $itemsStmt->execute(['order_id' => $orderId]);
            $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Calculate amounts
            $subtotal = 0.0;
            foreach ($orderItems as &$item) {
                $qty = (int)$item['quantity'];
                $price = (float)$item['price_per_unit'];
                $lineTotal = $qty * $price;
                $item['line_total'] = $lineTotal;
                $item['formatted_price'] = self::formatBdt($price);
                $item['formatted_line_total'] = self::formatBdt($lineTotal);
                $subtotal += $lineTotal;
            }
            unset($item);

            $totalAmount = (float)$order['total_amount'];
            $shippingEstimate = max(0.0, $totalAmount - $subtotal);

            return [
                'order' => $order,
                'items' => $orderItems,
                'subtotal' => $subtotal,
                'shipping' => $shippingEstimate,
                'total' => $totalAmount,
                'formatted_subtotal' => self::formatBdt($subtotal),
                'formatted_shipping' => self::formatBdt($shippingEstimate),
                'formatted_total' => self::formatBdt($totalAmount),
            ];
        } catch (Throwable $e) {
            error_log('EmployeeOrderDetailsService::getOrderDetails error: ' . $e->getMessage());
            return null;
        }
    }
}
