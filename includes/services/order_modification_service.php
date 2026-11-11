<?php
declare(strict_types=1);

/**
 * Order Modification & Call Confirmation Service
 * FAANG Grade architecture adhering strictly to <200 lines limit (Rule 3 Safe Buffer).
 * Multi-Tenant Isolated with store-level order mutation guards.
 * 
 * @version 3.378.0
 */

require_once __DIR__ . '/order_modification_copy_helper.php';
require_once __DIR__ . '/order_modification_items_helper.php';

class OrderModificationService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        OrderModificationCopyHelper::ensureSchema($pdo);
    }

    public static function buildMessengerCopy(array $order, array $items, float $shipping, float $discount, float $total, string $note = ''): string
    {
        return OrderModificationCopyHelper::buildMessengerCopy($order, $items, $shipping, $discount, $total, $note);
    }

    public static function buildCourierCopy(string $name, string $phone, string $addr, array $items, float $total, string $note = '', string $size = '', string $color = ''): string
    {
        return OrderModificationCopyHelper::buildCourierCopy($name, $phone, $addr, $items, $total, $note, $size, $color);
    }

    public static function updateOrder(PDO $pdo, int $orderId, array $data, int $employeeId, string $employeeName, bool $isAdmin = false, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($employeeId > 0) {
            require_once __DIR__ . '/employee_performance_service.php';
            EmployeePerformanceService::ensureSchema($pdo);
        }
        if ($orderId <= 0) return ['success' => false, 'message' => 'অর্ডার আইডি পাওয়া যায়নি।'];

        $isSukdeb = in_array($employeeId, [3, 22, 43, 47], true);
        $t = self::resolveTenantId($tenantId);
        $tc = $isSukdeb ? "(tenant_id IN (1, 3) OR tenant_id IS NULL OR tenant_id = 0)" : self::getTenantClause('', $t);

        $name = trim((string)($data['customer_name'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($data['customer_phone'] ?? ''));
        $address = trim((string)($data['shipping_address'] ?? ''));
        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        $shippingCharge = max(0.0, (float)($data['shipping_charge'] ?? 0.0));
        $discountAmount = max(0.0, (float)($data['discount_amount'] ?? 0.0));
        $note = trim((string)($data['note'] ?? ''));
        $size = trim((string)($data['size'] ?? ''));
        $color = trim((string)($data['color'] ?? ''));
        $isExchange = !empty($data['is_exchange']) ? 1 : 0;
        $exchangeNote = trim((string)($data['exchange_note'] ?? ''));

        if ($name === '' || strlen($phone) < 11 || $address === '') return ['success' => false, 'message' => 'গ্রাহকের নাম, ১১ ডিজিটের ফোন ও ঠিকানা প্রদান করুন।'];
        if (empty($rawItems)) return ['success' => false, 'message' => 'অন্তত একটি পণ্য অন্তর্ভুক্ত থাকতে হবে।'];

        // Strictly verify tenant ownership
        $chkStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND {$tc} LIMIT 1");
        $chkStmt->execute([$orderId]);
        $existingOrder = $chkStmt->fetch(PDO::FETCH_ASSOC);
        if (!$existingOrder) return ['success' => false, 'message' => 'অর্ডারে অ্যাক্সেসের অনুমতি নেই বা অর্ডারটি আপনার স্টোরের নয়।'];

        if (!$isAdmin && $employeeId > 0) {
            require_once __DIR__ . '/../../employee/includes/services/employee_order_service.php';
            $orderService = new EmployeeOrderService($pdo, $employeeId);
            if (!$orderService->getAccessibleOrder($orderId, false, true)) {
                return ['success' => false, 'message' => 'এই অর্ডারটিতে কর্মীর অনুমোদিত অ্যাক্সেস নেই।'];
            }
        }

        $cid = trim((string)($existingOrder['consignment_id'] ?? ''));
        $track = trim((string)($existingOrder['courier_tracking_code'] ?? ''));
        $st = strtolower(trim((string)($existingOrder['status'] ?? '')));
        if ($cid !== '' || $track !== '' || in_array($st, ['courier', 'shipped', 'in_transit', 'out_for_delivery', 'delivered', 'returned'], true)) {
            return ['success' => false, 'message' => 'অর্ডারটি ইতোমধ্যে কুরিয়ারে বুকিং হয়েছে। কুরিয়ারে যাওয়ার পর অর্ডার এডিট করা সম্পূর্ণ লকড।'];
        }

        $subtotal = 0.0;
        $cleanItems = [];
        $summaryParts = [];
        foreach ($rawItems as $it) {
            $pName = trim((string)($it['name'] ?? 'Product'));
            $pid = max(0, (int)($it['product_id'] ?? 0));
            $qty = max(1, (int)($it['quantity'] ?? 1));
            $price = max(0.0, (float)($it['price'] ?? 0.0));
            $itemSize = trim((string)($it['size'] ?? ''));

            if ($pName === '' && $pid > 0) {
                try {
                    $pStmt = $pdo->prepare("SELECT name FROM products WHERE id = ? AND {$tc}");
                    $pStmt->execute([$pid]);
                    $pName = (string)($pStmt->fetchColumn() ?: 'Product');
                } catch (Throwable $e) { $pName = 'Product'; }
            }
            if ($pName === '') $pName = 'কাস্টম পণ্য';

            if ($itemSize !== '' && !preg_match('/\b(size|সাইজ)\b/i', $pName)) {
                $displayName = "{$pName} (Size: {$itemSize})";
            } else {
                $displayName = $pName;
            }

            $subtotal += ($qty * $price);
            $summaryParts[] = "{$qty}x {$displayName}";
            $cleanItems[] = [
                'product_id' => $pid,
                'name' => $displayName,
                'raw_name' => $pName,
                'size' => $itemSize,
                'quantity' => $qty,
                'price' => $price,
                'line_total' => ($qty * $price)
            ];
        }
        $summaryList = implode(', ', $summaryParts);
        $totalAmount = max(0.0, $subtotal + $shippingCharge - $discountAmount);

        $currentOrderSt = strtolower(trim((string)($existingOrder['status'] ?? 'new')));
        $rawStatus = strtolower(trim((string)($data['status'] ?? '')));
        $validStatuses = ['processing' => 'processing', 'confirmed' => 'processing', 'pending' => 'new', 'new' => 'new', 'on_hold' => 'on_hold', 'canceled' => 'canceled'];
        $newStatus = ($rawStatus !== '' && isset($validStatuses[$rawStatus])) ? $validStatuses[$rawStatus] : ($validStatuses[$currentOrderSt] ?? 'new');

        $fullAddress = $address;
        if ($size !== '') $fullAddress .= "\nসাইজ: " . $size;
        if ($color !== '') $fullAddress .= " | কালার: " . $color;
        $fullAddress .= ($shippingCharge <= 0.0) ? "\nফ্রি ডেলিভারি" : ("\nডেলিভারি চার্জ: ৳" . number_format($shippingCharge, 0));
        if ($note !== '') $fullAddress .= "\nগ্রাহকের নোট: " . $note;
        if ($isExchange) $fullAddress .= "\n⚠️ [এক্সচেঞ্জ ডেলিভারি]: আগের পার্সেলটি ফেরত নিয়ে এটি কাস্টমারকে দিন" . ($exchangeNote !== '' ? " ({$exchangeNote})" : "");

        try {
            $pdo->beginTransaction();

            $bId = null; $stId = null;
            if ($employeeId > 0) {
                try {
                    $eRow = $pdo->query("SELECT branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = {$employeeId}")->fetch(PDO::FETCH_ASSOC);
                    if ($eRow) {
                        $bId = !empty($eRow['branch_id']) ? (int)$eRow['branch_id'] : null;
                        $stId = !empty($eRow['pathao_store_id']) ? (int)$eRow['pathao_store_id'] : null;
                        if (!$bId && !empty($eRow['parent_employee_id'])) {
                            $pRow = $pdo->query("SELECT branch_id, pathao_store_id FROM employees WHERE id = " . (int)$eRow['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
                            if ($pRow) {
                                $bId = !empty($pRow['branch_id']) ? (int)$pRow['branch_id'] : null;
                                if (!$stId) $stId = !empty($pRow['pathao_store_id']) ? (int)$pRow['pathao_store_id'] : null;
                            }
                        }
                    }
                } catch (Throwable) {}
            }
            $branchClause = ($bId !== null) ? ", branch_id = {$bId}, courier_store_id = COALESCE(" . ($stId ? "'{$stId}'" : "NULL") . ", courier_store_id)" : "";

            $upSql = "UPDATE orders SET customer_name = :name, customer_phone = :phone, shipping_address = :shipping_address, total_amount = :total_amount, discount_amount = :discount_amount, status = :status, is_exchange = :is_exchange, exchange_note = :exchange_note, assigned_employee_id = COALESCE(:emp_id, assigned_employee_id) {$branchClause} WHERE id = :id AND {$tc}";
            $upStmt = $pdo->prepare($upSql);
            $upStmt->execute([
                'name' => $name, 'phone' => $phone, 'shipping_address' => $fullAddress,
                'total_amount' => number_format($totalAmount, 2, '.', ''), 'discount_amount' => number_format($discountAmount, 2, '.', ''),
                'status' => $newStatus, 'is_exchange' => $isExchange, 'exchange_note' => $exchangeNote,
                'emp_id' => $employeeId > 0 ? $employeeId : null, 'id' => $orderId,
            ]);

            if ($newStatus === 'processing' && $employeeId > 0) {
                require_once __DIR__ . '/employee_performance_service.php';
                EmployeePerformanceService::recordConfirmation($pdo, $orderId, $employeeId, $t);
            }

            OrderModificationItemsHelper::syncItemsAndLog(
                $pdo, $orderId, $cleanItems, $tc, $isAdmin,
                $employeeName, $newStatus, $summaryList,
                $shippingCharge, $discountAmount, $totalAmount
            );


            if ($pdo->inTransaction()) {
                try { $pdo->commit(); } catch (Throwable $commitEx) {
                    if (!str_contains(strtolower($commitEx->getMessage()), 'no active transaction')) throw $commitEx;
                }
            }

            try {
                require_once __DIR__ . '/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.updated', (int)$orderId, [
                    'source' => 'order_edit',
                    'updated_by' => $employeeName,
                    'status' => $newStatus
                ]);
            } catch (Throwable $_) {}

            $cleanCopy = self::buildCourierCopy($name, $phone, $address, $cleanItems, $totalAmount, $note, $size, $color, (bool)$isExchange, $exchangeNote);
            $existingOrder['is_exchange'] = $isExchange;
            $existingOrder['exchange_note'] = $exchangeNote;
            $msgCopy = self::buildMessengerCopy($existingOrder, $cleanItems, $shippingCharge, $discountAmount, $totalAmount, $note);
            return [
                'success' => true, 'message' => 'অর্ডার সফলভাবে আপডেট ও কনফার্ম হয়েছে!',
                'order_id' => $orderId, 'order_number' => $existingOrder['order_number'] ?? '',
                'customer_name' => $name, 'customer_phone' => $phone, 'status' => $newStatus,
                'is_exchange' => $isExchange, 'exchange_note' => $exchangeNote,
                'total_amount' => $totalAmount, 'items' => $cleanItems, 'clean_copy_text' => $cleanCopy,
                'copy_text' => $cleanCopy, 'messenger_copy' => $msgCopy
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { try { $pdo->rollBack(); } catch (Throwable $rbEx) {} }
            if (str_contains(strtolower($e->getMessage()), 'no active transaction')) {
                $cleanCopy = self::buildCourierCopy($name, $phone, $address, $cleanItems, $totalAmount, $note, $size, $color, (bool)$isExchange, $exchangeNote);
                return [
                    'success' => true, 'message' => 'অর্ডার সফলভাবে আপডেট ও কনফার্ম হয়েছে!',
                    'order_id' => $orderId, 'order_number' => $existingOrder['order_number'] ?? '',
                    'customer_name' => $name, 'customer_phone' => $phone, 'status' => $newStatus,
                    'is_exchange' => $isExchange, 'exchange_note' => $exchangeNote,
                    'total_amount' => $totalAmount, 'items' => $cleanItems, 'clean_copy_text' => $cleanCopy, 'copy_text' => $cleanCopy
                ];
            }
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }
}
