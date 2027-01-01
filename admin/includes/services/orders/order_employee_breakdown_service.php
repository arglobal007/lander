<?php
declare(strict_types=1);

/**
 * Order Employee Breakdown Service
 * Computes performance metrics across employees with historical date filtering:
 * Today, Yesterday, Last 7 Days, and Custom Date Range.
 * 
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (Strictly < 250 lines).
 * 
 * @package Khajurabazar
 * @version 3.445.0
 */

final class OrderEmployeeBreakdownService
{
    public static function getTodayEmployeeBreakdown(PDO $pdo, int $tenantId): array
    {
        return self::getEmployeeBreakdown($pdo, $tenantId, 'today');
    }

    public static function getEmployeeBreakdown(PDO $pdo, int $tenantId, string $range = 'today', ?string $customStart = null, ?string $customEnd = null, ?array $allowedStaffIds = null, ?array $partnerScope = null): array {
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $nowDhaka = new DateTime('now', $dhakaTz);
        $todayDhaka = $nowDhaka->format('Y-m-d');

        $range = strtolower(trim($range));
        $startDateStr = $todayDhaka;
        $endDateStr = $todayDhaka;
        $rangeLabel = 'আজকের';
        $subLabel = "আজকের লাইভ রিপোর্ট ({$todayDhaka})";

        if ($range === 'yesterday') {
            $startDateStr = $endDateStr = (new DateTime('yesterday', $dhakaTz))->format('Y-m-d');
            $rangeLabel = 'গতকালের'; $subLabel = "গতকালের রিপোর্ট ({$startDateStr})";
        } elseif ($range === '7days') {
            $startDateStr = (new DateTime('-6 days', $dhakaTz))->format('Y-m-d');
            $endDateStr = $todayDhaka;
            $rangeLabel = 'বিগত ৭ দিনের'; $subLabel = "বিগত ৭ দিনের রিপোর্ট ({$startDateStr} - {$endDateStr})";
        } elseif ($range === 'custom') {
            $startDateStr = (!empty($customStart) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customStart)) ? $customStart : $todayDhaka;
            $endDateStr = (!empty($customEnd) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customEnd)) ? $customEnd : $startDateStr;
            if ($startDateStr > $endDateStr) [$startDateStr, $endDateStr] = [$endDateStr, $startDateStr];
            $rangeLabel = ($startDateStr === $endDateStr) ? "{$startDateStr} তারিখের" : "{$startDateStr} হতে {$endDateStr} এর";
            $subLabel = ($startDateStr === $endDateStr) ? "নির্দিষ্ট তারিখের রিপোর্ট ({$startDateStr})" : "তারিখ রেঞ্জ রিপোর্ট ({$startDateStr} হতে {$endDateStr})";
        } else {
            $range = 'today'; $startDateStr = $endDateStr = $todayDhaka;
            $rangeLabel = 'আজকের'; $subLabel = "আজকের লাইভ রিপোর্ট ({$todayDhaka})";
        }

        require_once dirname(__DIR__, 4) . '/includes/services/fast_transient_cache.php';
        require_once dirname(__DIR__, 4) . '/includes/helpers/landing_order_assignment_helper.php';
        $pBranchId = (int)($partnerScope['branch_id'] ?? 0);
        $pStoreId = (int)($partnerScope['store_id'] ?? 0);
        $empKey = !empty($allowedStaffIds) ? '_p_' . implode('-', array_map('intval', $allowedStaffIds)) : '';
        if ($pBranchId > 0 || $pStoreId > 0) $empKey .= "_b{$pBranchId}_s{$pStoreId}";
        $cacheKey = "emp_bd_t{$tenantId}_{$range}_{$startDateStr}_{$endDateStr}{$empKey}";
        $ttl = ($range === 'today') ? 15 : 45;

        return FastTransientCache::remember($cacheKey, $ttl, function() use ($pdo, $tenantId, $range, $startDateStr, $endDateStr, $rangeLabel, $subLabel, $dhakaTz, $utcTz, $allowedStaffIds, $pBranchId, $pStoreId) {
            $ownerAdminId = class_exists('LandingOrderAssignmentHelper')
                ? LandingOrderAssignmentHelper::getTenantOwnerEmployeeId($pdo, $tenantId)
                : ($tenantId === 2 ? 44 : 1);

            $tenantOrdersClause = ($tenantId === 1)
                ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)"
                : "o.tenant_id = :t_orders";

            // Explicit test orders only ("TEST ORDER", "TEST - CANCEL", bare "TEST").
            $notTestCond = "NOT REGEXP_LIKE(COALESCE(o.customer_name, ''), '^[[:space:]]*TEST([[:space:]]*\$|[[:space:]]+ORDER([[:space:]]|[-:(]|\$)|[[:space:]]*[-:][[:space:]]*CANCEL)', 'i')";
            $tenantEmpClause = ($tenantId === 1)
                ? "(e.tenant_id = 1 OR e.tenant_id IS NULL OR e.tenant_id = 0)"
                : "e.tenant_id = :t_emp";

            if (!empty($allowedStaffIds)) {
                $empInSql = implode(',', array_map('intval', $allowedStaffIds));
                $tenantEmpClause = "e.id IN ({$empInSql}) AND " . $tenantEmpClause;
            }

            $dtStart = (new DateTime($startDateStr . ' 00:00:00', $dhakaTz))->setTimezone($utcTz);
            $qStart = $pdo->quote($dtStart->format('Y-m-d H:i:s'));
            $dtEnd = (new DateTime($endDateStr . ' 23:59:59', $dhakaTz))->setTimezone($utcTz);
            $qEnd = $pdo->quote($dtEnd->format('Y-m-d H:i:s'));

            // Multi-channel Direct Attribution Architecture:
            // Performance strictly reflects orders directly assigned to the employee (o.assigned_employee_id = e.id).
            // Website / Landing Page / Central orders belong strictly to Unassigned/Store.
            $sql = "SELECT e.id AS employee_id, e.name AS employee_name, e.email AS employee_email,
                        COUNT(DISTINCT CASE WHEN (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) THEN o.id END) AS period_assigned,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing','confirmed','courier','shipped','delivered') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_confirmed,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('confirmed','processing') AND (o.consignment_id IS NULL OR o.consignment_id = '') AND (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00') THEN o.id END) AS active_confirmed,
                        COUNT(DISTINCT CASE WHEN (
                            (o.dispatched_at IS NOT NULL AND o.dispatched_at != '0000-00-00 00:00:00' AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})
                            OR (
                                (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00')
                                AND ((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','delivered','returned','assigned_for_delivery','return_received','in_transit'))
                                AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd}
                            )
                        ) THEN o.id END) AS period_courier,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('on_hold','hold') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_on_hold,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled','cancelled') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_canceled,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') AND (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) THEN o.id END) AS period_pending,
                        COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') THEN o.id END) AS total_pending
                    FROM employees e
                    LEFT JOIN orders o ON o.assigned_employee_id = e.id
                        AND {$notTestCond}
                        AND (o.deleted_at IS NULL) 
                        AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL OR (o.consignment_id IS NOT NULL AND o.consignment_id != ''))
                        AND {$tenantOrdersClause}
                        AND (o.order_date >= {$qStart} OR (o.dispatched_at IS NOT NULL AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) OR LOWER(o.status) IN ('pending','new','on_hold','hold','confirmed','processing'))
                    WHERE e.is_active = 1 AND {$tenantEmpClause}
                    GROUP BY e.id, e.name, e.email
                    ORDER BY period_courier DESC, period_confirmed DESC, period_assigned DESC, e.name ASC";

            $stmt = $pdo->prepare($sql);
            if ($tenantId === 1) { $stmt->execute(); } else { $stmt->execute(['t_orders' => $tenantId, 't_emp' => $tenantId]); }
            $rawEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $employees = array_map(static function(array $r): array {
                $r['today_assigned'] = (int)($r['period_assigned'] ?? 0);
                $r['today_confirmed'] = (int)($r['period_confirmed'] ?? 0);
                $r['active_confirmed'] = (int)($r['active_confirmed'] ?? $r['period_confirmed'] ?? 0);
                $r['total_confirmed'] = $r['active_confirmed'];
                $r['today_courier'] = (int)($r['period_courier'] ?? 0);
                $r['period_courier'] = (int)($r['period_courier'] ?? 0);
                $r['today_on_hold'] = (int)($r['period_on_hold'] ?? 0);
                $r['today_canceled'] = (int)($r['period_canceled'] ?? 0);
                $r['period_pending'] = (int)($r['period_pending'] ?? 0);
                $r['total_pending'] = (int)($r['total_pending'] ?? $r['period_pending'] ?? 0);
                return $r;
            }, $rawEmployees);

            $activeEmpIds = array_filter(array_map('intval', array_column($rawEmployees, 'employee_id')));
            $pScopeOrs = [];
            if ($pBranchId > 0) $pScopeOrs[] = "o.branch_id = {$pBranchId}";
            if ($pStoreId > 0) $pScopeOrs[] = "o.courier_store_id = '{$pStoreId}'";

            if (!empty($pScopeOrs) && !empty($activeEmpIds)) {
                $scopeMatch = '(' . implode(' OR ', $pScopeOrs) . ')';
                $empInClause = implode(',', $activeEmpIds);
                $unassignedEmpExclude = " AND {$scopeMatch} AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id NOT IN ({$empInClause}))";
                $unassignedLabel = 'সরাসরি ব্রাঞ্চ / সেন্ট্রাল অর্ডার';
                $unassignedSub = 'সেন্ট্রাল টিম বা সরাসরি সিস্টেমে গৃহীত অর্ডার';
            } elseif (!empty($activeEmpIds)) {
                $empInClause = implode(',', $activeEmpIds);
                $unassignedEmpExclude = " AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id NOT IN ({$empInClause}))";
                $unassignedLabel = 'সরাসরি স্টোর / আন-অ্যাসাইনড';
                $unassignedSub = 'কোনো নির্দিষ্ট কর্মীর অধীন নয়';
            } else {
                $unassignedEmpExclude = "";
                $unassignedLabel = 'সরাসরি স্টোর / আন-অ্যাসাইনড';
                $unassignedSub = 'কোনো নির্দিষ্ট কর্মীর অধীন নয়';
            }

            $unassignedSql = "SELECT 
                COUNT(DISTINCT CASE WHEN (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) THEN o.id END) AS period_assigned,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing','confirmed','courier','shipped','delivered') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_confirmed,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('confirmed','processing') AND (o.consignment_id IS NULL OR o.consignment_id = '') AND (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00') THEN o.id END) AS active_confirmed,
                COUNT(DISTINCT CASE WHEN (
                    (o.dispatched_at IS NOT NULL AND o.dispatched_at != '0000-00-00 00:00:00' AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})
                    OR (
                        (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00')
                        AND ((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','delivered','returned','assigned_for_delivery','return_received','in_transit'))
                        AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd}
                    )
                ) THEN o.id END) AS period_courier,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('on_hold','hold') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_on_hold,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled','cancelled') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_canceled,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') AND (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) THEN o.id END) AS period_pending,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') THEN o.id END) AS total_pending
            FROM orders o
            WHERE {$tenantOrdersClause} AND {$notTestCond} AND (o.deleted_at IS NULL) AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL OR (o.consignment_id IS NOT NULL AND o.consignment_id != ''))
              AND (o.order_date >= {$qStart} OR (o.dispatched_at IS NOT NULL AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) OR LOWER(o.status) IN ('pending','new','on_hold','hold','confirmed','processing')) {$unassignedEmpExclude}";

            $uStmt = $pdo->prepare($unassignedSql);
            if ($tenantId === 1) { $uStmt->execute(); } else { $uStmt->execute(['t_orders' => $tenantId]); }
            $unassigned = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $unassigned['employee_id'] = -1;
            $unassigned['employee_name'] = $unassignedLabel;
            $unassigned['employee_email'] = $unassignedSub;
            $unassigned['today_assigned'] = (int)($unassigned['period_assigned'] ?? 0);
            $unassigned['today_confirmed'] = (int)($unassigned['period_confirmed'] ?? 0);
            $unassigned['active_confirmed'] = (int)($unassigned['active_confirmed'] ?? $unassigned['period_confirmed'] ?? 0);
            $unassigned['total_confirmed'] = $unassigned['active_confirmed'];
            $unassigned['today_courier'] = (int)($unassigned['period_courier'] ?? 0);
            $unassigned['period_courier'] = (int)($unassigned['period_courier'] ?? 0);
            $unassigned['today_on_hold'] = (int)($unassigned['period_on_hold'] ?? 0);
            $unassigned['today_canceled'] = (int)($unassigned['period_canceled'] ?? 0);
            $unassigned['period_pending'] = (int)($unassigned['period_pending'] ?? 0);
            $unassigned['total_pending'] = (int)($unassigned['total_pending'] ?? $unassigned['period_pending'] ?? 0);

            $hasUnassigned = (((int)($unassigned['period_assigned'] ?? 0)) > 0 || ((int)($unassigned['period_confirmed'] ?? 0)) > 0 || ((int)($unassigned['period_courier'] ?? 0)) > 0 || ((int)($unassigned['period_on_hold'] ?? 0)) > 0 || ((int)($unassigned['period_canceled'] ?? 0)) > 0 || ((int)($unassigned['total_pending'] ?? 0)) > 0);

            if (!empty($allowedStaffIds)) {
                $teamSql = implode(',', array_map('intval', $allowedStaffIds));
                $totOrs = ["o.assigned_employee_id IN ({$teamSql})"];
                if ($pBranchId > 0) $totOrs[] = "o.branch_id = {$pBranchId}";
                if ($pStoreId > 0) $totOrs[] = "o.courier_store_id = '{$pStoreId}'";
                $staffFilter = " AND (" . implode(' OR ', $totOrs) . ")";
            } else {
                $staffFilter = "";
            }

            $totSql = "SELECT 
                COUNT(DISTINCT CASE WHEN (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) THEN o.id END) AS period_assigned,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing','confirmed','courier','shipped','delivered') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_confirmed,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('confirmed','processing') AND (o.consignment_id IS NULL OR o.consignment_id = '') AND (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00') THEN o.id END) AS active_confirmed,
                COUNT(DISTINCT CASE WHEN (
                    (o.dispatched_at IS NOT NULL AND o.dispatched_at != '0000-00-00 00:00:00' AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})
                    OR (
                        (o.dispatched_at IS NULL OR o.dispatched_at = '0000-00-00 00:00:00')
                        AND ((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','delivered','returned','assigned_for_delivery','return_received','in_transit'))
                        AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd}
                    )
                ) THEN o.id END) AS period_courier,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('on_hold','hold') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_on_hold,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled','cancelled') AND ((o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) OR (o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd})) THEN o.id END) AS period_canceled,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') AND (o.order_date >= {$qStart} AND o.order_date <= {$qEnd}) THEN o.id END) AS period_pending,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending','new') THEN o.id END) AS total_pending
            FROM orders o
            WHERE {$tenantOrdersClause} {$staffFilter} AND {$notTestCond} AND (o.deleted_at IS NULL) AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL OR (o.consignment_id IS NOT NULL AND o.consignment_id != '')) AND (o.order_date >= {$qStart} OR (o.dispatched_at IS NOT NULL AND o.dispatched_at >= {$qStart} AND o.dispatched_at <= {$qEnd}) OR LOWER(o.status) IN ('pending','new','on_hold','hold','confirmed','processing'))";
            $totStmt = $pdo->prepare($totSql);
            if ($tenantId === 1) { $totStmt->execute(); } else { $totStmt->execute(['t_orders' => $tenantId]); }
            $dbTotals = $totStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $pAssigned = (int)($dbTotals['period_assigned'] ?? 0); $pConfirmed = (int)($dbTotals['period_confirmed'] ?? 0);
            $pActiveConfirmed = (int)($dbTotals['active_confirmed'] ?? $pConfirmed);
            $pCourier = (int)($dbTotals['period_courier'] ?? 0);
            $pOnHold = (int)($dbTotals['period_on_hold'] ?? 0); $pCanceled = (int)($dbTotals['period_canceled'] ?? 0); 
            $pPeriodPending = (int)($dbTotals['period_pending'] ?? $dbTotals['total_pending'] ?? 0);
            $pTotalPending = (int)($dbTotals['total_pending'] ?? $pPeriodPending);

            $totals = [
                'period_assigned' => $pAssigned, 'today_assigned' => $pAssigned,
                'period_confirmed' => $pConfirmed, 'today_confirmed' => $pConfirmed,
                'active_confirmed' => $pActiveConfirmed, 'total_confirmed' => $pActiveConfirmed,
                'period_courier' => $pCourier, 'today_courier' => $pCourier,
                'period_on_hold' => $pOnHold, 'today_on_hold' => $pOnHold,
                'period_canceled' => $pCanceled, 'today_canceled' => $pCanceled,
                'period_pending' => $pPeriodPending,
                'total_pending' => $pTotalPending,
            ];

            return [
                'employees' => $employees,
                'unassigned' => $unassigned,
                'totals' => $totals,
                'has_unassigned' => $hasUnassigned,
                'hasUnassigned' => $hasUnassigned,
                'range' => $range,
                'start_date' => $startDateStr,
                'end_date' => $endDateStr,
                'range_label' => $rangeLabel,
                'sub_label' => $subLabel,
            ];
        });
    }
}
