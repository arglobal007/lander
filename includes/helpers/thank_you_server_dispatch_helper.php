<?php
declare(strict_types=1);

/**
 * Thank You Server-Side Tracking Dispatch Helper
 * Dispatches Meta CAPI and TikTok Server Events for confirmed orders.
 * Strictly modular (< 130 lines, FAANG Modular Rule 3).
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
        array $contents,
        string $customerEmail = ''
    ): void {
        $shouldSendCapi = function_exists('baby_katha_tracking_requires_capi') ? baby_katha_tracking_requires_capi() : true;
        if ($shouldSendCapi && function_exists('baby_katha_dispatch_tracking_server_event')) {
            $fbp = $_COOKIE['_fbp'] ?? ($orderData['fbp'] ?? null);
            $fbc = $_COOKIE['_fbc'] ?? ($orderData['fbc'] ?? null);

            $cleanPhoneDigits = preg_replace('/\D+/', '', $customerPhone);
            if (str_starts_with($cleanPhoneDigits, '01') && strlen($cleanPhoneDigits) === 11) {
                $e164Phone = '88' . $cleanPhoneDigits;
            } elseif (str_starts_with($cleanPhoneDigits, '8801') && strlen($cleanPhoneDigits) === 13) {
                $e164Phone = $cleanPhoneDigits;
            } else {
                $e164Phone = $cleanPhoneDigits;
            }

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
                'source_url' => (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/thank_you.php',
                'custom_data' => array_filter([
                    'currency' => $currencyCode,
                    'value' => round($total, 2),
                    'shipping' => round($shippingCharge, 2),
                    'tax' => 0.0,
                    'contents' => $contents,
                    'landing_page' => basename((string)($orderData['source_filename'] ?? '')) ?: null,
                ], fn($v) => $v !== null),
                'user_data' => array_filter([
                    'phone' => $e164Phone !== '' ? $e164Phone : $customerPhone, 'email' => $customerEmail !== '' ? strtolower(trim($customerEmail)) : null, 'fn' => $firstName, 'ln' => $lastName, 'ct' => $city, 'country' => 'bd',
                    'external_id' => $eventId, 'fbp' => $fbp, 'fbc' => $fbc,
                    'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null, 'client_ip_address' => $clientIp !== '' ? $clientIp : null,
                ]),
                'page_filename' => basename((string)($orderData['source_filename'] ?? '')),
            ];

            // Resolve all Multi-Profile CAPI Targets
            $capiTargets = [];
            $sourceLpId = (int)($orderData['source_landing_page_id'] ?? 0);
            $sourceFilename = trim((string)($orderData['source_filename'] ?? ''));
            $orderTenantId = (int)($orderData['tenant_id'] ?? 1);

            try {
                $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
                if ($pdo) {
                    $rawPids = '';
                    if ($sourceLpId > 0) {
                        $lpStmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids FROM landing_pages WHERE id = ? LIMIT 1");
                        $lpStmt->execute([$sourceLpId]);
                        $lpRow = $lpStmt->fetch(PDO::FETCH_ASSOC);
                        if ($lpRow) {
                            $rawPids = !empty($lpRow['tracking_profile_ids']) ? (string)$lpRow['tracking_profile_ids'] : (string)($lpRow['tracking_profile_id'] ?? '');
                        }
                    } elseif ($sourceFilename !== '') {
                        $lpStmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC LIMIT 1");
                        $lpStmt->execute([$sourceFilename, $orderTenantId]);
                        $lpRow = $lpStmt->fetch(PDO::FETCH_ASSOC);
                        if ($lpRow) {
                            $rawPids = !empty($lpRow['tracking_profile_ids']) ? (string)$lpRow['tracking_profile_ids'] : (string)($lpRow['tracking_profile_id'] ?? '');
                        }
                    }

                    if ($rawPids !== '') {
                        $pids = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawPids)))));
                        foreach ($pids as $pid) {
                            $profStmt = $pdo->prepare("SELECT platform_config FROM tracking_profiles WHERE id = ? LIMIT 1");
                            $profStmt->execute([$pid]);
                            $cfgJson = $profStmt->fetchColumn();
                            if ($cfgJson) {
                                $cfg = json_decode((string)$cfgJson, true);
                                if (!empty($cfg['meta']['enabled']) && !empty($cfg['meta']['data']['pixel_id']) && !empty($cfg['meta']['data']['capi_token'])) {
                                    $pxId = trim((string)$cfg['meta']['data']['pixel_id']);
                                    $capiTargets[$pxId] = [
                                        'pixel_id' => $pxId,
                                        'access_token' => trim((string)$cfg['meta']['data']['capi_token']),
                                        'test_event_code' => !empty($cfg['meta']['data']['test_event_code']) ? trim((string)$cfg['meta']['data']['test_event_code']) : null,
                                    ];
                                }
                            }
                        }
                    }
                }
            } catch (Throwable $e) {}

            // Fallback to single default CAPI target if none resolved
            if (empty($capiTargets)) {
                $defPixel = function_exists('baby_katha_meta_pixel_id') ? baby_katha_meta_pixel_id() : '';
                $defToken = function_exists('baby_katha_meta_capi_token') ? baby_katha_meta_capi_token() : '';
                if ($defPixel !== '' && $defToken !== '') {
                    $capiTargets[$defPixel] = [
                        'pixel_id' => $defPixel,
                        'access_token' => $defToken,
                        'test_event_code' => function_exists('baby_katha_tracking_config') ? (baby_katha_tracking_config()['test_event_code'] ?? null) : null,
                    ];
                }
            }

            foreach ($capiTargets as $target) {
                $payload = $capiPayload;
                $payload['pixel_id'] = $target['pixel_id'];
                $payload['access_token'] = $target['access_token'];
                if (!empty($target['test_event_code'])) {
                    $payload['test_event_code'] = $target['test_event_code'];
                }
                try {
                    baby_katha_dispatch_tracking_server_event(array_filter($payload));
                } catch (Throwable $e) {
                    if (function_exists('baby_katha_tracking_log')) {
                        baby_katha_tracking_log('purchase.capi.error', ['event_id' => $eventId, 'pixel_id' => $target['pixel_id'], 'message' => $e->getMessage()]);
                    }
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
