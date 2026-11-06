<?php
declare(strict_types=1);

require_once __DIR__ . '/customer_rfm_calculator.php';

/**
 * Customer Intelligence & RFM Segmentation Service
 * Implements Recency, Frequency, Monetary (RFM) analytics, Customer Lifetime Value (LTV),
 * and Churn Risk prediction matching Misty Rani Shop FAANG standard.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Strict line limit: < 210 lines
 */
class CustomerService
{
    public static function cleanPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string)$phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }
        return $digits;
    }

    public static function getCustomerRfm(PDO $pdo, array $filters = []): array
    {
        $rawSeg = trim((string)($filters['segment'] ?? 'all'));
        $segmentFilter = ($rawSeg === '') ? 'all' : $rawSeg;
        $search = trim((string)($filters['search'] ?? ''));
        $tenantId = (int)($filters['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));

        $cacheKey = "cust_rfm_t{$tenantId}_" . md5("{$segmentFilter}_{$search}");
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 60, function() use ($pdo, $filters, $segmentFilter, $search, $tenantId) {
            $delSql = '';
            try {
                require_once dirname(__DIR__) . '/services/trash_service.php';
                if (class_exists('TrashService') && TrashService::hasDeletedAtColumn($pdo)) {
                    $delSql = ' AND o.deleted_at IS NULL';
                }
            } catch (Throwable $e) {}

            if ($tenantId === 1) {
                $tenantSql = ' AND (o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)';
                $execParams = [];
            } else {
                $tenantSql = ' AND o.tenant_id = :tenant_id';
                $execParams = ['tenant_id' => $tenantId];
            }

        $sql = "SELECT 
                    o.customer_phone,
                    MAX(o.customer_name) AS customer_name,
                    MAX(o.shipping_address) AS last_address,
                    COUNT(*) AS orders_count,
                    SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN 1 ELSE 0 END) AS delivered_count,
                    SUM(CASE WHEN LOWER(o.status) IN ('cancelled', 'canceled') THEN 1 ELSE 0 END) AS cancelled_count,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN 1 ELSE 0 END) AS returned_count,
                    COALESCE(SUM(CASE WHEN LOWER(o.status) NOT IN ('cancelled', 'canceled') THEN o.total_amount ELSE 0 END), 0) AS lifetime_value,
                    COALESCE(SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END), 0) AS delivered_value,
                    MIN(o.order_date) AS first_order_at,
                    MAX(o.order_date) AS last_order_at,
                    DATEDIFF(NOW(), MAX(o.order_date)) AS recency_days,
                    COALESCE(MAX(tc.courier_total), MAX(o.courier_total), 0) AS courier_total,
                    COALESCE(MAX(tc.courier_delivered), MAX(o.courier_delivered), 0) AS courier_delivered,
                    COALESCE(MAX(tc.courier_cancelled), MAX(o.courier_cancelled), 0) AS courier_cancelled,
                    COALESCE(MAX(tc.success_rate), MAX(o.courier_rate), '') AS courier_rate,
                    COALESCE(MAX(tc.trust_badge), MAX(o.trust_badge), 'new') AS trust_badge
                FROM orders o
                LEFT JOIN customer_trust_cache tc ON tc.phone = o.customer_phone
                WHERE o.customer_phone IS NOT NULL 
                  AND TRIM(o.customer_phone) != ''
                  {$delSql}
                  {$tenantSql}
                GROUP BY o.customer_phone
                HAVING COUNT(*) > 0
                ORDER BY lifetime_value DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($execParams);
            $rawRows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            error_log('[CustomerService::getCustomerRfm] ' . $e->getMessage());
            $rawRows = [];
        }

        $list = [];
        $totalLtv = 0.0;
        $repeatCount = 0;
        $highChurnCount = 0;
        $segmentCounts = [
            'champion' => 0,
            'loyal' => 0,
            'new' => 0,
            'at_risk' => 0,
            'inactive' => 0,
            'regular' => 0,
        ];

        foreach ($rawRows as $r) {
            $phone = self::cleanPhone($r['customer_phone'] ?? '');
            if ($phone === '') continue;

            $ordersCount = (int)$r['orders_count'];
            $deliveredCount = (int)$r['delivered_count'];
            $returnedCount = (int)$r['returned_count'];
            $ltv = (float)$r['lifetime_value'];
            $deliveredVal = (float)$r['delivered_value'];
            $recencyDays = max(0, (int)($r['recency_days'] ?? 0));
            $aov = $ordersCount > 0 ? round($ltv / $ordersCount, 2) : 0.0;

            $scores = CustomerRfmCalculator::computeScores($recencyDays, $ordersCount, $ltv);
            $rScore = $scores['r_score'];
            $fScore = $scores['f_score'];
            $mScore = $scores['m_score'];
            $segmentKey = $scores['segment'];
            $churnRisk = $scores['churn_risk'];

            $totalLtv += $ltv;
            if ($ordersCount > 1) $repeatCount++;
            if ($churnRisk === 'high') $highChurnCount++;
            $segmentCounts[$segmentKey]++;

            $rowObj = [
                'phone' => $phone, 'raw_phone' => $r['customer_phone'], 'customer_name' => trim((string)($r['customer_name'] ?? 'সম্মানিত ক্রেতা')),
                'address' => trim((string)($r['last_address'] ?? '')), 'orders_count' => $ordersCount, 'delivered_count' => $deliveredCount,
                'returned_count' => $returnedCount, 'lifetime_value' => $ltv, 'delivered_value' => $deliveredVal, 'avg_order_value' => $aov,
                'recency_days' => $recencyDays, 'r_score' => $rScore, 'f_score' => $fScore, 'm_score' => $mScore, 'rfm_total' => ($rScore + $fScore + $mScore),
                'segment' => $segmentKey, 'churn_risk' => $churnRisk, 'last_order_at' => $r['last_order_at'], 'first_order_at' => $r['first_order_at'],
                'courier_total' => (int)($r['courier_total'] ?? 0), 'courier_delivered' => (int)($r['courier_delivered'] ?? 0), 'courier_cancelled' => (int)($r['courier_cancelled'] ?? 0),
                'courier_rate' => trim((string)($r['courier_rate'] ?? '')), 'trust_badge' => trim((string)($r['trust_badge'] ?? 'new'))
            ];

            // Apply Search & Segment Filters
            if ($segmentFilter !== 'all' && $segmentKey !== $segmentFilter) {
                continue;
            }
            if ($search !== '') {
                $needle = strtolower($search);
                $haystack = strtolower($phone . ' ' . $rowObj['customer_name']);
                if (!str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $list[] = $rowObj;
        }

        $totalCust = count($rawRows);
        return [
            'rows' => $list,
            'totals' => [
                'customers' => $totalCust,
                'lifetime_value' => $totalLtv,
                'avg_ltv' => $totalCust > 0 ? round($totalLtv / $totalCust, 2) : 0.0,
                'repeat_customers' => $repeatCount,
                'repeat_rate' => $totalCust > 0 ? round(($repeatCount / $totalCust) * 100, 1) : 0.0,
                'churn_high' => $highChurnCount,
                'segments' => $segmentCounts,
            ]
        ];
        });
    }

    public static function getCustomerOrders(PDO $pdo, string $phone, ?int $tenantId = null): array
    {
        return CustomerRfmCalculator::getCustomerOrders($pdo, $phone, $tenantId);
    }
}
