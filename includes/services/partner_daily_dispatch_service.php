<?php
declare(strict_types=1);

/**
 * Partner Daily Dispatch & Inception-to-Date Short Piece Audit Service
 * Combines today's live staff-wise dispatch with full branch inception-to-date
 * booking and parcel shortage ("শর্ট হওয়া") audit for all branches.
 * Strictly < 120 lines (Rule 3 Compliant).
 *
 * @version 1.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/partner_profit_service.php';
require_once __DIR__ . '/branch_inception_audit_service.php';

class PartnerDailyDispatchService
{
    public static function getDeskSummary(PDO $pdo, int $employeeId): array
    {
        $partner = PartnerProfitService::getPartner($pdo, $employeeId);
        $tz = new DateTimeZone('Asia/Dhaka');
        $today = (new DateTime('now', $tz))->format('Y-m-d');

        if (!$partner) {
            return [
                'today_date' => $today, 'start_date' => $today, 'today_staff' => [],
                'today_totals' => ['total' => 0, 'sent' => 0, 'pending' => 0, 'sent_cod' => 0.0],
                'inception_totals' => ['orders' => 0, 'delivered' => 0, 'returned' => 0, 'short_cnt' => 0, 'short_cod' => 0.0],
                'shortage_summary' => [], 'short_orders' => [],
            ];
        }

        $isPartner = !empty($partner['is_partner']);
        $branchId = (int)($partner['branch_id'] ?? 0);
        $branchCond = ($isPartner && $branchId > 0) ? " OR o.branch_id = {$branchId}" : "";
        $scope = "(o.assigned_employee_id = ? OR o.assigned_employee_id IN (SELECT id FROM employees WHERE parent_employee_id = ?){$branchCond})";

        $todayStaff = [];
        $todayTotals = ['total' => 0, 'sent' => 0, 'pending' => 0, 'sent_cod' => 0.0];
        try {
            $sqlToday = "SELECT COALESCE(o.assigned_employee_id, 0) AS emp_id,
                COALESCE(e.name, 'ব্রাঞ্চ / আনঅ্যাসাইন্ড') AS emp_name,
                COUNT(*) AS total_orders,
                SUM(CASE WHEN (o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','assigned_for_delivery','delivered','returned','return_received') THEN 1 ELSE 0 END) AS sent_count,
                SUM(CASE WHEN (o.consignment_id IS NULL OR o.consignment_id = '') AND LOWER(o.status) NOT IN ('courier','shipped','assigned_for_delivery','delivered','returned','return_received','canceled','cancelled') THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN (o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','assigned_for_delivery','delivered','returned','return_received') THEN o.total_amount ELSE 0 END) AS sent_cod
                FROM orders o
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE {$scope}
                  AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = ?
                  AND o.deleted_at IS NULL AND LOWER(COALESCE(o.status,'')) NOT IN ('canceled','cancelled')
                GROUP BY emp_id, emp_name
                ORDER BY sent_count DESC, total_orders DESC";
            $st = $pdo->prepare($sqlToday);
            $st->execute([$employeeId, $employeeId, $today]);
            $todayStaff = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($todayStaff as $r) {
                $todayTotals['total'] += (int)$r['total_orders'];
                $todayTotals['sent'] += (int)$r['sent_count'];
                $todayTotals['pending'] += (int)$r['pending_count'];
                $todayTotals['sent_cod'] += (float)$r['sent_cod'];
            }
        } catch (Throwable) {}

        $inceptionTotals = ['orders' => 0, 'delivered' => 0, 'returned' => 0, 'short_cnt' => 0, 'short_cod' => 0.0];
        $shortageSummary = [];
        $shortOrders = [];
        $startDate = $today;

        if ($branchId > 0) {
            $audit = BranchInceptionAuditService::getBranchAudit($pdo, $branchId, $today);
            $startDate = (string)($audit['start_date'] ?? $today);
            $shortageSummary = $audit['shortage_summary'] ?? [];
            $shortOrders = $audit['short_orders'] ?? [];
            foreach ($shortageSummary as $sr) {
                $inceptionTotals['orders'] += (int)($sr['total_orders'] ?? 0);
                $inceptionTotals['delivered'] += (int)($sr['delivered_cnt'] ?? 0);
                $inceptionTotals['returned'] += (int)($sr['returned_cnt'] ?? 0);
                $inceptionTotals['short_cnt'] += (int)($sr['short_cnt'] ?? 0);
                $inceptionTotals['short_cod'] += (float)($sr['short_cod'] ?? 0);
            }
        }

        return [
            'today_date'       => $today,
            'start_date'       => $startDate,
            'today_staff'      => $todayStaff,
            'today_totals'     => $todayTotals,
            'inception_totals' => $inceptionTotals,
            'shortage_summary' => $shortageSummary,
            'short_orders'     => $shortOrders,
        ];
    }
}
