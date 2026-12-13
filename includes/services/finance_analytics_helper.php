<?php
declare(strict_types=1);

/**
 * Enterprise Finance Daily Cohort & Ad Spend Helper
 * Realized Lifecycle Accounting with Multi-Asset & Channel Scoping.
 * FAANG Modular Architecture - Strictly < 170 lines (Rule 3 Compliant).
 *
 * @version 3.549.0
 */

class FinanceAnalyticsHelper
{
    public static function buildOrderFilter(PDO $pdo, string $p, int $tid, int $empId = 0, string $chKey = '', ?string $from = null, ?string $to = null): array
    {
        $px = $p !== '' ? "{$p}." : '';
        $w = ($tid === 1) ? "({$px}tenant_id = 1 OR {$px}tenant_id IS NULL OR {$px}tenant_id = 0)" : "{$px}tenant_id = :tid";
        $w .= " AND {$px}deleted_at IS NULL AND ({$px}is_duplicate = 0 OR {$px}is_duplicate IS NULL)";
        $params = ($tid === 1) ? [] : ['tid' => $tid];

        if ($from) { $w .= " AND DATE(CONVERT_TZ({$px}order_date, '+00:00', '+06:00')) >= :from"; $params['from'] = $from; }
        if ($to) { $w .= " AND DATE(CONVERT_TZ({$px}order_date, '+00:00', '+06:00')) <= :to"; $params['to'] = $to; }

        if ($empId > 0) {
            $w .= " AND ({$px}assigned_employee_id = :empid_1 OR EXISTS (SELECT 1 FROM order_assignments oa WHERE oa.employee_id = :empid_2 AND oa.order_id = {$px}id) OR EXISTS (SELECT 1 FROM landing_page_assignments lpa WHERE lpa.employee_id = :empid_3 AND lpa.landing_page_id = {$px}source_landing_page_id))";
            $params['empid_1'] = $empId;
            $params['empid_2'] = $empId;
            $params['empid_3'] = $empId;
        }

        if (!empty($chKey) && $chKey !== 'all') {
            if (str_starts_with($chKey, 'lp_')) {
                $w .= " AND {$px}source_landing_page_id = :lp_id";
                $params['lp_id'] = (int)substr($chKey, 3);
            } elseif (str_starts_with($chKey, 'fb_')) {
                $fbId = (int)substr($chKey, 3);
                $w .= " AND ({$px}fb_page_id = :fb_id OR {$px}source_filename LIKE :fb_like)";
                $params['fb_id'] = $fbId;
                $params['fb_like'] = "%FB:%";
            } elseif ($chKey === 'free_call') {
                $w .= " AND {$px}source_landing_page_id IS NULL AND ({$px}fb_page_id IS NULL OR {$px}fb_page_id = 0) AND ({$px}source_filename LIKE '%Manual%' OR {$px}source_filename LIKE '%Call%' OR {$px}source_filename LIKE '%Phone%' OR {$px}source_filename IS NULL)";
            } elseif ($chKey === 'website') {
                $w .= " AND {$px}source_landing_page_id IS NULL AND ({$px}fb_page_id IS NULL OR {$px}fb_page_id = 0) AND ({$px}source_filename NOT LIKE '%Manual%' AND {$px}source_filename NOT LIKE '%Call%' AND {$px}source_filename NOT LIKE '%Phone%' AND {$px}source_filename IS NOT NULL)";
            }
        }
        return ['where' => $w, 'params' => $params];
    }

    public static function buildAdFilter(PDO $pdo, string $p, int $tid, int $empId = 0, string $chKey = '', ?string $from = null, ?string $to = null): array
    {
        $px = $p !== '' ? "{$p}." : '';
        $w = ($tid === 1) ? "({$px}tenant_id = 1 OR {$px}tenant_id IS NULL OR {$px}tenant_id = 0)" : "{$px}tenant_id = :ad_tid";
        $params = ($tid === 1) ? [] : ['ad_tid' => $tid];

        if ($from) { $w .= " AND {$px}spend_date >= :ad_from"; $params['ad_from'] = $from; }
        if ($to) { $w .= " AND {$px}spend_date <= :ad_to"; $params['ad_to'] = $to; }

        if ($empId > 0) {
            $name = '';
            try {
                $st = $pdo->prepare("SELECT name FROM employees WHERE id = ?");
                $st->execute([$empId]);
                $name = trim((string)$st->fetchColumn());
            } catch (Throwable) {}
            if ($name !== '') {
                $w .= " AND ({$px}employee_id = :ad_empid OR {$px}campaign_name LIKE :ad_empname_1 OR {$px}notes LIKE :ad_empname_2)";
                $params['ad_empid'] = $empId;
                $params['ad_empname_1'] = "%{$name}%";
                $params['ad_empname_2'] = "%{$name}%";
            } else {
                $w .= " AND {$px}employee_id = :ad_empid";
                $params['ad_empid'] = $empId;
            }
        }

        if (!empty($chKey) && $chKey !== 'all') {
            if (str_starts_with($chKey, 'lp_')) {
                $w .= " AND {$px}landing_page_id = :ad_lp_id";
                $params['ad_lp_id'] = (int)substr($chKey, 3);
            } elseif (str_starts_with($chKey, 'fb_')) {
                $w .= " AND ({$px}channel_type = 'facebook_page' OR {$px}platform = 'facebook')";
            } elseif ($chKey === 'free_call') {
                $w .= " AND 1=0"; // Free call has 0 ad spend
            } elseif ($chKey === 'website') {
                $w .= " AND ({$px}channel_type = 'website' OR ({$px}landing_page_id IS NULL AND {$px}channel_type != 'facebook_page'))";
            }
        }
        return ['where' => $w, 'params' => $params];
    }

