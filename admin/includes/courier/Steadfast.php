<?php
declare(strict_types=1);

require_once __DIR__ . '/CourierHelper.php';

/**
 * Steadfast Courier API Driver
 * Modular, multi-tenant isolated courier connector (< 220 lines).
 */
class SteadfastCourier
{
    private const BASE_URL = 'https://portal.packzy.com/api/v1/';
    private const FRAUD_CHECK_ENDPOINT = 'fraud_check/';
    private const CREATE_ORDER_ENDPOINT = 'create_order';
    private const REQUEST_TIMEOUT = 8;

    public static function get_customer_history(string $phone_number): array
    {
        $response = ['success' => 0, 'cancel' => 0, 'total' => 0, 'error' => false, 'error_message' => '', 'error_type' => ''];
        $clean_phone = preg_replace('/[^0-9]/', '', $phone_number);
        if (empty($clean_phone)) {
            $response['error'] = true; $response['error_message'] = 'Invalid phone number'; $response['error_type'] = 'validation';
            return $response;
        }

        $headers = self::get_auth_headers();
        $url = self::BASE_URL . self::FRAUD_CHECK_ENDPOINT . $clean_phone;
        $api_response = self::make_get_request($url, $headers);

        if (isset($api_response['error'])) {
            $errMsg = (string)$api_response['error'];
            if (stripos($errMsg, 'inactive') !== false || stripos($errMsg, 'not active') !== false) {
                $errMsg = 'Steadfast অ্যাকাউন্ট এখনো অ্যাক্টিভ নয় — Steadfast মার্চেন্ট পোর্টালে (portal.packzy.com) লগইন করে সাপোর্ট বা প্রতিনিধির সাথে কথা বলে ফ্রড চেক ফিচার অ্যাক্টিভেশন সম্পন্ন করুন।';
            }
            $response['error'] = true; $response['error_message'] = $errMsg; $response['error_type'] = 'api_request';
            return $response;
        }

        $delivered = (int)($api_response['total_delivered'] ?? 0);
        $cancelled = (int)($api_response['total_cancelled'] ?? 0);
        $total = (int)($api_response['total_parcels'] ?? 0);
        if ($total === 0 && ($delivered > 0 || $cancelled > 0)) {
            $total = $delivered + $cancelled;
        }
        $response['success'] = $delivered; 
        $response['cancel'] = $cancelled; 
        $response['total'] = $total;
        if (isset($api_response['delivery_ratio'])) {
            $response['delivery_ratio'] = (float)$api_response['delivery_ratio'];
        }
        return $response;
    }

    public static function create_order(array $order_data): array
    {
        $headers = self::get_auth_headers();
        if (empty($headers['Api-Key']) || empty($headers['Secret-Key'])) {
            return ['status' => 'error', 'message' => 'API Key or Secret Key missing'];
        }

        if (!empty($order_data['recipient_phone'])) {
            $phone = preg_replace('/[^0-9]/', '', (string)$order_data['recipient_phone']);
            if (strlen($phone) > 11 && str_starts_with($phone, '880')) $phone = substr($phone, 2);
            $order_data['recipient_phone'] = $phone;
        }

        $response = CourierHelper::remote_post(self::BASE_URL . self::CREATE_ORDER_ENDPOINT, [
            'headers' => $headers, 'body' => json_encode($order_data), 'timeout' => self::REQUEST_TIMEOUT
        ]);

        if (isset($response['error'])) return ['status' => 'error', 'message' => $response['error']];

        $raw = trim((string)($response['body'] ?? ''));
        $data = json_decode($raw, true);

        if (!is_array($data) || (isset($data['status']) && (int)$data['status'] !== 200) || empty($data['consignment'])) {
            $msg = is_array($data) ? ($data['message'] ?? ($data['error'] ?? 'Steadfast booking failed')) : $raw;
            if (stripos($msg, 'not active') !== false || stripos($raw, 'not active') !== false) {
                $msg = 'Steadfast অ্যাকাউন্ট এখনো অ্যাক্টিভ নয় — Steadfast মার্চেন্ট পোর্টালে (portal.packzy.com) লগইন করে সাপোর্ট বা প্রতিনিধির সাথে কথা বলে অ্যাকাউন্ট অ্যাক্টিভেশন সম্পন্ন করুন।';
            }
            return ['status' => 'error', 'message' => $msg ?: 'Steadfast booking failed'];
        }
        return $data;
    }

    public static function get_balance(): array
    {
        $headers = self::get_auth_headers();
        if (empty($headers['Api-Key']) || empty($headers['Secret-Key'])) return ['status' => 'error', 'message' => 'API Key or Secret Key missing'];

        $response = CourierHelper::remote_get(self::BASE_URL . 'get_balance', ['headers' => $headers, 'timeout' => self::REQUEST_TIMEOUT]);
        if (isset($response['error'])) return ['status' => 'error', 'message' => $response['error']];

        $decoded = json_decode((string)($response['body'] ?? ''), true);
        return is_array($decoded) ? $decoded : ['status' => 'error', 'message' => 'Invalid balance response'];
    }

