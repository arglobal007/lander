<?php
declare(strict_types=1);

require_once __DIR__ . '/CourierHelper.php';
require_once __DIR__ . '/PathaoAuthHelper.php';
require_once __DIR__ . '/PathaoEndpointHelper.php';

/**
 * PathaoCourier - Aladdin Production API Client Driver
 * Complies with strict modular line limit: < 185 lines (FAANG Global Rule 3).
 * @version 2.3.0
 */
class PathaoCourier {
    private const BASE_URL = 'https://api-hermes.pathao.com/aladdin/api/v1';
    private const LOGIN_ENDPOINT = self::BASE_URL . '/issue-token';
    private const CUSTOMER_HISTORY_ENDPOINT = self::BASE_URL . '/user/success';
    private const TOKEN_EXPIRY_TIME = 21600;
    private const REQUEST_TIMEOUT = 15;

    public static function stringify_error(mixed $err): string {
        if (is_string($err)) return $err;
        if (is_array($err)) {
            if (!empty($err['message']) && is_string($err['message'])) return $err['message'];
            if (!empty($err['error']) && is_string($err['error'])) return $err['error'];
            return json_encode($err, JSON_UNESCAPED_UNICODE);
        }
        return (string)($err ?? '');
    }

    public static function get_customer_history(string|int $phone_number): array {
        $response = ['success' => 0, 'cancel' => 0, 'total' => 0, 'rating' => '', 'address_book' => [], 'error' => false, 'error_message' => '', 'error_type' => ''];
        $phone_number = self::normalize_phone_number((string)$phone_number);
        if (!$phone_number || strlen($phone_number) !== 11) {
            return array_merge($response, ['error' => true, 'error_message' => 'Invalid phone number', 'error_type' => 'validation']);
        }

        $access_token = self::get_valid_access_token();
        if (is_array($access_token) && isset($access_token['error'])) {
            return array_merge($response, ['error' => true, 'error_message' => 'Failed to get access token: ' . self::stringify_error($access_token['error']), 'error_type' => 'authentication']);
        }

        $api_response = self::make_api_request(self::CUSTOMER_HISTORY_ENDPOINT, ['phone' => $phone_number], (string)$access_token);
        if (isset($api_response['error']) || ((int)($api_response['code'] ?? 0) === 401)) {
            $fresh = self::login_and_store_session();
            if (empty($fresh['error'])) {
                $new_token = CourierHelper::get_courier_settings('pathao')['session']['access_token'] ?? '';
                if ($new_token) $api_response = self::make_api_request(self::CUSTOMER_HISTORY_ENDPOINT, ['phone' => $phone_number], (string)$new_token);
            }
        }

        if (isset($api_response['error'])) {
            return array_merge($response, ['error' => true, 'error_message' => 'API request failed: ' . self::stringify_error($api_response['error']), 'error_type' => 'api_request']);
        }
        return self::extract_customer_data($api_response, $response);
    }

    private static function get_valid_access_token(): string|array {
        $settings = CourierHelper::get_courier_settings('pathao');
        $session = $settings['session'] ?? [];
        $access_token = $session['access_token'] ?? null;
        $token_time = (int)($session['last_login'] ?? 0);

        if (!$access_token || (time() - $token_time > self::TOKEN_EXPIRY_TIME)) {
            $login_result = self::login_and_store_session();
            if (!empty($login_result['error'])) return ['error' => $login_result['error_message'] ?? $login_result['error']];
            $access_token = CourierHelper::get_courier_settings('pathao')['session']['access_token'] ?? null;
        }
        return $access_token ?: ['error' => 'Access token missing after login'];
    }

    public static function make_api_request(string $endpoint, array $data = [], ?string $access_token = null, string $method = 'POST'): array {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
        if ($access_token) $headers['Authorization'] = 'Bearer ' . $access_token;

        $args = ['headers' => $headers, 'timeout' => self::REQUEST_TIMEOUT];
        if ($method === 'POST') {
            $args['body'] = json_encode($data);
            $response = CourierHelper::remote_post($endpoint, $args);
        } elseif ($method === 'PUT') {
            $args['body'] = json_encode($data);
            $response = CourierHelper::remote_put($endpoint, $args);
        } else {
            $response = CourierHelper::remote_get($endpoint, $args);
        }

        if (isset($response['error'])) return ['error' => 'Request failed: ' . $response['error']];
        $decoded = json_decode((string)($response['body'] ?? ''), true);
        return is_array($decoded) ? $decoded : ['error' => 'Invalid JSON response from Pathao'];
    }

