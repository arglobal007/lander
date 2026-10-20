<?php
declare(strict_types=1);

/**
 * AI Morning Executive Briefing Service
 * Aggregates multi-tenant daily business KPIs, delivery health, return risks,
 * top performing staff, and smart AI insights for store executives.
 * 
 * FAANG Modular Architecture - Rule 3 Compliant (< 250 lines).
 * 
 * @package Khajurabazar
 * @version 3.465.0
 */

require_once __DIR__ . '/fast_transient_cache.php';
require_once __DIR__ . '/tenant_settings_service.php';
require_once __DIR__ . '/return_saver_radar_service.php';

final class ExecutiveBriefingService
{
    public static function getExecutiveBriefing(PDO $pdo, int $tenantId): array
    {
        $cacheKey = "exec_briefing_t{$tenantId}_" . date('YmdH');
        return FastTransientCache::remember($cacheKey, 60, function () use ($pdo, $tenantId) {
            return self::computeBriefing($pdo, $tenantId);
        });
    }

    private static function computeBriefing(PDO $pdo, int $tenantId): array
    {
        $dhakaTz = new DateTimeZone('Asia/Dhaka');
        $utcTz = new DateTimeZone('UTC');

        $nowDhaka = new DateTime('now', $dhakaTz);
        $todayStr = $nowDhaka->format('Y-m-d');
        $yesterdayStr = (new DateTime('yesterday', $dhakaTz))->format('Y-m-d');

        $tenantClause = ($tenantId === 1)
            ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)"
            : "o.tenant_id = {$tenantId}";

