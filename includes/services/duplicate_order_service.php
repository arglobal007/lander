<?php
declare(strict_types=1);

/**
 * Duplicate Order Detection & Phone Audit Service
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (Strictly 200-300 lines).
 * Protects merchants from double-shipping and accidental repeat orders.
 *
 * @version 3.375.0
 */

require_once __DIR__ . '/duplicate_order_history_service.php';

if (!function_exists('baby_katha_clean_phone_for_dupe')) {
    function baby_katha_clean_phone_for_dupe(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string)$phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }
        return $digits;
    }
}

class DuplicateOrderService
{
    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) {
            return $tenantId;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $tid = (int)baby_katha_current_tenant_id();
            if ($tid > 0) {
                return $tid;
            }
        }
        return 1;
    }

    /**
     * Batch check duplicate count for an array of phone numbers within an hour window.
     * Single query execution to prevent N+1 overhead in order tables.
     */
    public static function getDuplicateCountMap(PDO $pdo, array $phones, int $hoursWindow = 48, ?int $tenantId = null): array
    {
        $cleanPhones = [];
        foreach ($phones as $p) {
            $clean = baby_katha_clean_phone_for_dupe((string)$p);
            if ($clean !== '') {
                $cleanPhones[] = $clean;
            }
        }
        $cleanPhones = array_values(array_unique($cleanPhones));

        if (empty($cleanPhones)) {
            return [];
        }

        $tid = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tid);
        $placeholders = implode(',', array_fill(0, count($cleanPhones), '?'));
        $sql = "SELECT customer_phone, COUNT(*) as cnt
                FROM orders
                WHERE {$tCond}
                  AND customer_phone IN ({$placeholders})
                  AND order_date >= (NOW() - INTERVAL ? HOUR)
                GROUP BY customer_phone";

        $params = array_merge($cleanPhones, [$hoursWindow]);
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $map = [];
            foreach ($rows as $r) {
                $phoneKey = baby_katha_clean_phone_for_dupe($r['customer_phone'] ?? '');
                $map[$phoneKey] = (int)($r['cnt'] ?? 0);
            }
            return $map;
        } catch (Throwable $e) {
            error_log('[DuplicateOrderService] getDuplicateCountMap error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Returns full duplicate order details for a specific phone number within a tenant.
     */
    public static function findDuplicatesForPhone(PDO $pdo, string $phone, ?int $excludeOrderId = null, int $hoursWindow = 48, ?int $tenantId = null): array
    {
        $clean = baby_katha_clean_phone_for_dupe($phone);
        if ($clean === '') {
            return [];
        }

        $tid = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tid);
        $sql = "SELECT id, order_number, customer_name, customer_phone, total_amount, status, order_date
                FROM orders
                WHERE {$tCond}
                  AND (customer_phone = :phone1 OR customer_phone = :phone2)
                  AND order_date >= (NOW() - INTERVAL :hours HOUR)";

        $params = [
            'phone1' => $clean,
            'phone2' => '88' . $clean,
            'hours'  => $hoursWindow,
        ];

        if ($excludeOrderId !== null && $excludeOrderId > 0) {
            $sql .= " AND id != :excludeId";
            $params['excludeId'] = $excludeOrderId;
        }

        $sql .= " ORDER BY order_date DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[DuplicateOrderService] findDuplicatesForPhone error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch complete lifetime order comparison history for a specific phone number.
     * Supports optional strict tenant scoping or cross-tenant audit view.
     */
    public static function getFullHistoryForPhone(PDO $pdo, string $phone, ?int $currentOrderId = null, ?int $tenantId = null): array
    {
        return DuplicateOrderHistoryService::getFullHistoryForPhone($pdo, $phone, $currentOrderId, $tenantId);
    }
}
