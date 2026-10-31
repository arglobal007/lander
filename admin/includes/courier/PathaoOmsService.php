<?php
declare(strict_types=1);

/**
 * Pathao OMS Live Merchant Portal Service (< 200 lines).
 */
require_once __DIR__ . '/CourierHelper.php';

class PathaoOmsService
{
    private const BASE_URL = 'https://merchant.pathao.com/api/v1';
    private const TIMEOUT = 12;

    public static function get_web_token(int $tenantId = 1, bool $forceFresh = false): ?string
    {
        $cacheDir = __DIR__ . '/../../../storage/cache';
        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
        $cacheFile = $cacheDir . '/pathao_oms_token_' . $tenantId . '.json';

        if (!$forceFresh && file_exists($cacheFile)) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (!empty($cached['token']) && !empty($cached['expires_at']) && (int)$cached['expires_at'] > (time() + 300)) {
                return (string)$cached['token'];
            }
        }

        $prevOverride = CourierHelper::get_tenant_override();
        CourierHelper::set_tenant_override($tenantId);
        try {
            $settings = CourierHelper::get_courier_settings('pathao');
            $username = trim((string)($settings['username'] ?? ''));
            $password = trim((string)($settings['password'] ?? ''));
            if ($username === '' || $password === '') {
                return null;
            }

            $res = CourierHelper::remote_post(self::BASE_URL . '/login', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                    'User-Agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ],
                'body'    => json_encode(['username' => $username, 'password' => $password]),
                'timeout' => self::TIMEOUT,
                'connect_timeout' => 8,
            ]);

