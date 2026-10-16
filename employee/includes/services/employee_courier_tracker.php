<?php
declare(strict_types=1);

/**
 * Employee Courier Live Tracking Sub-Service
 * Modular sub-service extracted from employee_courier_service.php respecting Rule 3.
 * 
 * @version 3.404.0
 */

class EmployeeCourierTracker
{
    public static function getTodayDateBounds(): array
    {
        $dhaka = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
        $start = (clone $dhaka)->setTime(0, 0, 0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end = (clone $dhaka)->setTime(23, 59, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        return [$start, $end];
    }

    public static function resolveLiveCourierStatus(string $provider, string $cid): array
    {
        $liveData = ['status' => 'pending', 'hub' => 'প্রসেসিং সেন্টার', 'message' => 'কুরিয়ার সিস্টেমে প্রক্রিয়াধীন'];
        if ($cid === '') {
            return $liveData;
        }

        if ($provider === 'steadfast') {
            $sf = SteadfastCourier::get_status_by_cid($cid);
            if (empty($sf['delivery_status']) || $sf['delivery_status'] === 'error') {
                $sf = SteadfastCourier::get_status_by_trackingcode($cid);
            }
            if (!empty($sf['delivery_status'])) {
                $liveData['status'] = (string)$sf['delivery_status'];
                $liveData['raw'] = $sf;
            }
        } elseif ($provider === 'pathao') {
            $pt = PathaoCourier::get_order_status($cid);
            if (!empty($pt['data']['order_status'])) {
                $liveData['status'] = (string)$pt['data']['order_status'];
                $liveData['hub'] = (string)($pt['data']['order_status_slug'] ?? '');
                $liveData['raw'] = $pt['data'];
            }
        }

        return $liveData;
    }

    public static function trackOrder(PDO $pdo, string $query, string $joinClause, string $scopeSql, array $scopeParams): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') return ['success' => false, 'message' => 'ট্র্যাকিং কোড বা অর্ডার নম্বর দিন।'];

        $stmt = $pdo->prepare("SELECT o.* FROM orders o {$joinClause} WHERE (o.consignment_id = ? OR o.courier_tracking_code = ? OR o.order_number = ? OR o.customer_phone = ?) AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$trimmed, $trimmed, $trimmed, $trimmed], $scopeParams));
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) return ['success' => false, 'message' => 'আপনার কোনো অর্ডারে এই ট্র্যাকিং নম্বর পাওয়া যায়নি।'];

        $provider = strtolower(trim((string)($ord['courier_provider'] ?? 'steadfast')));
        $cid = (string)($ord['consignment_id'] ?: $ord['courier_tracking_code']);
        $liveData = self::resolveLiveCourierStatus($provider, $cid);

        return [
            'success' => true,
            'order' => [
                'id' => (int)$ord['id'], 'order_number' => (string)$ord['order_number'], 'customer_name' => (string)$ord['customer_name'],
                'customer_phone' => (string)$ord['customer_phone'], 'total_amount' => (float)$ord['total_amount'], 'courier_provider' => $provider,
                'consignment_id' => $cid, 'courier_tracking_code' => (string)($ord['courier_tracking_code'] ?? ''),
                'courier_status' => (string)($ord['courier_status'] ?? $liveData['status']), 'delivery_attempt' => (int)($ord['delivery_attempt'] ?? 1),
                'rider_phone' => (string)($ord['rider_phone'] ?? ''), 'notes' => (string)($ord['notes'] ?? ''),
            ],
            'live' => $liveData,
            'public_url' => 'https://khajurabazar.store/track.php?q=' . urlencode((string)($ord['order_number'] ?: $ord['customer_phone'])),
        ];
    }
}
