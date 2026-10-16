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
            $trustFile = LANDER_ROOT_PATH . '/includes/services/trust_score_service.php';
            if (file_exists($trustFile)) {
                require_once $trustFile;
                if (class_exists('TrustScoreService')) {
                    baby_katha_ensure_trust_schema($pdo);
                    $trust = TrustScoreService::get_or_fetch($phoneDigits);
                }
            }

            if (!function_exists('baby_katha_current_tenant_id')) {
                $resolverPath = LANDER_ROOT_PATH . '/includes/services/tenant_resolver_service.php';
                if (file_exists($resolverPath)) require_once $resolverPath;
            }
            $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            $landingPageRecord = $checkoutData['landing_page_record'] ?? null;
            $lpTenantId = !empty($landingPageRecord['tenant_id']) ? (int)$landingPageRecord['tenant_id'] : null;
            $profTenantId = !empty($checkoutData['profile_tenant_id']) ? (int)$checkoutData['profile_tenant_id'] : null;

            if ($lpTenantId !== null && $lpTenantId > 0) {
                $orderTenantId = $lpTenantId;
            } elseif ($profTenantId !== null && $profTenantId > 0) {
                $orderTenantId = $profTenantId;
            } elseif ($activeHostTenantId > 1) {
                $orderTenantId = $activeHostTenantId;
            } else {
                $orderTenantId = 1;
            }

            $pdo->beginTransaction();

            $orderNumber = baby_katha_generate_order_number();
            $status = 'Pending';

            $orderInsert = $pdo->prepare(
                'INSERT INTO orders (
                    tenant_id, order_number, customer_name, customer_phone, ip_address, device_fingerprint,
                    shipping_address, billing_address, total_amount, status, source_filename,
                    source_landing_page_id, courier_total, courier_delivered, courier_cancelled,
                    courier_rate, trust_badge, trust_guide, trust_checked_at
                ) VALUES (
                    :tenant_id, :order_number, :customer_name, :customer_phone, :ip, :device,
                    :shipping_address, :billing_address, :total_amount, :status, :source_filename,
                    :source_landing_page_id, :c_tot, :c_del, :c_can, :c_rate, :badge, :guide, NOW()
                )'
            );

            $orderInsert->execute([
                'tenant_id' => $orderTenantId,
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
                'source_landing_page_id' => $checkoutData['source_landing_page_id'],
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
            }

            $pdo->commit();

            require_once __DIR__ . '/order_post_submission_dispatcher.php';
            OrderPostSubmissionDispatcher::dispatch($pdo, $orderId, $orderNumber, $checkoutData, $orderTenantId);


            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
            ];
        }
    }
}
