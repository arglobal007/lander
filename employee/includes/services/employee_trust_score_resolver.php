<?php
declare(strict_types=1);

/**
 * Employee Trust Score Resolver
 * Resolves courier delivery/cancellation track record and trust badges
 * via local order columns and high-speed persistent cache (0ms cURL latency).
 *
 * @package KhajuraBazar
 * @version 3.404.0
 */
class EmployeeTrustScoreResolver
{
    /**
     * Resolve trust score data structure for an order.
     */
    public static function resolve(PDO $pdo, array $order): array
    {
        $hasOrderTrust = !empty($order['trust_badge']) 
            && $order['trust_badge'] !== 'unknown' 
            && ((int)($order['courier_total'] ?? 0) > 0 || (string)($order['courier_rate'] ?? '') !== '');

        $trData = [
            'total'     => (int)($order['courier_total'] ?? 0),
            'delivered' => (int)($order['courier_delivered'] ?? 0),
            'cancelled' => (int)($order['courier_cancelled'] ?? 0),
            'rate'      => (string)($order['courier_rate'] ?: 'New'),
            'badge'     => (string)($order['trust_badge'] ?: 'new'),
            'guide'     => (string)($order['trust_guide'] ?: ''),
            'breakdown' => []
        ];

        if (!$hasOrderTrust) {
            $rawPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
            if (strlen($rawPhone) === 13 && str_starts_with($rawPhone, '880')) {
                $rawPhone = substr($rawPhone, 2);
            }
            if ($rawPhone !== '') {
                try {
                    $cStmt = $pdo->prepare('SELECT courier_total, courier_delivered, courier_cancelled, success_rate, trust_badge, trust_guide, breakdown_json FROM customer_trust_cache WHERE phone = ? LIMIT 1');
                    $cStmt->execute([$rawPhone]);
                    $cRow = $cStmt->fetch(PDO::FETCH_ASSOC);
                    if ($cRow) {
                        $trData['total'] = (int)$cRow['courier_total'];
                        $trData['delivered'] = (int)$cRow['courier_delivered'];
                        $trData['cancelled'] = (int)$cRow['courier_cancelled'];
                        $trData['rate'] = (string)($cRow['success_rate'] ?: 'New');
                        $trData['badge'] = (string)($cRow['trust_badge'] ?: 'new');
                        $trData['guide'] = (string)($cRow['trust_guide'] ?: '');
                        if (!empty($cRow['breakdown_json'])) {
                            $trData['breakdown'] = json_decode((string)$cRow['breakdown_json'], true) ?: [];
                        }
                    }
                } catch (Throwable $e) {}
            }
        }

        return $trData;
    }
}
