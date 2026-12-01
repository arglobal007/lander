<?php

declare(strict_types=1);

/**
 * Order Query Repository
 * Executes high-performance pagination with FAANG two-phase deferred joins and duplicate mapping.
 *
 * @package Khajurabazar
 * @version 3.534.0
 */

if (!function_exists('lander_orders_fetch_orders')) {
    function lander_orders_fetch_orders(PDO $pdo, array $filters, array $scope): array
    {
        try {
            $pdo->exec("SET SESSION group_concat_max_len = 65535");
        } catch (Throwable $e) {}

        require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_service.php';
        CourierDispatchService::ensureSchema($pdo);
        require_once dirname(__DIR__, 4) . '/includes/services/whatsapp_order_verifier_service.php';
        WhatsAppOrderVerifierService::ensureSchema($pdo);

        $params = [];
        $where = lander_orders_build_where_clause($filters, $scope, $params);

        $countSql = "SELECT COUNT(DISTINCT o.id) AS total FROM orders AS o LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename AND lp_fallback.tenant_id = o.tenant_id) {$where}";
        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $perPage = $filters['per_page'];
        $page = max(1, min($filters['page'], (int)max(1, ceil($total / $perPage))));
        $offset = ($page - 1) * $perPage;

        if ($total === 0) {
            return [
                'orders' => [],
                'total' => 0,
                'page' => 1,
                'per_page' => $perPage,
                'pages' => 1,
                'from' => 0,
                'to' => 0,
            ];
        }

        // FAANG Deferred Join: Phase 1 - Fetch target IDs via indexed scan
        $idSql = <<<SQL
SELECT o.id
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename AND lp_fallback.tenant_id = o.tenant_id)
{$where}
ORDER BY CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 0 ELSE 1 END ASC, o.order_date DESC
LIMIT :limit OFFSET :offset
SQL;
        $idStmt = $pdo->prepare($idSql);
        foreach ($params as $key => $value) {
            $idStmt->bindValue(':' . $key, $value);
        }
        $idStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $idStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $idStmt->execute();
        $targetIds = $idStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        if (empty($targetIds)) {
            $rawRows = [];
        } else {
            // FAANG Deferred Join: Phase 2 - Join details ONLY for the exact 20 IDs
            $inPlaceholders = implode(',', array_fill(0, count($targetIds), '?'));
            $orderSql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.order_date,
    o.customer_name,
    o.customer_phone,
    o.customer_email,
    o.total_amount,
    o.status,
    o.shipping_address,
    o.source_filename,
    o.courier_total,
    o.courier_delivered,
    o.courier_cancelled,
    o.courier_rate,
    o.trust_badge,
    o.trust_guide,
    o.courier_provider,
    o.consignment_id,
    o.courier_tracking_code,
    o.courier_status,
    o.dispatched_at,
    COALESCE(o.delivery_attempt, 0) AS delivery_attempt,
    COALESCE(o.wa_verification_status, 'unverified') AS wa_verification_status,
    o.wa_verified_at,
    o.wa_last_sent_at,
    COALESCE(o.notes, '') AS notes,
    COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Direct Storefront') AS landing_title,
    COALESCE(lp.id, lp_fallback.id) AS landing_page_id,
    GROUP_CONCAT(DISTINCT CONCAT_WS(' × ', COALESCE(NULLIF(oi.product_name, ''), NULLIF(p.name, ''), 'পণ্য'), COALESCE(NULLIF(oi.quantity, 0), 1)) SEPARATOR ' • ') AS product_summary,
    COALESCE(
        NULLIF(e_direct.name, ''),
        NULLIF(GROUP_CONCAT(DISTINCT e_oa.name ORDER BY e_oa.name SEPARATOR ', '), ''),
        NULLIF(e_conf.name, ''),
        NULLIF(GROUP_CONCAT(DISTINCT e.name ORDER BY e.name SEPARATOR ', '), ''),
        ''
    ) AS assigned_employees,
    COALESCE(
        NULLIF(CAST(NULLIF(o.assigned_employee_id, 0) AS CHAR), ''),
        NULLIF(GROUP_CONCAT(DISTINCT e_oa.id SEPARATOR ','), ''),
        NULLIF(CAST(NULLIF(o.confirmed_by_employee_id, 0) AS CHAR), ''),
        ''
    ) AS assigned_employee_ids,
    COALESCE(
        NULLIF(e_direct.phone, ''),
        NULLIF(e_oa.phone, ''),
        NULLIF(e_conf.phone, ''),
        ''
    ) AS assigned_employee_phone,
    COALESCE(NULLIF(o.branch_id, 0), e_direct.branch_id, e_conf.branch_id, 0) AS effective_branch_id,
    o.branch_code,
    COALESCE(NULLIF(TRIM(bb_ord.branch_name), ''), '') AS branch_name
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename AND lp_fallback.tenant_id = o.tenant_id)
LEFT JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp.id, lp_fallback.id)
LEFT JOIN employees AS e ON e.id = lpa.employee_id AND (e.tenant_id = o.tenant_id OR (COALESCE(o.tenant_id, 1) = 1 AND COALESCE(e.tenant_id, 1) = 1))
LEFT JOIN employees AS e_direct ON e_direct.id = o.assigned_employee_id AND (e_direct.tenant_id = o.tenant_id OR (COALESCE(o.tenant_id, 1) = 1 AND COALESCE(e_direct.tenant_id, 1) = 1))
LEFT JOIN employees AS e_conf ON e_conf.id = o.confirmed_by_employee_id AND (e_conf.tenant_id = o.tenant_id OR (COALESCE(o.tenant_id, 1) = 1 AND COALESCE(e_conf.tenant_id, 1) = 1))
LEFT JOIN business_branches AS bb_ord ON bb_ord.id = COALESCE(NULLIF(o.branch_id, 0), e_direct.branch_id, e_conf.branch_id)
LEFT JOIN order_assignments AS oa ON oa.order_id = o.id
LEFT JOIN employees AS e_oa ON e_oa.id = oa.employee_id AND (e_oa.tenant_id = o.tenant_id OR (COALESCE(o.tenant_id, 1) = 1 AND COALESCE(e_oa.tenant_id, 1) = 1))
LEFT JOIN order_items AS oi ON oi.order_id = o.id
LEFT JOIN products AS p ON p.id = oi.product_id
WHERE o.id IN ({$inPlaceholders})
GROUP BY o.id
ORDER BY CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 0 ELSE 1 END ASC, o.order_date DESC
SQL;
            require_once __DIR__ . '/order_assignment_service.php';
            OrderAssignmentService::ensureTableExists($pdo);
            $orderStmt = $pdo->prepare($orderSql);
            $orderStmt->execute(array_values($targetIds));
            $rawRows = $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        require_once dirname(__DIR__, 4) . '/includes/services/trust_score_service.php';
        require_once dirname(__DIR__, 4) . '/includes/services/duplicate_order_service.php';
        $currTenantId = !empty($scope['tenant_id']) ? (int)$scope['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $phoneList = array_column($rawRows, 'customer_phone');
        $dupeMap = DuplicateOrderService::getDuplicateCountMap($pdo, $phoneList, 48, $currTenantId);

        // FAANG Ultra-Fast Zero-Blocking Batch Trust Cache Retrieval (0 external API delay)
        $cleanPhoneMap = [];
        foreach ($rawRows as $r) {
            $cl = TrustScoreService::normalize_phone($r['customer_phone'] ?? '');
            if (strlen($cl) >= 10) $cleanPhoneMap[$cl] = true;
        }
        $trustCacheMap = [];
        if (!empty($cleanPhoneMap)) {
            $inClean = implode(',', array_fill(0, count($cleanPhoneMap), '?'));
            try {
                $tcStmt = $pdo->prepare("SELECT phone, trust_badge, success_rate, courier_total, courier_delivered, courier_cancelled, trust_guide FROM customer_trust_cache WHERE phone IN ({$inClean})");
                $tcStmt->execute(array_keys($cleanPhoneMap));
                foreach ($tcStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $tc) {
                    $trustCacheMap[$tc['phone']] = $tc;
                }
            } catch (Throwable $e) {}
        }

        $fmtHelper = dirname(__DIR__, 4) . '/employee/includes/helpers/order_format_helper.php';
        if (file_exists($fmtHelper)) require_once $fmtHelper;
        $scopeHelper = dirname(__DIR__, 4) . '/employee/includes/services/employee_scope_service.php';
        if (file_exists($scopeHelper)) require_once $scopeHelper;

        $orders = array_map(static function (array $row) use ($dupeMap, $trustCacheMap): array {
            $statusKey = strtolower((string)$row['status']);
            $rawPhone = (string)($row['customer_phone'] ?? '');
            $cleanPhone = baby_katha_clean_phone_for_dupe($rawPhone);
            $p10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;
            $dupeCount = $dupeMap[$p10] ?? ($dupeMap[$cleanPhone] ?? 0);
            $normPhone = TrustScoreService::normalize_phone($rawPhone);
            $tc = $trustCacheMap[$normPhone] ?? null;
            $cid = trim((string)($row['consignment_id'] ?? ''));
            $cprov = trim((string)($row['courier_provider'] ?? ''));
            $isCourierLocked = ($cid !== '') && in_array($statusKey, ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'], true);

            $rawAddr = (string)($row['shipping_address'] ?? '');
            $rawNotes = (string)($row['notes'] ?? '');
            $meta = function_exists('employee_parse_order_meta')
                ? employee_parse_order_meta($rawAddr, $rawNotes)
                : ['clean_address' => $rawAddr, 'size' => '', 'color' => '', 'note' => $rawNotes];
            $copyItems = array_filter(array_map('trim', explode(' • ', (string)($row['product_summary'] ?? ''))));
            $copyText = function_exists('employee_build_copy_text')
                ? employee_build_copy_text($row, $copyItems, $meta)
                : '';

            return [
                'id' => (int)$row['id'],
                'order_number' => $row['order_number'] ?? '',
                'order_date' => lander_orders_format_date($row['order_date'] ?? ''),
                'customer_name' => $row['customer_name'] ?? '',
                'customer_phone' => $rawPhone,
                'customer_email' => $row['customer_email'] ?? '',
                'total_amount' => lander_orders_currency_format((float)($row['total_amount'] ?? 0)),
                'status' => $statusKey !== '' ? $statusKey : 'pending',
                'shipping_address' => $rawAddr,
                'clean_address' => $meta['clean_address'] ?? $rawAddr,
                'copy_text' => $copyText,
                'customer_size' => $meta['size'] ?? '',
                'customer_color' => $meta['color'] ?? '',
                'customer_note' => $meta['note'] ?? $rawNotes,
                'product_summary' => $row['product_summary'] ?? 'No items recorded',
                'assigned_employees' => trim((string)($row['assigned_employees'] ?? '')) ?: 'Direct Store',
                'assigned_employee_ids' => array_values(array_filter(array_map('intval', explode(',', (string)($row['assigned_employee_ids'] ?? ''))))),
                'assigned_employee_phone' => trim((string)($row['assigned_employee_phone'] ?? '')),
                'branch_id' => (int)($row['effective_branch_id'] ?? 0),
                'branch_label' => class_exists('EmployeeScopeService')
                    ? EmployeeScopeService::resolveBranchLabel((int)($row['effective_branch_id'] ?? 0), (string)($row['branch_code'] ?? ''), (string)($row['branch_name'] ?? ''))
                    : (trim((string)($row['branch_name'] ?? '')) ?: 'মেইন ব্রাঞ্চ'),
                'landing_title' => ucwords(str_replace(['.php', '_', '-'], ['', ' ', ' '], $row['landing_title'] ?? 'Direct Storefront')),
                'landing_page_id' => $row['landing_page_id'] !== null ? (int)$row['landing_page_id'] : null,
                'courier_total' => (int)($tc['courier_total'] ?? $row['courier_total'] ?? 0),
                'courier_delivered' => (int)($tc['courier_delivered'] ?? $row['courier_delivered'] ?? 0),
                'courier_cancelled' => (int)($tc['courier_cancelled'] ?? $row['courier_cancelled'] ?? 0),
                'courier_rate' => (string)($tc['success_rate'] ?? ($row['courier_rate'] ?: 'New')),
                'trust_badge' => (string)($tc['trust_badge'] ?? ($row['trust_badge'] ?: 'new')),
                'trust_guide' => (string)($tc['trust_guide'] ?? ($row['trust_guide'] ?? '')),
                'trust_checked_at' => (string)($row['trust_checked_at'] ?? ''),
                'is_trust_verified' => !empty($tc) || (!empty($row['trust_checked_at']) && $row['trust_checked_at'] !== '0000-00-00 00:00:00'),
                'courier_provider' => $cprov,
                'consignment_id' => $cid,
                'courier_tracking_code' => (string)($row['courier_tracking_code'] ?? ''),
                'courier_status' => (string)($row['courier_status'] ?? ''),
                'courier_lifecycle' => function_exists('lander_orders_courier_lifecycle_meta') ? lander_orders_courier_lifecycle_meta($row['courier_status'] ?? '', $row['status'] ?? 'courier', $cprov) : null,
                'delivery_attempt' => (int)($row['delivery_attempt'] ?? 0),
                'dispatched_at' => (string)($row['dispatched_at'] ?? ''),
                'is_courier_locked' => $isCourierLocked,
                'is_duplicate' => ($dupeCount > 1),
                'duplicate_count' => $dupeCount,
                'wa_verification_status' => (string)($row['wa_verification_status'] ?? 'unverified'),
                'wa_verified_at' => (string)($row['wa_verified_at'] ?? ''),
                'wa_link' => 'https://wa.me/' . (str_starts_with(preg_replace('/[^\d]/', '', (string)$rawPhone), '01') ? ('88' . preg_replace('/[^\d]/', '', (string)$rawPhone)) : preg_replace('/[^\d]/', '', (string)$rawPhone)) . '?text=' . rawurlencode("🌸 আসসালামু আলাইকুম " . trim((string)($row['customer_name'] ?? 'সম্মানিত গ্রাহক')) . "!\nআপনার অর্ডারটি সফলভাবে কনফার্ম করা হয়েছে। 🎉\n\n📦 অর্ডার নং: #" . ($row['order_number'] ?? ('AR-' . $row['id'])) . "\n🛍️ পণ্য: " . trim((string)($row['product_summary'] ?? 'অর্ডারের পণ্য')) . "\n💵 মোট বিল (COD): ৳ " . number_format((float)($row['total_amount'] ?? 0), 2) . "\n\n🚚 পার্সেলটি এখন কোথায় আছে সরাসরি দেখতে নিচের লিংকে ক্লিক করুন:\n👉 " . ((isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '') ? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : 'https://khajurabazar.store') . "/track.php?order=" . urlencode((string)($row['order_number'] ?: ('AR-' . $row['id']))) . "\n(কোনো আইডি বসানো ছাড়া সরাসরি দেখতে পাবেন)\n\nপার্সেলটি পৌঁছালে চেক করে রিসিভ করার অনুরোধ রইল। ধন্যবাদ! 💖"),
            ];
        }, $rawRows);

        $from = $total === 0 ? 0 : $offset + 1;
        $to = $total === 0 ? 0 : min($offset + $perPage, $total);

        return [
            'orders' => $orders,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int)max(1, ceil($total / $perPage)),
            'from' => $from,
            'to' => $to,
        ];
    }
}