    public static function get_payments(): array
    {
        $headers = self::get_auth_headers();
        if (empty($headers['Api-Key']) || empty($headers['Secret-Key'])) return ['status' => 0, 'payments' => []];

        $response = CourierHelper::remote_get(self::BASE_URL . 'payments', ['headers' => $headers, 'timeout' => self::REQUEST_TIMEOUT]);
        if (isset($response['error'])) return ['status' => 0, 'payments' => []];

        $decoded = json_decode((string)($response['body'] ?? ''), true);
        return is_array($decoded) ? $decoded : ['status' => 0, 'payments' => []];
    }

    public static function get_status_by_cid($consignment_id): array { return self::fetch_status('status_by_cid/' . urlencode((string)$consignment_id)); }
    public static function get_status_by_trackingcode($tracking_code): array { return self::fetch_status('status_by_trackingcode/' . urlencode((string)$tracking_code)); }
    public static function get_status_by_tracking_code($tracking_code): array { return self::get_status_by_trackingcode($tracking_code); }
    public static function get_status_by_invoice($invoice): array { return self::fetch_status('status_by_invoice/' . urlencode((string)$invoice)); }

    private static function fetch_status(string $endpoint): array
    {
        $headers = self::get_auth_headers();
        if (empty($headers['Api-Key']) || empty($headers['Secret-Key'])) return ['status' => 'error', 'message' => 'API Key or Secret Key missing'];

        $response = CourierHelper::remote_get(self::BASE_URL . $endpoint, ['headers' => $headers, 'timeout' => self::REQUEST_TIMEOUT]);
        if (isset($response['error'])) return ['status' => 'error', 'message' => $response['error']];

        $raw = trim((string)($response['body'] ?? ''));
        $data = json_decode($raw, true);

        if (!is_array($data)) {
            if (stripos($raw, 'Unauthorized') !== false) return ['status' => 'error', 'message' => 'Steadfast: কনসাইনমেন্টটি এই অ্যাকাউন্টে পাওয়া যায়নি।'];
            return ['status' => 'error', 'message' => $raw ?: 'Invalid status response'];
        }
        return $data;
    }

    private static function get_auth_headers(): array
    {
        $creds = self::resolve_credentials();
        return [
            'Content-Type' => 'application/json',
            'Api-Key' => $creds['api_key'],
            'Secret-Key' => $creds['secret_key']
        ];
    }

    public static function resolve_credentials(): array
    {
        $settings = CourierHelper::get_courier_settings('steadfast');
        $apiKey = trim((string)($settings['api_key'] ?? ''));
        $secretKey = trim((string)($settings['api_secret'] ?? ($settings['secret_key'] ?? '')));
        if (CourierHelper::get_current_tenant_id() <= 1 && (!$apiKey || !$secretKey)) {
            $envFile = __DIR__ . '/../../../.env';
            if (is_readable($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    if (str_starts_with(trim($line), 'STEADFAST_API_KEY=')) $apiKey = $apiKey ?: trim(explode('=', $line, 2)[1], " \"'");
                    if (str_starts_with(trim($line), 'STEADFAST_SECRET_KEY=') || str_starts_with(trim($line), 'STEADFAST_API_SECRET=')) $secretKey = $secretKey ?: trim(explode('=', $line, 2)[1], " \"'");
                }
            }
        }
        return ['api_key' => $apiKey, 'secret_key' => $secretKey];
    }

    private static function make_get_request(string $url, array $headers = []): array
    {
        $options = ['timeout' => self::REQUEST_TIMEOUT];
        if (!empty($headers)) $options['headers'] = $headers;

        $response = CourierHelper::remote_get($url, $options);
        if (isset($response['error'])) return ['error' => 'Request failed: ' . $response['error']];

        $raw = (string)($response['body'] ?? '');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return ['error' => 'Invalid JSON response from Steadfast API: ' . substr($raw, 0, 100)];
        }

        if (isset($data['error'])) {
            $err = (string)$data['error'];
            if (stripos($err, 'Rate limit exceeded') !== false) {
                $err = 'আজকের ফ্রড চেক সার্চ লিমিট শেষ হয়েছে (' . ($data['current'] ?? '110') . '/' . ($data['limit'] ?? '110') . ')। Steadfast কোটা স্বয়ংক্রিয়ভাবে রিসেট হবে।';
            }
            return ['error' => $err];
        }

        $norm = array_change_key_case($data, CASE_LOWER);
        if (!isset($norm['total_parcels']) && !isset($norm['total_delivered']) && !isset($norm['delivery_ratio'])) {
            $msg = !empty($norm['message']) ? (string)$norm['message'] : ('Missing parcels field. Raw: ' . substr($raw, 0, 120));
            return ['error' => $msg];
        }
        return $norm;
    }

    public static function calculate_success_rate($total, $delivered): string
    {
        return ($total > 0) ? round(($delivered / max(1, (int)$total)) * 100, 2) . '%' : '00.0%';
    }
}