            $body = json_decode((string)($res['body'] ?? ''), true);
            $token = $body['access_token'] ?? null;
            if (!empty($token) && is_string($token)) {
                $expiresIn = (int)($body['expires_in'] ?? 7776000);
                @file_put_contents($cacheFile, json_encode([
                    'token'      => $token,
                    'expires_at' => time() + $expiresIn,
                    'updated_at' => date('c'),
                ], JSON_PRETTY_PRINT));
                return $token;
            }
            return null;
        } finally {
            CourierHelper::set_tenant_override($prevOverride);
        }
    }

    public static function get_live_stats(int $tenantId = 1): ?array
    {
        $token = self::get_web_token($tenantId);
        if (!$token) {
            return null;
        }

        $url = self::BASE_URL . '/oms/orders/stats?type=dashboard&from_date=' . date('Y-m-d', strtotime('-30 days')) . '&to_date=' . date('Y-m-d');

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
            'User-Agent'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ];

        $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        $code = (int)($res['response']['code'] ?? 0);

        if ($code === 400 || $code === 401) {
            $token = self::get_web_token($tenantId, true);
            if (!$token) return null;
            $headers['Authorization'] = 'Bearer ' . $token;
            $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        }

        $data = json_decode((string)($res['body'] ?? ''), true);
        if (empty($data['data']) || !is_array($data['data'])) {
            return null;
        }

        $d = $data['data'];
        $totalOrders = (int)($d['total_orders']['count'] ?? 0);
        $totalCod = (float)($d['total_orders']['amount'] ?? 0);
        $delCod = (float)($d['delivered']['amount'] ?? 0);
        $transitCod = (float)($d['delivery_in_transit']['amount'] ?? 0);
        $onHoldCod = (float)($d['delivery_on_hold']['amount'] ?? 0);
        $holdingCod = $transitCod + $onHoldCod;

        $delCount = (int)($d['delivered']['count'] ?? 0);
        $transitCount = (int)($d['delivery_in_transit']['count'] ?? 0);
        $onHoldCount = (int)($d['delivery_on_hold']['count'] ?? 0);
        $retCount = (int)($d['returned']['count'] ?? 0) + (int)($d['return_in_transit']['count'] ?? 0);
        $successRate = $totalOrders > 0 ? round(($delCount / $totalOrders) * 100, 1) : 0.0;
        $holdingPercent = $totalCod > 0 ? round(($holdingCod / $totalCod) * 100, 1) : 0.0;
        $returnRate = $totalOrders > 0 ? round(($retCount / $totalOrders) * 100, 1) : 0.0;

        return [
            'total_orders'     => $totalOrders,
            'total_cod'        => $totalCod,
            'delivered_cod'    => $delCod,
            'holding_cod'      => $holdingCod,
            'holding_percent'  => $holdingPercent,
            'delivered_count'  => $delCount,
            'in_transit_count' => $transitCount,
            'pending_count'    => $onHoldCount,
            'return_count'     => $retCount,
            'success_rate'     => $successRate,
            'return_rate'      => $returnRate,
            'sorted_today'     => (int)($d['sorted_order_for_today'] ?? 0),
            'live_source'      => 'pathao_oms_live',
        ];
    }

    public static function get_active_deliveries(int $tenantId = 1, int $limit = 50, ?string $storeIdOverride = null, int $page = 1, ?string $fromDate = null, ?string $toDate = null): array
    {
        $token = self::get_web_token($tenantId);
        if (!$token) return [];

        $storeId = ($storeIdOverride !== null && trim($storeIdOverride) !== '') ? trim($storeIdOverride) : '';
        if ($storeId === '') {
            $prev = CourierHelper::get_tenant_override();
            CourierHelper::set_tenant_override($tenantId);
            $storeId = trim((string)(CourierHelper::get_courier_settings('pathao')['store_id'] ?? ''));
            CourierHelper::set_tenant_override($prev);
        }

        $url = self::BASE_URL . "/orders/all?archive=0&page={$page}&limit={$limit}";
        if ($storeId !== '') $url .= "&store_id=" . urlencode($storeId);
        if (!empty($fromDate)) $url .= "&from_date=" . urlencode($fromDate);
        if (!empty($toDate)) $url .= "&to_date=" . urlencode($toDate);

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
            'User-Agent'    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ];

        $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        $code = (int)($res['response']['code'] ?? 0);
        if ($code === 400 || $code === 401) {
            $token = self::get_web_token($tenantId, true);
            if (!$token) return [];
            $headers['Authorization'] = 'Bearer ' . $token;
            $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        }

        $data = json_decode((string)($res['body'] ?? ''), true);
        $rawList = $data['data']['data'] ?? ($data['data'] ?? []);
        if (!is_array($rawList)) {
            return [];
        }

        $consignments = [];
        foreach ($rawList as $o) {
            $cid = trim((string)($o['order_consignment_id'] ?? ''));
            if ($cid === '') continue;

            $cleanName = preg_replace('/^Name:\s*/i', '', trim((string)($o['recipient_name'] ?? '')));
            $consignments[] = [
                'id'                    => $cid,
                'order_number'          => !empty($o['merchant_order_id']) ? (string)$o['merchant_order_id'] : $cid,
                'customer_name'         => $cleanName !== '' ? $cleanName : 'Pathao Customer',
                'customer_phone'        => (string)($o['recipient_phone'] ?? ''),
                'shipping_address'      => (string)($o['recipient_address'] ?? ''),
                'total_amount'          => (float)($o['order_amount'] ?? 0),
                'delivery_fee'          => (float)($o['delivery_fee'] ?? ($o['total_fee'] ?? 60)),
                'store_name'            => (string)($o['store_name'] ?? ''),
                'billing_status'        => (string)($o['billing_status'] ?? ''),
                'courier_provider'      => 'pathao',
                'consignment_id'        => $cid,
                'courier_tracking_code' => $cid,
                'courier_status'        => strtolower(trim((string)($o['order_status'] ?? 'in_transit'))),
                'status'                => 'courier',
                'dispatched_at'         => (string)($o['order_created_at'] ?? date('Y-m-d H:i:s')),
                'order_date'            => (string)($o['order_created_at'] ?? date('Y-m-d H:i:s')),
            ];
        }

        return $consignments;
    }
}
