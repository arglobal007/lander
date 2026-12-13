<?php
declare(strict_types=1);

/**
 * Customer Shop History & Active Courier Duplicate Shield Service
 * Inspects internal shop orders for repeat deliveries, prior cancellations/returns,
 * and active/recent parcels already in courier or processing.
 * Strictly < 110 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class CustomerShopHistoryService
{
    public static function inspectPhone(PDO $pdo, string $rawPhone, int $tenantId = 0): array
    {
        $digits = preg_replace('/\D+/', '', $rawPhone);
        if (strlen($digits) >= 10) {
            $last10 = substr($digits, -10);
        } else {
            return [
                'total_orders' => 0, 'delivered' => 0, 'canceled' => 0, 'returned' => 0,
                'active_count' => 0, 'recent_7d_count' => 0, 'risk_level' => 'clean',
                'active_orders' => [], 'last_order' => null,
            ];
        }

        $tCond = ($tenantId > 1) ? ' AND o.tenant_id = :tid' : '';
        $sql = "SELECT o.id, o.order_number, o.status, o.courier_status, o.consignment_id,
                o.total_amount, o.customer_name, o.shipping_address,
                DATE_FORMAT(CONVERT_TZ(o.order_date, '+00:00', '+06:00'), '%d %b %Y, %h:%i %p') AS order_time,
                DATEDIFF(DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00')), DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00'))) AS days_ago,
                COALESCE(e.name, 'ওয়েবসাইট/অ্যাডমিন') AS staff_name
            FROM orders o
            LEFT JOIN employees e ON e.id = o.assigned_employee_id
            WHERE o.deleted_at IS NULL{$tCond}
              AND RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(o.customer_phone, ''), '+', ''), '-', ''), ' ', ''), 10) = :p10
            ORDER BY o.id DESC
            LIMIT 50";

        $st = $pdo->prepare($sql);
        $params = [':p10' => $last10];
        if ($tenantId > 1) $params[':tid'] = $tenantId;
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $tot = count($rows);
        $del = 0; $can = 0; $ret = 0; $act = 0; $rec7 = 0;
        $activeOrders = [];

        foreach ($rows as $r) {
            $s = strtolower(trim((string)($r['status'] ?? '')));
            $days = (int)($r['days_ago'] ?? 999);
            if (in_array($s, ['delivered', 'complete', 'completed'], true)) {
                $del++;
            } elseif (in_array($s, ['canceled', 'cancelled'], true)) {
                $can++;
            } elseif (in_array($s, ['returned', 'return_received'], true)) {
                $ret++;
            } else {
                $act++;
                $activeOrders[] = [
                    'id'             => (int)$r['id'],
                    'order_number'   => (string)($r['order_number'] ?: ('#' . $r['id'])),
                    'status'         => (string)$r['status'],
                    'courier_status' => (string)($r['courier_status'] ?? ''),
                    'consignment_id' => (string)($r['consignment_id'] ?? ''),
                    'total_amount'   => (float)($r['total_amount'] ?? 0),
                    'order_time'     => (string)($r['order_time'] ?? ''),
                    'days_ago'       => $days,
                    'staff_name'     => (string)($r['staff_name'] ?? ''),
                ];
            }
            if ($days <= 7 && !in_array($s, ['canceled', 'cancelled'], true)) {
                $rec7++;
            }
        }

        $risk = 'clean';
        if ($act > 0 || $rec7 > 0) {
            $risk = 'active_duplicate';
        } elseif ($can > 0 || $ret > 0) {
            $risk = 'cancel_warning';
        } elseif ($del > 0) {
            $risk = 'repeat_vip';
        }

        return [
            'total_orders'    => $tot,
            'delivered'       => $del,
            'canceled'        => $can,
            'returned'        => $ret,
            'active_count'    => $act,
            'recent_7d_count' => $rec7,
            'risk_level'      => $risk,
            'active_orders'   => array_slice($activeOrders, 0, 5),
            'last_order'      => $rows[0] ?? null,
        ];
    }
}
