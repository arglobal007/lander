<?php
declare(strict_types=1);

/**
 * Enterprise Marketing ROI & Multi-Asset Ad Spend Service
 * Multi-Tenant Isolated & FAANG Rule 3 Compliant (< 200 lines safe buffer).
 * 
 * @version 2.4.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/marketing_roi_schema.php';

class MarketingRoiService
{
    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        MarketingRoiSchema::ensure($pdo);
    }

    public static function getFilterOptions(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveTenantId($tenantId));
        $employees = $pdo->query("SELECT id, name, email FROM employees WHERE {$tCond} AND is_active = 1 ORDER BY id ASC");
        $lps = $pdo->query("SELECT id, title, filename FROM landing_pages WHERE {$tCond} ORDER BY id ASC");
        return [
            'employees'     => $employees ? ($employees->fetchAll(PDO::FETCH_ASSOC) ?: []) : [],
            'landing_pages' => $lps ? ($lps->fetchAll(PDO::FETCH_ASSOC) ?: []) : [],
        ];
    }

    public static function getRoiSummary(PDO $pdo, string $from, string $to, ?int $empId = null, ?string $channelType = null, ?int $tenantId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        if ($to >= date('Y-m-d')) {
            require_once __DIR__ . '/ad_spend_attribution_helper.php';
            AdSpendAttributionHelper::ensureTodaySynced($pdo, 900);
        }
        $cacheKey = "mkt_roi_t{$tid}_" . md5("{$from}_{$to}_{$empId}_{$channelType}");
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember($cacheKey, 30, function() use ($pdo, $from, $to, $empId, $channelType, $tid) {
            self::ensureSchema($pdo);
            $summary = [
                'total_spend' => 0.0, 'total_spend_usd' => 0.0, 'gross_revenue' => 0.0, 'delivered_rev' => 0.0,
                'total_orders' => 0, 'delivered_orders' => 0, 'roas' => 0.0, 'cpa' => 0.0, 'aov' => 0.0, 'unique_buyers' => 0
            ];
            try {
                $w = self::getTenantClause('', $tid) . " AND spend_date BETWEEN :f AND :to";
                $p = [':f' => $from, ':to' => $to];
                if ($empId !== null && $empId > 0) { $w .= " AND employee_id = :emp"; $p[':emp'] = $empId; }
                if (!empty($channelType)) { $w .= " AND channel_type = :ct"; $p[':ct'] = $channelType; }

                $sp = $pdo->prepare("SELECT SUM(amount) as bdt, SUM(amount_usd) as usd FROM ad_spend_entries WHERE {$w}");
                $sp->execute($p);
                $spRow = $sp->fetch(PDO::FETCH_ASSOC) ?: [];
                $summary['total_spend'] = (float)($spRow['bdt'] ?? 0.0);
                $summary['total_spend_usd'] = (float)($spRow['usd'] ?? 0.0);

                $ow = self::getTenantClause('o', $tid) . " AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) BETWEEN :f AND :to AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND LOWER(COALESCE(o.status, '')) NOT IN ('canceled', 'cancelled')";
                $op = [':f' => $from, ':to' => $to];
                if ($empId !== null && $empId > 0) { $ow .= " AND o.assigned_employee_id = :emp"; $op[':emp'] = $empId; }

                $ord = $pdo->prepare("SELECT COUNT(*) AS total_orders, SUM(o.total_amount) AS gross_revenue,
                                             SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) AS delivered_orders,
                                             SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END) AS delivered_rev,
                                             COUNT(DISTINCT o.customer_phone) AS unique_buyers
                                      FROM orders o WHERE {$ow}");
                $ord->execute($op);
                $oRow = $ord->fetch(PDO::FETCH_ASSOC) ?: [];

                $summary['total_orders'] = (int)($oRow['total_orders'] ?? 0);
                $summary['gross_revenue'] = (float)($oRow['gross_revenue'] ?? 0.0);
                $summary['delivered_orders'] = (int)($oRow['delivered_orders'] ?? 0);
                $summary['delivered_rev'] = (float)($oRow['delivered_rev'] ?? 0.0);
                $summary['unique_buyers'] = (int)($oRow['unique_buyers'] ?? 0);

                if ($summary['total_spend'] > 0) {
                    $summary['roas'] = round($summary['gross_revenue'] / $summary['total_spend'], 2);
                    $summary['cpa'] = $summary['total_orders'] > 0 ? round($summary['total_spend'] / $summary['total_orders'], 2) : 0.0;
                }
                if ($summary['total_orders'] > 0) {
                    $summary['aov'] = round($summary['gross_revenue'] / $summary['total_orders'], 2);
                }
            } catch (Throwable $e) {
                error_log('[MarketingRoiService::getRoiSummary] ' . $e->getMessage());
            }
            return $summary;
        });
    }

    public static function getDailyBreakdown(PDO $pdo, string $from, string $to, ?int $empId = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        try {
            $w = self::getTenantClause('o', $tid) . " AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) BETWEEN :f AND :to AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND LOWER(COALESCE(o.status, '')) NOT IN ('canceled', 'cancelled')";
            $p = [':f' => $from, ':to' => $to];
            if ($empId !== null && $empId > 0) { $w .= " AND o.assigned_employee_id = :emp"; $p[':emp'] = $empId; }

            $spTCond2 = self::getTenantClause('a', $tid);
            $spEmp = ($empId > 0 ? " AND a.employee_id = " . (int)$empId : "");
            $spSub = "COALESCE((SELECT SUM(a.amount) FROM ad_spend_entries a WHERE {$spTCond2} AND a.spend_date = DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')){$spEmp}), 0)";
            $spUsdSub = "COALESCE((SELECT SUM(a.amount_usd) FROM ad_spend_entries a WHERE {$spTCond2} AND a.spend_date = DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')){$spEmp}), 0)";

            $sql = "SELECT DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) AS day, COUNT(*) AS orders_count, SUM(o.total_amount) AS revenue, {$spSub} AS spend, {$spUsdSub} AS spend_usd FROM orders o WHERE {$w} GROUP BY DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) ORDER BY day DESC LIMIT 31";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($p);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) { return []; }
    }

    public static function listSpend(PDO $pdo, string $from, string $to, ?int $empId = null, ?string $channelType = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        try {
            $w = self::getTenantClause('a', $tid) . " AND a.spend_date BETWEEN :f AND :to";
            $p = [':f' => $from, ':to' => $to];
            if ($empId !== null && $empId > 0) { $w .= " AND a.employee_id = :emp"; $p[':emp'] = $empId; }
            if (!empty($channelType)) { $w .= " AND a.channel_type = :ct"; $p[':ct'] = $channelType; }

            $sql = "SELECT a.*, COALESCE(e.name, 'সার্বিক / সাধারণ') AS emp_name, COALESCE(lp.title, a.channel_name, 'ওয়েবসাইট') AS asset_display FROM ad_spend_entries a LEFT JOIN employees e ON e.id = a.employee_id LEFT JOIN landing_pages lp ON lp.id = a.landing_page_id WHERE {$w} ORDER BY a.spend_date DESC, a.id DESC LIMIT 150";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($p);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) { return []; }
    }

    public static function logSpend(PDO $pdo, array $data, string $actorName, ?int $tenantId = null): array
    {
        require_once __DIR__ . '/marketing_roi_recorder.php';
        $res = MarketingRoiRecorder::logSpend($pdo, $data, $actorName, $tenantId);
        if (!empty($res['success'])) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId ?? 1);
        }
        return $res;
    }

    public static function deleteSpend(PDO $pdo, int $id, ?string $batchId = null, ?int $tenantId = null): array
    {
        require_once __DIR__ . '/marketing_roi_recorder.php';
        $res = MarketingRoiRecorder::deleteSpend($pdo, $id, $batchId, $tenantId);
        if (!empty($res['success'])) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($tenantId ?? 1);
        }
        return $res;
    }
}

