<?php
declare(strict_types=1);

/**
 * SyncPayloadBuilder - Centralized Enterprise Data Sanitizer & Payload Serializer
 * Builds unified, high-fidelity JSON payloads for outbound webhooks and pull sync.
 * Strict FAANG modular line limit: 200 - 300 lines (Global Rule 3).
 *
 * @version 3.269.0
 */
class SyncPayloadBuilder
{
    /**
     * Constructs a comprehensive event payload for an order.
     */
    public static function buildOrderPayload(PDO $pdo, int $orderId, ?array $extraMeta = []): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return null;
            }

            $tenantId = (int)($order['tenant_id'] ?? 1);
            $storeName = self::resolveStoreName($pdo, $tenantId);
            $employee = self::resolveEmployee($pdo, (int)($order['assigned_employee_id'] ?? 0));
            $items = self::resolveOrderItems($pdo, $orderId);

            $eventTimestamp = date('c');
            $eventId = 'evt_' . substr(bin2hex(random_bytes(8)), 0, 12);

            return [
                'event_id' => $eventId,
                'event_timestamp' => $eventTimestamp,
                'tenant_id' => $tenantId,
                'store_name' => $storeName,
                'order' => [
                    'id' => (int)$order['id'],
                    'order_number' => (string)($order['order_number'] ?? ('#AR-' . $order['id'])),
                    'tenant_id' => $tenantId,
                    'store_name' => $storeName,
                    'customer' => [
                        'name' => (string)($order['customer_name'] ?? ''),
                        'phone' => (string)($order['customer_phone'] ?? ''),
                        'shipping_address' => (string)($order['shipping_address'] ?? ''),
                        'billing_address' => (string)($order['billing_address'] ?? ''),
                        'trust_badge' => (string)($order['trust_badge'] ?? 'new'),
                        'courier_rate' => (string)($order['courier_rate'] ?? ''),
                    ],
                    'status' => (string)($order['status'] ?? 'pending'),
                    'financials' => [
                        'total_amount' => (float)($order['total_amount'] ?? 0.0),
                        'discount_amount' => (float)($order['discount_amount'] ?? 0.0),
                        'courier_fee' => (float)($order['courier_fee'] ?? 0.0),
                    ],
                    'courier' => [
                        'provider' => (string)($order['courier_provider'] ?? ''),
                        'consignment_id' => (string)($order['consignment_id'] ?? ''),
                        'tracking_code' => (string)($order['courier_tracking_code'] ?? ''),
                        'status' => (string)($order['courier_status'] ?? ''),
                        'dispatched_at' => $order['dispatched_at'] ?? null,
                    ],
                    'items' => $items,
                    'assigned_employee' => $employee,
                    'assigned_employee_id' => (int)($order['assigned_employee_id'] ?? ($employee['id'] ?? 0)),
                    'source_landing_page_id' => (int)($order['source_landing_page_id'] ?? 0),
                    'source_filename' => (string)($order['source_filename'] ?? ''),
                    'notes' => (string)($order['notes'] ?? ''),
                    'order_date' => $order['order_date'] ?? $order['created_at'] ?? null,
                    'last_synced_at' => date('Y-m-d H:i:s'),
                ],
                'extra_meta' => $extraMeta ?? [],
            ];
        } catch (Throwable $e) {
            error_log('[SyncPayloadBuilder::buildOrderPayload] Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolves order line items joined with product catalog.
     */
    private static function resolveOrderItems(PDO $pdo, int $orderId): array
    {
        $items = [];
        try {
            $stmt = $pdo->prepare("
                SELECT oi.id, oi.order_id, oi.product_id, oi.product_name, oi.quantity, oi.price_per_unit,
                       p.name AS catalog_name, p.sku, p.image_url
                FROM `order_items` oi
                LEFT JOIN `products` p ON oi.product_id = p.id
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC
            ");
            $stmt->execute([$orderId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $pName = !empty($row['product_name']) ? (string)$row['product_name'] : (string)($row['catalog_name'] ?? 'Product #' . $row['product_id']);
                $qty = max(1, (int)($row['quantity'] ?? 1));
                $unitPrice = (float)($row['price_per_unit'] ?? 0.0);

                $items[] = [
                    'item_id' => (int)$row['id'],
                    'product_id' => (int)($row['product_id'] ?? 0),
                    'product_name' => $pName,
                    'sku' => (string)($row['sku'] ?? ''),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => round($qty * $unitPrice, 2),
                    'image_url' => (string)($row['image_url'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            error_log('[SyncPayloadBuilder::resolveOrderItems] ' . $e->getMessage());
        }
        return $items;
    }

    /**
     * Resolves human-readable store name from tenant ID.
     */
    private static function resolveStoreName(PDO $pdo, int $tenantId): string
    {
        if ($tenantId === 2) {
            return 'Misty Rani Shop';
        }
        try {
            $stmt = $pdo->prepare("SELECT name FROM `tenants` WHERE id = ? LIMIT 1");
            $stmt->execute([$tenantId]);
            $name = $stmt->fetchColumn();
            if ($name) {
                return (string)$name;
            }
        } catch (Throwable $e) {}
        return ($tenantId === 1) ? 'KhajuraBazar Official' : 'Store #' . $tenantId;
    }

    /**
     * Resolves staff/employee attribution.
     */
    private static function resolveEmployee(PDO $pdo, int $employeeId): ?array
    {
        if ($employeeId <= 0) {
            return null;
        }
        try {
            $stmt = $pdo->prepare("SELECT id, name, phone, role FROM `employees` WHERE id = ? LIMIT 1");
            $stmt->execute([$employeeId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return [
                    'id' => (int)$row['id'],
                    'name' => (string)$row['name'],
                    'phone' => (string)($row['phone'] ?? ''),
                    'role' => (string)($row['role'] ?? 'employee'),
                ];
            }
        } catch (Throwable $e) {}
        return ['id' => $employeeId, 'name' => 'Staff #' . $employeeId];
    }
}
