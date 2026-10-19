<?php
declare(strict_types=1);

/**
 * Employee Order Query Helper
 * Builds filtering conditions and parameter bindings for employee order listing.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */
class EmployeeOrderQueryHelper
{
    /**
     * Build where conditions and params based on filters.
     *
     * @return array{0: array<string>, 1: array<mixed>} [where conditions, params]
     */
    public static function buildFilters(PDO $pdo, array $filters, string $scopeSql, array $scopeParams, array $todayUtcRange): array
    {
        $where = [$scopeSql];
        try {
            $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 3);
            require_once $root . '/includes/services/trash_service.php';
            if (TrashService::hasDeletedAtColumn($pdo)) {
                $where[] = 'o.deleted_at IS NULL';
            }
        } catch (Throwable $e) {}
        $where[] = '(o.is_duplicate = 0 OR o.is_duplicate IS NULL)';
        $params = $scopeParams;

        $status = strtolower($filters['status'] ?? 'all');
        if (!empty($filters['today']) || $status === 'today_new') {
            [$tStart, $tEnd] = $todayUtcRange;
            $where[] = 'o.order_date >= ? AND o.order_date <= ?';
            $params[] = $tStart;
            $params[] = $tEnd;
        }

        $tc = "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '' AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')))";
        $stMap = [
            'pending' => "LOWER(o.status) IN ('pending', 'new')",
            'new' => "LOWER(o.status) IN ('pending', 'new')",
            'on_hold' => "LOWER(o.status) IN ('on_hold', 'hold')",
            'hold' => "LOWER(o.status) IN ('on_hold', 'hold')",
            'processing' => "LOWER(o.status) IN ('processing', 'confirmed')",
            'confirmed' => "LOWER(o.status) IN ('processing', 'confirmed')",
            'canceled' => "LOWER(o.status) IN ('canceled', 'cancelled')",
            'cancelled' => "LOWER(o.status) IN ('canceled', 'cancelled')",
            'in_transit' => $tc,
            'transit' => $tc,
            'courier' => $tc,
            'return_risk' => "(COALESCE(o.delivery_attempt, 0) >= 2 OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable') OR LOWER(o.status) = 'rto_risk') AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')",
            'rto_risk' => "(COALESCE(o.delivery_attempt, 0) >= 2 OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable') OR LOWER(o.status) = 'rto_risk') AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')",
        ];
        if ($status !== 'all' && $status !== 'today_new') {
            if (isset($stMap[$status])) {
                $where[] = $stMap[$status];
            } else {
                $where[] = 'LOWER(o.status) = ?';
                $params[] = $status;
            }
        }

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $where[] = '(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.order_number LIKE ?)';
            $like = "%{$search}%";
            $params = array_merge($params, [$like, $like, $like]);
        }

        foreach (['start_date' => '>=', 'end_date' => '<='] as $fKey => $op) {
            if (!empty($filters[$fKey])) {
                $time = ($fKey === 'start_date') ? '00:00:00' : '23:59:59';
                try {
                    $dt = (new DateTime($filters[$fKey] . ' ' . $time, new DateTimeZone('Asia/Dhaka')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                } catch (Throwable $e) {
                    $dt = $filters[$fKey] . ' ' . $time;
                }
                $where[] = "o.order_date {$op} ?";
                $params[] = $dt;
            }
        }

        return [$where, $params];
    }
}
