<?php
declare(strict_types=1);

/**
 * Thank You Server-Side Tracking Dispatch Helper
 * Dispatches Meta CAPI and TikTok Server Events for confirmed orders.
 * Strictly modular (< 90 lines, FAANG Modular Rule 3).
 */

if (!function_exists('thank_you_dispatch_server_events')) {
    function thank_you_dispatch_server_events(
        array $orderData,
        string $defaultMetaEventName,
        string $eventId,
        string $customerPhone,
        string $customerName,
        float $total,
        float $shippingCharge,
        string $currencyCode,
        array $contents
    ): void {
        $shouldSendCapi = function_exists('baby_katha_tracking_requires_capi') ? baby_katha_tracking_requires_capi() : true;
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

        if (file_exists(dirname(__DIR__) . '/services/tiktok_events_api_service.php')) {
            require_once dirname(__DIR__) . '/services/tiktok_events_api_service.php';
            try {
                TikTokEventsApiService::dispatchCompletePayment($orderData, $eventId);
            } catch (Throwable $ttEx) {
                error_log('[TikTokEventsApi] Dispatch failed: ' . $ttEx->getMessage());
            }
        }
    }
}
