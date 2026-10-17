<?php
declare(strict_types=1);

/**
 * Thank You Tracking Service
 * FAANG-grade idempotent tracking orchestrator for Meta Pixel, CAPI, GTM, and GA4 (< 250 lines).
 */

if (!function_exists('thank_you_ensure_pixel_column')) {
    function thank_you_ensure_pixel_column(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) return;
        try {
            $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS pixel_tracked_at DATETIME DEFAULT NULL");
        } catch (Throwable $e) {
            try { $pdo->exec("ALTER TABLE orders ADD COLUMN pixel_tracked_at DATETIME DEFAULT NULL"); } catch (Throwable $ignored) {}
        }
        $checked = true;
    }
}

if (!function_exists('thank_you_claim_order_tracking')) {
    /**
     * Atomically claims tracking execution for an order.
     * Returns true ONLY on the first attempt, preventing duplicate fires on reloads.
     */
    function thank_you_claim_order_tracking(PDO $pdo, int $orderId): bool
    {
        if ($orderId <= 0) return false;
        thank_you_ensure_pixel_column($pdo);

        $dbExecuted = false;
        try {
            $stmt = $pdo->prepare("UPDATE orders SET pixel_tracked_at = NOW() WHERE id = ? AND pixel_tracked_at IS NULL");
            $stmt->execute([$orderId]);
            $dbExecuted = true;
            if ($stmt->rowCount() > 0) {
                if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['tracked_orders'][] = $orderId;
                return true;
            }
            return false;
        } catch (Throwable $e) {
            error_log('[ThankYouTracking] Database claim error: ' . $e->getMessage());
        }

        if (!$dbExecuted && session_status() === PHP_SESSION_ACTIVE) {
            $sessionTracked = $_SESSION['tracked_orders'] ?? [];
            if (!in_array($orderId, $sessionTracked, true)) {
                $_SESSION['tracked_orders'][] = $orderId;
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('thank_you_process_order_tracking')) {
    /**
     * Orchestrates browser and server-side tracking payloads for an order.
     */
    function thank_you_process_order_tracking(PDO $pdo, array $orderData, ?array $orderConfirmation, array $trackingOverrides, array $unmaskedCustomer): array
    {
        $orderId = (int)($orderData['order_id'] ?? 0);
        $orderNumber = (string)($orderData['order_number'] ?? sprintf('ORD-%06d', $orderId));
        $total = (float)($orderData['total'] ?? 0);
        $shippingCharge = (float)($orderData['shipping_charge'] ?? 0);
        $currencyCode = function_exists('baby_katha_tracking_currency') ? baby_katha_tracking_currency() : 'BDT';

        $orderTenantId = (int)($orderData['tenant_id'] ?? 1);
        if (empty($trackingOverrides) && $orderTenantId > 1) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM tracking_profiles WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$orderTenantId]);
                $tProfileId = (int)$stmt->fetchColumn();
                if ($tProfileId > 0 && function_exists('baby_katha_get_tracking_overrides_by_profile_id')) {
                    $trackingOverrides = baby_katha_get_tracking_overrides_by_profile_id($tProfileId);
                }
            } catch (Throwable $e) {}
        }

        if (!empty($trackingOverrides) && function_exists('baby_katha_set_tracking_override')) {
            baby_katha_set_tracking_override($trackingOverrides);
        }

        $isFirstTime = thank_you_claim_order_tracking($pdo, $orderId);
        $businessModel = function_exists('baby_katha_business_model') ? baby_katha_business_model() : 'E-commerce';
        $defaultMetaEventName = ($businessModel === 'Landing Page') ? 'Lead' : 'Purchase';
        $defaultDataLayerEvent = ($businessModel === 'Landing Page') ? 'generate_lead' : 'purchase';

        $eventId = trim((string)($orderConfirmation['event_id'] ?? $orderConfirmation['transaction_id'] ?? $orderNumber));
        if ($eventId === '') {
            $eventId = function_exists('baby_katha_generate_tracking_event_id') ? baby_katha_generate_tracking_event_id('purchase') : $orderNumber;
        }
        if (function_exists('baby_katha_tracking_store_event_id')) baby_katha_tracking_store_event_id('purchase', $eventId);

        $customerName = trim((string)($unmaskedCustomer['name'] ?? $orderData['full_name'] ?? ''));
        $customerPhone = preg_replace('/\D+/', '', (string)($unmaskedCustomer['phone'] ?? $orderData['phone'] ?? ''));

        $analyticsItems = [];
        $contents = [];
        if (!empty($orderData['products']) && is_array($orderData['products'])) {
            foreach ($orderData['products'] as $product) {
                if (empty($product['name'])) continue;
                $pId = substr(md5($product['name']), 0, 12);
                $pQty = (int)($product['quantity'] ?? 1);
                $pPrice = (float)($product['price_per_unit'] ?? $product['price'] ?? 0);
                $analyticsItems[] = ['item_id' => $pId, 'item_name' => $product['name'], 'price' => round($pPrice, 2), 'quantity' => $pQty];
                $contents[] = ['id' => $pId, 'quantity' => $pQty, 'item_price' => round($pPrice, 2)];
            }
        }

        $metaBrowserPayload = ['value' => round($total, 2), 'currency' => $currencyCode, 'contents' => $contents];
        $dataLayerPayload = [
            'event' => $defaultDataLayerEvent, 'eventId' => $eventId, 'currency' => $currencyCode,
            'ecommerce' => [
                'transaction_id' => $orderNumber, 'value' => round($total, 2), 'currency' => $currencyCode,
                'shipping' => round($shippingCharge, 2), 'tax' => 0.0, 'items' => $analyticsItems,
            ],
            'user_data' => array_filter(['phone' => $customerPhone, 'name' => $customerName]),
        ];

        $browserPurchasePayload = [
            'event_id' => $eventId, 'event_name' => $defaultMetaEventName,
            'ecommerce' => $dataLayerPayload['ecommerce'], 'user_data' => array_filter(['phone' => $customerPhone]),
        ];

        $shouldSendCapi = $isFirstTime && (function_exists('baby_katha_tracking_requires_capi') ? baby_katha_tracking_requires_capi() : true);
        if ($shouldSendCapi && function_exists('baby_katha_dispatch_tracking_server_event')) {
            $fbp = $_COOKIE['_fbp'] ?? null;
            $fbc = $_COOKIE['_fbc'] ?? ($orderData['fbc'] ?? null);

            $parts = explode(' ', $customerName);
            $lastName = array_pop($parts);
            $firstName = implode(' ', $parts) ?: $lastName;
            if ($firstName === $lastName) $lastName = '';

            $clientIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
            if (str_contains($clientIp, ',')) $clientIp = trim(explode(',', $clientIp)[0]);

            $city = null;
            $addr = (string)($orderData['address'] ?? '');
            $districts = [
                'dhaka' => ['ঢাকা', 'dhaka'], 'chittagong' => ['চট্টগ্রাম', 'chittagong', 'ctg'],
                'mymensingh' => ['ময়মনসিংহ', 'mymensingh'], 'bogura' => ['বগুড়া', 'bogura', 'bogra'],
                'feni' => ['ফেনী', 'feni'], 'gazipur' => ['গাজীপুর', 'gazipur'],
                'narayanganj' => ['নারায়ণগঞ্জ', 'narayanganj'], 'rajshahi' => ['রাজশাহী', 'rajshahi'],
                'khulna' => ['খুলনা', 'khulna'], 'barishal' => ['বরিশাল', 'barishal'],
                'sylhet' => ['সিলেট', 'sylhet'], 'rangpur' => ['রংপুর', 'rangpur'],
                'cumilla' => ['কুমিল্লা', 'comilla', 'cumilla'], 'coxsbazar' => ['কক্সবাজার', 'coxsbazar'],
            ];
            foreach ($districts as $code => $keywords) {
                foreach ($keywords as $kw) {
                    if (mb_stripos($addr, $kw) !== false) { $city = $code; break 2; }
                }
            }

            $capiPayload = [
                'event_name' => $defaultMetaEventName, 'event_id' => $eventId, 'event_time' => time(),
                'pixel_id' => function_exists('baby_katha_meta_pixel_id') ? baby_katha_meta_pixel_id() : '',
                'access_token' => function_exists('baby_katha_meta_capi_token') ? baby_katha_meta_capi_token() : '',
                'source_url' => (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/thank_you.php',
                'custom_data' => ['currency' => $currencyCode, 'value' => round($total, 2), 'shipping' => round($shippingCharge, 2), 'tax' => 0.0, 'contents' => $contents],
                'user_data' => array_filter([
                    'phone' => $customerPhone, 'fn' => $firstName, 'ln' => $lastName, 'ct' => $city, 'country' => 'bd',
                    'external_id' => $eventId, 'fbp' => $fbp, 'fbc' => $fbc,
                    'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null, 'client_ip_address' => $clientIp !== '' ? $clientIp : null,
                ]),
                'page_filename' => basename((string)($orderData['source_filename'] ?? '')),
                'test_event_code' => function_exists('baby_katha_tracking_config') ? (baby_katha_tracking_config()['test_event_code'] ?? null) : null,
            ];

            try {
                baby_katha_dispatch_tracking_server_event(array_filter($capiPayload));
            } catch (Throwable $e) {
                if (function_exists('baby_katha_tracking_log')) {
                    baby_katha_tracking_log('purchase.capi.error', ['event_id' => $eventId, 'message' => $e->getMessage()]);
                }
            }
        }

        if ($isFirstTime && file_exists(dirname(__DIR__) . '/services/tiktok_events_api_service.php')) {
            require_once dirname(__DIR__) . '/services/tiktok_events_api_service.php';
            try {
                TikTokEventsApiService::dispatchCompletePayment($orderData, $eventId);
            } catch (Throwable $ttEx) {
                error_log('[TikTokEventsApi] Dispatch failed: ' . $ttEx->getMessage());
            }
        }

        $shouldRenderPixel = function_exists('baby_katha_tracking_requires_meta_pixel') ? baby_katha_tracking_requires_meta_pixel() : true;

        return [
            'is_first_time' => $isFirstTime, 'should_render_pixel' => $shouldRenderPixel,
            'should_push_purchase' => ($businessModel !== 'Landing Page'), 'data_layer_payload' => $dataLayerPayload,
            'meta_browser_payload' => $metaBrowserPayload, 'browser_purchase_payload' => $browserPurchasePayload,
            'meta_event_name' => $defaultMetaEventName, 'event_id' => $eventId,
            'total' => $total, 'currency_code' => $currencyCode,
        ];
    }
}
