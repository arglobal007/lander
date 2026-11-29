<?php
declare(strict_types=1);

/**
 * Employee Admin Performance Helper
 * Aggregates daily KPI performance metrics for each employee
 * strictly synchronized with Asia/Dhaka UTC+6 boundaries and multi-tenant isolation.
 *
 * @package KhajuraBazar
 * @version 3.404.0
 */
class EmployeeAdminPerformanceHelper
{
    /**
     * Aggregate daily KPI performance for each employee.
     */
    public static function getPerformance(PDO $pdo, int $tenantId): array
    {
        $dhaka = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
        $sToday = (clone $dhaka)->setTime(0, 0, 0)->format('Y-m-d H:i:s');
        $eToday = (clone $dhaka)->setTime(23, 59, 59)->format('Y-m-d H:i:s');
        $tCond = ($tenantId === 1) ? '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)' : 'o.tenant_id = :tid';

        $sql = "SELECT e.id AS employee_id, e.name AS employee_name, e.email AS employee_email, e.avatar AS employee_avatar,
                    e.is_partner,
                    COALESCE(er.role_key, '') AS employee_role,
                    COUNT(DISTINCT lp.id) AS assigned_pages_count,
                    COUNT(DISTINCT fpa.page_id) AS fb_count,
                    COUNT(DISTINCT CASE WHEN o.order_date >= :sToday AND o.order_date <= :eToday THEN o.id END) AS total_orders_today,
                    COUNT(DISTINCT CASE WHEN o.order_date >= :sToday2 AND o.order_date <= :eToday2 AND LOWER(o.status) IN ('confirmed', 'processing', 'courier', 'shipped', 'delivered') THEN o.id END) AS confirmed_orders_today,
                    COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) AS total_pending
                FROM employees AS e
                LEFT JOIN employee_roles AS er ON er.id = e.role_id
                LEFT JOIN landing_page_assignments AS lpa ON lpa.employee_id = e.id
                LEFT JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
                LEFT JOIN fb_page_assignments AS fpa ON fpa.employee_id = e.id
                LEFT JOIN orders AS o ON (
                    (
                     (lp.id IS NOT NULL AND (o.source_landing_page_id = lp.id OR ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename = lp.filename)))
                     OR
                     ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND (o.source_filename IS NULL OR o.source_filename = '') AND (
                         o.assigned_employee_id = e.id 
                         OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.employee_id = e.id AND oa.order_id = o.id)
                     ))
                    )
                    AND {$tCond} AND (o.deleted_at IS NULL)
                )
                WHERE e.tenant_id = :emp_tid GROUP BY e.id, e.name, e.email, e.avatar, e.is_partner, er.role_key ORDER BY e.name ASC";
        try {
            $params = ['sToday' => $sToday, 'eToday' => $eToday, 'sToday2' => $sToday, 'eToday2' => $eToday, 'emp_tid' => $tenantId];
            if ($tenantId !== 1) $params['tid'] = $tenantId;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return array_map(static function($r) {
                $rawAvatar = (string)($r['employee_avatar'] ?? '');
                $avatarUrl = ($rawAvatar !== '') ? (preg_match('#^(https?:)?//#i', $rawAvatar) ? $rawAvatar : '/' . ltrim($rawAvatar, '/')) : '';
                return [
                    'employee_id' => (int)$r['employee_id'],
                    'employee_name' => $r['employee_name'],
                    'employee_email' => $r['employee_email'],
                    'employee_avatar' => $avatarUrl,
                    'employee_role' => (string)($r['employee_role'] ?? ''),
                    'is_partner' => (int)($r['is_partner'] ?? 0),
                    'fb_count' => (int)($r['fb_count'] ?? 0),
                    'assigned_pages_count' => (int)$r['assigned_pages_count'],
                    'total_orders_today' => (int)$r['total_orders_today'],
                    'confirmed_orders_today' => (int)$r['confirmed_orders_today'],
                    'total_pending' => (int)$r['total_pending'],
                ];
            }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (Throwable $e) {
            return [];
        }
    }
}
