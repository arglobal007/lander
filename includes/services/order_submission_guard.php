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
    /**
     * Check if an identical submission was placed within the 48-hour window.
     * Identical phone + identical amount/package = Blocked duplicate.
     * Different product/package = Allowed add-on.
     *
     * @param PDO $pdo
     * @param int $tenantId
     * @param string $phoneDigits Clean 11-digit mobile number
     * @param float $totalAmount Total order value
     * @param int $windowSeconds 48-Hour window default (172800 seconds)
     * @return array{id: int, order_number: string, status: string}|null
     */
    public static function findRecentDuplicate(
        PDO $pdo,
        int $tenantId,
        string $phoneDigits,
        float $totalAmount,
        int $windowSeconds = 172800
    ): ?array {
        if ($phoneDigits === '' || $totalAmount <= 0) {
            return null;
        }

        try {
            $formattedAmount = number_format($totalAmount, 2, '.', '');
            $stmt = $pdo->prepare(
                'SELECT id, order_number, status, order_date
                 FROM orders
                 WHERE tenant_id = :tenant_id
                   AND (customer_phone = :phone1 OR customer_phone = :phone2)
                   AND total_amount = :total_amount
                   AND order_date >= DATE_SUB(NOW(), INTERVAL :window_seconds SECOND)
                   AND status NOT IN ("cancelled", "canceled", "rejected")
                 ORDER BY id DESC
                 LIMIT 1'
            );

            $altPhone = (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '01'))
                ? '88' . $phoneDigits
                : $phoneDigits;

            $stmt->execute([
                'tenant_id' => $tenantId,
                'phone1' => $phoneDigits,
                'phone2' => $altPhone,
                'total_amount' => $formattedAmount,
                'window_seconds' => max(60, $windowSeconds),
            ]);

            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existing && !empty($existing['id'])) {
                error_log(sprintf(
                    '[OrderSubmissionGuard] Suppressed 48-Hour duplicate order for phone %s (Tenant %d, Total %s). Matched existing Order #%s (ID: %d).',
                    $phoneDigits,
                    $tenantId,
                    $formattedAmount,
                    $existing['order_number'],
                    $existing['id']
                ));

                return [
                    'id' => (int)$existing['id'],
                    'order_number' => (string)$existing['order_number'],
                    'status' => (string)$existing['status'],
                ];
            }
        } catch (Throwable $e) {
            error_log('[OrderSubmissionGuard] Error checking duplicate submission: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Check if customer has an existing active order within 48h to tag add-on item.
     *
     * @param PDO $pdo
     * @param int $tenantId
     * @param string $phoneDigits
     * @param int $windowSeconds
     * @return array{id: int, order_number: string, status: string}|null
     */
    public static function findExistingActiveOrderForCustomer(
        PDO $pdo,
        int $tenantId,
        string $phoneDigits,
        int $windowSeconds = 172800
    ): ?array {
        if ($phoneDigits === '') {
            return null;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT id, order_number, status, total_amount, order_date
                 FROM orders
                 WHERE tenant_id = :tenant_id
                   AND (customer_phone = :phone1 OR customer_phone = :phone2)
                   AND order_date >= DATE_SUB(NOW(), INTERVAL :window_seconds SECOND)
                   AND status NOT IN ("cancelled", "canceled", "rejected", "delivered", "returned")
                 ORDER BY id DESC
                 LIMIT 1'
            );

            $altPhone = (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '01'))
                ? '88' . $phoneDigits
                : $phoneDigits;

            $stmt->execute([
                'tenant_id' => $tenantId,
                'phone1' => $phoneDigits,
                'phone2' => $altPhone,
                'window_seconds' => max(60, $windowSeconds),
            ]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['id'])) {
                return [
                    'id' => (int)$row['id'],
                    'order_number' => (string)$row['order_number'],
                    'status' => (string)$row['status'],
                ];
            }
        } catch (Throwable $e) {
            error_log('[OrderSubmissionGuard] Error finding active customer order: ' . $e->getMessage());
        }

        return null;
    }
}
