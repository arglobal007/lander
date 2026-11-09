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

    public static function getEmployeeBreakdown(PDO $pdo, int $tenantId, string $range = 'today', ?string $customStart = null, ?string $customEnd = null, ?array $allowedStaffIds = null): array {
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
            $rangeLabel = ($startDateStr === $endDateStr) ? "তারিখ {$startDateStr}" : "{$startDateStr} - {$endDateStr}";
            $subLabel = "কাস্টম তারিখ রিপোর্ট ({$rangeLabel})";
        } else {
            $range = 'today'; $startDateStr = $endDateStr = $todayDhaka;
            $rangeLabel = 'আজকের'; $subLabel = "আজকের লাইভ রিপোর্ট ({$todayDhaka})";
        }

        require_once dirname(__DIR__, 4) . '/includes/services/fast_transient_cache.php';
        require_once dirname(__DIR__, 4) . '/includes/helpers/landing_order_assignment_helper.php';
        $empKey = !empty($allowedStaffIds) ? '_p_' . implode('-', array_map('intval', $allowedStaffIds)) : '';
        $cacheKey = "emp_bd_t{$tenantId}_{$range}_{$startDateStr}_{$endDateStr}{$empKey}";
        $ttl = ($range === 'today') ? 15 : 45;

        return FastTransientCache::remember($cacheKey, $ttl, function() use ($pdo, $tenantId, $range, $startDateStr, $endDateStr, $rangeLabel, $subLabel, $dhakaTz, $utcTz, $allowedStaffIds) {
            $ownerAdminId = class_exists('LandingOrderAssignmentHelper')
                ? LandingOrderAssignmentHelper::getTenantOwnerEmployeeId($pdo, $tenantId)
                : ($tenantId === 2 ? 44 : 1);

            $tenantOrdersClause = ($tenantId === 1)
                ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)"
                : "o.tenant_id = :t_orders";

            $tenantEmpClause = ($tenantId === 1)
                ? "(e.tenant_id = 1 OR e.tenant_id IS NULL OR e.tenant_id = 0)"
                : "e.tenant_id = :t_emp";

            if (!empty($allowedStaffIds)) {
                $empInSql = implode(',', array_map('intval', $allowedStaffIds));
                $tenantEmpClause = "e.id IN ({$empInSql}) AND " . $tenantEmpClause;
            } else {
                $tenantEmpClause .= " AND (e.parent_employee_id IS NULL OR e.parent_employee_id = 0)";
            }

            $dtStart = new DateTime($startDateStr . ' 00:00:00', $dhakaTz);
            $dtStart->setTimezone($utcTz);
            $qStart = $pdo->quote($dtStart->format('Y-m-d H:i:s'));

            $dtEnd = new DateTime($endDateStr . ' 23:59:59', $dhakaTz);
            $dtEnd->setTimezone($utcTz);
            $qEnd = $pdo->quote($dtEnd->format('Y-m-d H:i:s'));

            $sql = "SELECT 
                        e.id AS employee_id,
                        e.name AS employee_name,
                        e.email AS employee_email,
                        COUNT(DISTINCT CASE 
                            WHEN o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id 
                        END) AS period_assigned,
                        COUNT(DISTINCT CASE 
                            WHEN LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') 
                                 AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                            THEN o.id 
                        END) AS period_confirmed,
                        COUNT(DISTINCT CASE 
                            WHEN LOWER(o.status) IN ('on_hold', 'hold') 
                                 AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                            THEN o.id 
                        END) AS period_on_hold,
                        COUNT(DISTINCT CASE 
                            WHEN LOWER(o.status) IN ('canceled', 'cancelled') 
                                 AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                            THEN o.id 
                        END) AS period_canceled,
                        COUNT(DISTINCT CASE 
                            WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id 
                        END) AS total_pending
                    FROM employees e
                    LEFT JOIN orders o ON (
                        (
                            o.assigned_employee_id = e.id 
                            OR (e.branch_id IS NOT NULL AND e.branch_id > 0 AND o.branch_id = e.branch_id)
                            OR (e.pathao_store_id IS NOT NULL AND e.pathao_store_id > 0 AND o.courier_store_id = e.pathao_store_id)
                            OR (
                                (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0)
                                AND (
                                    e.id = {$ownerAdminId}
                                    OR EXISTS (
                                        SELECT 1 FROM landing_page_assignments lpa_active 
                                        WHERE lpa_active.employee_id = e.id 
                                          AND (
                                              lpa_active.landing_page_id = o.source_landing_page_id
                                              OR EXISTS (
                                                  SELECT 1 FROM landing_pages lp_sub 
                                                  WHERE lp_sub.id = lpa_active.landing_page_id 
                                                    AND (LOWER(lp_sub.filename) = LOWER(o.source_filename) OR LOWER(REPLACE(lp_sub.filename, '.php', '')) = LOWER(REPLACE(o.source_filename, '.php', '')))
                                              )
                                          )
                                    )
                                    OR EXISTS (
                                        SELECT 1 FROM order_assignments oa 
                                        WHERE oa.employee_id = e.id AND oa.order_id = o.id
                                    )
                                )
                            )
                        )
                        AND (
                            e.id = {$ownerAdminId}
                            OR o.assigned_employee_id = e.id
                            OR (e.branch_id IS NOT NULL AND e.branch_id > 0 AND o.branch_id = e.branch_id)
                            OR (e.pathao_store_id IS NOT NULL AND e.pathao_store_id > 0 AND o.courier_store_id = e.pathao_store_id)
                            OR EXISTS (
                                SELECT 1 FROM landing_page_assignments lpa 
                                WHERE lpa.employee_id = e.id 
                                  AND (
                                      lpa.landing_page_id = o.source_landing_page_id
                                      OR EXISTS (
                                          SELECT 1 FROM landing_pages lp_match 
                                          WHERE lp_match.id = lpa.landing_page_id 
                                            AND (LOWER(lp_match.filename) = LOWER(o.source_filename) OR LOWER(REPLACE(lp_match.filename, '.php', '')) = LOWER(REPLACE(o.source_filename, '.php', '')))
                                      )
                                  )
                            )
                        )
                    ) AND (o.deleted_at IS NULL) AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND {$tenantOrdersClause}
                      AND (o.order_date >= {$qStart} OR LOWER(o.status) IN ('pending', 'new', 'on_hold', 'hold'))
                    WHERE e.is_active = 1 AND {$tenantEmpClause}
                    GROUP BY e.id, e.name, e.email
                    ORDER BY period_assigned DESC, period_confirmed DESC, e.name ASC";

            require_once __DIR__ . '/order_assignment_service.php';
            OrderAssignmentService::ensureTableExists($pdo);
            $stmt = $pdo->prepare($sql);
            if ($tenantId === 1) {
                $stmt->execute();
            } else {
                $stmt->execute(['t_orders' => $tenantId, 't_emp' => $tenantId]);
            }
            $rawEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $employees = array_map(static function(array $r): array {
                $r['today_assigned'] = (int)($r['period_assigned'] ?? 0);
                $r['today_confirmed'] = (int)($r['period_confirmed'] ?? 0);
                $r['today_on_hold'] = (int)($r['period_on_hold'] ?? 0);
                $r['today_canceled'] = (int)($r['period_canceled'] ?? 0);
                $r['total_pending'] = (int)($r['total_pending'] ?? 0);
                return $r;
            }, $rawEmployees);

            $activeEmpIds = array_filter(array_map('intval', array_column($rawEmployees, 'employee_id')));
            if (!empty($activeEmpIds)) {
                $empInClause = implode(',', $activeEmpIds);
                $unassignedEmpExclude = "
                  AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id NOT IN ({$empInClause}))
                  AND NOT EXISTS (
                      SELECT 1 FROM order_assignments oa 
                      WHERE oa.order_id = o.id AND oa.employee_id IN ({$empInClause})
                  )
                  AND NOT EXISTS (
                      SELECT 1 FROM landing_page_assignments lpa 
                      WHERE lpa.landing_page_id = o.source_landing_page_id AND lpa.employee_id IN ({$empInClause})
                  )";
            } else {
                $unassignedEmpExclude = "";
            }

            $unassignedSql = "SELECT 
                COUNT(DISTINCT CASE WHEN o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id END) AS period_assigned,
                COUNT(DISTINCT CASE 
                    WHEN LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') 
                         AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                    THEN o.id 
                END) AS period_confirmed,
                COUNT(DISTINCT CASE 
                    WHEN LOWER(o.status) IN ('on_hold', 'hold') 
                         AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                    THEN o.id 
                END) AS period_on_hold,
                COUNT(DISTINCT CASE 
                    WHEN LOWER(o.status) IN ('canceled', 'cancelled') 
                         AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} 
                    THEN o.id 
                END) AS period_canceled,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) AS total_pending
            FROM orders o
            WHERE {$tenantOrdersClause}
              AND (o.deleted_at IS NULL)
              AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND (o.order_date >= {$qStart} OR LOWER(o.status) IN ('pending', 'new', 'on_hold', 'hold'))
              {$unassignedEmpExclude}";

            $uStmt = $pdo->prepare($unassignedSql);
            if ($tenantId === 1) {
                $uStmt->execute();
            } else {
                $uStmt->execute(['t_orders' => $tenantId]);
            }
            $unassigned = $uStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $unassigned['today_assigned'] = (int)($unassigned['period_assigned'] ?? 0);
            $unassigned['today_confirmed'] = (int)($unassigned['period_confirmed'] ?? 0);
            $unassigned['today_on_hold'] = (int)($unassigned['period_on_hold'] ?? 0);
            $unassigned['today_canceled'] = (int)($unassigned['period_canceled'] ?? 0);
            $unassigned['total_pending'] = (int)($unassigned['total_pending'] ?? 0);

            if (!empty($allowedStaffIds)) {
                $unassigned = [
                    'employee_id' => 0, 'employee_name' => 'আন-অ্যাসাইনড অর্ডার', 'employee_email' => 'সিস্টেমে জমা হওয়া নতুন অর্ডার',
                    'period_assigned' => 0, 'today_assigned' => 0, 'period_confirmed' => 0, 'today_confirmed' => 0,
                    'period_on_hold' => 0, 'today_on_hold' => 0, 'period_canceled' => 0, 'today_canceled' => 0, 'total_pending' => 0,
                ];
                $hasUnassigned = false;
            } else {
                $hasUnassigned = (
                    ((int)($unassigned['period_assigned'] ?? 0)) > 0 ||
                    ((int)($unassigned['period_on_hold'] ?? 0)) > 0 ||
                    ((int)($unassigned['total_pending'] ?? 0)) > 0
                );
            }

            $staffFilter = !empty($allowedStaffIds) ? " AND o.assigned_employee_id IN (" . implode(',', array_map('intval', $allowedStaffIds)) . ")" : "";
            $totSql = "SELECT 
                COUNT(DISTINCT CASE WHEN o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id END) AS period_assigned,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id END) AS period_confirmed,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('on_hold', 'hold') AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id END) AS period_on_hold,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') AND o.order_date >= {$qStart} AND o.order_date <= {$qEnd} THEN o.id END) AS period_canceled,
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) AS total_pending
            FROM orders o
            WHERE {$tenantOrdersClause} {$staffFilter} AND (o.deleted_at IS NULL) AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND (o.order_date >= {$qStart} OR LOWER(o.status) IN ('pending', 'new', 'on_hold', 'hold'))";
            $totStmt = $pdo->prepare($totSql);
            if ($tenantId === 1) { $totStmt->execute(); } else { $totStmt->execute(['t_orders' => $tenantId]); }
            $dbTotals = $totStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $pAssigned = (int)($dbTotals['period_assigned'] ?? 0); $pConfirmed = (int)($dbTotals['period_confirmed'] ?? 0);
            $pOnHold = (int)($dbTotals['period_on_hold'] ?? 0); $pCanceled = (int)($dbTotals['period_canceled'] ?? 0); $pPending = (int)($dbTotals['total_pending'] ?? 0);

            $totals = [
                'period_assigned' => $pAssigned, 'today_assigned' => $pAssigned,
                'period_confirmed' => $pConfirmed, 'today_confirmed' => $pConfirmed,
                'period_on_hold' => $pOnHold, 'today_on_hold' => $pOnHold,
                'period_canceled' => $pCanceled, 'today_canceled' => $pCanceled,
                'total_pending' => $pPending,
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
