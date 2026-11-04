<?php
declare(strict_types=1);

/**
 * CourierRiderSyncHelper - Automated Extraction & Sync for Courier Riders
 * Extracts Delivery Hero & Rider contact details from Pathao timeline & courier APIs.
 * 
 * Strict Line Limit: < 180 lines (FAANG Modular Rule 3 Compliant).
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
require_once __DIR__ . '/../../admin/includes/courier/PathaoOmsService.php';

class CourierRiderSyncHelper
{
    private const USER_TRACKING_ENDPOINT = 'https://merchant.pathao.com/api/v1/user/tracking';
    private const HTTP_TIMEOUT = 6;

    /**
     * Parses Pathao tracking event logs to extract assigned rider details.
     * Prioritizes active delivery rider, then return rider, then pickup rider.
     */
    public static function extractRiderFromPathaoLogs(array $logs): array
    {
        $deliveryRider = ['name' => '', 'phone' => '', 'type' => ''];
        $returnRider   = ['name' => '', 'phone' => '', 'type' => ''];
        $pickupRider   = ['name' => '', 'phone' => '', 'type' => ''];

        foreach ($logs as $item) {
            $desc = trim((string)($item['desc'] ?? ''));
            if ($desc === '') continue;

            // 1. Delivery Rider: "Assigned to [Name] ([Phone]) for delivery."
            if (preg_match('/Assigned\s+to\s+(.+?)(?:\s*\((01\d{9})\))?\s+for\s+delivery/i', $desc, $m)) {
                $deliveryRider = [
                    'name'  => trim($m[1]),
                    'phone' => !empty($m[2]) ? trim($m[2]) : '',
                    'type'  => 'delivery'
                ];
            }
            // 2. Return Rider: "Assigned to [Name] ([Phone]) for return delivery."
            elseif (preg_match('/Assigned\s+to\s+(.+?)(?:\s*\((01\d{9})\))?\s+for\s+return(?:\s+delivery)?/i', $desc, $m)) {
                $returnRider = [
                    'name'  => trim($m[1]),
                    'phone' => !empty($m[2]) ? trim($m[2]) : '',
                    'type'  => 'return'
                ];
            }
            // 3. Pickup Rider: "Assigned to [Name] ([Phone]) for pickup."
            elseif (preg_match('/Assigned\s+to\s+(.+?)(?:\s*\((01\d{9})\))?\s+for\s+pickup/i', $desc, $m)) {
                $pickupRider = [
                    'name'  => trim($m[1]),
                    'phone' => !empty($m[2]) ? trim($m[2]) : '',
                    'type'  => 'pickup'
                ];
            }
        }

        if (!empty($deliveryRider['name']) || !empty($deliveryRider['phone'])) {
            return $deliveryRider;
        }
        if (!empty($returnRider['name']) || !empty($returnRider['phone'])) {
            return $returnRider;
        }
        return $pickupRider;
    }

    /**
     * Queries Pathao Merchant live tracking to fetch real-time rider contact.
     */
    public static function fetchPathaoRider(int $tenantId, string $cid, string $recipientPhone = ''): array
    {
        $cleanCid = trim($cid);
        if ($cleanCid === '') {
            return ['name' => '', 'phone' => '', 'type' => ''];
        }

        $token = PathaoOmsService::get_web_token($tenantId);
        $headers = [
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
            'User-Agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36'
        ];
        if ($token) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $cleanPhone = preg_replace('/\D+/', '', $recipientPhone);
        if (strlen($cleanPhone) > 11 && str_starts_with($cleanPhone, '88')) {
            $cleanPhone = substr($cleanPhone, 2);
        }

        $payload = ['consignment_id' => $cleanCid];
        if ($cleanPhone !== '') {
            $payload['phone_no'] = $cleanPhone;
        }

        $res = CourierHelper::remote_post(self::USER_TRACKING_ENDPOINT, [
            'headers' => $headers,
            'body'    => json_encode($payload),
            'timeout' => self::HTTP_TIMEOUT
        ]);

        $body = json_decode((string)($res['body'] ?? ''), true);
        $logs = $body['data']['log'] ?? [];
        if (!is_array($logs) || empty($logs)) {
            return ['name' => '', 'phone' => '', 'type' => ''];
        }

        return self::extractRiderFromPathaoLogs($logs);
    }

    /**
     * Resolves and persists rider details into orders table.
     */
    public static function syncOrderRider(PDO $pdo, int $orderId, ?array $ord = null, ?int $tenantId = null): array
    {
        if (!$ord) {
            $stmt = $pdo->prepare("SELECT id, tenant_id, courier_provider, consignment_id, customer_phone, rider_name, rider_phone FROM orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$ord || empty($ord['consignment_id'])) {
            return ['success' => false, 'message' => 'Consignment ID অনুপস্থিত।'];
        }

        $orderTenantId = $tenantId ?? (!empty($ord['tenant_id']) ? (int)$ord['tenant_id'] : 1);
        $provider = strtolower(trim((string)$ord['courier_provider']));
        $cid = trim((string)$ord['consignment_id']);
        $phone = (string)($ord['customer_phone'] ?? '');

        $rider = ['name' => '', 'phone' => '', 'type' => ''];

        if ($provider === 'pathao') {
            $rider = self::fetchPathaoRider($orderTenantId, $cid, $phone);
        }

        $updated = false;
        $newName = trim((string)($rider['name'] ?? ''));
        $newPhone = trim((string)($rider['phone'] ?? ''));

        if ($newPhone !== '' || $newName !== '') {
            $currName = trim((string)($ord['rider_name'] ?? ''));
            $currPhone = trim((string)($ord['rider_phone'] ?? ''));

            // Auto-update if current is empty or new details arrived
            $nameToSave = $newName !== '' ? $newName : $currName;
            $phoneToSave = $newPhone !== '' ? $newPhone : $currPhone;

            if ($nameToSave !== $currName || $phoneToSave !== $currPhone) {
                $upd = $pdo->prepare("UPDATE orders SET rider_name = ?, rider_phone = ? WHERE id = ?");
                $upd->execute([$nameToSave, $phoneToSave, $orderId]);
                $updated = true;
            }

            return [
                'success'     => true,
                'updated'     => $updated,
                'rider_name'  => $nameToSave,
                'rider_phone' => $phoneToSave,
                'type'        => $rider['type'] ?? 'delivery'
            ];
        }

        return [
            'success'     => false,
            'updated'     => false,
            'rider_name'  => (string)($ord['rider_name'] ?? ''),
            'rider_phone' => (string)($ord['rider_phone'] ?? ''),
            'message'     => 'রাইডার তথ্য এখনো অ্যাসাইন করা হয়নি।'
        ];
    }
}
