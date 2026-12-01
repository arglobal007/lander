<?php
declare(strict_types=1);

/**
 * Employee Courier Query Helper
 * Scoped parcel summary metrics and parcel listing queries.
 * Extracted from EmployeeCourierService respecting FAANG Rule 3 (< 130 lines).
 * 
 * @version 1.0.0
 */

require_once __DIR__ . '/../../../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../../../includes/services/trash_service.php';
require_once __DIR__ . '/employee_courier_attempt_helper.php';

final class EmployeeCourierQueryHelper
{
    public static function getSummary(PDO $pdo, string $scopeSql, array $scopeParams, string $join, array $todayBounds): array
    {
        $del = (TrashService::hasDeletedAtColumn($pdo) ? ' AND o.deleted_at IS NULL ' : '') . ' AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) ';
        [$sToday, $eToday] = $todayBounds;
        $isDeliveryAssigned = "(LOWER(COALESCE(o.status, '')) = 'assigned_for_delivery' OR LOWER(COALESCE(o.courier_status, '')) IN ('assigned_for_delivery', 'assigned for delivery', 'delivering', 'out_for_delivery') OR (LOWER(COALESCE(o.courier_status, '')) NOT IN ('in_transit', 'in transit', 'on_the_way_to_sorting_hub', 'received_at_last_mile_hub', 'pickup_requested', 'pickup_pending', 'picked_up', 'in_review') AND (o.rider_phone IS NOT NULL AND o.rider_phone != '')))";
        $effAttempt = "CASE WHEN {$isDeliveryAssigned} THEN GREATEST(COALESCE(o.delivery_attempt, 1), 1) ELSE 0 END";
        $todayDelivCond = "({$isDeliveryAssigned} AND ((o.assigned_for_delivery_at >= '{$sToday}' AND o.assigned_for_delivery_at <= '{$eToday}') OR (o.last_attempt_at >= '{$sToday}' AND o.last_attempt_at <= '{$eToday}') OR LOWER(o.courier_status) IN ('delivering','out_for_delivery','assigned_for_delivery') OR LOWER(o.status) = 'assigned_for_delivery'))";

        $summary = [
            'ready_count' => 0, 'ready_cod' => 0.0,
            'delivery_day_count' => 0, 'delivery_day_cod' => 0.0,
            'attempt_1_count' => 0, 'attempt_1_cod' => 0.0,
            'attempt_2_count' => 0, 'attempt_2_cod' => 0.0,
            'attempt_3_count' => 0, 'attempt_3_cod' => 0.0,
            'transit_count' => 0, 'transit_cod' => 0.0,
            'delivered_count' => 0, 'delivered_cod' => 0.0,
            'returned_count' => 0, 'returned_cod' => 0.0,
            'all_count' => 0, 'all_cod' => 0.0
        ];

        try {
            $activePushed = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','in_transit','assigned_for_delivery')) AND LOWER(o.status) NOT IN ('delivered','returned','return_received','canceled','cancelled','archived')";
            $notFin = "AND LOWER(o.status) NOT IN ('delivered','returned','return_received','canceled','cancelled','archived')";
            $sql = "SELECT 
                COUNT(DISTINCT CASE WHEN (o.consignment_id IS NULL OR o.consignment_id = '') {$notFin} THEN o.id END) AS ready_count, 
                SUM(CASE WHEN (o.consignment_id IS NULL OR o.consignment_id = '') {$notFin} THEN o.total_amount ELSE 0 END) AS ready_cod, 
                COUNT(DISTINCT CASE WHEN {$activePushed} AND {$todayDelivCond} THEN o.id END) AS delivery_day_count, 
                SUM(CASE WHEN {$activePushed} AND {$todayDelivCond} THEN o.total_amount ELSE 0 END) AS delivery_day_cod, 
                COUNT(DISTINCT CASE WHEN {$activePushed} AND ({$effAttempt}) = 1 THEN o.id END) AS attempt_1_count, 
                SUM(CASE WHEN {$activePushed} AND ({$effAttempt}) = 1 THEN o.total_amount ELSE 0 END) AS attempt_1_cod, 
                COUNT(DISTINCT CASE WHEN {$activePushed} AND ({$effAttempt}) = 2 THEN o.id END) AS attempt_2_count, 
                SUM(CASE WHEN {$activePushed} AND ({$effAttempt}) = 2 THEN o.total_amount ELSE 0 END) AS attempt_2_cod, 
                COUNT(DISTINCT CASE WHEN {$activePushed} AND ({$effAttempt}) >= 3 THEN o.id END) AS attempt_3_count, 
                SUM(CASE WHEN {$activePushed} AND ({$effAttempt}) >= 3 THEN o.total_amount ELSE 0 END) AS attempt_3_cod, 
                COUNT(DISTINCT CASE WHEN {$activePushed} AND ({$effAttempt}) = 0 THEN o.id END) AS transit_count, 
                SUM(CASE WHEN {$activePushed} AND ({$effAttempt}) = 0 THEN o.total_amount ELSE 0 END) AS transit_cod, 
                COUNT(DISTINCT CASE WHEN LOWER(o.status) = 'delivered' THEN o.id END) AS delivered_count, 
                SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END) AS delivered_cod, 
                COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('returned','canceled','cancelled') THEN o.id END) AS returned_count, 
                SUM(CASE WHEN LOWER(o.status) IN ('returned','canceled','cancelled') THEN o.total_amount ELSE 0 END) AS returned_cod, 
                COUNT(DISTINCT o.id) AS all_count, 
                SUM(o.total_amount) AS all_cod 
            FROM orders o {$join} WHERE {$scopeSql} {$del}";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($scopeParams);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach (['ready', 'delivery_day', 'attempt_1', 'attempt_2', 'attempt_3', 'transit', 'delivered', 'returned', 'all'] as $k) {
                $summary[$k . '_count'] = (int)($row[$k . '_count'] ?? 0);
                $summary[$k . '_cod'] = (float)($row[$k . '_cod'] ?? 0);
            }
        } catch (Throwable $e) { 
            error_log('[EmployeeCourierQueryHelper::getSummary] ' . $e->getMessage()); 
        }
        return $summary;
    }

    public static function listParcels(PDO $pdo, string $scopeSql, array $scopeParams, string $join, array $todayBounds, string $tab, string $search, int $limit): array
    {
        CourierDispatchService::ensureSchema($pdo);
        $where = [$scopeSql];
        $params = $scopeParams;
        if (TrashService::hasDeletedAtColumn($pdo)) $where[] = "o.deleted_at IS NULL";
        $where[] = "(o.is_duplicate = 0 OR o.is_duplicate IS NULL)";

        $activePushed = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','in_transit','assigned_for_delivery')) AND LOWER(o.status) NOT IN ('delivered','returned','return_received','canceled','cancelled','archived')";
        $isDeliveryAssigned = "(LOWER(COALESCE(o.status, '')) = 'assigned_for_delivery' OR LOWER(COALESCE(o.courier_status, '')) IN ('assigned_for_delivery', 'assigned for delivery', 'delivering', 'out_for_delivery') OR (LOWER(COALESCE(o.courier_status, '')) NOT IN ('in_transit', 'in transit', 'on_the_way_to_sorting_hub', 'received_at_last_mile_hub', 'pickup_requested', 'pickup_pending', 'picked_up', 'in_review') AND (o.rider_phone IS NOT NULL AND o.rider_phone != '')))";
        $effAttempt = "CASE WHEN {$isDeliveryAssigned} THEN GREATEST(COALESCE(o.delivery_attempt, 1), 1) ELSE 0 END";
        $matchTab = [
            'ready' => "(o.consignment_id IS NULL OR o.consignment_id = '') AND LOWER(o.status) NOT IN ('delivered','returned','return_received','canceled','cancelled','archived')",
            'pending_booking' => "(o.consignment_id IS NULL OR o.consignment_id = '') AND LOWER(o.status) NOT IN ('delivered','returned','return_received','canceled','cancelled','archived')",
            'attempt_1' => "{$activePushed} AND ({$effAttempt}) = 1",
            'attempt_2' => "{$activePushed} AND ({$effAttempt}) = 2",
            'attempt_3' => "{$activePushed} AND ({$effAttempt}) >= 3",
            'transit' => "{$activePushed} AND ({$effAttempt}) = 0",
            'delivered' => "LOWER(o.status) = 'delivered'",
            'returned' => "LOWER(o.status) IN ('returned','return_received','canceled','cancelled')",
        ];

        require_once dirname(__DIR__, 3) . '/includes/services/order_search_sanitizer.php';
        $norm = $search !== '' ? OrderSearchSanitizer::parse($search) : null;
        $hasSpecific = !empty($norm['has_specific_target']);

        if (!$hasSpecific && isset($matchTab[$tab])) {
            $where[] = $matchTab[$tab];
        } elseif (!$hasSpecific && $tab === 'delivery_day') {
            [$sToday, $eToday] = $todayBounds;
            $where[] = "{$activePushed} AND ((o.assigned_for_delivery_at >= '{$sToday}' AND o.assigned_for_delivery_at <= '{$eToday}') OR (o.last_attempt_at >= '{$sToday}' AND o.last_attempt_at <= '{$eToday}') OR LOWER(o.courier_status) IN ('delivering','out_for_delivery','assigned_for_delivery'))";
        } elseif (!$hasSpecific && $tab !== 'all') {
            $where[] = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','delivered','returned','canceled','cancelled'))";
        }

        if ($search !== '' && $norm !== null) {
            $q = '%' . $norm['clean'] . '%';
            $searchClauses = ['o.order_number LIKE ?', 'o.customer_name LIKE ?', 'o.consignment_id LIKE ?', 'o.courier_tracking_code LIKE ?'];
            $params = array_merge($params, [$q, $q, $q, $q]);
            if ($norm['phone'] !== '') {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = '%' . $norm['phone'] . '%';
            } elseif ($norm['digits'] !== '' && strlen($norm['digits']) >= 4) {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = '%' . $norm['digits'] . '%';
            } else {
                $searchClauses[] = 'o.customer_phone LIKE ?';
                $params[] = $q;
            }
            if ($norm['id'] > 0) {
                $searchClauses[] = 'o.id = ?';
                $params[] = $norm['id'];
            }
            $where[] = '(' . implode(' OR ', $searchClauses) . ')';
        }

        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.total_amount, o.status, o.order_date, o.courier_provider, o.consignment_id, o.courier_tracking_code, o.courier_status, o.courier_fee, o.dispatched_at, o.notes, COALESCE(o.delivery_attempt, 0) AS delivery_attempt, o.assigned_for_delivery_at, o.rider_name, o.rider_phone, o.assigned_employee_id, o.branch_id, o.branch_code, COALESCE(emp_asgn.name, '') AS assigned_employee_name, COALESCE(emp_asgn.phone, '') AS assigned_employee_phone, COALESCE(NULLIF(TRIM(bb_ord.branch_name), ''), '') AS branch_name, COALESCE(NULLIF(o.branch_id, 0), emp_asgn.branch_id, 0) AS effective_branch_id, COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), 'Assigned Page') AS landing_page_title FROM orders o {$join} WHERE " . implode(' AND ', $where) . " GROUP BY o.id ORDER BY o.id DESC LIMIT {$limit}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $itemMap = EmployeeCourierAttemptHelper::loadOrderProducts($pdo, array_column($rows, 'id'));
            $helperPath = dirname(__DIR__, 2) . '/includes/helpers/order_format_helper.php';
            if (file_exists($helperPath)) require_once $helperPath;
            foreach ($rows as &$r) {
                $r['items_summary'] = implode(', ', array_values(array_unique($itemMap[$r['id']] ?? ['Product'])));
                $r['branch_label'] = class_exists('EmployeeScopeService')
                    ? EmployeeScopeService::resolveBranchLabel((int)($r['effective_branch_id'] ?? $r['branch_id'] ?? 0), (string)($r['branch_code'] ?? ''), (string)($r['branch_name'] ?? ''))
                    : ((string)($r['branch_name'] ?? 'মেইন ব্রাঞ্চ'));
                $rawLp = trim((string)($r['landing_page_title'] ?? ''));
                if ($rawLp === '' || str_ends_with(strtolower($rawLp), '.php') || str_contains($rawLp, '-') || str_contains($rawLp, '_')) {
                    $r['landing_page_title'] = ucwords(str_replace(['-', '_'], ' ', preg_replace('/.php$/i', '', $rawLp)));
                }
                if (function_exists('employee_parse_order_meta')) {
                    $m = employee_parse_order_meta((string)($r['shipping_address'] ?? ''));
                    $r['clean_address'] = $m['clean_address'] ?: (string)($r['shipping_address'] ?? '');
                    $r['district'] = $m['district'] ?? '';
                    $r['thana'] = $m['thana'] ?? '';
                } else {
                    $r['clean_address'] = (string)($r['shipping_address'] ?? '');
                    $r['district'] = '';
                    $r['thana'] = '';
                }
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            error_log('[EmployeeCourierQueryHelper::listParcels] ' . $e->getMessage());
            return [];
        }
    }
}
