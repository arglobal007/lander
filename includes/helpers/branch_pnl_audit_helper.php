<?php
declare(strict_types=1);

/**
 * Branch Period PnL & Daily Ad Spend Audit Helper
 * Provides per-branch daily orders, pieces, delivered cash, COGS, courier, packing,
 * Meta ad spend (USD/BDT), net profit, and missing-ad-day detection in Asia/Dhaka (+06:00).
 */

require_once __DIR__ . '/../services/partner_profit_service.php';
require_once __DIR__ . '/../services/partner_daily_ledger_service.php';

class BranchPnlAuditHelper
{
    public static function buildAudit(PDO $pdo, int $tenantId = 2, string $fromDate = '2026-12-01', string $toDate = '2026-12-20'): array
    {
        $fromDt = $fromDate . ' 00:00:00';
        $toDt = $toDate . ' 23:59:59';
        $dhakaDt = "CONVERT_TZ(o.order_date, '+00:00', '+06:00')";

        $bStmt = $pdo->prepare("SELECT b.id, b.tenant_id, b.branch_name, b.branch_code, b.pathao_store_id,
            (SELECT e.id FROM employees e WHERE e.branch_id = b.id AND e.is_partner = 1 AND e.is_active = 1 LIMIT 1) AS partner_id,
            (SELECT e.name FROM employees e WHERE e.branch_id = b.id AND e.is_partner = 1 AND e.is_active = 1 LIMIT 1) AS partner_name
            FROM business_branches b WHERE b.tenant_id = ? AND b.is_active = 1 ORDER BY b.id ASC");
        $bStmt->execute([$tenantId]);
        $branches = $bStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $out = [];
        foreach ($branches as $b) {
            $bid = (int)$b['id'];
            $partnerId = (int)($b['partner_id'] ?? 0);
            $storeId = !empty($b['pathao_store_id']) ? (int)$b['pathao_store_id'] : null;

            $empStmt = $pdo->prepare("SELECT id FROM employees WHERE branch_id = ? AND is_active = 1");
            $empStmt->execute([$bid]);
            $empIds = array_map(static fn($r) => (int)$r['id'], $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
            if ($partnerId > 0 && !in_array($partnerId, $empIds, true)) {
                $empIds[] = $partnerId;
            }
            $empIn = !empty($empIds) ? implode(',', $empIds) : '0';

            $scope = ($partnerId > 0)
                ? "(o.assigned_employee_id = {$partnerId} OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = {$partnerId}) OR o.branch_id = {$bid})"
                : "(o.branch_id = {$bid}" . ($storeId ? " OR o.courier_store_id = {$storeId}" : "") . " OR o.assigned_employee_id IN ({$empIn}))";

            $ordSql = "SELECT DATE({$dhakaDt}) AS dt,
                COUNT(*) AS total_orders,
                SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed') THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN LOWER(o.status) IN ('returned','return_received') THEN 1 ELSE 0 END) AS returned,
                SUM(CASE WHEN LOWER(o.status) IN ('canceled','cancelled') THEN 1 ELSE 0 END) AS canceled,
                SUM(CASE WHEN LOWER(o.status) NOT IN ('delivered','complete','completed','returned','return_received','canceled','cancelled') THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed') THEN o.total_amount ELSE 0 END) AS cash,
                SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed') THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 60.0 ELSE 120.0 END) ELSE 0 END) AS del_fee,
                SUM(CASE WHEN LOWER(o.status) IN ('returned','return_received') AND LOWER(COALESCE(o.courier_status,'')) NOT LIKE '%paid%' THEN (CASE WHEN o.courier_fee > 0 THEN o.courier_fee WHEN (o.shipping_address LIKE '%ঢাকা%' OR o.shipping_address LIKE '%dhaka%') THEN 50.0 ELSE 100.0 END) ELSE 0 END) AS ret_fee,
                SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed','returned','return_received') THEN (CASE WHEN EXISTS (SELECT 1 FROM order_items oi_pk LEFT JOIN products p_pk ON p_pk.id = oi_pk.product_id WHERE oi_pk.order_id = o.id AND (oi_pk.product_id = 119 OR LOWER(COALESCE(p_pk.name,'')) LIKE '%hairink%' OR LOWER(COALESCE(p_pk.name,'')) LIKE '%hair oil%')) THEN 25.0 ELSE 5.0 END) ELSE 0 END) AS packing
                FROM orders o
                WHERE {$scope} AND {$dhakaDt} BETWEEN ? AND ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                GROUP BY dt ORDER BY dt ASC";
            $st = $pdo->prepare($ordSql);
            $st->execute([$fromDt, $toDt]);
            $byDate = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $d = (string)$r['dt'];
                $byDate[$d] = [
                    'date' => $d, 'orders' => (int)$r['total_orders'], 'delivered' => (int)$r['delivered'],
                    'returned' => (int)$r['returned'], 'canceled' => (int)$r['canceled'], 'pending' => (int)$r['pending'],
                    'pieces' => 0, 'cash' => (float)$r['cash'], 'cogs' => 0.0,
                    'courier' => (float)$r['del_fee'] + (float)$r['ret_fee'], 'packing' => (float)$r['packing'],
                    'ad_usd' => 0.0, 'ad_bdt' => 0.0, 'net_profit' => 0.0,
                ];
            }

            $pcsSql = "SELECT DATE({$dhakaDt}) AS dt, COALESCE(SUM(oi.quantity), 0) AS pcs
                FROM order_items oi JOIN orders o ON o.id = oi.order_id
                WHERE {$scope} AND {$dhakaDt} BETWEEN ? AND ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                GROUP BY dt";
            $pSt = $pdo->prepare($pcsSql);
            $pSt->execute([$fromDt, $toDt]);
            foreach ($pSt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $d = (string)$r['dt'];
                if (isset($byDate[$d])) $byDate[$d]['pieces'] = (int)$r['pcs'];
            }

            $cogsSql = "SELECT DATE({$dhakaDt}) AS dt, SUM(CASE WHEN p.buying_price > 0 THEN CASE WHEN (oi.quantity * p.buying_price) > (o.total_amount * 0.75) THEN p.buying_price ELSE (oi.quantity * p.buying_price) END ELSE (COALESCE(oi.price_per_unit * oi.quantity, o.total_amount) * 0.40) END) AS cogs
                FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id
                WHERE {$scope} AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 120
                  AND {$dhakaDt} BETWEEN ? AND ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                GROUP BY dt";
            $cSt = $pdo->prepare($cogsSql);
            $cSt->execute([$fromDt, $toDt]);
            foreach ($cSt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $d = (string)$r['dt'];
                if (isset($byDate[$d])) $byDate[$d]['cogs'] = round((float)$r['cogs'], 2);
            }

            $adSql = "SELECT spend_date AS dt, COALESCE(SUM(amount_usd), 0) AS usd, COALESCE(SUM(amount), 0) AS bdt
                FROM ad_spend_entries
                WHERE (branch_id = {$bid} OR employee_id IN ({$empIn})) AND spend_date BETWEEN ? AND ?
                GROUP BY spend_date";
            $aSt = $pdo->prepare($adSql);
            $aSt->execute([$fromDate, $toDate]);
            foreach ($aSt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $d = (string)$r['dt'];
                if (!isset($byDate[$d])) {
                    $byDate[$d] = ['date' => $d, 'orders' => 0, 'delivered' => 0, 'returned' => 0, 'canceled' => 0, 'pending' => 0, 'pieces' => 0, 'cash' => 0.0, 'cogs' => 0.0, 'courier' => 0.0, 'packing' => 0.0, 'ad_usd' => 0.0, 'ad_bdt' => 0.0, 'net_profit' => 0.0];
                }
                $byDate[$d]['ad_usd'] = round((float)$r['usd'], 2);
                $byDate[$d]['ad_bdt'] = round((float)$r['bdt'], 2);
            }

            ksort($byDate);
            $totals = ['orders' => 0, 'delivered' => 0, 'returned' => 0, 'canceled' => 0, 'pending' => 0, 'pieces' => 0, 'cash' => 0.0, 'cogs' => 0.0, 'courier' => 0.0, 'packing' => 0.0, 'ad_usd' => 0.0, 'ad_bdt' => 0.0, 'net_profit' => 0.0];
            $missingAdDates = [];
            $cur = new DateTime($fromDate);
            $end = new DateTime($toDate);
            while ($cur <= $end) {
                $ds = $cur->format('Y-m-d');
                if (empty($byDate[$ds]) || (float)$byDate[$ds]['ad_usd'] <= 0.0) {
                    $missingAdDates[] = $ds;
                }
                $cur->modify('+1 day');
            }
            foreach ($byDate as $d => &$row) {
                $row['net_profit'] = round($row['cash'] - $row['cogs'] - $row['courier'] - $row['packing'] - $row['ad_bdt'], 2);
                foreach ($totals as $k => $v) {
                    $totals[$k] = is_int($v) ? ($totals[$k] + (int)$row[$k]) : round($totals[$k] + (float)$row[$k], 2);
                }
            }
            unset($row);

            $out[] = [
                'branch' => $b,
                'totals' => $totals,
                'missing_ad_dates' => $missingAdDates,
                'daily' => array_values($byDate),
            ];
        }

        return ['tenant_id' => $tenantId, 'from' => $fromDate, 'to' => $toDate, 'branches' => $out];
    }
}
