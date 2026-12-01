<?php
declare(strict_types=1);

/**
 * Employee Order Query Helper
 * Builds filtering conditions and parameter bindings for employee order listing.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.756.0
 */

require_once dirname(__DIR__, 3) . '/includes/services/order_search_sanitizer.php';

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

        $search = trim($filters['search'] ?? '');
        $norm = $search !== '' ? OrderSearchSanitizer::parse($search) : null;
        $hasSpecific = !empty($norm['has_specific_target']);

        $status = strtolower($filters['status'] ?? 'all');
        if (!$hasSpecific && (!empty($filters['today']) || $status === 'today_new')) {
            [$tStart, $tEnd] = $todayUtcRange;
            $where[] = 'o.order_date >= ? AND o.order_date <= ?';
            $params[] = $tStart;
            $params[] = $tEnd;
        }

        [$tStart, $tEnd] = $todayUtcRange;
        $tc = class_exists('EmployeeScopeService')
            ? EmployeeScopeService::inTransitCondition('o.')
            : "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit', 'assigned_for_delivery') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '')) AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled', 'archived')";
        $pushedTodaySql = "((o.consignment_id IS NOT NULL AND o.consignment_id != '' AND o.dispatched_at >= '{$tStart}' AND o.dispatched_at <= '{$tEnd}') OR (o.dispatched_at IS NULL AND o.order_date >= '{$tStart}' AND o.order_date <= '{$tEnd}' AND LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit')))";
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
            'pushed_today' => $pushedTodaySql,
            'today_pushed' => $pushedTodaySql,
            'return_risk' => "(COALESCE(o.delivery_attempt, 0) >= 2 OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable') OR LOWER(o.status) = 'rto_risk') AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')",
            'rto_risk' => "(COALESCE(o.delivery_attempt, 0) >= 2 OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable') OR LOWER(o.status) = 'rto_risk') AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')",
            'agent_handover' => "o.wa_verification_status = 'agent_handover'",
            'wa_handover' => "o.wa_verification_status = 'agent_handover'",
        ];
        if (!$hasSpecific && $status !== 'all' && $status !== 'today_new') {
            if (isset($stMap[$status])) {
                $where[] = $stMap[$status];
            } else {
                $where[] = 'LOWER(o.status) = ?';
                $params[] = $status;
            }
        }

        if ($norm !== null && $norm['raw'] !== '') {
            $searchClauses = [
                'o.order_number LIKE ?',
                'o.customer_name LIKE ?',
                'o.consignment_id LIKE ?',
                'o.courier_tracking_code LIKE ?',
            ];
            $likeClean = "%{$norm['clean']}%";
            $params = array_merge($params, [$likeClean, $likeClean, $likeClean, $likeClean]);

            if ($norm['phone'] !== '') {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = "%{$norm['phone']}%";
            } elseif ($norm['digits'] !== '' && strlen($norm['digits']) >= 6) {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = "%{$norm['digits']}%";
            } else {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = "%{$norm['clean']}%";
            }

            if ($norm['id'] > 0) {
                $searchClauses[] = 'o.id = ?';
                $params[] = $norm['id'];
            }

            $rawLpSearch = $norm['clean'];
            if (str_contains($rawLpSearch, '/')) {
                $pPath = parse_url($rawLpSearch, PHP_URL_PATH);
                if ($pPath) {
                    $rawLpSearch = basename($pPath);
                }
            }
            if (mb_strlen($rawLpSearch) >= 3) {
                $searchClauses[] = 'o.source_filename LIKE ?';
                $searchClauses[] = 'lp.filename LIKE ?';
                $searchClauses[] = 'lp_fb.filename LIKE ?';
                $searchClauses[] = 'lp.title LIKE ?';
                $searchClauses[] = 'lp_fb.title LIKE ?';
                $likeLp = "%{$rawLpSearch}%";
                $params = array_merge($params, [$likeLp, $likeLp, $likeLp, $likeLp, $likeLp]);
            }

            $where[] = '(' . implode(' OR ', $searchClauses) . ')';
        }

        if (!$hasSpecific) {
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
        }

        return [$where, $params];
    }
}
