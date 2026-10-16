<?php
declare(strict_types=1);

/**
 * Order Checkout Hydrator Engine
 * Hydrates checkout profiles, linked product entities, delivery fee resolution, and tracking contexts.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 *
 * @version 2.0.0
 */

final class OrderCheckoutHydrator
{
    public static function hydrate(PDO $pdo, array $input): array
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
                    error_log('[OrderCheckoutHydrator] Landing page lookup error: ' . $exception->getMessage());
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
}