        // 1. Yesterday Performance
        $yStartUtc = (new DateTime("{$yesterdayStr} 00:00:00", $dhakaTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $yEndUtc = (new DateTime("{$yesterdayStr} 23:59:59", $dhakaTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');

        $ySql = "SELECT 
                    COUNT(id) AS total_orders,
                    COUNT(CASE WHEN LOWER(status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') THEN id END) AS confirmed_orders,
                    COUNT(CASE WHEN LOWER(status) IN ('canceled', 'cancelled', 'cancel') THEN id END) AS cancelled_orders,
                    COALESCE(SUM(CASE WHEN LOWER(status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') THEN total_amount ELSE 0 END), 0) AS total_revenue
                 FROM orders o
                 WHERE {$tenantClause}
                   AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                   AND o.order_date >= '{$yStartUtc}' AND o.order_date <= '{$yEndUtc}'";
        $yStats = $pdo->query($ySql)->fetch(PDO::FETCH_ASSOC) ?: [];
        $yTotal = (int)($yStats['total_orders'] ?? 0);
        $yConfirmed = (int)($yStats['confirmed_orders'] ?? 0);
        $yCancelled = (int)($yStats['cancelled_orders'] ?? 0);
        $yRevenue = (float)($yStats['total_revenue'] ?? 0);
        $yRate = $yTotal > 0 ? round(($yConfirmed / $yTotal) * 100, 1) : 0.0;

        // 2. Today Live Pulse
        $tStartUtc = (new DateTime("{$todayStr} 00:00:00", $dhakaTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $tEndUtc = (new DateTime("{$todayStr} 23:59:59", $dhakaTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');

        $tSql = "SELECT 
                    COUNT(id) AS total_orders,
                    COUNT(CASE WHEN LOWER(status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') THEN id END) AS confirmed_orders,
                    COALESCE(SUM(CASE WHEN LOWER(status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered') THEN total_amount ELSE 0 END), 0) AS total_revenue
                 FROM orders o
                 WHERE {$tenantClause}
                   AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                   AND o.order_date >= '{$tStartUtc}' AND o.order_date <= '{$tEndUtc}'";
        $tStats = $pdo->query($tSql)->fetch(PDO::FETCH_ASSOC) ?: [];
        $tTotal = (int)($tStats['total_orders'] ?? 0);
        $tConfirmed = (int)($tStats['confirmed_orders'] ?? 0);
        $tRevenue = (float)($tStats['total_revenue'] ?? 0);

        // 3. Courier Logistics Health (All Active)
        $cSql = "SELECT 
                    COUNT(CASE WHEN LOWER(status) IN ('courier', 'shipped', 'in_transit', 'assigned_for_delivery') THEN id END) AS in_transit,
                    COUNT(CASE WHEN LOWER(status) = 'delivered' THEN id END) AS delivered,
                    COUNT(CASE WHEN LOWER(status) IN ('returned', 'return_received') THEN id END) AS returned
                 FROM orders o
                 WHERE {$tenantClause}
                   AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)";
        $cStats = $pdo->query($cSql)->fetch(PDO::FETCH_ASSOC) ?: [];
        $inTransit = (int)($cStats['in_transit'] ?? 0);
        $delivered = (int)($cStats['delivered'] ?? 0);
        $returned = (int)($cStats['returned'] ?? 0);
        $delBase = $delivered + $returned;
        $deliveryRate = $delBase > 0 ? round(($delivered / $delBase) * 100, 1) : 0.0;

        // 4. Return Saver Radar Status
        $riskSummary = ReturnSaverRadarService::getHighRiskSummary($pdo, $tenantId);

        // 5. Star Employees (Top 3 Confirmed in Last 48 Hours)
        $twoDaysAgoUtc = (new DateTime("-2 days 00:00:00", $dhakaTz))->setTimezone($utcTz)->format('Y-m-d H:i:s');
        $empSql = "SELECT 
                      e.name AS employee_name,
                      COUNT(DISTINCT o.id) AS confirmed_count
                   FROM employees e
                   JOIN order_assignments oa ON oa.employee_id = e.id
                   JOIN orders o ON o.id = oa.order_id
                   WHERE " . (($tenantId === 1) ? "(e.tenant_id = 1 OR e.tenant_id IS NULL OR e.tenant_id = 0)" : "e.tenant_id = {$tenantId}") . "
                     AND {$tenantClause}
                     AND LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered')
                     AND o.order_date >= '{$twoDaysAgoUtc}'
                   GROUP BY e.id, e.name
                   ORDER BY confirmed_count DESC
                   LIMIT 3";
        $topStaff = [];
        try {
            $topStaff = $pdo->query($empSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $topStaff = [];
        }

        // 6. Top Selling Products (Last 48 Hours)
        $prodSql = "SELECT 
                       COALESCE(p.name, oi.product_name, 'পণ্য') AS product_name,
                       SUM(oi.quantity) AS total_qty
                    FROM order_items oi
                    JOIN orders o ON o.id = oi.order_id
                    LEFT JOIN products p ON p.id = oi.product_id
                    WHERE {$tenantClause}
                      AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                      AND LOWER(o.status) IN ('processing', 'confirmed', 'courier', 'shipped', 'delivered')
                      AND o.order_date >= '{$twoDaysAgoUtc}'
                    GROUP BY product_name
                    ORDER BY total_qty DESC
                    LIMIT 3";
        $topProducts = [];
        try {
            $topProducts = $pdo->query($prodSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $topProducts = [];
        }

        // 7. Dynamic AI Insights
        $insights = [];
        if ($yTotal > 0 && $yRate >= 75.0) {
            $insights[] = "গতকালকের কনফার্মেশন রেট ছিল চমৎকার ({$yRate}%)। সেলস টিম দারুণ পারফর্ম করছে! 🚀";
        } elseif ($yTotal > 0 && $yRate < 50.0) {
            $insights[] = "গতকালকের কনফার্মেশন রেট কিছুটা কম ({$yRate}%)। কাস্টমার কল ফলো-আপ দ্রুত করার পরামর্শ দেওয়া হচ্ছে। 📞";
        }
        if (($riskSummary['total_risk'] ?? 0) > 0) {
            $insights[] = "কুরিয়ারে " . (int)$riskSummary['total_risk'] . "টি পার্সেল ডেলিভারি ঝুঁকিতে আছে (সম্ভাব্য ক্ষতি ৳" . number_format((float)$riskSummary['estimated_fee_loss']) . ")। দ্রুত কাস্টমারকে নক দিন! 🚨";
        } else {
            $insights[] = "বর্তমানে কুরিয়ারে কোনো উচ্চ ঝুঁকির পার্সেল নেই। রিটার্ন সেভার রাডার সম্পূর্ণ গ্রিন! ✅";
        }
        if (!empty($topProducts[0])) {
            $insights[] = "শীর্ষ বিক্রিত আইটেম: '{$topProducts[0]['product_name']}' (" . (int)$topProducts[0]['total_qty'] . "টি)। স্টক পর্যাপ্ত রাখুন। 📦";
        }

        $tenantSettings = TenantSettingsService::getSettings($tenantId, $pdo);
        $shopName = $tenantSettings['site_name'] ?? ($tenantId === 2 ? 'Misty Rani' : 'KhajuraBazar');
        $ownerPhone = $tenantSettings['support_whatsapp'] ?? ($tenantSettings['support_phone'] ?? '');

        return [
            'shop_name'        => $shopName,
            'owner_phone'      => $ownerPhone,
            'today_date'       => $todayStr,
            'yesterday_date'   => $yesterdayStr,
            'yesterday'        => [
                'total_orders'     => $yTotal,
                'confirmed_orders' => $yConfirmed,
                'cancelled_orders' => $yCancelled,
                'revenue'          => $yRevenue,
                'conversion_rate'  => $yRate,
            ],
            'today'            => [
                'total_orders'     => $tTotal,
                'confirmed_orders' => $tConfirmed,
                'revenue'          => $tRevenue,
            ],
            'courier'          => [
                'in_transit'    => $inTransit,
                'delivered'     => $delivered,
                'returned'      => $returned,
                'delivery_rate' => $deliveryRate,
            ],
            'risk_summary'     => $riskSummary,
            'top_staff'        => $topStaff,
            'top_products'     => $topProducts,
            'ai_insights'      => $insights,
            'generated_at'     => $nowDhaka->format('d M Y, h:i A'),
        ];
    }
}
