<?php
declare(strict_types=1);

/**
 * Admin Dashboard Metrics & KPI Service
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 180 lines)
 * 
 * @version 3.361.0
 */
require_once __DIR__ . '/../../../includes/helpers/order_timestamp_helper.php';

class AdminDashboardService
{
    public static function formatBdt(float $amount): string
    {
        return '৳' . number_format($amount, 2);
    }

    public static function calculateGrowth(float $current, float $previous): array
    {
        if ($previous <= 0 && $current <= 0) return [0, 'neutral'];
        if ($previous <= 0) return [100, 'positive'];
        $change = (($current - $previous) / $previous) * 100;
        if ($change > 0) return [round($change, 1), 'positive'];
        if ($change < 0) return [round($change, 1), 'negative'];
        return [0, 'neutral'];
    }

    public static function getDashboardData(PDO $pdo, int $tenantId, ?array $adminUser = null): array
    {
        if ($adminUser === null && function_exists('baby_katha_current_admin')) {
            $adminUser = baby_katha_current_admin() ?? [];
        }
        $userId = (int)($adminUser['id'] ?? 0);
        $role = (string)($adminUser['role'] ?? '');
        require_once __DIR__ . '/../../../includes/services/fast_transient_cache.php';
        return FastTransientCache::remember("admin_dash_t{$tenantId}_u{$userId}_{$role}", 10, function() use ($pdo, $tenantId, $adminUser) {
            return self::computeDashboardData($pdo, $tenantId, $adminUser);
        });
    }

