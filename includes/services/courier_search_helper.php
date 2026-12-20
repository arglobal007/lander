<?php
declare(strict_types=1);

/**
 * CourierSearchHelper: Universal Smart Search Engine for Courier Parcels
 * Matches customer phone last 4/6 digits, full phone, name, consignment ID, or order number.
 * Strictly < 150 lines (Global Rule 3 compliant).
 * @version 1.0.0
 */

class CourierSearchHelper
{
    public static function searchParcels(PDO $pdo, int $tenantId, string $query, string $provider = 'pathao', int $limit = 60): array
    {
        $rawQ = trim($query);
        if ($rawQ === '') return [];

        $digits = preg_replace('/\D/', '', $rawQ);
        $conditions = [];
        $params = [];

        // Condition 1: Phone last-digits match or substring
        if ($digits !== '' && strlen($digits) >= 3) {
            $conditions[] = "REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+88', '') LIKE ?";
            $params[] = "%{$digits}";
        }

        // Condition 2: Yesterday or Date match
        if (strtolower($rawQ) === 'yesterday') {
            $dhakaYesterday = "DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')), INTERVAL 1 DAY)";
            $conditions[] = "(DATE(CONVERT_TZ(dispatched_at, '+00:00', '+06:00')) = {$dhakaYesterday} OR DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = {$dhakaYesterday})";
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawQ)) {
            $conditions[] = "(DATE(CONVERT_TZ(dispatched_at, '+00:00', '+06:00')) = ? OR DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = ?)";
            $params[] = $rawQ;
            $params[] = $rawQ;
        }

        // Condition 2: Consignment ID match
        $conditions[] = "consignment_id LIKE ?";
        $params[] = "%{$rawQ}%";

        // Condition 3: Tracking code match
        $conditions[] = "courier_tracking_code LIKE ?";
        $params[] = "%{$rawQ}%";

        // Condition 4: Order Number match
        $conditions[] = "order_number LIKE ?";
        $params[] = "%{$rawQ}%";

        // Condition 5: Customer name match
        $conditions[] = "customer_name LIKE ?";
        $params[] = "%{$rawQ}%";

        $whereClause = "(" . implode(" OR ", $conditions) . ")";

        $sql = "SELECT id, order_number, customer_name, customer_phone, shipping_address, total_amount, courier_provider, consignment_id, courier_tracking_code, courier_status, status, dispatched_at, order_date 
                FROM orders 
                WHERE {$whereClause} AND (consignment_id IS NOT NULL AND consignment_id != '')";

        if ($provider !== 'all' && $provider !== '') {
            $sql .= " AND LOWER(courier_provider) = ?";
            $params[] = strtolower($provider);
        }

        if ($tenantId > 0) {
            $sql .= " AND (tenant_id = ? OR tenant_id = 0 OR tenant_id IS NULL)";
            $params[] = $tenantId;
        }

        $sql .= " ORDER BY id DESC LIMIT " . (int)$limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $results = [];
        foreach ($rows as $r) {
            $cid = (string)($r['consignment_id'] ?? $r['courier_tracking_code'] ?? '');
            $cleanName = preg_replace('/^Name:\s*/i', '', trim((string)($r['customer_name'] ?? '')));
            $status = (string)($r['courier_status'] ?? $r['status'] ?? 'in_transit');
            $billingStatus = in_array(strtolower($status), ['delivered', 'paid return'], true) ? 'Paid' : 'Unpaid';

            $results[] = [
                'id'                    => $cid,
                'order_number'          => (string)($r['order_number'] ?? $cid),
                'customer_name'         => $cleanName !== '' ? $cleanName : 'Customer',
                'customer_phone'        => (string)($r['customer_phone'] ?? ''),
                'shipping_address'      => (string)($r['shipping_address'] ?? ''),
                'total_amount'          => (float)($r['total_amount'] ?? 0),
                'delivery_fee'          => 90.0,
                'store_name'            => 'Misty Rani Shop(Jashore)',
                'billing_status'        => $billingStatus,
                'courier_provider'      => (string)($r['courier_provider'] ?? $provider),
                'consignment_id'        => $cid,
                'courier_tracking_code' => (string)($r['courier_tracking_code'] ?? $cid),
                'courier_status'        => $status,
                'status'                => (string)($r['status'] ?? 'courier'),
                'dispatched_at'         => (string)($r['dispatched_at'] ?? $r['order_date'] ?? ''),
                'order_date'            => (string)($r['order_date'] ?? ''),
            ];
        }

        return $results;
    }

    public static function getYesterdayStats(PDO $pdo, int $tenantId, string $provider = 'pathao'): array
    {
        $dhakaYesterday = "DATE_SUB(DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')), INTERVAL 1 DAY)";
        $sql = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as cod 
                FROM orders 
                WHERE LOWER(courier_provider) = ? 
                  AND (DATE(CONVERT_TZ(dispatched_at, '+00:00', '+06:00')) = {$dhakaYesterday} OR DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = {$dhakaYesterday})";
        $params = [strtolower($provider)];

        if ($tenantId > 0) {
            $sql .= " AND (tenant_id = ? OR tenant_id = 0 OR tenant_id IS NULL)";
            $params[] = $tenantId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'count' => (int)($res['count'] ?? 0),
            'cod'   => (float)($res['cod'] ?? 0.0),
        ];
    }
}
