<?php
declare(strict_types=1);

/**
 * Order Submission Service
 * FAANG-Grade Service: Hydrates checkout products and shipping profiles,
 * and executes atomic order persistence transactions.
 * Strictly < 250 lines (Rule 3 Compliant).
 */

require_once __DIR__ . '/order_checkout_hydrator.php';

if (!class_exists('OrderSubmissionService')) {
    final class OrderSubmissionService
    {
        /**
         * Hydrate checkout profile, linked products, delivery charges, and tracking contexts.
         */
        public static function hydrateCheckout(PDO $pdo, array $input): array
        {
            return OrderCheckoutHydrator::hydrate($pdo, $input);
        }

        /**
         * Persist order and line items into database using an atomic transaction.
         */
        public static function persistOrder(PDO $pdo, array $input, array $checkoutData, string $clientIp, ?string $deviceFp): array
        {
            $phoneDigits = $input['clean_phone'];
            $trust = ['total' => 0, 'delivered' => 0, 'cancelled' => 0, 'rate' => 'New', 'badge' => 'new', 'guide' => ''];
            try {
                $tcStmt = $pdo->prepare("SELECT trust_badge, success_rate, courier_total, courier_delivered, courier_cancelled, trust_guide FROM customer_trust_cache WHERE phone = ? LIMIT 1");
                $tcStmt->execute([$phoneDigits]);
                $cachedTrust = $tcStmt->fetch(PDO::FETCH_ASSOC);
                if ($cachedTrust) {
                    $trust = [
                        'total' => (int)($cachedTrust['courier_total'] ?? 0),
                        'delivered' => (int)($cachedTrust['courier_delivered'] ?? 0),
                        'cancelled' => (int)($cachedTrust['courier_cancelled'] ?? 0),
                        'rate' => !empty($cachedTrust['success_rate']) ? (is_numeric($cachedTrust['success_rate']) ? ($cachedTrust['success_rate'] . '%') : (string)$cachedTrust['success_rate']) : 'New',
                        'badge' => (string)($cachedTrust['trust_badge'] ?? 'new'),
                        'guide' => (string)($cachedTrust['trust_guide'] ?? '')
                    ];
                }
            } catch (Throwable $e) {}

            if (!function_exists('baby_katha_current_tenant_id')) {
                $resolverPath = __DIR__ . '/tenant_resolver_service.php';
                if (file_exists($resolverPath)) require_once $resolverPath;
            }
            $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            $landingPageRecord = $checkoutData['landing_page_record'] ?? null;
            $lpTenantId = !empty($landingPageRecord['tenant_id']) ? (int)$landingPageRecord['tenant_id'] : null;
            $profTenantId = !empty($checkoutData['profile_tenant_id']) ? (int)$checkoutData['profile_tenant_id'] : null;

            require_once __DIR__ . '/../helpers/landing_order_assignment_helper.php';
            $assignment = LandingOrderAssignmentHelper::resolveTenantAndEmployee(
                $pdo,
                $activeHostTenantId,
                $profTenantId,
                !empty($checkoutData['source_landing_page_id']) ? (int)$checkoutData['source_landing_page_id'] : null,
                $input['source_filename'] ?? ''
            );
            $orderTenantId = (int)$assignment['tenant_id'];
            $assignedEmployeeId = $assignment['assigned_employee_id'];
            $finalLandingPageId = !empty($assignment['source_landing_page_id']) ? (int)$assignment['source_landing_page_id'] : $checkoutData['source_landing_page_id'];

            // Lifetime Debounce & Idempotency Guard (Anti Double-Tap Shield - 5 mins)
            require_once __DIR__ . '/order_submission_guard.php';
            $recentDuplicate = OrderSubmissionGuard::findRecentDuplicate(
                $pdo,
                $orderTenantId,
                $phoneDigits,
                (float)$checkoutData['total'],
                300
            );
            if ($recentDuplicate !== null) {
                try {
                    require_once __DIR__ . '/abandoned_cart_service.php';
                    AbandonedCartService::markAsRecovered($pdo, $phoneDigits, (int)$recentDuplicate['id'], $orderTenantId);
                } catch (Throwable) {}
                return [
                    'order_id' => (int)$recentDuplicate['id'],
                    'order_number' => (string)$recentDuplicate['order_number'],
                    'is_duplicate' => true,
                ];
            }

            $pdo->beginTransaction();

            $orderNumber = baby_katha_generate_order_number();
            $status = 'new';

            $orderBranchId = null;
            $orderCourierStoreId = null;
            if ($assignedEmployeeId > 0) {
                try {
                    $empRow = $pdo->query("SELECT branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = " . (int)$assignedEmployeeId)->fetch(PDO::FETCH_ASSOC);
                    if ($empRow) {
                        $orderBranchId = !empty($empRow['branch_id']) ? (int)$empRow['branch_id'] : null;
                        $orderCourierStoreId = !empty($empRow['pathao_store_id']) ? (int)$empRow['pathao_store_id'] : null;
                        if (!$orderBranchId && !empty($empRow['parent_employee_id'])) {
                            $parentRow = $pdo->query("SELECT branch_id, pathao_store_id FROM employees WHERE id = " . (int)$empRow['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
                            if ($parentRow) {
                                $orderBranchId = !empty($parentRow['branch_id']) ? (int)$parentRow['branch_id'] : null;
                                if (!$orderCourierStoreId) $orderCourierStoreId = !empty($parentRow['pathao_store_id']) ? (int)$parentRow['pathao_store_id'] : null;
                            }
                        }
                    }
                } catch (Throwable) {}
            }

            $orderInsert = $pdo->prepare(
                'INSERT INTO orders (
                    tenant_id, branch_id, courier_store_id, order_number, customer_name, customer_phone, ip_address, device_fingerprint,
                    shipping_address, billing_address, total_amount, status, source_filename,
                    source_landing_page_id, assigned_employee_id, courier_total, courier_delivered, courier_cancelled,
                    courier_rate, trust_badge, trust_guide, trust_checked_at
                ) VALUES (
                    :tenant_id, :branch_id, :courier_store_id, :order_number, :customer_name, :customer_phone, :ip, :device,
                    :shipping_address, :billing_address, :total_amount, :status, :source_filename,
                    :source_landing_page_id, :assigned_employee_id, :c_tot, :c_del, :c_can, :c_rate, :badge, :guide, NOW()
                )'
            );

            $orderInsert->execute([
                'tenant_id' => $orderTenantId,
                'branch_id' => $orderBranchId,
                'courier_store_id' => $orderCourierStoreId,
                'order_number' => $orderNumber,
                'customer_name' => $input['full_name'],
                'customer_phone' => $phoneDigits,
                'ip' => $clientIp,
                'device' => $deviceFp,
                'shipping_address' => $checkoutData['shipping_address'],
                'billing_address' => $checkoutData['billing_address'],
                'total_amount' => number_format($checkoutData['total'], 2, '.', ''),
                'status' => $status,
                'source_filename' => $input['source_filename'] ?: null,
                'source_landing_page_id' => $finalLandingPageId,
                'assigned_employee_id' => $assignedEmployeeId,
                'c_tot' => (int)($trust['total'] ?? 0),
                'c_del' => (int)($trust['delivered'] ?? 0),
                'c_can' => (int)($trust['cancelled'] ?? 0),
                'c_rate' => (string)($trust['rate'] ?: 'New'),
                'badge' => (string)($trust['badge'] ?? 'new'),
                'guide' => (string)($trust['guide'] ?? ''),
            ]);

            $orderId = (int)$pdo->lastInsertId();
            $orderNumber = 'AR-' . $orderId;
            $pdo->prepare('UPDATE orders SET order_number = :order_number WHERE id = :id')->execute([
                'order_number' => $orderNumber,
                'id' => $orderId,
            ]);

            $customerEmail = trim((string)($input['email'] ?? ''));
            if ($customerEmail !== '') {
                try {
                    $pdo->prepare('UPDATE orders SET customer_email = :email WHERE id = :id')
                        ->execute(['email' => $customerEmail, 'id' => $orderId]);
                } catch (Throwable $emailEx) {}
            }

            if (!empty($checkoutData['order_items'])) {
                $itemInsert = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)');
                $stockUpdate = $pdo->prepare('UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - :qty) WHERE id = :pid');
                foreach ($checkoutData['order_items'] as $item) {
                    $itemInsert->execute([
                        'order_id' => $orderId,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price_per_unit' => number_format($item['price_per_unit'], 2, '.', ''),
                    ]);
                    if (!empty($item['product_id']) && (int)$item['product_id'] > 0) {
                        try {
                            $stockUpdate->execute(['qty' => max(1, (int)$item['quantity']), 'pid' => (int)$item['product_id']]);
                        } catch (Throwable $e) {}
                    }
                }
                require_once __DIR__ . '/warehouse_godown_deduction_service.php';
                WarehouseGodownDeductionService::deductOrderStock($pdo, $orderId, $tenantId, 'OnlineCheckout');
            }

            if ($assignedEmployeeId > 0) {
                try {
                    $oaStmt = $pdo->prepare('INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tenant_id = VALUES(tenant_id)');
                    $oaStmt->execute([$orderId, $assignedEmployeeId, $orderTenantId]);
                } catch (Throwable $oaEx) {}
            }

            $pdo->commit();

            try {
                require_once __DIR__ . '/abandoned_cart_service.php';
                AbandonedCartService::markAsRecovered($pdo, $phoneDigits, $orderId, $orderTenantId);
            } catch (Throwable) {}

            require_once __DIR__ . '/order_post_submission_dispatcher.php';
            OrderPostSubmissionDispatcher::dispatch($pdo, $orderId, $orderNumber, $checkoutData, $orderTenantId);


            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
            ];
        }
    }
}
