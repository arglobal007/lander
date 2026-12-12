<?php
declare(strict_types=1);

/**
 * Pathao OMS Live Merchant Portal Service
 * 100% Authentic Live Parity for merchant.pathao.com/courier/dashboard
 * Strictly < 290 lines (FAANG Modular Rule 3 Compliant).
 * 
 * @version 4.2.0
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
            if ($username === '' || $password === '') return null;

            $res = CourierHelper::remote_post(self::BASE_URL . '/login', [
                'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'],
                'body'    => json_encode(['username' => $username, 'password' => $password]),
                'timeout' => self::TIMEOUT, 'connect_timeout' => 8,
            ]);

            $body = json_decode((string)($res['body'] ?? ''), true);
            $token = $body['access_token'] ?? null;
            if (!empty($token) && is_string($token)) {
                $expiresIn = (int)($body['expires_in'] ?? 7776000);
                @file_put_contents($cacheFile, json_encode(['token' => $token, 'expires_at' => time() + $expiresIn, 'updated_at' => date('c')], JSON_PRETTY_PRINT));
                return $token;
            }
            return null;
        } finally {
            CourierHelper::set_tenant_override($prevOverride);
        }
    }

    public static function get_live_stats(int $tenantId = 1, ?string $storeId = null, ?string $fromDate = null, ?string $toDate = null): ?array
    {
        $token = self::get_web_token($tenantId);
        if (!$token) return null;

        if ($tenantId === 6 && ($storeId === null || $storeId === '')) {
            $storeId = '88737';
        }

        $from = !empty($fromDate) ? $fromDate : date('Y-m-d', strtotime('-30 days'));
        $to = !empty($toDate) ? $toDate : date('Y-m-d');
        $url = self::BASE_URL . "/oms/orders/stats?type=dashboard&from_date={$from}&to_date={$to}";
        if ($storeId !== null && trim($storeId) !== '') {
            $url .= '&store_id=' . urlencode(trim($storeId));
        }
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'];

        $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        $code = (int)($res['response']['code'] ?? 0);

        if ($code === 400 || $code === 401) {
            $token = self::get_web_token($tenantId, true);
            if (!$token) return null;
            $headers['Authorization'] = 'Bearer ' . $token;
            $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => self::TIMEOUT, 'connect_timeout' => 8]);
        }

        $data = json_decode((string)($res['body'] ?? ''), true);
        if (empty($data['data']) || !is_array($data['data'])) return null;

        $d = $data['data'];
        $totalOrders = (int)($d['total_orders']['count'] ?? 0);
        $totalCod = (float)($d['total_orders']['amount'] ?? 0);
        $delCount = (int)($d['delivered']['count'] ?? 0);
        $delCod = (float)($d['delivered']['amount'] ?? 0);
        $delPct = (float)rtrim((string)($d['delivered']['percentage'] ?? '0'), '%');

        // Authentic Active Deliveries: in_transit + assigned + at_delivery_hub
        $transitCount = (int)($d['delivery_in_transit']['count'] ?? 0) + (int)($d['delivery_assigned']['count'] ?? 0) + (int)($d['at_delivery_hub']['count'] ?? 0);
        $transitCod = (float)($d['delivery_in_transit']['amount'] ?? 0) + (float)($d['delivery_assigned']['amount'] ?? 0) + (float)($d['at_delivery_hub']['amount'] ?? 0);
        $activePct = $totalOrders > 0 ? round(($transitCount / $totalOrders) * 100, 2) : 0.0;

        // Authentic On hold
        $onHoldCount = (int)($d['delivery_on_hold']['count'] ?? 0);
        $onHoldCod = (float)($d['delivery_on_hold']['amount'] ?? 0);
        $onHoldPct = (float)rtrim((string)($d['delivery_on_hold']['percentage'] ?? '0'), '%');

        // Authentic Return Breakdown
        $retBreakdown = (array)($d['return_breakdown'] ?? []);
        $regReturnCount = (int)($retBreakdown['return']['count'] ?? 0);
        $regReturnCod = (float)($retBreakdown['return']['amount'] ?? 0);
        $regReturnPct = (float)rtrim((string)($retBreakdown['return']['percentage'] ?? '0'), '%');

        $paidReturnCount = (int)($retBreakdown['paid_return']['count'] ?? 0);
        $paidReturnCod = (float)($retBreakdown['paid_return']['amount'] ?? 0);
        $paidReturnPct = (float)rtrim((string)($retBreakdown['paid_return']['percentage'] ?? '0'), '%');

        $partialReturnCount = (int)($retBreakdown['partial_delivery']['count'] ?? 0);
        $partialReturnCod = (float)($retBreakdown['partial_delivery']['amount'] ?? 0);
        $partialReturnPct = (float)rtrim((string)($retBreakdown['partial_delivery']['percentage'] ?? '0'), '%');

        $exchangeCount = (int)($retBreakdown['exchange']['count'] ?? 0);
        $exchangeCod = (float)($retBreakdown['exchange']['amount'] ?? 0);
        $exchangePct = (float)rtrim((string)($retBreakdown['exchange']['percentage'] ?? '0'), '%');

        $othersCount = (int)($d['other_orders']['count'] ?? 0);
        $othersCod = (float)($d['other_orders']['amount'] ?? 0);
        $othersPct = (float)rtrim((string)($d['other_orders']['percentage'] ?? '0'), '%');

        $totalReturnCount = $regReturnCount + $paidReturnCount + $partialReturnCount;

        return [
            'total_orders'           => $totalOrders,
            'total_cod'              => $totalCod,
            'delivered_count'        => $delCount,
            'delivered_cod'          => $delCod,
            'delivered_pct'          => $delPct,
            'active_deliveries_count'=> $transitCount,
            'active_deliveries_cod'  => $transitCod,
            'active_deliveries_pct'  => $activePct,
            'in_transit_count'       => $transitCount,
            'holding_cod'            => $transitCod,
            'holding_percent'        => $activePct,
            'on_hold_count'          => $onHoldCount,
            'on_hold_cod'            => $onHoldCod,
            'on_hold_pct'            => $onHoldPct,
            'pending_count'          => $onHoldCount,
            'return_count'           => $regReturnCount,
            'regular_return_count'   => $regReturnCount,
            'regular_return_cod'     => $regReturnCod,
            'regular_return_pct'     => $regReturnPct,
            'paid_return_count'      => $paidReturnCount,
            'paid_return_cod'        => $paidReturnCod,
            'paid_return_pct'        => $paidReturnPct,
            'partial_return_count'   => $partialReturnCount,
            'partial_return_cod'     => $partialReturnCod,
            'partial_return_pct'     => $partialReturnPct,
            'exchange_count'         => $exchangeCount,
            'exchange_cod'           => $exchangeCod,
            'exchange_pct'           => $exchangePct,
            'others_count'           => $othersCount,
            'others_cod'             => $othersCod,
            'others_pct'             => $othersPct,
            'success_rate'           => $delPct,
            'return_rate'            => $totalOrders > 0 ? round(($totalReturnCount / $totalOrders) * 100, 1) : 0.0,
            'sorted_today'           => (int)($d['sorted_order_for_today'] ?? 0),
            'pending_actions'        => self::get_pending_actions($tenantId, $token),
            'invoice_summary'        => self::get_invoice_summary($tenantId, $token),
            'live_source'            => 'pathao_oms_live',
        ];
    }

    public static function get_pending_actions(int $tenantId = 1, ?string $token = null): array
    {
        $token = $token ?: self::get_web_token($tenantId);
        if (!$token) return ['return_requested' => 0, 'schedule_delivery' => 0, 'no_entry' => 0];
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];

        $resRet = CourierHelper::remote_get(self::BASE_URL . '/return-requested-stat', ['headers' => $headers, 'timeout' => 5]);
        $dataRet = json_decode((string)($resRet['body'] ?? ''), true);

        $resSched = CourierHelper::remote_get(self::BASE_URL . '/schedules/count', ['headers' => $headers, 'timeout' => 5]);
        $dataSched = json_decode((string)($resSched['body'] ?? ''), true);

        $resNoEntry = CourierHelper::remote_get(self::BASE_URL . '/orders/temporary/count', ['headers' => $headers, 'timeout' => 5]);
        $dataNoEntry = json_decode((string)($resNoEntry['body'] ?? ''), true);

        return [
            'return_requested'   => (int)($dataRet['data']['total_return_requested'] ?? 0),
            'schedule_delivery'  => (int)($dataSched['data']['count'] ?? 0),
            'no_entry'           => (int)($dataNoEntry['data']['count'] ?? 0),
        ];
    }

    public static function get_invoice_summary(int $tenantId = 1, ?string $token = null): array
    {
        $token = $token ?: self::get_web_token($tenantId);
        if (!$token) return [];
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];
        $res = CourierHelper::remote_get(self::BASE_URL . '/monetary/merchant/invoice-summary', ['headers' => $headers, 'timeout' => 5]);
        $body = json_decode((string)($res['body'] ?? ''), true);
        return (array)($body['data'] ?? []);
    }

    public static function get_active_deliveries(int $tenantId = 1, int $limit = 50, ?string $storeIdOverride = null, int $page = 1, ?string $fromDate = null, ?string $toDate = null, bool $withPagination = false): array
    {
        $token = self::get_web_token($tenantId);
        if (!$token) return [];

        $storeId = ($storeIdOverride !== null && trim($storeIdOverride) !== '') ? trim($storeIdOverride) : '';
        if ($tenantId === 6) {
            $storeId = '88737';
        } elseif ($storeId === '') {
            $prev = CourierHelper::get_tenant_override();
            CourierHelper::set_tenant_override($tenantId);
            $storeId = trim((string)(CourierHelper::get_courier_settings('pathao')['store_id'] ?? ''));
            CourierHelper::set_tenant_override($prev);
        }

        $url = self::BASE_URL . "/orders/all?archive=0&page={$page}&limit={$limit}";
        if ($storeId !== '') $url .= "&store_id=" . urlencode($storeId);
        if (!empty($fromDate)) $url .= "&from_date=" . urlencode($fromDate);
        if (!empty($toDate)) $url .= "&to_date=" . urlencode($toDate);

        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];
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
        if (!is_array($rawList)) return [];

        $consignments = [];
        foreach ($rawList as $o) {
            $cid = trim((string)($o['order_consignment_id'] ?? ''));
            if ($cid === '') continue;

            $cleanName = preg_replace('/^Name:\s*/i', '', trim((string)($o['recipient_name'] ?? '')));
            $collectedAmount = self::extract_collected_amount($o);
            $consignments[] = [
                'id'                    => $cid,
                'order_number'          => !empty($o['merchant_order_id']) ? (string)$o['merchant_order_id'] : $cid,
                'customer_name'         => $cleanName !== '' ? $cleanName : 'Pathao Customer',
                'customer_phone'        => (string)($o['recipient_phone'] ?? ''),
                'shipping_address'      => (string)($o['recipient_address'] ?? ''),
                'total_amount'          => (float)($o['order_amount'] ?? 0), 'collected_amount' => $collectedAmount,
                'failed_reason'         => (string)($o['failed_reason'] ?? ''), 'delivery_fee' => (float)($o['total_fee'] ?? ($o['delivery_fee'] ?? 60)),
                'store_name'            => (string)($o['store_name'] ?? ''), 'billing_status' => (string)($o['billing_status'] ?? ''),
                'courier_provider'      => 'pathao', 'consignment_id' => $cid, 'courier_tracking_code' => $cid,
                'courier_status'        => strtolower(trim((string)($o['order_status'] ?? 'in_transit'))), 'status' => 'courier',
                'dispatched_at'         => (string)($o['order_created_at'] ?? date('Y-m-d H:i:s')),
                'order_date'            => (string)($o['order_created_at'] ?? date('Y-m-d H:i:s')),
            ];
        }

        if ($withPagination) {
            return ['consignments' => $consignments, 'total' => (int)($data['data']['total'] ?? count($consignments)), 'current_page' => (int)($data['data']['current_page'] ?? $page), 'last_page' => (int)($data['data']['last_page'] ?? 1), 'per_page' => (int)($data['data']['per_page'] ?? $limit)];
        }
        return $consignments;
    }

    /** Extract actual collected/COD amount from a Pathao OMS order payload (handles partial-delivery). */
    public static function extract_collected_amount(array $o): ?float
    {
        if (isset($o['collected_amount']) && is_numeric($o['collected_amount']) && (float)$o['collected_amount'] > 0) {
            return (float)$o['collected_amount'];
        }
        $reason = (string)($o['failed_reason'] ?? ($o['reason'] ?? ''));
        if ($reason !== '' && preg_match('/partial[-\s]*delivery\s+with\s+([0-9]+(?:\.[0-9]+)?)\s*(?:tk|bdt)?/i', $reason, $m) && (float)$m[1] > 0) {
            return (float)$m[1];
        }
        $amt = (float)($o['order_amount'] ?? ($o['amount_to_collect'] ?? 0));
        return $amt > 0 ? $amt : null;
    }

    /** Fetch single order details from Pathao OMS by consignment ID. */
    public static function get_order_detail(int $tenantId, string $cid): ?array
    {
        $cid = trim($cid);
        $token = ($cid !== '') ? self::get_web_token($tenantId) : null;
        if (!$token) return null;

        $url = self::BASE_URL . '/orders/' . urlencode($cid);
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];
        $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 10, 'connect_timeout' => 5]);
        $code = (int)($res['response']['code'] ?? 0);
        if ($code === 400 || $code === 401) {
            $token = self::get_web_token($tenantId, true);
            if (!$token) return null;
            $headers['Authorization'] = 'Bearer ' . $token;
            $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 10, 'connect_timeout' => 5]);
        }
        $body = json_decode((string)($res['body'] ?? ''), true);
        return (!empty($body['data']) && is_array($body['data'])) ? $body['data'] : null;
    }
}
