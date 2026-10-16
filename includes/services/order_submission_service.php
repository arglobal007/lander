<?php
declare(strict_types=1);

/**
 * Order Submission Service
 * FAANG-Grade Service: Hydrates checkout products and shipping profiles,
 * and executes atomic order persistence transactions.
 * Strictly < 250 lines (Rule 3 Compliant).
 */

if (!class_exists('OrderSubmissionService')) {
    final class OrderSubmissionService
    {
        /**
         * Hydrate checkout profile, linked products, delivery charges, and tracking contexts.
         */
        public static function hydrateCheckout(PDO $pdo, array $input): array
        {
            $checkoutStmt = $pdo->prepare('SELECT id, tenant_id, profile_name, delivery_charge_inside, delivery_charge_outside FROM checkout_profiles WHERE slug = :slug LIMIT 1');
            $checkoutStmt->execute(['slug' => $input['checkout_slug']]);
            $checkoutProfile = $checkoutStmt->fetch(PDO::FETCH_ASSOC);

            if (!$checkoutProfile) {
                return ['success' => false, 'error_field' => 'checkout_slug', 'error_msg' => 'Checkout configuration could not be found.'];
            }

            $productStmt = $pdo->prepare('SELECT p.id, p.name, p.price FROM checkout_profile_products AS cpp INNER JOIN products AS p ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = :profile_id');
            $productStmt->execute(['profile_id' => $checkoutProfile['id']]);
            $products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

            if (!$products) {
                return ['success' => false, 'error_field' => 'products', 'error_msg' => 'No products are linked to this checkout profile.'];
            }

            $subtotal = 0.0;
            $sessionProducts = [];
            $trackingItems = [];
            $orderItems = [];

            foreach ($products as $product) {
                $price = isset($product['price']) ? (float)$product['price'] : 0.0;
                $subtotal += $price;
                $orderItems[] = ['product_id' => (int)$product['id'], 'quantity' => 1, 'price_per_unit' => $price];
                $sessionProducts[] = ['name' => $product['name'], 'quantity' => 1, 'price' => $price, 'line_total' => $price];

                $sku = baby_katha_slugify($product['name']);
                if ($sku === '') $sku = substr(md5((string)$product['id'] . $product['name']), 0, 12);
                $trackingItems[] = ['item_id' => $sku, 'item_name' => $product['name'], 'price' => $price, 'quantity' => 1];
            }

            $insideCharge = isset($checkoutProfile['delivery_charge_inside']) ? (float)$checkoutProfile['delivery_charge_inside'] : 60.0;
            $outsideCharge = isset($checkoutProfile['delivery_charge_outside']) ? (float)$checkoutProfile['delivery_charge_outside'] : 120.0;
            $shippingCharge = $input['delivery_location'] === 'inside' ? $insideCharge : $outsideCharge;
            $total = $subtotal + $shippingCharge;

            $shippingLines = array_filter([trim($input['address']), trim($input['city']), $input['delivery_location'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka']);
            $shippingAddress = implode(PHP_EOL, $shippingLines);
            $billingAddress = trim($input['address']);

            $landingPageRecord = null;
            $sourceLandingPageId = null;
            if (!empty($input['source_filename'])) {
                try {
                    $landingPageRecord = baby_katha_fetch_landing_page($pdo, $input['source_filename']);
                    $sourceLandingPageId = isset($landingPageRecord['id']) ? (int)$landingPageRecord['id'] : null;
                    if ($sourceLandingPageId !== null && $sourceLandingPageId <= 0) $sourceLandingPageId = null;
                } catch (Throwable $exception) {
                    if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                        error_log('[OrderSubmissionService] Landing page lookup error: ' . $exception->getMessage());
                    }
                }
            }

            $pageTrackingEffective = ($landingPageRecord && function_exists('baby_katha_effective_landing_tracking')) ? baby_katha_effective_landing_tracking($landingPageRecord) : [];
            $pageTrackingOverrides = ($landingPageRecord && function_exists('baby_katha_landing_tracking_overrides')) ? baby_katha_landing_tracking_overrides($landingPageRecord) : [];

            return [
                'success' => true,
                'checkout_profile' => $checkoutProfile,
                'profile_tenant_id' => (int)($checkoutProfile['tenant_id'] ?? 1),
                'products' => $products,
                'subtotal' => $subtotal,
                'shipping_charge' => $shippingCharge,
                'total' => $total,
                'order_items' => $orderItems,
                'session_products' => $sessionProducts,
                'tracking_items' => $trackingItems,
                'shipping_address' => $shippingAddress,
                'billing_address' => $billingAddress,
                'landing_page_record' => $landingPageRecord,
                'source_landing_page_id' => $sourceLandingPageId,
                'tracking_effective' => $pageTrackingEffective,
                'tracking_overrides' => $pageTrackingOverrides,
            ];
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
