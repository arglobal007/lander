<?php
require_once __DIR__ . '/CourierHelper.php';

class RedxCourier {
    // API endpoint configuration
    private const API_ENDPOINT = 'https://redx.com.bd/api/redx_se/admin/parcel/customer-success-return-rate';
    private const REQUEST_TIMEOUT = 15;

    /**
     * Get customer delivery history from REDX
     */
    public static function get_customer_history($phone_number) {
        $response = [
            'success' => 0,
            'cancel' => 0,
            'total' => 0,
            'error' => false,
            'error_message' => '',
            'error_type' => ''
        ];

        $phone_number = self::normalize_phone_number($phone_number);
        if (!$phone_number || strlen($phone_number) != 11) {
            $response['error'] = true;
            $response['error_message'] = 'Invalid phone number';
            $response['error_type'] = 'validation';
            return $response;
        }

        $settings = CourierHelper::get_courier_settings('redx');
        // Assuming api_key holds the Bearer token
        $access_token = $settings['api_key'] ?? '';

        if (!$access_token) {
            $response['error'] = true;
            $response['error_message'] = 'REDX access token not found in settings';
            $response['error_type'] = 'authentication';
            return $response;
        }

        $url = self::build_api_url($phone_number);
        $headers = self::get_request_headers($access_token);

        $api_response = self::execute_api_request($url, $headers);
        if (isset($api_response['error'])) {
            $response['error'] = true;
            $response['error_message'] = $api_response['error'];

            if (isset($api_response['status']) && $api_response['status'] === 401) {
                $response['error_type'] = 'authentication';
            } else {
                $response['error_type'] = 'api_request';
            }
            return $response;
        }

        return self::process_response_data($api_response, $response);
    }

    private static function build_api_url($phone_number) {
        return self::API_ENDPOINT . '?phoneNumber=88' . urlencode($phone_number);
    }

    private static function get_request_headers($access_token) {
        return [
            'Authorization' => 'Bearer ' . $access_token,
            'User-Agent'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'Accept'        => 'application/json, text/plain, */*',
            'Content-Type'  => 'application/json',
        ];
    }

    private static function execute_api_request($url, $headers) {
        $response = CourierHelper::remote_get($url, [
            'headers' => $headers,
            'timeout' => self::REQUEST_TIMEOUT,
        ]);

        if (isset($response['error'])) {
            return ['error' => 'Request failed: ' . $response['error']];
        }

        $status = $response['response']['code'];
        if ($status === 401) {
            return ['error' => 'Access token expired or invalid', 'status' => 401];
        }

        $data = json_decode($response['body'], true);

        if (!$data || !isset($data['data']) || !isset($data['data']['deliveredParcels']) || !isset($data['data']['totalParcels'])) {
            return ['error' => 'Invalid or unexpected response format'];
        }

        return $data;
    }

    private static function process_response_data($response_data, $response) {
        $delivered = (int)($response_data['data']['deliveredParcels'] ?? 0);
        $total     = (int)($response_data['data']['totalParcels'] ?? 0);
        $cancel    = $total - $delivered;

        $response['success'] = $delivered;
        $response['cancel']  = $cancel;
        $response['total']   = $total;

        return $response;
    }

    private static function normalize_phone_number($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) > 11 && substr($phone, 0, 2) === '88') {
            $phone = substr($phone, 2);
        }
        return $phone;
    }
}
