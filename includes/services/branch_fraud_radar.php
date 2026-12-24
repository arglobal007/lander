<?php
declare(strict_types=1);

/**
 * Enterprise Branch Anti-Fraud & Daily Clearance Radar
 * Detects missing parcels, cash leakage, logistics gaps, and daily dispatch/clearance ratios.
 * FAANG Modular Rule 3 Compliant (< 140 lines).
 *
 * @version 2.1.0
 */

class BranchFraudRadar
{
    public static function getDailyClearanceRadar(PDO $pdo, int $tenantId = 1): array
    {
        $branches = BranchService::getAllBranches($pdo, $tenantId);
        $allActive = $pdo->query("SELECT id, tenant_id, branch_name, branch_code, pathao_store_id FROM business_branches WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
        $storeMap = [];
        foreach ($allActive as $ab) {
            $key = !empty($ab['pathao_store_id']) ? 'store_' . $ab['pathao_store_id'] : strtolower(trim((string)$ab['branch_code']));
            $storeMap[$key][] = (int)$ab['id'];
        }

        $report = [];
        foreach ($branches as $b) {
            $key = !empty($b['pathao_store_id']) ? 'store_' . $b['pathao_store_id'] : strtolower(trim((string)$b['branch_code']));
            $linked = $storeMap[$key] ?? [(int)$b['id']];
            $inList = implode(',', array_map('intval', $linked));
            $isDefault = !empty($b['is_default']) || stripos($b['branch_code'], 'jashore') !== false;

            if ($isDefault) {
                $clause = "(o.branch_id IN ({$inList}) OR (o.branch_id IS NULL AND (e.branch_id IN ({$inList}) OR e.branch_id IS NULL)))";
            } else {
                $clause = "(o.branch_id IN ({$inList}) OR (o.branch_id IS NULL AND e.branch_id IN ({$inList})))";
            }

            $tenantClause = ($tenantId === 1) ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)" : "o.tenant_id = " . (int)$tenantId;

            $sql = "SELECT 
                        SUM(CASE WHEN (DATE(CONVERT_TZ(o.dispatched_at, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')) OR (o.dispatched_at IS NULL AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')) AND LOWER(o.status) IN ('courier', 'shipped', 'assigned_for_delivery'))) THEN 1 ELSE 0 END) AS dispatched_today,
                        SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') AND (DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')) OR (o.dispatched_at IS NOT NULL AND DATE(CONVERT_TZ(o.dispatched_at, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')))) THEN 1 ELSE 0 END) AS delivered_today,
                        SUM(CASE WHEN (LOWER(o.status) = 'returned' OR o.returned_received_at IS NOT NULL) AND (DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')) OR (o.returned_received_at IS NOT NULL AND DATE(CONVERT_TZ(o.returned_received_at, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00')))) THEN 1 ELSE 0 END) AS returned_today
                    FROM orders o
                    LEFT JOIN employees e ON e.id = o.assigned_employee_id
                    WHERE o.deleted_at IS NULL 
                      AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)
                      AND {$tenantClause}
                      AND {$clause}";

            $res = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            $disp = (int)($res['dispatched_today'] ?? 0);
            $deliv = (int)($res['delivered_today'] ?? 0);
            $ret = (int)($res['returned_today'] ?? 0);
            $cleared = $deliv + $ret;
            $clearanceRate = $disp > 0 ? round(($cleared / $disp) * 100, 1) : 0.0;

            $report[] = [
                'branch_id'        => (int)$b['id'],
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
        $tenantClause = ($tenantId === 1) ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)" : "o.tenant_id = " . (int)$tenantId;

        // 1. Logistics Gap: Packed or Ready > 24 hours ago, but never in-transit in courier
        $stmt = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                                      o.packed_at, o.packed_by, o.branch_id, b.branch_name,
                                      TIMESTAMPDIFF(HOUR, COALESCE(o.packed_at, o.order_date), NOW()) AS hours_elapsed
                               FROM orders o
                               LEFT JOIN business_branches b ON b.id = o.branch_id
                               WHERE o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL) AND {$tenantClause}
                                 AND o.packed_at IS NOT NULL
                                 AND (o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned'))
                                 AND LOWER(o.status) NOT IN ('shipped', 'delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled')
                                 AND TIMESTAMPDIFF(HOUR, o.packed_at, NOW()) >= 24
                               ORDER BY o.packed_at ASC LIMIT 10");
        $stmt->execute();
        $ghostParcels = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($ghostParcels as $p) {
            $msg = "সিল হওয়ার ২৪+ ঘণ্টা পরও কুরিয়ারে বুক হয়নি: অর্ডার #{$p['order_number']} (গ্রাহক: {$p['customer_name']})";
            $alerts[] = [
                'type'        => 'logistics_gap',
                'severity'    => 'danger',
                'title'       => '🚨 সিল হওয়ার ২৪+ ঘণ্টা পরও কুরিয়ারে বুক হয়নি (সম্ভাব্য পার্সেল মিসিং)',
                'message'     => $msg,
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
                                WHERE o.deleted_at IS NULL AND {$tenantClause}
                                  AND LOWER(COALESCE(o.courier_status, '')) = 'delivered'
                                  AND (o.total_amount <= 0 OR o.total_amount IS NULL)
                                LIMIT 5");
        $stmt2->execute();
        $cashGaps = $stmt2->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($cashGaps as $cg) {
            $msg = "কুরিয়ারে ডেলিভার্ড কিন্তু COD অ্যামাউন্ট শূন্য: অর্ডার #{$cg['order_number']}";
            $alerts[] = [
                'type'        => 'cash_gap',
                'severity'    => 'warning',
                'title'       => '⚠️ কুরিয়ারে ডেলিভার্ড কিন্তু COD অ্যামাউন্ট শূন্য/অনুল্লিখিত',
                'message'     => $msg,
                'branch'      => $cg['branch_name'] ?: 'Default Branch',
                'order_id'    => $cg['id'],
                'order_number'=> $cg['order_number'],
                'details'     => "CID: {$cg['consignment_id']} • অবিলম্বে কালেকশন ও ক্যাশ লেজার যাচাই করুন।",
            ];
        }

        return $alerts;
    }
}