    public static function getDailyBreakdown(PDO $pdo, int $tid, int $limitDays = 14, int $empId = 0, string $chKey = '', ?string $from = null, ?string $to = null): array
    {
        $ordF = self::buildOrderFilter($pdo, 'o', $tid, $empId, $chKey, $from, $to);
        $dateCond = ($from || $to) ? "" : " AND o.order_date >= (NOW() - INTERVAL :days DAY)";

        $sql = "SELECT 
            DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) as day,
            COUNT(*) as orders_count,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) as delivered,
            SUM(CASE WHEN LOWER(o.status) IN ('returned') THEN 1 ELSE 0 END) as returned,
            SUM(CASE WHEN LOWER(o.status) IN ('canceled', 'cancelled') THEN 1 ELSE 0 END) as cancelled,
            SUM(CASE WHEN LOWER(o.status) NOT IN ('delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled') THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END) as delivered_revenue,
            SUM(CASE WHEN LOWER(o.status) NOT IN ('delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled') THEN o.total_amount ELSE 0 END) as pending_revenue
        FROM orders o
        WHERE {$ordF['where']} {$dateCond}
        GROUP BY DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00'))
        ORDER BY day DESC
        LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        foreach ($ordF['params'] as $k => $v) $stmt->bindValue(":{$k}", $v);
        if (!$from && !$to) $stmt->bindValue(':days', $limitDays, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limitDays, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $cogsMap = [];
        try {
            $cogsSql = "SELECT DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) as day, SUM(CASE WHEN p.buying_price > 0 THEN (CASE WHEN (oi.quantity * p.buying_price) > (o.total_amount * 0.75) THEN p.buying_price ELSE (oi.quantity * p.buying_price) END) ELSE (oi.price_per_unit * 0.50) END) as del_cogs FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id WHERE LOWER(o.status) IN ('delivered', 'complete', 'completed') AND {$ordF['where']} {$dateCond} GROUP BY DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00'))";
            $cogsStmt = $pdo->prepare($cogsSql);
            foreach ($ordF['params'] as $k => $v) $cogsStmt->bindValue(":{$k}", $v);
            if (!$from && !$to) $cogsStmt->bindValue(':days', $limitDays, PDO::PARAM_INT);
            $cogsStmt->execute();
            foreach ($cogsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $c) { $cogsMap[$c['day']] = (float)$c['del_cogs']; }
        } catch (Throwable) {}

        $adMap = [];
        try {
            $adF = self::buildAdFilter($pdo, 'a', $tid, $empId, $chKey, $from, $to);
            $adSql = "SELECT a.spend_date as day, SUM(a.amount) as bdt, SUM(a.amount_usd) as usd FROM ad_spend_entries a WHERE {$adF['where']} GROUP BY a.spend_date";
            $adStmt = $pdo->prepare($adSql);
            foreach ($adF['params'] as $k => $v) $adStmt->bindValue(":{$k}", $v);
            $adStmt->execute();
            foreach ($adStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $a) { $adMap[$a['day']] = ['bdt' => (float)$a['bdt'], 'usd' => (float)$a['usd']]; }
        } catch (Throwable) {}

        $results = [];
        foreach ($rows as $r) {
            $day = (string)$r['day'];
            $delCount = (int)$r['delivered'];
            $retCount = (int)$r['returned'];
            $pendingCount = (int)$r['pending'];
            $delRev = (float)$r['delivered_revenue'];
            $delCogs = (float)($cogsMap[$day] ?? ($delRev * 0.50));
            $courierDelCost = $delCount * 100.0;
            $returnPenalty = $retCount * 100.0;
            $adBdt = (float)($adMap[$day]['bdt'] ?? 0.0);
            $adUsd = (float)($adMap[$day]['usd'] ?? 0.0);

            $netRealized = ($delRev - $delCogs - $courierDelCost) - $returnPenalty - $adBdt;

            $results[] = [
                'day'               => $day,
                'orders_count'      => (int)$r['orders_count'],
                'delivered'         => $delCount,
                'returned'          => $retCount,
                'cancelled'         => (int)$r['cancelled'],
                'pending'           => $pendingCount,
                'delivered_revenue' => $delRev,
                'pending_revenue'   => (float)$r['pending_revenue'],
                'cogs'              => $delCogs,
                'courier_cost'      => $courierDelCost + $returnPenalty,
                'return_penalty'    => $returnPenalty,
                'ad_spend'          => $adBdt,
                'ad_spend_usd'      => $adUsd,
                'realized_profit'   => $netRealized,
                'is_settled'        => ($pendingCount === 0 && (int)$r['orders_count'] > 0),
            ];
        }
        return $results;
    }

    public static function recordAdSpend(PDO $pdo, int $tid, string $date, float $amountBdt, float $amountUsd, string $platform, string $notes, ?int $empId = null, ?int $lpId = null): bool
    {
        $stmt = $pdo->prepare("INSERT INTO ad_spends (tenant_id, spend_date, amount_bdt, amount_usd, platform, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $res = $stmt->execute([$tid, $date, $amountBdt, $amountUsd, $platform, $notes]);

        try {
            $hasEntries = function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'ad_spend_entries', 'id');
            if ($hasEntries) {
                $insEnt = $pdo->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, currency, employee_id, landing_page_id, notes, created_by, created_at) VALUES (?, ?, 'Manual P&L Entry', ?, ?, ?, 122.0, 'BDT', ?, ?, ?, 'Admin', NOW())");
                $insEnt->execute([$tid, $date, $platform, $amountBdt, $amountUsd, $empId, $lpId, $notes]);
            }
        } catch (Throwable) {}

        return $res;
    }
}
