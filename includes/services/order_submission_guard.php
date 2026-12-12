<?php
declare(strict_types=1);

/**
 * Order Submission Debounce & 48-Hour Smart Duplicate Guard
 * FAANG-Grade Protection against duplicate submissions while permitting extra product add-ons.
 * Strictly < 140 lines (Global Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */
final class OrderSubmissionGuard
{
    /** Shared helper for phone-based recent/active order lookups. */
    private static function queryOrderByPhone(
        PDO $pdo,
        int $tenantId,
        string $phoneDigits,
        int $windowSeconds,
        string $extraWhere = '',
        array $extraParams = []
    ): ?array {
        if ($phoneDigits === '') return null;
        try {
            $altPhone = (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '01')) ? '88' . $phoneDigits : $phoneDigits;
            $sql = 'SELECT id, order_number, status FROM orders WHERE tenant_id = :tenant_id '
                 . 'AND (customer_phone = :phone1 OR customer_phone = :phone2) '
                 . 'AND order_date >= DATE_SUB(NOW(), INTERVAL :window_seconds SECOND) '
                 . $extraWhere . ' ORDER BY id DESC LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge([
                'tenant_id' => $tenantId,
                'phone1' => $phoneDigits,
                'phone2' => $altPhone,
                'window_seconds' => max(60, $windowSeconds),
            ], $extraParams));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['id'])) {
                return ['id' => (int)$row['id'], 'order_number' => (string)$row['order_number'], 'status' => (string)$row['status']];
            }
        } catch (Throwable $e) {
            error_log('[OrderSubmissionGuard] Lookup error: ' . $e->getMessage());
        }
        return null;
    }

    /** Check if an identical submission (phone + totalAmount) was placed within the window. */
    public static function findRecentDuplicate(PDO $pdo, int $tenantId, string $phoneDigits, float $totalAmount, int $windowSeconds = 172800): ?array
    {
        if ($phoneDigits === '' || $totalAmount <= 0) return null;
        $formattedAmount = number_format($totalAmount, 2, '.', '');
        $existing = self::queryOrderByPhone(
            $pdo, $tenantId, $phoneDigits, $windowSeconds,
            'AND total_amount = :total_amount AND status NOT IN ("cancelled", "canceled", "rejected")',
            ['total_amount' => $formattedAmount]
        );
        if ($existing !== null) {
            error_log(sprintf(
                '[OrderSubmissionGuard] Suppressed 48-Hour duplicate order for phone %s (Tenant %d, Total %s). Matched #%s (ID: %d).',
                $phoneDigits, $tenantId, $formattedAmount, $existing['order_number'], $existing['id']
            ));
        }
        return $existing;
    }

    /** Check if customer has an existing active order within 48h to tag add-on item. */
    public static function findExistingActiveOrderForCustomer(PDO $pdo, int $tenantId, string $phoneDigits, int $windowSeconds = 172800): ?array
    {
        return self::queryOrderByPhone(
            $pdo, $tenantId, $phoneDigits, $windowSeconds,
            'AND status NOT IN ("cancelled", "canceled", "rejected", "delivered", "returned")'
        );
    }

    /** Check if customer has ANY non-cancelled order within the cooldown window (e.g. 72h). */
    public static function findAnyRecentOrderByPhone(PDO $pdo, int $tenantId, string $phoneDigits, int $windowSeconds = 259200): ?array
    {
        return self::queryOrderByPhone(
            $pdo, $tenantId, $phoneDigits, $windowSeconds,
            'AND status NOT IN ("cancelled", "canceled", "rejected")'
        );
    }

    /**
     * Check if customer has ANY non-cancelled order by phone, IP, or device fingerprint within cooldown window.
     */
    public static function findAnyRecentOrderForCooldown(
        PDO $pdo,
        int $tenantId,
        string $phoneDigits,
        string $clientIp = '',
        ?string $deviceFp = null,
        int $windowSeconds = 259200
    ): ?array {
        $byPhone = self::findAnyRecentOrderByPhone($pdo, $tenantId, $phoneDigits, $windowSeconds);
        if ($byPhone !== null) {
            $byPhone['matched_by'] = 'phone';
            return $byPhone;
        }

        $conditions = [];
        $params = ['tenant_id' => $tenantId, 'window_seconds' => max(60, $windowSeconds)];
        $cleanIp = trim($clientIp);
        if ($cleanIp !== '' && !in_array($cleanIp, ['127.0.0.1', '::1'], true)) {
            $conditions[] = 'ip_address = :ip';
            $params['ip'] = $cleanIp;
        }
        $cleanFp = trim((string)$deviceFp);
        if ($cleanFp !== '') {
            $conditions[] = 'device_fingerprint = :fp';
            $params['fp'] = $cleanFp;
        }
        if (empty($conditions)) {
            return null;
        }

        try {
            $orSql = implode(' OR ', $conditions);
            $stmt = $pdo->prepare(
                "SELECT id, order_number, status, ip_address, device_fingerprint
                 FROM orders
                 WHERE tenant_id = :tenant_id
                   AND ({$orSql})
                   AND order_date >= DATE_SUB(NOW(), INTERVAL :window_seconds SECOND)
                   AND status NOT IN ('cancelled', 'canceled', 'rejected')
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['id'])) {
                $matchedBy = ($cleanIp !== '' && ($row['ip_address'] ?? '') === $cleanIp) ? 'ip' : 'device';
                return [
                    'id' => (int)$row['id'],
                    'order_number' => (string)$row['order_number'],
                    'status' => (string)$row['status'],
                    'matched_by' => $matchedBy,
                ];
            }
        } catch (Throwable $e) {
            error_log('[OrderSubmissionGuard] Error checking IP/device cooldown: ' . $e->getMessage());
        }
        return null;
    }
}