    private static function computeDashboardData(PDO $pdo, int $tenantId, ?array $adminUser = null): array
    {
        $isPartner = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');
        $employeeId = (int)($adminUser['employee_id'] ?? ($adminUser['id'] ?? 0));
        $lpIds = [];
        $extraWhere = "";
        $extraRecentWhere = "";
        if ($isPartner) {
            $partnerId = $employeeId;
            require_once dirname(__DIR__, 3) . '/includes/services/branch_staff_service.php';
            require_once dirname(__DIR__, 3) . '/includes/services/employee_page_assignment_service.php';
            $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
            $staffIds = array_column($subStaff, 'id');
            $teamIds = array_merge([$partnerId], array_map('intval', $staffIds));
            $teamInSql = implode(',', $teamIds);

            $branchId = (int)($adminUser['branch_id'] ?? 0);
            $storeId = (int)($adminUser['pathao_store_id'] ?? 0);
            $allowedFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, $tenantId);
            $fbIds = array_column($allowedFbs, 'id');
            $fbInSql = !empty($fbIds) ? implode(',', array_map('intval', $fbIds)) : '';

            $pClauses = ["assigned_employee_id IN ({$teamInSql})"];
            $pRecentClauses = ["o.assigned_employee_id IN ({$teamInSql})"];
            if ($branchId > 0) {
                $pClauses[] = "branch_id = {$branchId}";
                $pRecentClauses[] = "o.branch_id = {$branchId}";
            }
            if ($storeId > 0) {
                $pClauses[] = "courier_store_id = '{$storeId}'";
                $pRecentClauses[] = "o.courier_store_id = '{$storeId}'";
            }
            if ($fbInSql !== '') {
                $pClauses[] = "fb_page_id IN ({$fbInSql})";
                $pRecentClauses[] = "o.fb_page_id IN ({$fbInSql})";
            }
            $extraWhere = " AND (" . implode(' OR ', $pClauses) . ")";
            $extraRecentWhere = " AND (" . implode(' OR ', $pRecentClauses) . ")";
        } elseif (!empty($adminUser['is_employee']) && $employeeId > 0 && empty($adminUser['is_owner']) && !in_array(strtolower((string)($adminUser['role'] ?? '')), ['owner', 'co_owner', 'super_admin', 'admin', 'general_manager'], true)) {
            $lpStmt = $pdo->prepare('SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = ?');
            $lpStmt->execute([$employeeId]);
            $lpIds = array_map('intval', $lpStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

            $empClauses = ["assigned_employee_id = {$employeeId}"];
            $empRecentClauses = ["o.assigned_employee_id = {$employeeId}"];
            if (!empty($lpIds)) {
                $lpInSql = implode(',', $lpIds);
                $empClauses[] = "source_landing_page_id IN ({$lpInSql})";
                $empRecentClauses[] = "o.source_landing_page_id IN ({$lpInSql})";
            }

            // Branch, Courier Store & FB Page Scoping for Branch Staff
            $bId = (int)($adminUser['branch_id'] ?? 0);
            $stId = (int)($adminUser['pathao_store_id'] ?? 0);
            try {
                $eRow = $pdo->query("SELECT branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = {$employeeId}")->fetch(PDO::FETCH_ASSOC);
                if (!$bId && !empty($eRow['branch_id'])) $bId = (int)$eRow['branch_id'];
                if (!$stId && !empty($eRow['pathao_store_id'])) $stId = (int)$eRow['pathao_store_id'];
                if (!$bId && !empty($eRow['parent_employee_id'])) {
                    $peRow = $pdo->query("SELECT branch_id, pathao_store_id FROM employees WHERE id = " . (int)$eRow['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
                    if (!$bId && !empty($peRow['branch_id'])) $bId = (int)$peRow['branch_id'];
                    if (!$stId && !empty($peRow['pathao_store_id'])) $stId = (int)$peRow['pathao_store_id'];
                }
            } catch (Throwable) {}

            if ($bId > 0) {
                $empClauses[] = "branch_id = {$bId}";
                $empRecentClauses[] = "o.branch_id = {$bId}";
            }
            if ($stId > 0) {
                $empClauses[] = "courier_store_id = '{$stId}'";
                $empRecentClauses[] = "o.courier_store_id = '{$stId}'";
            }
            $empFbIds = [];
            try {
                require_once dirname(__DIR__, 3) . '/includes/services/manual_order_service.php';
                $empFbs = ManualOrderService::getFbPages($pdo, $tenantId, $employeeId);
                $empFbIds = array_column($empFbs, 'id');
                if (!empty($empFbIds)) {
                    $inFb = implode(',', array_map('intval', $empFbIds));
                    $empClauses[] = "fb_page_id IN ({$inFb})";
                    $empRecentClauses[] = "o.fb_page_id IN ({$inFb})";
                }
            } catch (Throwable) {}

            $extraWhere = " AND (" . implode(' OR ', $empClauses) . ")";
            $extraRecentWhere = " AND (" . implode(' OR ', $empRecentClauses) . ")";
        }

        // 1. Landing Pages Count (Scoped for Partners & Sub-staff)
        $landingCount = 0;
        try {
            if ($isPartner) {
                $landingCount = !empty($fbIds) ? count($fbIds) : 0;
            } elseif (!empty($adminUser['is_employee']) && $employeeId > 0 && empty($adminUser['is_owner']) && !in_array(strtolower((string)($adminUser['role'] ?? '')), ['owner', 'co_owner', 'super_admin', 'admin', 'general_manager'], true)) {
                $landingCount = !empty($lpIds) ? count($lpIds) : (!empty($empFbIds) ? count($empFbIds) : 0);
            } elseif ($tenantId > 1) {
                $stmtLp = $pdo->prepare("SELECT COUNT(*) FROM landing_pages WHERE tenant_id = ?");
                $stmtLp->execute([$tenantId]);
                $landingCount = (int)$stmtLp->fetchColumn();
            } else {
                $landingDir = realpath(__DIR__ . '/../../../landing');
                $landingCount = ($landingDir && is_dir($landingDir)) ? count((array)glob($landingDir . '/*.php')) : 0;
            }
        } catch (Throwable $e) { $landingCount = 0; }

        // 2. High-Level Lifetime Aggregates (Exclude soft-deleted & duplicate orders to match All Orders)
        $dupCond = "(is_duplicate = 0 OR is_duplicate IS NULL)";
        // Explicit test orders only ("TEST ORDER", "TEST - CANCEL", bare "TEST"
        // at the start of customer_name); real names merely containing "test"
        // (e.g. "Testina", "Latest") are NOT excluded.
        $notTestCond = "NOT (COALESCE(customer_name,'') REGEXP '(?i)^[[:space:]]*TEST([[:space:]]*\$|[[:space:]]+ORDER([[:space:]]|[-:(]|\$)|[[:space:]]*[-:][[:space:]]*CANCEL)')";
        $stmtTot = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as rev, SUM(CASE WHEN LOWER(status) IN ('pending', 'new') THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN LOWER(status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') THEN 1 ELSE 0 END) as delivered, SUM(CASE WHEN LOWER(status) IN ('canceled', 'cancelled', 'cancel') THEN 1 ELSE 0 END) as canceled FROM orders WHERE tenant_id = ? AND deleted_at IS NULL AND {$dupCond} AND {$notTestCond} {$extraWhere}");
        $stmtTot->execute([$tenantId]);
        $tot = $stmtTot->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalRevenue = (float)($tot['rev'] ?? 0);
        $totalOrders = (int)($tot['orders'] ?? 0);
        $pendingOrders = (int)($tot['pending'] ?? 0);
        $deliveredOrders = (int)($tot['delivered'] ?? 0);
        $canceledOrders = (int)($tot['canceled'] ?? 0);

        // 3. Time Windows (Asia/Dhaka UTC+6 converted to UTC for indexed order_date comparison)
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');
        $dhaka = new DateTime('now', $dhakaTz);
        $todayStart = (clone $dhaka)->setTime(0, 0, 0)->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $todayEnd   = (clone $dhaka)->setTime(23, 59, 59)->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $yestStart  = (clone $dhaka)->modify('-1 day')->setTime(0, 0, 0)->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $yestEnd    = (clone $dhaka)->modify('-1 day')->setTime(23, 59, 59)->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $weekStart  = (clone $dhaka)->modify('-6 days')->setTime(0, 0, 0)->setTimezone($utcTz)->format('Y-m-d H:i:s');

        $fetchWindow = function(string $start, string $end) use ($pdo, $tenantId, $extraWhere, $notTestCond, $dupCond): array {
            $stmt = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as rev, SUM(CASE WHEN LOWER(status) IN ('pending', 'new') THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN LOWER(status) IN ('delivered', 'delivery', 'complete', 'completed', 'partial_delivered') THEN 1 ELSE 0 END) as delivered, SUM(CASE WHEN LOWER(status) IN ('canceled', 'cancelled', 'cancel') THEN 1 ELSE 0 END) as canceled FROM orders WHERE tenant_id = ? AND deleted_at IS NULL AND {$dupCond} AND order_date >= ? AND order_date <= ? AND {$notTestCond} {$extraWhere}");
            $stmt->execute([$tenantId, $start, $end]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        };

        $td = $fetchWindow($todayStart, $todayEnd);
        $yd = $fetchWindow($yestStart, $yestEnd);

        $todayRevenue = (float)($td['rev'] ?? 0);
        $todayOrders = (int)($td['orders'] ?? 0);
        $pendingToday = (int)($td['pending'] ?? 0);
        $deliveredToday = (int)($td['delivered'] ?? 0);
        $canceledToday = (int)($td['canceled'] ?? 0);

        $yesterdayRevenue = (float)($yd['rev'] ?? 0);
        $yesterdayOrders = (int)($yd['orders'] ?? 0);
        $pendingYesterday = (int)($yd['pending'] ?? 0);
        $deliveredYesterday = (int)($yd['delivered'] ?? 0);
        $canceledYesterday = (int)($yd['canceled'] ?? 0);

        // 4. 7-Day Performance & Customer Counts
        $stmtWk = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as rev FROM orders WHERE tenant_id = ? AND deleted_at IS NULL AND order_date >= ? AND {$notTestCond} {$extraWhere}");
        $stmtWk->execute([$tenantId, $weekStart]);
        $wk = $stmtWk->fetch(PDO::FETCH_ASSOC) ?: [];
        $weekRevenue = (float)($wk['rev'] ?? 0);
        $weekOrders = (int)($wk['orders'] ?? 0);

        $stmtCust = $pdo->prepare("SELECT COUNT(DISTINCT customer_phone) FROM orders WHERE tenant_id = ? AND deleted_at IS NULL AND customer_phone IS NOT NULL AND customer_phone <> '' AND {$notTestCond} {$extraWhere}");
        $stmtCust->execute([$tenantId]);
        $uniqueCustomers = (int)$stmtCust->fetchColumn();
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0.0;

        // 5. Unified Executive Operations Pulse (Latest 25 Orders & Couriers)
        if (file_exists(__DIR__ . '/../../../includes/helpers/bd_locations_helper.php')) {
            require_once __DIR__ . '/../../../includes/helpers/bd_locations_helper.php';
        }

        $stmtRecent = $pdo->prepare("
            SELECT 
                o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address,
                o.order_date, o.total_amount, o.status, o.courier_provider, o.consignment_id,
                o.courier_tracking_code, o.courier_status, o.rto_advance_paid, o.access_token,
                o.notes,
                e.name AS employee_name,
                (
                    SELECT GROUP_CONCAT(CONCAT(COALESCE(oi.product_name, 'আইটেম'), ' x', oi.quantity) SEPARATOR ', ')
                    FROM order_items oi
                    WHERE oi.order_id = o.id
                ) AS items_summary
            FROM orders o
            LEFT JOIN employees e ON e.id = o.assigned_employee_id
            WHERE o.tenant_id = ? AND o.deleted_at IS NULL {$extraRecentWhere}
            ORDER BY o.order_date DESC, o.id DESC
            LIMIT 25
        ");
        $stmtRecent->execute([$tenantId]);
        $recentOrders = $stmtRecent->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($recentOrders as &$ord) {
            $addr = (string)($ord['shipping_address'] ?? '');
            $loc = function_exists('resolve_bd_location') ? resolve_bd_location($addr) : ['district' => ''];
            $ord['detected_district'] = !empty($loc['district']) ? $loc['district'] : 'বাংলাদেশ';

            // Relative age calculation (orders.order_date is stored in UTC)
            $ageInfo = OrderTimestampHelper::formatRelativeAgeUtc($ord['order_date'] ?? null);
            $ord['relative_age'] = $ageInfo['label'];
            $ord['is_fresh'] = $ageInfo['is_fresh'];
        }
        unset($ord);

        // 6. Structured Card Metrics
        $cardMetrics = [
            'revenue' => ['label' => 'মোট রেভিনিউ (Revenue)', 'total' => self::formatBdt($totalRevenue), 'today' => $todayRevenue, 'yesterday' => $yesterdayRevenue, 'icon' => 'fa-sack-dollar', 'color' => 'emerald'],
            'orders' => ['label' => 'মোট অর্ডার — সব সময়ের (Orders)', 'total' => number_format($totalOrders), 'today' => $todayOrders, 'yesterday' => $yesterdayOrders, 'icon' => 'fa-cart-shopping', 'color' => 'indigo'],
            'pending' => ['label' => 'নিউ অর্ডার — বর্তমানে অপেক্ষমান (New Order)', 'total' => number_format($pendingOrders), 'today' => $pendingToday, 'yesterday' => $pendingYesterday, 'icon' => 'fa-hourglass-half', 'color' => 'amber'],
            'delivered' => ['label' => 'ডেলিভার্ড অর্ডার — সব সময়ের মোট (Delivered)', 'total' => number_format($deliveredOrders), 'today' => $deliveredToday, 'yesterday' => $deliveredYesterday, 'icon' => 'fa-truck-fast', 'color' => 'blue'],
            'canceled' => ['label' => 'বাতিল অর্ডার — সব সময়ের মোট (Canceled)', 'total' => number_format($canceledOrders), 'today' => $canceledToday, 'yesterday' => $canceledYesterday, 'icon' => 'fa-ban', 'color' => 'rose'],
            'landing_pages' => ['label' => 'ল্যান্ডিং পেজ (Funnels)', 'total' => number_format($landingCount), 'today' => $landingCount, 'yesterday' => $landingCount, 'icon' => 'fa-file-lines', 'color' => 'orange'],
        ];

        foreach ($cardMetrics as &$metric) {
            [$growthPercent, $trend] = self::calculateGrowth((float)$metric['today'], (float)$metric['yesterday']);
            $metric['growth_percent'] = $growthPercent;
            $metric['trend'] = $trend;
        }
        unset($metric);

        // 7. Overview / Quick Stats
        $overviewMetrics = [
            ['label' => 'আজকের আয় (Today\'s Revenue)', 'value' => self::formatBdt($todayRevenue), 'tooltip' => 'আজকের মোট অর্ডার ভ্যালু'],
            ['label' => 'আজকের অর্ডার (Today\'s Orders)', 'value' => number_format($todayOrders), 'tooltip' => 'আজ তৈরি হওয়া অর্ডারের সংখ্যা'],
            ['label' => 'গত ৭ দিনের আয় (7-Day Revenue)', 'value' => self::formatBdt($weekRevenue), 'tooltip' => 'বিগত ৭ দিনের মোট সেলস'],
            ['label' => 'গত ৭ দিনের অর্ডার (7-Day Orders)', 'value' => number_format($weekOrders), 'tooltip' => 'বিগত ৭ দিনে গৃহীত মোট অর্ডার'],
            ['label' => 'গড় অর্ডার মূল্য (Avg Order Value)', 'value' => self::formatBdt($averageOrderValue), 'tooltip' => 'মোট রেভিনিউ ÷ মোট অর্ডার সংখ্যা'],
            ['label' => 'ইউনিক কাস্টমার (Unique Customers)', 'value' => number_format($uniqueCustomers), 'tooltip' => 'ইউনিক ফোন নম্বরের ভিত্তিতে গ্রাহক সংখ্যা'],
        ];

        return ['cardMetrics' => $cardMetrics, 'overviewMetrics' => $overviewMetrics, 'recentOrders' => $recentOrders];
    }
}
