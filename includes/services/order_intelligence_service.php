<?php
declare(strict_types=1);

/**
 * Order Intelligence Service
 * FAANG-Grade Service: Triggers background intelligence hooks (fraud check,
 * duplicate tagging, RTO prevention, affiliates, gamified funnel recovery)
 * and structures multi-channel tracking payloads (Meta Pixel, CAPI, GA4).
 */

if (!class_exists('OrderIntelligenceService')) {
    final class OrderIntelligenceService
    {
        /**
         * Fire background intelligence hooks (Fraud check, duplicate tagging, RTO prevention, Affiliates, Spin Wheel).
         */
        public static function triggerPostOrderHooks(PDO $pdo, int $orderId, array $input, float $total, array $post): void
        {
            $phoneDigits = $input['clean_phone'];
            $customerName = $input['full_name'];
            $shippingAddress = $input['address'];

            try {
                $fraudHelperPath = LANDER_ROOT_PATH . '/includes/FraudCheckHelper.php';
                if (file_exists($fraudHelperPath)) {
                    require_once $fraudHelperPath;
                    FraudCheckHelper::checkAndSave($phoneDigits, $pdo);
                }
            } catch (Throwable $e) {}

            try {
                $dupServicePath = LANDER_ROOT_PATH . '/includes/services/duplicate_service.php';
                if (file_exists($dupServicePath)) {
                    require_once $dupServicePath;
                    if (class_exists('DuplicateService')) {
                        DuplicateService::evaluate_and_tag($pdo, $orderId, $phoneDigits, $customerName, $shippingAddress);
                    }
                }
            } catch (Throwable $e) {}

            try {
                $rtoServicePath = LANDER_ROOT_PATH . '/includes/services/rto_prevention_service.php';
                if (file_exists($rtoServicePath)) {
                    require_once $rtoServicePath;
                    if (class_exists('RtoPreventionService')) {
                        RtoPreventionService::evaluateOrderRisk($pdo, $orderId, false);
                    }
                }
            } catch (Throwable $e) {}

            try {
                $affCode = trim((string)($post['referral_code'] ?? ($_COOKIE['_kb_affiliate'] ?? '')));
                if ($affCode !== '') {
                    $affServicePath = LANDER_ROOT_PATH . '/includes/services/affiliate_partner_service.php';
                    if (file_exists($affServicePath)) {
                        require_once $affServicePath;
                        if (class_exists('AffiliatePartnerService')) {
                            AffiliatePartnerService::recordOrderAffiliation($pdo, $orderId, $affCode, $total);
                        }
                    }
                }
            } catch (Throwable $e) {}

            try {
                $abPath = LANDER_ROOT_PATH . '/includes/services/abandoned_cart_service.php';
                if (file_exists($abPath)) {
                    require_once $abPath;
                    if (class_exists('AbandonedCartService')) {
                        $tStmt = $pdo->prepare('SELECT tenant_id FROM orders WHERE id = ? LIMIT 1');
                        $tStmt->execute([$orderId]);
                        $ordTid = (int)$tStmt->fetchColumn() ?: 1;
                        AbandonedCartService::markAsRecovered($pdo, $phoneDigits, $orderId, $ordTid);
                    }
                }
                $couponUsed = trim((string)($post['coupon_code'] ?? $post['coupon'] ?? ''));
                $pdo->prepare("UPDATE `spin_wheel_leads` SET `is_redeemed` = 1, `order_id` = ? WHERE (`customer_phone` = ? OR `prize_code` = ?) AND `is_redeemed` = 0 LIMIT 1")->execute([$orderId, $phoneDigits, $couponUsed ?: '___NONE___']);
            } catch (Throwable $e) {}

            try {
                $waServicePath = LANDER_ROOT_PATH . '/includes/services/whatsapp_order_notification_service.php';
                if (file_exists($waServicePath)) {
                    require_once $waServicePath;
                    if (class_exists('WhatsAppOrderNotificationService')) {
                        $tStmt = $pdo->prepare('SELECT tenant_id FROM orders WHERE id = ? LIMIT 1');
                        $tStmt->execute([$orderId]);
                        $ordTid = (int)$tStmt->fetchColumn() ?: 1;
                        WhatsAppOrderNotificationService::dispatchOrderReceipt($pdo, $orderId, $ordTid);
                    }
                }
            } catch (Throwable $e) {}

            try {
                $syncPath = LANDER_ROOT_PATH . '/includes/services/sync_webhook_dispatcher.php';
                if (file_exists($syncPath)) {
                    require_once $syncPath;
                    if (class_exists('SyncWebhookDispatcher')) {
                        SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', $orderId, ['source' => 'storefront_checkout']);
                    }
                }
            } catch (Throwable $e) {}
        }

        /**
         * Prepare Thank You and Server-Side Meta/GA4 tracking confirmation sessions.
         */
        public static function prepareConfirmationSessions(array $orderResult, array $input, array $checkoutData): void
        {
            $shippingLabel = $input['delivery_location'] === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka';
            $_SESSION['thank_you_data'] = [
                'order_id' => $orderResult['order_id'],
                'order_number' => $orderResult['order_number'],
                'full_name' => $input['full_name'],
                'phone' => $input['clean_phone'],
                'address' => $checkoutData['billing_address'],
                'shipping_label' => $shippingLabel,
                'subtotal' => $checkoutData['subtotal'],
                'shipping_charge' => $checkoutData['shipping_charge'],
                'total' => $checkoutData['total'],
                'products' => $checkoutData['session_products'],
                'source_filename' => $input['source_filename'],
                'source_landing_page_id' => $checkoutData['source_landing_page_id'],
            ];

            $businessModel = baby_katha_business_model();
            $effectiveTracking = $checkoutData['tracking_effective'] ?? [];
            $trackingPlan = $effectiveTracking['tracking_plan'] ?? baby_katha_tracking_plan();
            $currencyCode = baby_katha_tracking_currency();
            $eventName = $businessModel === 'Landing Page' ? 'generate_lead' : 'purchase';
            $metaEventName = $businessModel === 'Landing Page' ? 'Lead' : 'Purchase';

            $_SESSION['order_confirmation_data'] = [
                'business_model' => $businessModel,
                'tracking_plan' => $trackingPlan,
                'transaction_id' => $orderResult['order_number'],
                'event_name' => $eventName,
                'meta_event_name' => $metaEventName,
                'event_id' => $orderResult['order_number'],
                'value' => (float)$checkoutData['total'],
                'currency' => $currencyCode,
                'shipping' => (float)$checkoutData['shipping_charge'],
                'tax' => 0.0,
                'items' => $checkoutData['tracking_items'],
                'user_data' => [
                    'name' => $input['full_name'],
                    'phone' => $input['clean_phone'],
                    'city' => $input['city'],
                ],
                'lead_context' => [
                    'lead_id' => $orderResult['order_number'],
                    'lead_type' => 'checkout_completion',
                ],
                'source_filename' => $input['source_filename'],
                'source_landing_page_id' => $checkoutData['source_landing_page_id'],
                'tracking_context' => $effectiveTracking,
                'tracking_overrides' => $checkoutData['tracking_overrides'] ?? [],
            ];

            unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);
        }
    }
}
