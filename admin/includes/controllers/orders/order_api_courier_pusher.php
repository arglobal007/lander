<?php
declare(strict_types=1);

/**
 * Order API Courier Dispatch Pusher (Steadfast & Pathao)
 * Modular pusher controller extracted from order_api_dispatch_controller.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

final class OrderApiCourierPusher
{
    public static function pushSteadfast(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) throw new RuntimeException('Invalid order ID.');
        self::assertRtoUnlocked($pdo, $orderId);

        $detail = lander_orders_fetch_detail($pdo, $scope, $orderId);
        $rawOrder = lander_orders_fetch_single($pdo, $orderId);
        if (!$rawOrder) throw new RuntimeException('Order data could not be retrieved.');
        self::assertCourierBookable($rawOrder);

        $items = $detail['items'] ?? [];
        $itemDescription = [];
        $totalQty = 0;
        foreach ($items as $item) {
            $qty = (int)$item['quantity'];
            $totalQty += $qty;
            $itemDescription[] = $item['product_name'] . ' x ' . $qty;
        }
        $itemDescriptionStr = implode(', ', $itemDescription);

        $storeName = function_exists('baby_katha_current_tenant') ? (baby_katha_current_tenant()['name'] ?? 'Online Store') : 'Online Store';
        $orderData = [
            'invoice' => $rawOrder['order_number'] ?? $rawOrder['id'],
            'recipient_name' => $rawOrder['customer_name'],
            'recipient_phone' => $rawOrder['customer_phone'],
            'recipient_address' => $rawOrder['shipping_address'] ?? '',
            'cod_amount' => (float)$rawOrder['total_amount'],
            'note' => 'Order from ' . $storeName,
            'weight' => 1,
            'item_quantity' => $totalQty > 0 ? $totalQty : 1,
            'item_description' => $itemDescriptionStr ?: 'Item'
        ];

        $orderTenantId = !empty($rawOrder['tenant_id']) ? (int)$rawOrder['tenant_id'] : 1;
        require_once dirname(__DIR__, 2) . '/courier/CourierHelper.php';
        require_once dirname(__DIR__, 2) . '/courier/Steadfast.php';
        try {
            CourierHelper::set_tenant_override($orderTenantId);
            $result = SteadfastCourier::create_order($orderData);
        } finally {
            CourierHelper::set_tenant_override(null);
        }

        if (isset($result['status']) && $result['status'] === 'error') {
            $msg = $result['message'] ?? 'Unknown error from Steadfast';
            if (is_array($msg)) $msg = json_encode($msg);
            throw new RuntimeException($msg);
        }

        if (isset($result['consignment']['consignment_id'])) {
            require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_service.php';
            CourierDispatchService::ensureSchema($pdo);
            $cid = (string)$result['consignment']['consignment_id'];
            $tcode = (string)($result['consignment']['tracking_code'] ?? $cid);
            $pdo->prepare("UPDATE orders SET status = 'courier', courier_provider = 'steadfast', consignment_id = ?, courier_tracking_code = ?, courier_status = 'in_review', dispatched_at = NOW() WHERE id = ?")
                ->execute([$cid, $tcode, $orderId]);
            lander_orders_add_note($pdo, $scope, $currentAdmin, $orderId, 
                "Pushed to Steadfast. CID: " . $cid . " Tracking: " . $tcode
            );
            try {
                $tenantId = !empty($rawOrder['tenant_id']) ? (int)$rawOrder['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
                $cacheFile = dirname(__DIR__, 4) . '/includes/services/fast_transient_cache.php';
                if (file_exists($cacheFile)) {
                    require_once $cacheFile;
                    FastTransientCache::forgetTenant($tenantId);
                }
                require_once dirname(__DIR__, 4) . '/includes/services/order_materialized_state_engine.php';
                OrderMaterializedStateEngine::rebuildMaterializedState($pdo, (int)$tenantId);
            } catch (Throwable $e) {}
            try {
                require_once dirname(__DIR__, 4) . '/includes/services/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.courier_dispatched', $orderId, [
                    'courier' => 'steadfast',
                    'consignment_id' => $cid,
                    'tracking_code' => $tcode,
                    'status' => 'courier'
                ]);
            } catch (Throwable $e) {}
        }

        $respond([
            'success' => true,
            'message' => 'Order pushed to Steadfast successfully!',
            'result' => $result
        ]);
    }

    public static function pushPathao(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        $cityId = (int)($payload['city_id'] ?? 0);
        $zoneId = (int)($payload['zone_id'] ?? 0);

        if ($orderId <= 0) throw new RuntimeException('Invalid order ID.');
        if ($cityId <= 0 || $zoneId <= 0) throw new RuntimeException('City and Zone are required for Pathao.');
        self::assertRtoUnlocked($pdo, $orderId);

        $detail = lander_orders_fetch_detail($pdo, $scope, $orderId);
        $rawOrder = lander_orders_fetch_single($pdo, $orderId);
        if (!$rawOrder) throw new RuntimeException('Order data could not be retrieved.');
        self::assertCourierBookable($rawOrder);

        $items = $detail['items'] ?? [];
        $itemDescription = [];
        $totalQty = 0;
        foreach ($items as $item) {
            $qty = (int)$item['quantity'];
            $totalQty += $qty;
            $itemDescription[] = $item['product_name'] . ' x ' . $qty;
        }
        $itemDescriptionStr = implode(', ', $itemDescription);

        $orderData = [
            'merchant_order_id' => $rawOrder['order_number'] ?? (string)$rawOrder['id'],
            'recipient_name' => $rawOrder['customer_name'],
            'recipient_phone' => $rawOrder['customer_phone'],
            'recipient_address' => $rawOrder['shipping_address'] ?? '', 
            'recipient_city' => $cityId,
            'recipient_zone' => $zoneId,
            'amount_to_collect' => (float)$rawOrder['total_amount'],
            'item_quantity' => $totalQty > 0 ? $totalQty : 1,
            'item_description' => $itemDescriptionStr ?: 'Item',
            'delivery_type' => 48,
            'item_type' => 2,
        ];

        $resolvedStoreId = 0;
        require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_helper.php';
        $resolvedStoreId = CourierDispatchHelper::resolveStoreId($pdo, $rawOrder, $payload);
        if ($resolvedStoreId > 0) {
            $orderData['store_id'] = $resolvedStoreId;
        }

        $orderTenantId = !empty($rawOrder['tenant_id']) ? (int)$rawOrder['tenant_id'] : 1;
        require_once dirname(__DIR__, 2) . '/courier/CourierHelper.php';
        require_once dirname(__DIR__, 2) . '/courier/Pathao.php';
        try {
            CourierHelper::set_tenant_override($orderTenantId);
            $result = PathaoCourier::create_order($orderData);
        } finally {
            CourierHelper::set_tenant_override(null);
        }

        if (isset($result['type']) && $result['type'] === 'error') {
            $msg = $result['message'] ?? 'Unknown error from Pathao';
            if (isset($result['errors']) && is_array($result['errors'])) {
                $msg .= ' ' . json_encode($result['errors']);
            }
            throw new RuntimeException($msg);
        }

        if (isset($result['consignment_id'])) {
            require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_service.php';
            CourierDispatchService::ensureSchema($pdo);
            $cid = (string)$result['consignment_id'];
            $fee = (float)($result['delivery_fee'] ?? 0);
            $storeSql = ($resolvedStoreId > 0) ? ", courier_store_id = ?" : "";
            $updParams = [$cid, $cid, $fee];
            if ($resolvedStoreId > 0) $updParams[] = $resolvedStoreId;
            $updParams[] = $orderId;
            $pdo->prepare("UPDATE orders SET status = 'courier', courier_provider = 'pathao', consignment_id = ?, courier_tracking_code = ?, courier_status = 'Pending', courier_fee = ?{$storeSql}, dispatched_at = NOW() WHERE id = ?")
                ->execute($updParams);
            lander_orders_add_note($pdo, $scope, $currentAdmin, $orderId, 
                "Pushed to Pathao. CID: " . $cid . " Fee: " . $fee
            );
            try {
                $tenantId = !empty($rawOrder['tenant_id']) ? (int)$rawOrder['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
                $cacheFile = dirname(__DIR__, 4) . '/includes/services/fast_transient_cache.php';
                if (file_exists($cacheFile)) {
                    require_once $cacheFile;
                    FastTransientCache::forgetTenant($tenantId);
                }
                require_once dirname(__DIR__, 4) . '/includes/services/order_materialized_state_engine.php';
                OrderMaterializedStateEngine::rebuildMaterializedState($pdo, (int)$tenantId);
            } catch (Throwable $e) {}
            try {
                require_once dirname(__DIR__, 4) . '/includes/services/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.courier_dispatched', $orderId, [
                    'courier' => 'pathao',
                    'consignment_id' => $cid,
                    'tracking_code' => $cid,
                    'status' => 'courier'
                ]);
            } catch (Throwable $e) {}
        }

        $respond([
            'success' => true,
            'message' => 'Order pushed to Pathao successfully!',
            'result' => $result
        ]);
    }

    /**
     * Cancelled, deleted or explicit test orders (customer_name like
     * "TEST ORDER" / "TEST - CANCEL") must never be booked with a courier,
     * even if a stale page or direct API call still sends the request.
     */
    private static function assertCourierBookable(array $rawOrder): void
    {
        $status = strtolower(trim((string)($rawOrder['status'] ?? '')));
        if (in_array($status, ['cancelled', 'canceled', 'cancel'], true)) {
            throw new RuntimeException('বাতিল অর্ডার কুরিয়ারে বুক করা যাবে না।');
        }
        if (!empty($rawOrder['deleted_at'])) {
            throw new RuntimeException('ডিলিট করা অর্ডার কুরিয়ারে বুক করা যাবে না।');
        }
        if (preg_match('/^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i', (string)($rawOrder['customer_name'] ?? '')) === 1) {
            throw new RuntimeException('টেস্ট অর্ডার কুরিয়ারে বুক করা যাবে না।');
        }
    }

    private static function assertRtoUnlocked(PDO $pdo, int $orderId): void
    {
        $rtoFile = dirname(__DIR__, 4) . '/includes/services/rto_prevention_service.php';
        if (file_exists($rtoFile)) {
            require_once $rtoFile;
            $rtoLock = RtoPreventionService::isOrderDispatchLocked($pdo, $orderId);
            if (!empty($rtoLock['locked'])) {
                throw new RuntimeException('RTO হোল্ড লক: ' . $rtoLock['reason']);
            }
        }
    }
}
