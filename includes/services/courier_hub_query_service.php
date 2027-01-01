<?php
declare(strict_types=1);

/**
 * Courier Hub Query & Summary Service
 * Handles hub statistical aggregations and parcel queue queries.
 * Modular sub-service extracted from courier_dispatch_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class CourierHubQueryService
{
    public static function getHubSummary(PDO $pdo, ?int $tenantId = null, ?array $scope = null, array $filters = []): array
    {
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }
        $tId = (int)($tenantId ?? 1);
        $isPartner = !empty($scope['is_partner']);
        $partnerId = (int)($scope['partner_id'] ?? 0);
        $dFilter = (string)($filters['date_filter'] ?? '');
        $sDate = (string)($filters['start_date'] ?? '');
        $eDate = (string)($filters['end_date'] ?? '');
        $cacheKey = $isPartner ? "courier_hub_summary_t{$tId}_p{$partnerId}_{$dFilter}_{$sDate}_{$eDate}" : "courier_hub_summary_t{$tId}_{$dFilter}_{$sDate}_{$eDate}";

        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 25, function() use ($pdo, $tId, $isPartner, $scope, $dFilter, $sDate, $eDate) {
            $summary = [
                'ready_count' => 0, 'ready_cod' => 0.0, 'transit_count' => 0, 'transit_cod' => 0.0,
                'delivered_count' => 0, 'delivered_cod' => 0.0, 'returned_count' => 0, 'returned_cod' => 0.0,
                'courier_fees' => 0.0, 'net_receivable' => 0.0, 'printed_count' => 0,
                'steadfast_count' => 0, 'pathao_count' => 0, 'new_count' => 0,
                'fresh_count' => 0, 'backlog_count' => 0, 'dhaka_count' => 0, 'outside_dhaka_count' => 0, 'today_count' => 0,
            ];

            try {
                $tenantClause = ($tId > 0) ? " AND tenant_id = " . $tId : "";
                $partnerClause = "";
                if ($isPartner) {
                    $teamIds = !empty($scope['team_ids']) ? implode(',', array_map('intval', $scope['team_ids'])) : '0';
                    $branchId = (int)($scope['branch_id'] ?? 0);
                    $storeId = (int)($scope['store_id'] ?? 0);
                    $pClauses = ["assigned_employee_id IN ({$teamIds})"];
                    if ($branchId > 0) $pClauses[] = "branch_id = {$branchId}";
                    if ($storeId > 0) $pClauses[] = "courier_store_id = '{$storeId}'";
                    $partnerClause = " AND (" . implode(' OR ', $pClauses) . ")";
                }
                $dateClause = "";
                if ($dFilter === 'today') {
                    $dateClause = " AND DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00'))";
                } elseif ($dFilter === 'yesterday') {
                    $dateClause = " AND DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = DATE_SUB(DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00')), INTERVAL 1 DAY)";
                } elseif ($dFilter === '7days') {
                    $dateClause = " AND CONVERT_TZ(order_date, '+00:00', '+06:00') >= DATE_SUB(CONVERT_TZ(NOW(), '+00:00', '+06:00'), INTERVAL 7 DAY)";
                } elseif ($dFilter === 'custom' || (!empty($sDate) && !empty($eDate))) {
                    $s = $sDate ?: date('Y-m-d'); $e = $eDate ?: $s;
                    $dateClause = " AND DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) >= '{$s}' AND DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) <= '{$e}'";
                }

                $sql = "SELECT SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') THEN 1 ELSE 0 END) AS ready_count,
                            SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') THEN total_amount ELSE 0 END) AS ready_cod,
                            SUM(CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit', 'delivering') THEN 1 ELSE 0 END) AS transit_count,
                            SUM(CASE WHEN LOWER(status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit', 'delivering') THEN total_amount ELSE 0 END) AS transit_cod,
                            SUM(CASE WHEN LOWER(status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') THEN 1 ELSE 0 END) AS delivered_count,
                            SUM(CASE WHEN LOWER(status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') AND total_amount < 100000 THEN total_amount ELSE 0 END) AS delivered_cod,
                            SUM(CASE WHEN LOWER(status) IN ('returned', 'return', 'return_received', 'return_in_transit') THEN 1 ELSE 0 END) AS returned_count,
                            SUM(CASE WHEN LOWER(status) IN ('returned', 'return', 'return_received', 'return_in_transit') AND total_amount < 100000 THEN total_amount ELSE 0 END) AS returned_cod,
                            SUM(CASE WHEN LOWER(status) IN ('delivered','delivery','complete','completed','partial_delivered','returned','return','return_received','return_in_transit') THEN COALESCE(courier_fee, 0) ELSE 0 END) AS total_fees,
                            SUM(CASE WHEN label_printed_at IS NOT NULL AND (consignment_id IS NOT NULL AND consignment_id != '') THEN 1 ELSE 0 END) AS printed_count,
                            SUM(CASE WHEN LOWER(COALESCE(courier_provider,'')) = 'steadfast' THEN 1 ELSE 0 END) AS steadfast_count,
                            SUM(CASE WHEN LOWER(COALESCE(courier_provider,'')) = 'pathao' THEN 1 ELSE 0 END) AS pathao_count,
                            SUM(CASE WHEN LOWER(status) IN ('new','pending') THEN 1 ELSE 0 END) AS new_count,
                            SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') AND order_date >= DATE_SUB(NOW(), INTERVAL 72 HOUR) THEN 1 ELSE 0 END) AS fresh_count,
                            SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') AND order_date < DATE_SUB(NOW(), INTERVAL 72 HOUR) THEN 1 ELSE 0 END) AS backlog_count,
                            SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') AND DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00')) THEN 1 ELSE 0 END) AS today_count,
                            SUM(CASE WHEN LOWER(status) IN ('processing','confirmed') AND (shipping_address LIKE '%ঢাকা%' OR shipping_address LIKE '%dhaka%') THEN 1 ELSE 0 END) AS dhaka_count
                        FROM orders WHERE deleted_at IS NULL AND (is_duplicate = 0 OR is_duplicate IS NULL) AND NOT (COALESCE(customer_name,'') REGEXP '(?i)^[[:space:]]*TEST([[:space:]]*\$|[[:space:]]+ORDER([[:space:]]|[-:(]|\$)|[[:space:]]*[-:][[:space:]]*CANCEL)')" . $tenantClause . $partnerClause . $dateClause;
                $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
                foreach (['ready_count', 'transit_count', 'delivered_count', 'returned_count', 'printed_count', 'steadfast_count', 'pathao_count', 'new_count', 'fresh_count', 'backlog_count', 'dhaka_count', 'today_count'] as $k) {
                    $summary[$k] = (int)($row[$k] ?? 0);
                }
                $summary['outside_dhaka_count'] = max(0, $summary['ready_count'] - $summary['dhaka_count']);
                foreach (['ready_cod', 'transit_cod', 'delivered_cod', 'returned_cod'] as $k) {
                    $summary[$k] = (float)($row[$k] ?? 0);
                }
                $estFees = (float)($row['total_fees'] ?? 0);
                if ($estFees <= 0 && $summary['delivered_count'] > 0) {
                    $estFees = ($summary['delivered_count'] * 80.0) + ($summary['returned_count'] * 60.0);
                }
                $summary['courier_fees'] = $estFees;
                $summary['net_receivable'] = max(0.0, $summary['delivered_cod'] - $estFees);
            } catch (Throwable $e) {
                error_log('[CourierHubQueryService::getHubSummary] ' . $e->getMessage());
            }
            return $summary;
        });
    }

    public static function listParcels(PDO $pdo, array $filters = []): array
    {
        $tab = trim((string)($filters['tab'] ?? 'dispatch_queue'));
        $provider = strtolower(trim((string)($filters['provider'] ?? 'all')));
        $search = trim((string)($filters['search'] ?? ''));
        $limit = min(2000, max(20, (int)($filters['limit'] ?? 2000)));
        $tenantId = $filters['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : null);

        $where = ["o.deleted_at IS NULL"];
        $params = [];

        if ($tenantId !== null && (int)$tenantId > 0) {
            $where[] = "o.tenant_id = :tenant_id";
            $params['tenant_id'] = (int)$tenantId;
        }

        $statusFilter = strtolower(trim((string)($filters['status_filter'] ?? 'all')));
        $dateFilter = strtolower(trim((string)($filters['date_filter'] ?? '')));
        $startDate = trim((string)($filters['start_date'] ?? ''));
        $endDate = trim((string)($filters['end_date'] ?? ''));
        $rtoRisk = !empty($filters['rto_risk']) && $filters['rto_risk'] !== 'false';

        $tabMap = [
            'dispatch_queue' => ($statusFilter === 'confirmed' || $statusFilter === 'processing')
                ? "LOWER(o.status) IN ('processing', 'confirmed')"
                : ($statusFilter === 'pending' || $statusFilter === 'new'
                    ? "LOWER(o.status) IN ('pending', 'new')"
                    : ($statusFilter === 'all'
                        ? "LOWER(o.status) IN ('processing', 'confirmed', 'pending', 'new')"
                        : "LOWER(o.status) IN ('processing', 'confirmed')")),
            'in_transit'     => "LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery', 'in_transit', 'delivering')",
            'delivered'      => "LOWER(o.status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered')",
            'returned'       => "LOWER(o.status) IN ('returned', 'return', 'return_received', 'return_in_transit', 'canceled', 'cancelled', 'cancel')"
        ];
        $where[] = $tabMap[$tab] ?? "LOWER(o.status) IN ('processing', 'confirmed', 'pending', 'courier', 'shipped', 'delivered', 'returned')";

        if ($statusFilter === 'on_hold' || !empty($filters['on_hold'])) {
            $where[] = "(LOWER(o.courier_status) LIKE '%hold%' OR LOWER(o.courier_status) LIKE '%delay%')";
        }

        $cohort = strtolower(trim((string)($filters['cohort'] ?? 'all')));
        if ($cohort === 'fresh_48h') {
            $where[] = "o.order_date >= DATE_SUB(NOW(), INTERVAL 72 HOUR)";
        } elseif ($cohort === 'today') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00'))";
        } elseif ($cohort === 'yesterday') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE_SUB(DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00')), INTERVAL 1 DAY)";
        } elseif ($cohort === 'backlog') {
            $where[] = "o.order_date < DATE_SUB(NOW(), INTERVAL 72 HOUR)";
        }

        $geoZone = strtolower(trim((string)($filters['geo_zone'] ?? 'all')));
        if ($geoZone === 'dhaka') {
            $where[] = "(o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%')";
        } elseif ($geoZone === 'outside_dhaka') {
            $where[] = "(o.shipping_address NOT LIKE '%ঢাকা%' AND o.shipping_address NOT LIKE '%dhaka%')";
        }

        if ($dateFilter === 'today') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00'))";
        } elseif ($dateFilter === 'yesterday') {
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE_SUB(DATE(CONVERT_TZ(NOW(), '+00:00', '+06:00')), INTERVAL 1 DAY)";
        } elseif ($dateFilter === '7days') {
            $where[] = "CONVERT_TZ(o.order_date, '+00:00', '+06:00') >= DATE_SUB(CONVERT_TZ(NOW(), '+00:00', '+06:00'), INTERVAL 7 DAY)";
        } elseif ($dateFilter === 'custom' || (!empty($startDate) && !empty($endDate))) {
            $s = $startDate ?: date('Y-m-d');
            $e = $endDate ?: $s;
            $where[] = "DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) >= :start_date AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) <= :end_date";
            $params['start_date'] = $s;
            $params['end_date'] = $e;
        }

        if ($rtoRisk) {
            $where[] = "(LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery') AND (o.order_date <= DATE_SUB(NOW(), INTERVAL 48 HOUR) OR LOWER(COALESCE(o.courier_status, '')) LIKE '%fail%' OR LOWER(COALESCE(o.courier_status, '')) LIKE '%delay%' OR LOWER(COALESCE(o.courier_status, '')) LIKE '%hold%'))";
        }

        if ($provider !== '' && $provider !== 'all') {
            if ($provider === 'unassigned') {
                $where[] = "(o.courier_provider IS NULL OR o.courier_provider = '')";
            } else {
                $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :provider";
                $params['provider'] = $provider;
            }
        }

        if ($search !== '') {
            $where[] = "(o.order_number LIKE :q_ord OR o.customer_name LIKE :q_cust OR o.customer_phone LIKE :q_ph OR o.shipping_address LIKE :q_addr OR o.consignment_id LIKE :q_cid OR e.name LIKE :q_emp OR e_conf.name LIKE :q_cemp)";
            $qVal = '%' . $search . '%';
            $params['q_ord'] = $qVal;
            $params['q_cust'] = $qVal;
            $params['q_ph'] = $qVal;
            $params['q_addr'] = $qVal;
            $params['q_cid'] = $qVal;
            $params['q_emp'] = $qVal;
            $params['q_cemp'] = $qVal;
        }

        if (!empty($filters['partner_scope']) && !empty($filters['partner_scope']['is_partner'])) {
            $pScope = $filters['partner_scope'];
            $teamIds = !empty($pScope['team_ids']) ? implode(',', array_map('intval', $pScope['team_ids'])) : '0';
            $pBranchId = (int)($pScope['branch_id'] ?? 0);
            $pStoreId = (int)($pScope['store_id'] ?? 0);
            $pClauses = ["o.assigned_employee_id IN ({$teamIds})"];
            if ($pBranchId > 0) $pClauses[] = "o.branch_id = {$pBranchId}";
            if ($pStoreId > 0) $pClauses[] = "o.courier_store_id = '{$pStoreId}'";
            $where[] = '(' . implode(' OR ', $pClauses) . ')';
        } else {
            $branchId = !empty($filters['branch_id']) ? (int)$filters['branch_id'] : 0;
            $storeId = !empty($filters['courier_store_id']) ? (string)$filters['courier_store_id'] : '';
            if ($branchId > 0 && $storeId !== '') {
                $where[] = "(o.branch_id = :branch_id OR o.courier_store_id = :courier_store_id)";
                $params['branch_id'] = $branchId;
                $params['courier_store_id'] = $storeId;
            } elseif ($branchId > 0) {
                $where[] = "o.branch_id = :branch_id";
                $params['branch_id'] = $branchId;
            } elseif ($storeId !== '') {
                $where[] = "o.courier_store_id = :courier_store_id";
                $params['courier_store_id'] = $storeId;
            }
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.notes,
                       o.total_amount, o.status, o.order_date, o.courier_provider, o.consignment_id,
                       o.courier_tracking_code, o.courier_status, o.courier_fee, o.dispatched_at,
                       o.delivery_attempt,
                       CASE 
                           WHEN (
                               LOWER(COALESCE(o.status, '')) = 'assigned_for_delivery' 
                               OR LOWER(COALESCE(o.courier_status, '')) IN ('assigned_for_delivery', 'assigned for delivery', 'delivering', 'out_for_delivery')
                               OR (
                                   LOWER(COALESCE(o.courier_status, '')) NOT IN ('in_transit', 'in transit', 'on_the_way_to_sorting_hub', 'received_at_last_mile_hub', 'pickup_requested', 'pickup_pending', 'picked_up', 'in_review')
                                   AND (o.rider_phone IS NOT NULL AND o.rider_phone != '')
                               )
                           ) THEN GREATEST(COALESCE(o.delivery_attempt, 1), 1)
                           ELSE 0
                       END AS effective_attempt,
                       o.label_printed_at, o.courier_rate, o.trust_badge, o.branch_id, o.courier_store_id,
                       CASE WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 'dhaka' ELSE 'outside_dhaka' END AS geo_zone,
                       CASE WHEN o.order_date >= DATE_SUB(NOW(), INTERVAL 72 HOUR) THEN 'fresh' ELSE 'backlog' END AS cohort_tag,
                       COALESCE(b.branch_name, 'মেইন হাব') AS branch_name,
                       o.assigned_employee_id,
                       COALESCE(e.name, e_conf.name, 'আনঅ্যাসাইনড') AS assigned_employee_name,
                       COALESCE(e.phone, e_conf.phone, '') AS assigned_employee_phone,
                       o.source_landing_page_id,
                       COALESCE(lp.title, lp.filename, '') AS landing_page_title,
                       o.fb_page_id, o.fb_page_name,
                       CASE
                           WHEN o.source_landing_page_id > 0 OR (o.source_filename IS NOT NULL AND o.source_filename != '') THEN 'landing_page'
                           WHEN o.fb_page_id > 0 OR (o.fb_page_name IS NOT NULL AND o.fb_page_name != '') THEN 'facebook_page'
                           WHEN (o.notes LIKE '%কল%' OR o.notes LIKE '%call%') THEN 'free_call'
                           ELSE 'direct'
                       END AS order_channel,
                       CASE
                           WHEN o.source_landing_page_id > 0 OR (o.source_filename IS NOT NULL AND o.source_filename != '') THEN COALESCE(lp.title, lp.filename, 'ল্যান্ডিং পেজ')
                           WHEN o.fb_page_id > 0 OR (o.fb_page_name IS NOT NULL AND o.fb_page_name != '') THEN COALESCE(o.fb_page_name, 'ফেসবুক পেজ')
                           WHEN (o.notes LIKE '%কল%' OR o.notes LIKE '%call%') THEN 'ফ্রি কল'
                           ELSE 'ডাইরেক্ট স্টোর'
                       END AS channel_title,
                       GROUP_CONCAT(CONCAT(CASE WHEN o.tenant_id = 2 THEN COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product') ELSE COALESCE(p.name, 'Product') END, ' x', oi.quantity) SEPARATOR ', ') AS items_summary,
                       SUM(COALESCE(oi.quantity, 1)) AS total_pieces
                FROM orders o
                LEFT JOIN business_branches b ON b.id = o.branch_id
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                LEFT JOIN employees e_conf ON e_conf.id = o.confirmed_by_employee_id
                LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE {$whereSql} GROUP BY o.id ORDER BY o.id DESC LIMIT {$limit}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[CourierHubQueryService::listParcels] ' . $e->getMessage());
            return [];
        }
    }
}
