<?php
declare(strict_types=1);

/**
 * Order Query & Filter Clause Builder
 * Handles filter parsing, normalization, and parameterized SQL WHERE clauses with tenant scoping.
 * @package Khajurabazar
 */
require_once __DIR__ . '/order_filter_parser.php';
require_once dirname(__DIR__, 4) . '/includes/services/order_search_sanitizer.php';

if (!function_exists('lander_orders_build_where_clause')) {
    function lander_orders_build_where_clause(array $filters, array $scope, array &$params): string
    {
        $clauses = [];
        try {
            require_once dirname(__DIR__, 4) . '/includes/services/trash_service.php';
            if (TrashService::hasDeletedAtColumn(baby_katha_db())) $clauses[] = 'o.deleted_at IS NULL';
        } catch (Throwable) {}

        // Multi-Tenant Isolation
        $tenantId = !empty($scope['tenant_id']) ? (int)$scope['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        if ($tenantId === 1) {
            $clauses[] = '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)';
        } else {
            $clauses[] = 'o.tenant_id = :scope_tenant_id';
            $params['scope_tenant_id'] = $tenantId;
        }

        // Quarantine duplicate orders from the primary operational list
        $clauses[] = '(o.is_duplicate = 0 OR o.is_duplicate IS NULL)';

        $searchSanitized = $filters['search_sanitized'] ?? OrderSearchSanitizer::parse((string)($filters['search'] ?? ''));
        $hasSpecificTarget = !empty($searchSanitized['has_specific_target']);

        if (!empty($searchSanitized['raw'])) {
            $searchClauses = [];

            // 1. Order number match (clean string e.g. AR-1006596)
            $searchClauses[] = 'o.order_number LIKE :search_order_clean';
            $params['search_order_clean'] = '%' . $searchSanitized['clean'] . '%';

            // 2. Customer name
            $searchClauses[] = 'o.customer_name LIKE :search_name';
            $params['search_name'] = '%' . $searchSanitized['clean'] . '%';

            // 3. Customer phone (matches clean BD phone or raw digits or clean string)
            if ($searchSanitized['phone'] !== '') {
                $searchClauses[] = 'o.customer_phone LIKE :search_phone';
                $params['search_phone'] = '%' . $searchSanitized['phone'] . '%';
            } elseif ($searchSanitized['digits'] !== '' && strlen($searchSanitized['digits']) >= 6) {
                $searchClauses[] = 'o.customer_phone LIKE :search_phone_digits';
                $params['search_phone_digits'] = '%' . $searchSanitized['digits'] . '%';
            } else {
                $searchClauses[] = 'o.customer_phone LIKE :search_phone_raw';
                $params['search_phone_raw'] = '%' . $searchSanitized['clean'] . '%';
            }

            // 4. Numeric Order ID (e.g. 1006596 from #AR-1006596 or raw 1006596)
            if ($searchSanitized['id'] > 0) {
                $searchClauses[] = 'o.id = :search_order_id';
                $params['search_order_id'] = $searchSanitized['id'];
            }

            // 5. Courier Consignment ID & Tracking Code
            if (strlen($searchSanitized['clean']) >= 4) {
                $searchClauses[] = 'o.consignment_id LIKE :search_consignment';
                $searchClauses[] = 'o.courier_tracking_code LIKE :search_tracking';
                $params['search_consignment'] = $params['search_tracking'] = '%' . $searchSanitized['clean'] . '%';
            }

            // 6. Employee Name Search (Assigned or Confirmed by)
            if (mb_strlen($searchSanitized['clean']) >= 2) {
                $searchClauses[] = 'EXISTS (SELECT 1 FROM employees AS e_search WHERE (e_search.id = o.assigned_employee_id OR e_search.id = o.confirmed_by_employee_id) AND e_search.name LIKE :search_emp)';
                $params['search_emp'] = '%' . $searchSanitized['clean'] . '%';
            }

            // 7. Landing Page URL, Filename, or Title Search
            $rawLpSearch = $searchSanitized['clean'];
            if (str_contains($rawLpSearch, '/')) {
                $pPath = parse_url($rawLpSearch, PHP_URL_PATH);
                if ($pPath) $rawLpSearch = basename($pPath);
            }
            if (mb_strlen($rawLpSearch) >= 3) {
                foreach (['search_lp_src' => 'o.source_filename', 'search_lp_fn' => 'lp.filename', 'search_lp_fbfn' => 'lp_fallback.filename', 'search_lp_title' => 'lp.title'] as $k => $col) {
                    $searchClauses[] = "{$col} LIKE :{$k}";
                    $params[$k] = '%' . $rawLpSearch . '%';
                }
            }

            $clauses[] = '(' . implode(' OR ', $searchClauses) . ')';
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $stLower = strtolower($filters['status']);
            $tzD = new DateTimeZone('Asia/Dhaka');
            $tzU = new DateTimeZone('UTC');
            $tDhaka = (new DateTime('now', $tzD))->format('Y-m-d');
            $tStartUtc = (new DateTime("$tDhaka 00:00:00", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s');
            $tEndUtc = (new DateTime("$tDhaka 23:59:59", $tzD))->setTimezone($tzU)->format('Y-m-d H:i:s');
            $pushedTodayExpr = "((o.consignment_id IS NOT NULL AND o.consignment_id != '' AND o.dispatched_at >= '{$tStartUtc}' AND o.dispatched_at <= '{$tEndUtc}') OR (o.dispatched_at IS NULL AND o.order_date >= '{$tStartUtc}' AND o.order_date <= '{$tEndUtc}' AND o.status IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit')))";
            $statusMap = [
                'courier' => "o.status IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit')",
                'pushed_today' => $pushedTodayExpr,
                'today_pushed' => $pushedTodayExpr,
                'shipped' => "o.status IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit')",
                'in_transit' => "o.status IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit')",
                'pending' => "o.status IN ('pending', 'new')", 'new' => "o.status IN ('pending', 'new')",
                'processing' => "o.status IN ('processing', 'confirmed')", 'confirmed' => "o.status IN ('processing', 'confirmed')",
                'canceled' => "o.status IN ('canceled', 'cancelled', 'cancel')", 'cancelled' => "o.status IN ('canceled', 'cancelled', 'cancel')", 'cancel' => "o.status IN ('canceled', 'cancelled', 'cancel')",
                'returned' => "o.status IN ('returned', 'return', 'return_received')", 'return' => "o.status IN ('returned', 'return', 'return_received')", 'return_received' => "o.status IN ('returned', 'return', 'return_received')",
                'on_hold' => "o.status IN ('on_hold', 'hold')", 'hold' => "o.status IN ('on_hold', 'hold')",
                'delivered' => "o.status IN ('delivered', 'delivery')", 'delivery' => "o.status IN ('delivered', 'delivery')",
                'agent_handover' => "o.wa_verification_status = 'agent_handover'", 'wa_handover' => "o.wa_verification_status = 'agent_handover'", 'handover' => "o.wa_verification_status = 'agent_handover'",
            ];
            if (isset($statusMap[$stLower])) {
                $clauses[] = $statusMap[$stLower];
            } elseif (in_array($stLower, ['return_risk', 'rto_risk', 'risk'], true)) {
                $clauses[] = "(COALESCE(o.delivery_attempt, 0) >= 2 OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable') OR o.status = 'rto_risk') AND o.status NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled')";
            } elseif ($stLower === 'stale') {
                $clauses[] = "o.status IN ('pending', 'new') AND o.order_date < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)";
            } else {
                $clauses[] = 'o.status = :status';
                $params['status'] = $stLower;
            }
        }

        // Relax date boundaries if user is specifically searching for an order ID, phone, or tracking code
        if (!$hasSpecificTarget) {
            foreach (['start_date' => ['o.order_date >= :start_date', ' 00:00:00'], 'end_date' => ['o.order_date <= :end_date', ' 23:59:59']] as $dk => [$sql, $timeSuffix]) {
                if (isset($filters[$dk]) && $filters[$dk] !== null) {
                    $clauses[] = $sql;
                    try {
                        $params[$dk] = (new DateTime($filters[$dk] . $timeSuffix, new DateTimeZone('Asia/Dhaka')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    } catch (Throwable) { $params[$dk] = $filters[$dk] . $timeSuffix; }
                }
            }
        }

        if (!empty($filters['landing_page']) && $filters['landing_page'] > 0) {
            $clauses[] = 'COALESCE(lp.id, lp_fallback.id) = :landing_page';
            $params['landing_page'] = $filters['landing_page'];
        }

        if (!empty($filters['fb_page']) && $filters['fb_page'] > 0) {
            $clauses[] = 'o.fb_page_id = :filter_fb_page_id';
            $params['filter_fb_page_id'] = (int)$filters['fb_page'];
        } elseif ((isset($filters['fb_page']) && (int)$filters['fb_page'] === -1) || !empty($filters['is_recall'])) {
            $clauses[] = '(o.is_recall = 1 OR o.order_source_type = \'recall\' OR o.source_filename LIKE \'%রিকল%\')';
        }

        if (!empty($filters['product_id']) && $filters['product_id'] > 0) {
            $clauses[] = 'EXISTS (SELECT 1 FROM order_items AS oi_p_filter WHERE oi_p_filter.order_id = o.id AND oi_p_filter.product_id = :filter_product_id)';
            $params['filter_product_id'] = $filters['product_id'];
        }

        if (!empty($scope['is_admin']) && !empty($filters['employee']) && (int)$filters['employee'] > 0) {
            $fEmpId = (int)$filters['employee'];
            $empBranchId = 0; $empStoreId = 0; $teamEmpIds = [$fEmpId];
            try {
                $fe = baby_katha_db()->query("SELECT branch_id, pathao_store_id, is_partner FROM employees WHERE id = {$fEmpId}")->fetch(PDO::FETCH_ASSOC);
                if ($fe) {
                    $empBranchId = (int)($fe['branch_id'] ?? 0);
                    $empStoreId = (int)($fe['pathao_store_id'] ?? 0);
                    if (!empty($fe['is_partner'])) {
                        $sub = baby_katha_db()->query("SELECT id FROM employees WHERE parent_employee_id = {$fEmpId} AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN) ?: [];
                        $teamEmpIds = array_merge($teamEmpIds, array_map('intval', $sub));
                    }
                }
            } catch (Throwable) {}

            $fTeamIn = implode(',', array_unique($teamEmpIds));
            $empFilterOrs = [
                "o.assigned_employee_id IN ({$fTeamIn})",
                "EXISTS (SELECT 1 FROM order_assignments oa_f WHERE oa_f.order_id = o.id AND oa_f.employee_id IN ({$fTeamIn}))",
                "EXISTS (SELECT 1 FROM landing_page_assignments AS lpa_filter WHERE lpa_filter.landing_page_id = COALESCE(lp.id, lp_fallback.id) AND lpa_filter.employee_id IN ({$fTeamIn}))"
            ];
            if (!empty($fe['is_partner']) && empty($scope['is_partner'])) {
                if ($empBranchId > 0) $empFilterOrs[] = "o.branch_id = {$empBranchId}";
                if ($empStoreId > 0) $empFilterOrs[] = "o.courier_store_id = '{$empStoreId}'";
            }
            $clauses[] = '(' . implode(' OR ', $empFilterOrs) . ')';
        } elseif (!empty($scope['is_admin']) && isset($filters['employee']) && (int)$filters['employee'] === -1) {
            $clauses[] = !empty($scope['is_partner'])
                ? "(o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id NOT IN (" . (!empty($scope['team_ids']) ? implode(',', array_map('intval', $scope['team_ids'])) : '0') . "))"
                : '((o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND NOT EXISTS (SELECT 1 FROM order_assignments oa_u WHERE oa_u.order_id = o.id) AND NOT EXISTS (SELECT 1 FROM landing_page_assignments lpa_u WHERE lpa_u.landing_page_id = COALESCE(lp.id, lp_fallback.id)))';
        }

        if (!empty($scope['is_partner'])) {
            $teamIds = !empty($scope['team_ids']) ? implode(',', array_map('intval', $scope['team_ids'])) : '0';
            $pBranchId = (int)($scope['branch_id'] ?? 0);
            $pStoreId = (int)($scope['store_id'] ?? 0);
            $pFbIds = !empty($scope['fb_page_ids']) ? implode(',', array_map('intval', $scope['fb_page_ids'])) : '';
            $pClauses = ["o.assigned_employee_id IN ({$teamIds})"];
            if ($pBranchId > 0) $pClauses[] = "o.branch_id = {$pBranchId}";
            if ($pStoreId > 0) $pClauses[] = "o.courier_store_id = '{$pStoreId}'";
            if ($pFbIds !== '') $pClauses[] = "o.fb_page_id IN ({$pFbIds})";
            $clauses[] = '(' . implode(' OR ', $pClauses) . ')';
        }

        if (!empty($scope['restricted'])) {
            $empId = (int)($scope['employee_id'] ?? 0);
            $bId = (int)($scope['branch_id'] ?? 0);
            $stId = (int)($scope['store_id'] ?? 0);
            $fbIds = !empty($scope['fb_page_ids']) ? implode(',', array_map('intval', $scope['fb_page_ids'])) : '';
            $nonLpOrs = ["o.assigned_employee_id = :scope_emp_id", "EXISTS (SELECT 1 FROM order_assignments oa_r WHERE oa_r.order_id = o.id AND oa_r.employee_id = :scope_emp_id_2)"];
            if ($bId > 0) $nonLpOrs[] = "o.branch_id = {$bId}";
            if ($stId > 0) $nonLpOrs[] = "o.courier_store_id = '{$stId}'";
            if ($fbIds !== '') $nonLpOrs[] = "o.fb_page_id IN ({$fbIds})";

            $scopeParts = [];
            if (!empty($scope['landing_page_ids'])) {
                $placeholders = [];
                foreach ($scope['landing_page_ids'] as $index => $landingId) {
                    $key = 'scope_landing_' . $index;
                    $placeholders[] = ':' . $key;
                    $params[$key] = (int)$landingId;
                }
                $scopeParts[] = "COALESCE(lp.id, lp_fallback.id) IN (" . implode(',', $placeholders) . ")";
            }
            $scopeParts[] = "(COALESCE(lp.id, lp_fallback.id) IS NULL AND (" . implode(' OR ', $nonLpOrs) . "))";
            $clauses[] = '(' . implode(' OR ', $scopeParts) . ')';
            $params['scope_emp_id'] = $params['scope_emp_id_2'] = $empId;
        }

        return $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);
    }
}
