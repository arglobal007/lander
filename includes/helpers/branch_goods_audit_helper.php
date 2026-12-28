<?php
declare(strict_types=1);

/**
 * Branch Goods & COGS Anomaly Audit Helper
 * Audits Dec 1-19 orders for:
 * 1) Pickup Cancel/Failed wrongly in returned/courier
 * 2) Delivery-charge-only (<= 120 BDT) marked delivered
 * 3) Missing order_items or buying_price=0 (40% fallback)
 * 4) Bundle quantity inflation (oi.quantity > 1 on pack products)
 * 5) Cross-branch employee/branch mismatches & stale transit orders
 */
class BranchGoodsAuditHelper
{
    public static function runAudit(PDO $pdo, int $tenantId = 2, string $from = '2026-12-01', string $to = '2026-12-19'): array
    {
        $fromDt = $from . ' 00:00:00';
        $toDt = $to . ' 23:59:59';
        $dhakaDt = "CONVERT_TZ(o.order_date, '+00:00', '+06:00')";
        $baseWhere = "o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND {$dhakaDt} BETWEEN ? AND ?";

        $q = static function (string $sql) use ($pdo, $tenantId, $fromDt, $toDt): array {
            $st = $pdo->prepare($sql);
            $st->execute([$tenantId, $fromDt, $toDt]);
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        };

        $pickupNotCanceled = $q("SELECT o.branch_id, COUNT(*) AS cnt, GROUP_CONCAT(o.order_number ORDER BY o.id DESC SEPARATOR ', ') AS sample
            FROM orders o WHERE {$baseWhere} AND (LOWER(COALESCE(o.courier_status,'')) LIKE '%pickup%cancel%' OR LOWER(COALESCE(o.courier_status,'')) LIKE '%pickup%fail%') AND LOWER(o.status) != 'canceled'
            GROUP BY o.branch_id");

        $lowCodDelivered = $q("SELECT o.branch_id, COUNT(*) AS cnt, GROUP_CONCAT(CONCAT(o.order_number,'(',o.total_amount,')') SEPARATOR ', ') AS sample
            FROM orders o WHERE {$baseWhere} AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 0 AND o.total_amount <= 120
            GROUP BY o.branch_id");

        $noItemsDelivered = $q("SELECT o.branch_id, COUNT(*) AS cnt, COALESCE(SUM(o.total_amount),0) AS cod_sum, GROUP_CONCAT(o.order_number ORDER BY o.id DESC SEPARATOR ', ') AS sample
            FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id
            WHERE {$baseWhere} AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 120 AND oi.id IS NULL
            GROUP BY o.branch_id");

        $zeroBuyingPrice = $q("SELECT o.branch_id, p.id AS product_id, p.name AS product_name, COUNT(DISTINCT o.id) AS cnt, COALESCE(SUM(o.total_amount),0) AS cod_sum
            FROM orders o JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id
            WHERE {$baseWhere} AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 120 AND COALESCE(p.buying_price, 0) <= 0
            GROUP BY o.branch_id, p.id, p.name ORDER BY cnt DESC LIMIT 20");

        $bundleQtyCap = $q("SELECT o.branch_id, COUNT(DISTINCT o.id) AS cnt, SUM(oi.quantity * p.buying_price) AS raw_cogs, SUM(p.buying_price) AS capped_cogs,
            GROUP_CONCAT(DISTINCT CONCAT(o.order_number,':',oi.quantity,'x',p.buying_price,'/',o.total_amount) SEPARATOR '; ') AS sample
            FROM orders o JOIN order_items oi ON oi.order_id = o.id JOIN products p ON p.id = oi.product_id
            WHERE {$baseWhere} AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 120 AND p.buying_price > 0 AND (oi.quantity * p.buying_price) > (o.total_amount * 0.75)
            GROUP BY o.branch_id");

        $crossBranchLeak = $q("SELECT o.branch_id AS order_branch, e.branch_id AS emp_branch, e.name AS emp_name, COUNT(*) AS cnt
            FROM orders o JOIN employees e ON e.id = o.assigned_employee_id
            WHERE {$baseWhere} AND e.branch_id > 0 AND (o.branch_id IS NULL OR o.branch_id = 0 OR o.branch_id != e.branch_id)
              AND NOT (o.branch_id = 5 AND e.id = 78)
            GROUP BY o.branch_id, e.branch_id, e.name ORDER BY cnt DESC");

        $staleTransit = $q("SELECT o.branch_id, LOWER(o.status) AS st, COUNT(*) AS cnt
            FROM orders o WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND {$dhakaDt} BETWEEN ? AND ? AND DATE({$dhakaDt}) <= '2026-12-15'
              AND LOWER(o.status) NOT IN ('delivered','complete','completed','returned','return_received','canceled','cancelled')
            GROUP BY o.branch_id, LOWER(o.status) ORDER BY o.branch_id, cnt DESC");

        $stockVsSales = $q("SELECT o.branch_id, p.id AS product_id, p.name, p.buying_price,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed') THEN oi.quantity ELSE 0 END) AS deliv_qty,
            SUM(CASE WHEN LOWER(o.status) IN ('returned','return_received') THEN oi.quantity ELSE 0 END) AS ret_qty,
            SUM(CASE WHEN LOWER(o.status) IN ('courier','assigned_for_delivery','in_transit') THEN oi.quantity ELSE 0 END) AS transit_qty
            FROM orders o JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id
            WHERE {$baseWhere} AND o.branch_id IN (6, 71, 72)
            GROUP BY o.branch_id, p.id, p.name, p.buying_price ORDER BY o.branch_id, deliv_qty DESC");

        return [
            'from' => $from,
            'to' => $to,
            'pickup_not_canceled' => $pickupNotCanceled,
            'low_cod_delivered' => $lowCodDelivered,
            'no_items_delivered' => $noItemsDelivered,
            'zero_buying_price' => $zeroBuyingPrice,
            'bundle_qty_capped' => $bundleQtyCap,
            'cross_branch_leak' => $crossBranchLeak,
            'stale_transit_pre_dec16' => $staleTransit,
            'product_qty_by_branch' => $stockVsSales,
        ];
    }

    public static function healAnomalies(PDO $pdo, int $tenantId = 2, string $from = '2026-12-01', string $to = '2026-12-19'): array
    {
        $fromDt = $from . ' 00:00:00';
        $toDt = $to . ' 23:59:59';
        $dhakaDt = "CONVERT_TZ(o.order_date, '+00:00', '+06:00')";

        $st1 = $pdo->prepare("UPDATE orders o SET o.status = 'canceled', o.courier_fee = 0
            WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND {$dhakaDt} BETWEEN ? AND ?
              AND (LOWER(COALESCE(o.courier_status,'')) LIKE '%pickup%cancel%' OR LOWER(COALESCE(o.courier_status,'')) LIKE '%pickup%fail%')
              AND LOWER(o.status) != 'canceled'");
        $st1->execute([$tenantId, $fromDt, $toDt]);

        $st2 = $pdo->prepare("UPDATE orders o SET o.status = 'returned', o.courier_status = 'paid_return'
            WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND {$dhakaDt} BETWEEN ? AND ?
              AND LOWER(o.status) IN ('delivered','complete','completed') AND o.total_amount > 0 AND o.total_amount <= 120");
        $st2->execute([$tenantId, $fromDt, $toDt]);

        $st3 = $pdo->prepare("UPDATE orders o JOIN employees e ON e.id = o.assigned_employee_id
            SET o.branch_id = e.branch_id
            WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND {$dhakaDt} BETWEEN ? AND ?
              AND e.branch_id > 0 AND (o.branch_id IS NULL OR o.branch_id = 0 OR o.branch_id != e.branch_id)
              AND NOT (o.branch_id = 5 AND e.id = 78)");
        $st3->execute([$tenantId, $fromDt, $toDt]);

        $st4 = $pdo->prepare("UPDATE order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN products p ON p.id = oi.product_id
            SET oi.quantity = 1
            WHERE o.tenant_id = ? AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
              AND {$dhakaDt} BETWEEN ? AND ?
              AND p.buying_price > 0 AND oi.quantity > 1 AND (oi.quantity * p.buying_price) > (o.total_amount * 0.75)");
        $st4->execute([$tenantId, $fromDt, $toDt]);

        if (class_exists('FastTransientCache')) {
            FastTransientCache::forgetTenant($tenantId);
        }

        return [
            'pickup_canceled_fixed' => $st1->rowCount(),
            'low_cod_paid_return_fixed' => $st2->rowCount(),
            'cross_branch_leaks_fixed' => $st3->rowCount(),
            'bundle_qty_normalized' => $st4->rowCount(),
        ];
    }
}
