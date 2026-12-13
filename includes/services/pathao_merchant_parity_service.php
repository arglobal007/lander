<?php
declare(strict_types=1);

/**
 * Pathao Merchant Portal Parity Service
 * Provides Invoices, Requests (Return / Schedule / No-Entry), Order Detail,
 * Coverage Explorer (64 Districts / Zones / Areas), and Live Price Plan Calculator.
 * Strictly < 200 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/../../admin/includes/courier/PathaoOmsService.php';

class PathaoMerchantParityService
{
    private static function omsGet(int $tenantId, string $path): array
    {
        $token = PathaoOmsService::get_web_token($tenantId);
        if (!$token) {
            return ['success' => false, 'data' => [], 'message' => 'Pathao OMS টোকেন পাওয়া যায়নি'];
        }
        $url = 'https://merchant.pathao.com/api/v1' . $path;
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0'];
        $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 10]);
        $code = (int)($res['response']['code'] ?? 0);
        if ($code === 401 || $code === 400) {
            $token = PathaoOmsService::get_web_token($tenantId, true);
            if ($token) {
                $headers['Authorization'] = 'Bearer ' . $token;
                $res = CourierHelper::remote_get($url, ['headers' => $headers, 'timeout' => 10]);
                $code = (int)($res['response']['code'] ?? 0);
            }
        }
        $body = json_decode((string)($res['body'] ?? ''), true);
        return ['success' => ($code >= 200 && $code < 300), 'code' => $code, 'body' => is_array($body) ? $body : []];
    }

    public static function getInvoices(int $tenantId = 1, int $page = 1, string $type = 'all'): array
    {
        $type = in_array($type, ['all', 'paid', 'unpaid'], true) ? $type : 'all';
        $statRes = self::omsGet($tenantId, "/monetary/stats/invoice?type=" . urlencode($type));
        $statData = (array)($statRes['body']['data'] ?? []);
        $r = self::omsGet($tenantId, "/monetary/invoices/receivable?type=" . urlencode($type) . "&page={$page}&limit=25");
        $b = $r['body'] ?? [];
        $list = $b['data']['data'] ?? ($b['data'] ?? []);
        return [
            'success' => true,
            'type' => $type,
            'summary' => $statData,
            'invoices' => is_array($list) ? $list : [],
            'total' => (int)($b['data']['total'] ?? count((array)$list)),
            'current_page' => (int)($b['data']['current_page'] ?? $page),
            'last_page' => (int)($b['data']['last_page'] ?? ($b['data']['total_page'] ?? 1)),
        ];
    }

    public static function getRequests(int $tenantId = 1, string $type = 'return'): array
    {
        $epMap = [
            'return' => '/return-requested?page=1&limit=50',
            'schedule' => '/schedules?page=1&limit=50',
            'no_entry' => '/orders/temporary?page=1&limit=50',
        ];
        $path = $epMap[$type] ?? $epMap['return'];
        $r = self::omsGet($tenantId, $path);
        $b = $r['body'] ?? [];
        $list = $b['data']['data'] ?? ($b['data'] ?? []);
        return [
            'success' => true,
            'type' => $type,
            'items' => is_array($list) ? $list : [],
        ];
    }

    public static function getOrderDetail(int $tenantId, string $cid, ?PDO $pdo = null): array
    {
        $cid = trim($cid);
        if ($cid === '') {
            return ['success' => false, 'message' => 'Consignment ID আবশ্যক'];
        }
        CourierHelper::set_tenant_override($tenantId);
        try {
            $infoRes = PathaoCourier::get_order_status($cid);
            $info = $infoRes['data'] ?? [];
            $omsRes = self::omsGet($tenantId, "/orders/" . urlencode($cid));
            $oms = $omsRes['body']['data'] ?? [];
            $local = [];
            if ($pdo) {
                $st = $pdo->prepare("SELECT id, order_number, rider_name, rider_phone, delivery_attempt, notes FROM orders WHERE consignment_id = ? LIMIT 1");
                $st->execute([$cid]);
                $local = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            }
            $merged = array_merge(is_array($oms) ? $oms : [], is_array($info) ? $info : []);
            $merged['rider_name'] = $merged['rider_name'] ?? $merged['delivery_man_name'] ?? ($local['rider_name'] ?? '');
            $merged['rider_phone'] = $merged['rider_phone'] ?? $merged['delivery_man_phone'] ?? ($local['rider_phone'] ?? '');
            $merged['delivery_attempt'] = (int)($merged['delivery_attempt'] ?? ($local['delivery_attempt'] ?? 1));
            $merged['local_notes'] = (string)($local['notes'] ?? '');
            $shortLink = $merged['short_link'] ?? $merged['tracking_url'] ?? ("https://merchant.pathao.com/tracking?consignment_id=" . urlencode($cid));
            return ['success' => true, 'consignment_id' => $cid, 'detail' => $merged, 'tracking_url' => $shortLink];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    public static function sendOrderNote(PDO $pdo, int $tenantId, string $cid, string $note, string $actor = 'Admin'): array
    {
        $cid = trim($cid);
        $note = trim($note);
        if ($cid === '' || $note === '') {
            return ['success' => false, 'message' => 'Consignment ID এবং নোট লিখুন।'];
        }
        $st = $pdo->prepare("UPDATE orders SET notes = CONCAT(COALESCE(notes, ''), ?) WHERE consignment_id = ?");
        $st->execute(["\n[{$actor} " . date('d/m H:i') . "]: {$note}", $cid]);
        return ['success' => true, 'message' => 'নোট সফলভাবে সংরক্ষিত হয়েছে!'];
    }

    public static function getShortageCount(PDO $pdo, int $tenantId = 1): int
    {
        try {
            $tClause = ($tenantId > 1) ? "tenant_id = " . (int)$tenantId : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            $sql = "SELECT COUNT(*) FROM orders WHERE {$tClause} AND deleted_at IS NULL
                AND (packed_at IS NOT NULL OR LOWER(status) IN ('courier', 'assigned_for_delivery'))
                AND (courier_status IS NULL OR LOWER(courier_status) IN ('in_review', 'pending', '', 'unassigned'))
                AND LOWER(status) NOT IN ('shipped', 'delivered', 'return_received', 'returned', 'canceled', 'cancelled')";
            return (int)$pdo->query($sql)->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    public static function getCoverageCities(int $tenantId): array
    {
        CourierHelper::set_tenant_override($tenantId);
        try {
            $res = PathaoCourier::get_cities();
            $list = $res['data']['data'] ?? ($res['data'] ?? []);
            return ['success' => true, 'cities' => is_array($list) ? $list : []];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    public static function getCoverageZones(int $tenantId, int $cityId): array
    {
        CourierHelper::set_tenant_override($tenantId);
        try {
            $res = PathaoCourier::get_zones($cityId);
            $list = $res['data']['data'] ?? ($res['data'] ?? []);
            return ['success' => true, 'zones' => is_array($list) ? $list : []];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    public static function getCoverageAreas(int $tenantId, int $zoneId): array
    {
        CourierHelper::set_tenant_override($tenantId);
        try {
            $res = PathaoCourier::get_areas($zoneId);
            $list = $res['data']['data'] ?? ($res['data'] ?? []);
            return ['success' => true, 'areas' => is_array($list) ? $list : []];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    public static function calculatePrice(int $tenantId, array $p): array
    {
        CourierHelper::set_tenant_override($tenantId);
        try {
            $body = [
                'store_id' => (int)($p['store_id'] ?? 258728),
                'item_type' => (int)($p['item_type'] ?? 2),
                'delivery_type' => (int)($p['delivery_type'] ?? 48),
                'item_weight' => max(0.5, (float)($p['item_weight'] ?? 0.5)),
                'recipient_city' => (int)($p['recipient_city'] ?? 1),
                'recipient_zone' => (int)($p['recipient_zone'] ?? 1),
            ];
            $res = PathaoCourier::get_price_plan($body);
            return ['success' => !empty($res['data']), 'price' => $res['data'] ?? [], 'raw' => $res];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }
}