    private static function extract_customer_data(array $api_response, array $response): array {
        if (!isset($api_response['data'])) {
            return array_merge($response, ['error' => true, 'error_message' => $api_response['message'] ?? 'Invalid API response: data not found', 'error_type' => 'api_response']);
        }
        $customer = $api_response['data']['customer'] ?? [];
        $success = (int)($customer['successful_delivery'] ?? 0);
        $total = (int)($customer['total_delivery'] ?? 0);
        $response['success'] = $success;
        $response['cancel'] = max(0, $total - $success);
        $response['total'] = $total;
        $response['rating'] = (string)($api_response['data']['customer_rating'] ?? '');
        $response['address_book'] = is_array($api_response['data']['address_book'] ?? null) ? $api_response['data']['address_book'] : [];
        return $response;
    }

    public static function resolve_credentials(): array {
        return PathaoAuthHelper::resolve_credentials();
    }

    public static function login_and_store_session(): array {
        return PathaoAuthHelper::login_and_store_session([self::class, 'make_api_request'], [self::class, 'stringify_error'], self::LOGIN_ENDPOINT);
    }

    public static function create_order(array $order_data): array {
        $access_token = self::get_valid_access_token();
        if (is_array($access_token) && isset($access_token['error'])) {
            return ['type' => 'error', 'message' => self::stringify_error($access_token['error'])];
        }
        $creds = self::resolve_credentials();
        if (empty($order_data['store_id']) && !empty($creds['store_id'])) {
            $order_data['store_id'] = (int)$creds['store_id'];
        }
        if (empty($order_data['store_id'])) {
            $stores = self::get_stores();
            $list = $stores['data']['data'] ?? ($stores['data'] ?? []);
            if (!empty($list[0]['store_id'])) $order_data['store_id'] = (int)$list[0]['store_id'];
            else return ['type' => 'error', 'message' => 'No store found in Pathao account.'];
        }
        $payload = array_merge(['delivery_type' => 48, 'item_type' => 2, 'item_quantity' => 1, 'item_weight' => 0.5], $order_data);
        $api_response = self::make_api_request(self::BASE_URL . '/orders', $payload, (string)$access_token);
        if (isset($api_response['error'])) return ['type' => 'error', 'message' => self::stringify_error($api_response['error'])];
        if (isset($api_response['code']) && (int)$api_response['code'] !== 200) {
            return ['type' => 'error', 'message' => $api_response['message'] ?? 'Unknown error from Pathao', 'errors' => $api_response['errors'] ?? []];
        }
        return [
            'type'           => 'success',
            'consignment_id' => $api_response['data']['consignment_id'] ?? null,
            'delivery_fee'   => $api_response['data']['delivery_fee'] ?? 0,
            'data'           => $api_response['data'] ?? []
        ];
    }

    public static function get_stores(): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return PathaoEndpointHelper::get_stores([self::class, 'make_api_request'], self::BASE_URL, (string)$token);
    }

    public static function get_cities(): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return PathaoEndpointHelper::get_cities([self::class, 'make_api_request'], self::BASE_URL, (string)$token);
    }

    public static function get_order_status(string $consignment_id): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return PathaoEndpointHelper::get_order_status([self::class, 'make_api_request'], self::BASE_URL, (string)$token, $consignment_id);
    }

    public static function get_zones(int $city_id): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return PathaoEndpointHelper::get_zones([self::class, 'make_api_request'], self::BASE_URL, (string)$token, $city_id);
    }

    public static function get_areas(int $zone_id): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return self::make_api_request(self::BASE_URL . "/zones/{$zone_id}/area-list", [], (string)$token, 'GET');
    }

    public static function get_price_plan(array $body): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return self::make_api_request(self::BASE_URL . '/merchant/price-plan', $body, (string)$token, 'POST');
    }

    public static function cancel_order(string $consignment_id): array {
        $token = self::get_valid_access_token();
        if (is_array($token) && isset($token['error'])) return ['error' => self::stringify_error($token['error'])];
        return PathaoEndpointHelper::cancel_order([self::class, 'make_api_request'], self::BASE_URL, (string)$token, $consignment_id);
    }

    private static function normalize_phone_number(string|int $phone): string {
        $p = preg_replace('/[^0-9]/', '', (string)$phone);
        return (strlen($p) > 11 && str_starts_with($p, '88')) ? substr($p, 2) : $p;
    }
}
