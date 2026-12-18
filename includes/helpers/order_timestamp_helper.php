<?php
/**
 * UTC Order Timestamp Helper (v3.999.224)
 * Ensures `orders.order_date` is stored in UTC while parsing Dhaka local inputs.
 */

class OrderTimestampHelper
{
    public static function nowUtc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function dhakaTodayDate(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
    }

    public static function dhakaTodaySql(): string
    {
        return "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
    }

    public static function dhakaRangeToUtc(string $dhakaStartDate, ?string $dhakaEndDate = null): array
    {
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $endDate = $dhakaEndDate ?? $dhakaStartDate;
        $startUtc = (new DateTimeImmutable($dhakaStartDate . ' 00:00:00', $dhakaTz))
            ->setTimezone($utcTz)
            ->format('Y-m-d H:i:s');
        $endUtc = (new DateTimeImmutable($endDate . ' 23:59:59', $dhakaTz))
            ->setTimezone($utcTz)
            ->format('Y-m-d H:i:s');
        return [$startUtc, $endUtc];
    }

    public static function parseUtcTimestamp(?string $utcDatetime): int
    {
        $raw = trim((string)$utcDatetime);
        if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
            return 0;
        }
        try {
            $dt = new DateTimeImmutable($raw, new DateTimeZone('UTC'));
            return $dt->getTimestamp();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function formatRelativeAgeUtc(?string $utcDatetime, bool $shortMinutes = false): array
    {
        $ts = self::parseUtcTimestamp($utcDatetime);
        if ($ts <= 0) {
            return ['label' => '—', 'is_fresh' => false];
        }
        $diff = max(0, time() - $ts);
        if ($diff < 60) {
            return ['label' => 'এইমাত্র', 'is_fresh' => true];
        }
        if ($diff < 3600) {
            return ['label' => floor($diff / 60) . ' মি. আগে', 'is_fresh' => ($diff < 900)];
        }
        if ($diff < 86400) {
            $unit = $shortMinutes ? 'ঘ.' : 'ঘণ্টা';
            return ['label' => floor($diff / 3600) . " {$unit} আগে", 'is_fresh' => false];
        }
        return ['label' => floor($diff / 86400) . ' দিন আগে', 'is_fresh' => false];
    }

    public static function dhakaInputToUtc(?string $rawDate): string
    {
        $raw = trim((string)$rawDate);
        if ($raw === '') {
            return self::nowUtc();
        }

        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                $nowDhaka = new DateTimeImmutable('now', $dhakaTz);
                $dt = DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i:s',
                    $raw . ' ' . $nowDhaka->format('H:i:s'),
                    $dhakaTz
                );
            } else {
                $dt = new DateTimeImmutable($raw, $dhakaTz);
            }
            if ($dt instanceof DateTimeImmutable) {
                return $dt->setTimezone($utcTz)->format('Y-m-d H:i:s');
            }
        } catch (Throwable $e) {
            // Fallback to current UTC timestamp if input cannot be parsed
        }

        return self::nowUtc();
    }

    public static function skewedWhereClause(int $tenantId = 0): array
    {
        $where = "deleted_at IS NULL AND ((order_date > DATE_ADD(NOW(), INTERVAL 3 HOUR)) OR (dispatched_at IS NOT NULL AND dispatched_at > '2000-01-01 00:00:00' AND TIMESTAMPDIFF(SECOND, dispatched_at, order_date) BETWEEN 21000 AND 21610))";
        $params = [];
        if ($tenantId > 0) {
            $where .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }
        return [$where, $params];
    }

    public static function inspectSkewedOrderDates(PDO $pdo, int $tenantId = 0, int $limit = 10): array
    {
        [$where, $params] = self::skewedWhereClause($tenantId);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE {$where}");
        $cntStmt->execute($params);
        $count = (int)$cntStmt->fetchColumn();

        $futStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND order_date > NOW()" . ($tenantId > 0 ? " AND tenant_id = ?" : ""));
        $futStmt->execute($tenantId > 0 ? [$tenantId] : []);
        $futureCount = (int)$futStmt->fetchColumn();

        $safeLimit = max(1, min(50, $limit));
        $sampleStmt = $pdo->prepare("SELECT id, order_number, tenant_id, order_date, dispatched_at FROM orders WHERE {$where} ORDER BY id DESC LIMIT {$safeLimit}");
        $sampleStmt->execute($params);
        $samples = $sampleStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'skewed_count' => $count,
            'future_utc_count' => $futureCount,
            'samples' => $samples,
        ];
    }

    public static function healSkewedOrderDates(PDO $pdo, int $tenantId = 0): int
    {
        [$where, $params] = self::skewedWhereClause($tenantId);
        $upd = $pdo->prepare("UPDATE orders SET order_date = DATE_SUB(order_date, INTERVAL 6 HOUR) WHERE {$where}");
        $upd->execute($params);
        return $upd->rowCount();
    }
}
