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
        $allMetaPixels = [];
        $rawPids = '';
        $sourceLpId = (int)($orderData['source_landing_page_id'] ?? 0);
        $sourceFilename = trim((string)($orderData['source_filename'] ?? ''));

        if ($sourceLpId > 0) {
            try {
                $stmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids FROM landing_pages WHERE id = ? LIMIT 1");
                $stmt->execute([$sourceLpId]);
                $lpRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($lpRow) {
                    $rawPids = !empty($lpRow['tracking_profile_ids']) ? (string)$lpRow['tracking_profile_ids'] : (string)($lpRow['tracking_profile_id'] ?? '');
                }
            } catch (Throwable $e) {}
        } elseif ($sourceFilename !== '') {
            try {
                $stmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1");
                $stmt->execute([$sourceFilename, $orderTenantId]);
                $lpRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$lpRow) {
                    $stmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids FROM landing_pages WHERE filename = ? LIMIT 1");
                    $stmt->execute([$sourceFilename]);
                    $lpRow = $stmt->fetch(PDO::FETCH_ASSOC);
                }
                if ($lpRow) {
                    $rawPids = !empty($lpRow['tracking_profile_ids']) ? (string)$lpRow['tracking_profile_ids'] : (string)($lpRow['tracking_profile_id'] ?? '');
                }
            } catch (Throwable $e) {}
        }

        if ($rawPids !== '') {
            $pids = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawPids)))));
            if (!empty($pids)) {
                $firstPid = $pids[0];
                if (empty($trackingOverrides) && function_exists('baby_katha_get_tracking_overrides_by_profile_id')) {
                    $trackingOverrides = baby_katha_get_tracking_overrides_by_profile_id($firstPid);
                }
                foreach ($pids as $pid) {
                    try {
                        $profStmt = $pdo->prepare("SELECT platform_config FROM tracking_profiles WHERE id = ? LIMIT 1");
                        $profStmt->execute([$pid]);
                        $cfgJson = $profStmt->fetchColumn();
                        if ($cfgJson) {
                            $cfg = json_decode((string)$cfgJson, true);
                            if (!empty($cfg['meta']['enabled']) && !empty($cfg['meta']['data']['pixel_id'])) {
                                $pxId = trim((string)$cfg['meta']['data']['pixel_id']);
                                if ($pxId !== '' && !isset($allMetaPixels[$pxId])) {
                                    $allMetaPixels[$pxId] = [
                                        'id' => $pxId,
                                        'test_code' => !empty($cfg['meta']['data']['test_event_code']) ? trim((string)$cfg['meta']['data']['test_event_code']) : ''
                                    ];
                                }
                            }
                        }
                    } catch (Throwable $e) {}
                }
            }
        }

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
        $customerEmail = strtolower(trim((string)($unmaskedCustomer['email'] ?? $orderData['email'] ?? $orderConfirmation['user_data']['email'] ?? '')));
        if ($customerEmail !== '' && filter_var($customerEmail, FILTER_VALIDATE_EMAIL) === false) $customerEmail = '';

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

        $lpFilename = basename((string)($orderData['source_filename'] ?? ''));
        $metaBrowserPayload = array_filter([
            'value' => round($total, 2),
            'currency' => $currencyCode,
            'content_type' => 'product',
            'contents' => $contents,
            'landing_page' => $lpFilename !== '' ? $lpFilename : null,
        ], fn($v) => $v !== null);
        $dataLayerPayload = [
            'event' => $defaultDataLayerEvent, 'eventId' => $eventId, 'currency' => $currencyCode,
            'ecommerce' => [
                'transaction_id' => $orderNumber, 'value' => round($total, 2), 'currency' => $currencyCode,
                'shipping' => round($shippingCharge, 2), 'tax' => 0.0, 'items' => $analyticsItems,
            ],
            'user_data' => array_filter(['phone' => $customerPhone, 'name' => $customerName, 'email' => $customerEmail]),
        ];

        $browserPurchasePayload = [
            'event_id' => $eventId, 'event_name' => $defaultMetaEventName,
            'ecommerce' => $dataLayerPayload['ecommerce'], 'user_data' => array_filter(['phone' => $customerPhone, 'email' => $customerEmail]),
        ];

        if ($isFirstTime) {
            require_once __DIR__ . '/thank_you_server_dispatch_helper.php';
            thank_you_dispatch_server_events(
                $orderData, $defaultMetaEventName, $eventId, $customerPhone,
                $customerName, $total, $shippingCharge, $currencyCode, $contents, $customerEmail
            );
        }

        $shouldRenderPixel = function_exists('baby_katha_tracking_requires_meta_pixel') ? baby_katha_tracking_requires_meta_pixel() : true;

        return [
            'is_first_time' => $isFirstTime, 'should_render_pixel' => $shouldRenderPixel,
            'should_push_purchase' => ($businessModel !== 'Landing Page'), 'data_layer_payload' => $dataLayerPayload,
            'meta_browser_payload' => $metaBrowserPayload, 'browser_purchase_payload' => $browserPurchasePayload,
            'meta_event_name' => $defaultMetaEventName, 'event_id' => $eventId,
            'customer_email' => $customerEmail,
            'total' => $total, 'currency_code' => $currencyCode,
            'all_meta_pixels' => array_values($allMetaPixels),
        ];
    }
}
