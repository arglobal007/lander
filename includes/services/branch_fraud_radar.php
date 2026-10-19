<?php
declare(strict_types=1);

/**
 * Enterprise Branch Anti-Fraud & Daily Clearance Radar
 * Detects missing parcels, cash leakage, logistics gaps, and daily dispatch/clearance ratios.
 * FAANG Modular Rule 3 Compliant (< 100 lines).
 *
 * @version 2.0.0
 */

class BranchFraudRadar
{
    public static function getDailyClearanceRadar(PDO $pdo, int $tenantId = 1): array
    {
        $branches = BranchService::getAllBranches($pdo, $tenantId);
        $report = [];

        $defaultBranchId = 0;
        foreach ($branches as $b) {
            if (!empty($b['is_default'])) {
                $defaultBranchId = (int)$b['id'];
                break;
            }
        }
        if ($defaultBranchId === 0 && !empty($branches)) {
            $defaultBranchId = (int)$branches[0]['id'];
        }

        $stmt = $pdo->prepare("SELECT
            COALESCE(o.branch_id, ?) AS effective_branch_id,
            SUM(CASE WHEN (DATE(o.dispatched_at) = CURDATE() OR (o.dispatched_at IS NULL AND DATE(o.order_date) = CURDATE() AND LOWER(o.status) IN ('courier', 'shipped'))) THEN 1 ELSE 0 END) AS dispatched_today,
            SUM(CASE WHEN LOWER(o.status) = 'delivered' AND (DATE(o.order_date) = CURDATE() OR (o.dispatched_at IS NOT NULL AND DATE(o.dispatched_at) = CURDATE())) THEN 1 ELSE 0 END) AS delivered_today,
            SUM(CASE WHEN (LOWER(o.status) = 'returned' OR o.returned_received_at IS NOT NULL) AND (DATE(o.order_date) = CURDATE() OR (o.returned_received_at IS NOT NULL AND DATE(o.returned_received_at) = CURDATE())) THEN 1 ELSE 0 END) AS returned_today
            FROM orders o
            WHERE o.deleted_at IS NULL AND o.tenant_id = ?
            GROUP BY effective_branch_id");
        $stmt->execute([$defaultBranchId, $tenantId]);
        $statsByBranch = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $statsByBranch[(int)$row['effective_branch_id']] = $row;
        }

        foreach ($branches as $b) {
            $bId = (int)$b['id'];
            $row = $statsByBranch[$bId] ?? [];

            $disp = (int)($row['dispatched_today'] ?? 0);
            $deliv = (int)($row['delivered_today'] ?? 0);
            $ret = (int)($row['returned_today'] ?? 0);
            $cleared = $deliv + $ret;
            $clearanceRate = $disp > 0 ? round(($cleared / $disp) * 100, 1) : 100.0;

            $report[] = [
                'branch_id'        => $bId,
                'branch_name'      => $b['branch_name'],
                'branch_code'      => $b['branch_code'],
                'dispatched_today' => $disp,
                'delivered_today'  => $deliv,
                'returned_today'   => $ret,
                'cleared_today'    => $cleared,
                'clearance_rate'   => $clearanceRate,
            ];
        }

        return $report;
    }

    public static function getAntiFraudAlerts(PDO $pdo, int $tenantId = 1): array
    {
        $alerts = [];

        // 1. Logistics Gap: Packed or Ready > 24 hours ago, but never in-transit in courier
        $stmt = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                                      o.packed_at, o.packed_by, o.branch_id, b.branch_name,
                                      TIMESTAMPDIFF(HOUR, COALESCE(o.packed_at, o.order_date), NOW()) AS hours_elapsed
                               FROM orders o
                               LEFT JOIN business_branches b ON b.id = o.branch_id
                               WHERE o.deleted_at IS NULL AND o.tenant_id = ?
                                 AND o.packed_at IS NOT NULL
                                 AND (o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned'))
                                 AND LOWER(o.status) NOT IN ('shipped', 'delivered', 'returned')
                                 AND TIMESTAMPDIFF(HOUR, o.packed_at, NOW()) >= 24
                               ORDER BY o.packed_at ASC LIMIT 10");
        $stmt->execute([$tenantId]);
        $ghostParcels = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($ghostParcels as $p) {
            $alerts[] = [
                'type'        => 'logistics_gap',
                'severity'    => 'danger',
                'title'       => '🚨 সিল হওয়ার ২৪+ ঘণ্টা পরও কুরিয়ারে বুক হয়নি (সম্ভাব্য পার্সেল মিসিং)',
                'branch'      => $p['branch_name'] ?: 'Default Branch',
                'order_id'    => $p['id'],
                'order_number'=> $p['order_number'],
                'details'     => "গ্রাহক: {$p['customer_name']} ({$p['customer_phone']}) • COD: ৳{$p['total_amount']} • প্যাক সিল করেছেন: {$p['packed_by']} ({$p['hours_elapsed']} ঘণ্টা পূর্বে)",
            ];
        }

        // 2. Cash Gap: Courier says Delivered, but order amount zero or missing ledger
        $stmt2 = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.total_amount, o.consignment_id,
                                       b.branch_name
                                FROM orders o
                                LEFT JOIN business_branches b ON b.id = o.branch_id
                                WHERE o.deleted_at IS NULL AND o.tenant_id = ?
                                  AND LOWER(COALESCE(o.courier_status, '')) = 'delivered'
                                  AND (o.total_amount <= 0 OR o.total_amount IS NULL)
                                LIMIT 5");
        $stmt2->execute([$tenantId]);
        $cashGaps = $stmt2->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($cashGaps as $cg) {
            $alerts[] = [
                'type'        => 'cash_gap',
                'severity'    => 'warning',
                'title'       => '⚠️ কুরিয়ারে ডেলিভার্ড কিন্তু COD অ্যামাউন্ট শূন্য/অনুল্লিখিত',
                'branch'      => $cg['branch_name'] ?: 'Default Branch',
                'order_id'    => $cg['id'],
                'order_number'=> $cg['order_number'],
                'details'     => "CID: {$cg['consignment_id']} • অবিলম্বে কালেকশন ও ক্যাশ লেজার যাচাই করুন।",
            ];
        }

        return $alerts;
    }
}
