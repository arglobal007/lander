<?php
declare(strict_types=1);

/**
 * Order Validator Service
 * FAANG-Grade Service: Sanitizes incoming checkout inputs, validates Bangladeshi
 * mobile formats, checks checkout profiles, and runs real-time anti-fraud evaluations.
 */

if (!class_exists('OrderValidatorService')) {
    final class OrderValidatorService
    {
        /**
         * Extract and sanitize raw POST input into standard checkout payload.
         */
        public static function sanitizeInput(array $post, ?string $referer = null): array
        {
            $input = [
                'full_name' => baby_katha_array_string($post, 'full_name'),
                'phone' => baby_katha_array_string($post, 'phone'),
                'email' => strtolower(baby_katha_array_string($post, 'email')),
                'address' => baby_katha_array_string($post, 'address', '', false),
                'city' => baby_katha_array_string($post, 'city'),
                'delivery_location' => strtolower(baby_katha_array_string($post, 'delivery_location', 'inside')),
                'checkout_slug' => baby_katha_array_string($post, 'checkout_slug'),
                'source_filename' => basename(baby_katha_array_string($post, 'source_filename')),
            ];

            if ($input['source_filename'] === '' && !empty($referer)) {
                $refererPath = parse_url((string)$referer, PHP_URL_PATH);
                if (is_string($refererPath) && $refererPath !== '') {
                    $input['source_filename'] = basename($refererPath);
                }
            }

            if (!in_array($input['delivery_location'], ['inside', 'outside'], true)) {
                $input['delivery_location'] = 'inside';
            }

            $rawDigits = (string)preg_replace('/\D+/', '', $input['phone']);
            if (strlen($rawDigits) === 13 && str_starts_with($rawDigits, '8801')) {
                $rawDigits = substr($rawDigits, 2);
            }
            $input['clean_phone'] = $rawDigits;

            return $input;
        }

        /**
         * Perform strict validation & anti-fraud evaluation.
         * Returns validation result array containing validity boolean, error messages, and client fingerprint.
         */
        public static function validate(PDO $pdo, array $input): array
        {
            $errors = [];
            $phoneDigits = $input['clean_phone'] ?? '';

            if (trim($input['full_name']) === '') {
                $errors['full_name'] = 'Full name is required.';
            }

            $addressText = trim((string)($input['address'] ?? ''));
            if ($addressText === '') {
                $errors['address'] = 'Delivery address is required.';
            } elseif (mb_strlen($addressText, 'UTF-8') < 10) {
                $errors['address'] = 'অনুগ্রহ করে পূর্ণ ঠিকানা লিখুন (যেমন: বাড়ি/গ্রাম, রোড/ওয়ার্ড, থানা ও জেলা - কমপক্ষে ১০ অক্ষর)।';
            }

            if (trim($input['checkout_slug']) === '') {
                $errors['checkout_slug'] = 'Invalid checkout reference supplied.';
            }

            $emailInput = trim((string)($input['email'] ?? ''));
            if ($emailInput !== '' && filter_var($emailInput, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'সঠিক ইমেইল ঠিকানা লিখুন অথবা ঘরটি খালি রাখুন।';
            }

            if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) {
                $errors['phone'] = 'Please provide a valid Bangladeshi mobile number (11 digits starting with 01).';
            }

            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $deviceFp = null;

            // Anti-fraud shield evaluation
            $antiFraudFile = __DIR__ . '/anti_fraud_service.php';
            if (file_exists($antiFraudFile) && $phoneDigits !== '') {
                require_once $antiFraudFile;
                if (class_exists('AntiFraudService')) {
                    try {
                        $activeTenant = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
                        $fraudCheck = AntiFraudService::evaluate($pdo, $phoneDigits, null, $activeTenant);
                        if (isset($fraudCheck['allowed']) && !$fraudCheck['allowed']) {
                            $errors['phone'] = $fraudCheck['message'] ?? 'দুঃখিত, আপনার অর্ডারটি এই মুহূর্তে গ্রহণ করা সম্ভব হচ্ছে না।';
                        }
                        $clientIp = $fraudCheck['ip'] ?? $clientIp;
                        $deviceFp = $fraudCheck['device'] ?? null;
                    } catch (Throwable $e) {
                        if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                            error_log('[OrderValidatorService] AntiFraud error: ' . $e->getMessage());
                        }
                    }
                }
            }

            return [
                'valid' => empty($errors),
                'errors' => $errors,
                'client_ip' => (string)$clientIp,
                'device_fp' => $deviceFp,
            ];
        }
    }
}
