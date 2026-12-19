<?php
declare(strict_types=1);

/**
 * Bulk Order Processing Matcher Service
 * Updates matching un-dispatched leads (new/pending/processing/on_hold) in-place
 * before courier push, preventing duplicate orders and stale Ready-to-Push backlog.
 * Strictly Rule 3 Compliant (< 150 lines).
 */
class BulkOrderProcessingMatcher
{
    public static function resolveAndUpdateExisting(PDO $pdo, array $ctx): ?array
    {
        $tenantId = (int)$ctx['tenant_id'];
        $tCond = ($tenantId === 1) ? '(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : "tenant_id = {$tenantId}";
        $cleanP = substr(preg_replace('/\D+/', '', (string)$ctx['phone']), -11);
        if (strlen($cleanP) < 11) {
            return null;
        }

        $findStmt = $pdo->prepare(
            "SELECT id, order_number, status, total_amount, stock_deducted_at, branch_id, courier_store_id
             FROM orders
             WHERE {$tCond} AND deleted_at IS NULL
               AND LOWER(status) IN ('new', 'pending', 'processing', 'confirmed', 'on_hold')
               AND (consignment_id IS NULL OR consignment_id = '' OR consignment_id = '0')
               AND (customer_phone = ? OR RIGHT(REGEXP_REPLACE(customer_phone, '[^0-9]', ''), 11) = ?)
             ORDER BY id DESC LIMIT 1"
        );
        $findStmt->execute([(string)$ctx['phone'], $cleanP]);
        $existing = $findStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            return null;
        }

        $orderId = (int)$existing['id'];
        $orderNumber = (string)($existing['order_number'] ?: ('#' . $orderId));
        $prevStatus = (string)($existing['status'] ?? '');
        $prevAmount = (float)($existing['total_amount'] ?? 0.0);
        $amount = (float)$ctx['amount'];
        $branchId = !empty($ctx['branch_id']) ? (int)$ctx['branch_id'] : (!empty($existing['branch_id']) ? (int)$existing['branch_id'] : null);
        $courierStoreId = !empty($ctx['courier_store_id']) ? (int)$ctx['courier_store_id'] : (!empty($existing['courier_store_id']) ? (int)$existing['courier_store_id'] : null);
        $branchCode = !empty($ctx['branch_code']) ? (string)$ctx['branch_code'] : null;

        if (!empty($existing['stock_deducted_at'])) {
            require_once __DIR__ . '/warehouse_godown_deduction_service.php';
            WarehouseGodownDeductionService::restockOrderStock($pdo, $orderId, $tenantId, 'BulkAutoUpdate');
        }

        $pdo->beginTransaction();
        $upd = $pdo->prepare(
            "UPDATE orders SET
                branch_id = COALESCE(:branch_id, branch_id),
                branch_code = COALESCE(:branch_code, branch_code),
                courier_store_id = COALESCE(:courier_store_id, courier_store_id),
                courier_provider = :courier_provider,
                customer_name = :customer_name,
                shipping_address = :shipping_address,
                billing_address = :billing_address,
                total_amount = :total_amount,
                status = :status,
                assigned_employee_id = COALESCE(:emp_id, assigned_employee_id),
                is_exchange = :is_exchange,
                exchange_note = :exchange_note,
                notes = :notes
             WHERE id = :id"
        );
        $targetStatus = ($ctx['default_status'] === 'push_courier') ? 'processing' : (string)$ctx['default_status'];
        $upd->execute([
            'branch_id' => $branchId,
            'branch_code' => $branchCode,
            'courier_store_id' => $courierStoreId,
            'courier_provider' => (string)$ctx['courier_provider'],
            'customer_name' => (string)$ctx['customer_name'],
            'shipping_address' => (string)$ctx['full_address'],
            'billing_address' => (string)$ctx['billing_address'],
            'total_amount' => number_format($amount, 2, '.', ''),
            'status' => $targetStatus,
            'emp_id' => $ctx['employee_id'] ?: null,
            'is_exchange' => (int)$ctx['is_exchange'],
            'exchange_note' => ($ctx['exchange_note'] !== '' ? (string)$ctx['exchange_note'] : null),
            'notes' => ($ctx['note'] !== '' ? (string)$ctx['note'] : null),
            'id' => $orderId,
        ]);

        $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
        $hasItems = self::insertResolvedItems(
            $pdo, $orderId, $tenantId, (array)$ctx['batch_products'],
            (int)$ctx['product_id'], (int)$ctx['qty'], $amount,
            (string)$ctx['full_address'] . ' ' . (string)$ctx['variant'] . ' ' . (string)$ctx['note']
        );
        if ($hasItems) {
            require_once __DIR__ . '/warehouse_godown_deduction_service.php';
            WarehouseGodownDeductionService::deductOrderStock($pdo, $orderId, $tenantId, 'BulkAutoUpdate');
        }

        $auditMsg = "[অটো-আপডেট] ম্যানুয়াল কনফার্মড ফাইল থেকে আপডেট (" . ($ctx['actor_name'] ?? 'Admin') . ") | পূর্বের স্ট্যাটাস: {$prevStatus}, পূর্বের COD: ৳" . number_format($prevAmount, 0) . " → নতুন COD: ৳" . number_format($amount, 0);
        if (!empty($ctx['variant'])) $auditMsg .= " | ভ্যারিয়েন্ট: {$ctx['variant']}";
        if (!empty($ctx['note'])) $auditMsg .= " | নোট: {$ctx['note']}";
        $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
            ->execute([$orderId, $auditMsg]);
        $pdo->commit();

        return [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'previous_status' => $prevStatus,
            'previous_amount' => $prevAmount,
            'auto_updated' => true,
        ];
    }

    public static function insertResolvedItems(PDO $pdo, int $orderId, int $tenantId, array $batchProducts, int $productId, int $qty, float $amount, string $matchText): bool
    {
        $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)');
        $hasItems = false;
        if (!empty($batchProducts)) {
            foreach ($batchProducts as $bp) {
                $bpPid = (int)($bp['product_id'] ?? 0);
                $bpQty = max(1, (int)($bp['quantity'] ?? 1));
                $bpPrice = (float)($bp['unit_price'] ?? 0.0);
                if ($bpPid > 0) {
                    $itemStmt->execute([$orderId, $bpPid, $bpQty, number_format($bpPrice, 2, '.', '')]);
                    $hasItems = true;
                }
            }
        } elseif ($productId > 0) {
            $itemStmt->execute([$orderId, $productId, $qty, number_format($qty > 0 ? ($amount / $qty) : $amount, 2, '.', '')]);
            $hasItems = true;
        } else {
            require_once __DIR__ . '/product_catalog_matching_engine.php';
            $match = ProductCatalogMatchingEngine::matchProduct($pdo, $matchText, $tenantId);
            if ($match['matched'] && !empty($match['product_id'])) {
                $mPid = (int)$match['product_id'];
                $mPrice = (float)($match['product']['price'] ?? $amount);
                $itemStmt->execute([$orderId, $mPid, $qty, number_format($qty > 0 ? ($amount / $qty) : $mPrice, 2, '.', '')]);
                $hasItems = true;
            }
        }
        return $hasItems;
    }
}
