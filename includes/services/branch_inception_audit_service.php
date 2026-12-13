<?php
declare(strict_types=1);

/**
 * Branch Inception Dollar & Parcel Shortage Audit Service
 * Audits a branch from its very first day to today:
 * 1) Daily Ad Spend by Employee & Ad Account/Campaign (detecting missing $0 days)
 * 2) Daily Parcel Shortages ("শর্ট হওয়া" - packed/dispatched vs courier confirmed)
 * Strictly < 200 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class BranchInceptionAuditService
{
    public static function getBranches(PDO $pdo, int $tenantId = 1): array
    {
        $st = $pdo->prepare("SELECT b.id, b.branch_name, b.branch_code,
            (SELECT e.id FROM employees e WHERE e.branch_id = b.id AND e.is_partner = 1 AND e.is_active = 1 LIMIT 1) AS partner_id,
            (SELECT e.name FROM employees e WHERE e.branch_id = b.id AND e.is_partner = 1 AND e.is_active = 1 LIMIT 1) AS partner_name
            FROM business_branches b WHERE b.tenant_id = ? AND b.is_active = 1 ORDER BY b.id ASC");
        $st->execute([$tenantId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getBranchAudit(PDO $pdo, int $branchId, ?string $endDate = null): array
    {
        $endDate = $endDate ?: date('Y-m-d');
        $bStmt = $pdo->prepare("SELECT * FROM business_branches WHERE id = ? LIMIT 1");
        $bStmt->execute([$branchId]);
        $branch = $bStmt->fetch(PDO::FETCH_ASSOC);
        if (!$branch) {
            return ['error' => 'ব্রাঞ্চ পাওয়া যায়নি।'];
        }

        $empStmt = $pdo->prepare("SELECT id, name, phone, is_partner FROM employees WHERE branch_id = ? AND is_active = 1 ORDER BY is_partner DESC, name ASC");
        $empStmt->execute([$branchId]);
        $employees = $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $empIds = array_map(static fn($e) => (int)$e['id'], $employees);
        $empIn = !empty($empIds) ? implode(',', $empIds) : '0';

        // Find inception date across orders & ad_spend_entries
        $minAd = (string)($pdo->query("SELECT MIN(spend_date) FROM ad_spend_entries WHERE branch_id = {$branchId} OR employee_id IN ({$empIn})")->fetchColumn() ?: '');
        $minOrd = (string)($pdo->query("SELECT DATE(CONVERT_TZ(MIN(order_date), '+00:00', '+06:00')) FROM orders WHERE (branch_id = {$branchId} OR assigned_employee_id IN ({$empIn})) AND deleted_at IS NULL")->fetchColumn() ?: '');
        $candidates = array_filter([$minAd, $minOrd], static fn($d) => $d !== '' && $d !== '0000-00-00');
        $startDate = !empty($candidates) ? min($candidates) : date('Y-m-01');

        // 1. Daily Ad Spend Ledger (grouped by date + employee + campaign)
        $adRows = [];
        $adDaysSet = [];
        try {
            $adSql = "SELECT a.spend_date, COALESCE(e.name, 'ব্রাঞ্চ/শেয়ার্ড') AS employee_name, a.employee_id,
                a.campaign_name, a.platform, a.amount_usd, a.exchange_rate, a.amount, a.notes
                FROM ad_spend_entries a
                LEFT JOIN employees e ON e.id = a.employee_id
                WHERE (a.branch_id = ? OR a.employee_id IN ({$empIn}))
                  AND a.spend_date BETWEEN ? AND ?
                ORDER BY a.spend_date DESC, employee_name ASC, a.id DESC";
            $st = $pdo->prepare($adSql);
            $st->execute([$branchId, $startDate, $endDate]);
            $adRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($adRows as $ar) {
                $adDaysSet[(string)$ar['spend_date']] = true;
            }
        } catch (Throwable $e) {}

        // Detect missing ad-spend calendar days from first ad date to endDate
        $missingAdDates = [];
        if ($minAd !== '' && $minAd <= $endDate) {
            $cur = new DateTime($minAd);
            $end = new DateTime($endDate);
            while ($cur <= $end) {
                $ds = $cur->format('Y-m-d');
                if (empty($adDaysSet[$ds])) $missingAdDates[] = $ds;
                $cur->modify('+1 day');
            }
            $missingAdDates = array_reverse($missingAdDates);
        }

        // 2. Daily Parcel Shortages ("শর্ট হওয়া") by Date & Employee
        $shortageSummary = [];
        $shortOrders = [];
        try {
            $shortCond = "((o.packed_at IS NOT NULL OR LOWER(o.status) IN ('courier', 'assigned_for_delivery')) AND (o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned')) AND LOWER(o.status) NOT IN ('shipped', 'delivered', 'return_received', 'returned', 'canceled', 'cancelled'))";
            $sumSql = "SELECT DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) AS dt,
                COALESCE(e.name, 'আনঅ্যাসাইনড') AS employee_name,
                COUNT(*) AS total_orders,
                SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) AS delivered_cnt,
                SUM(CASE WHEN LOWER(o.status) IN ('returned', 'return_received') THEN 1 ELSE 0 END) AS returned_cnt,
                SUM(CASE WHEN {$shortCond} THEN 1 ELSE 0 END) AS short_cnt,
                SUM(CASE WHEN {$shortCond} THEN o.total_amount ELSE 0 END) AS short_cod
                FROM orders o
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE (o.branch_id = ? OR o.assigned_employee_id IN ({$empIn}))
                  AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ?
                  AND o.deleted_at IS NULL
                GROUP BY dt, employee_name
                HAVING short_cnt > 0 OR total_orders > 0
                ORDER BY dt DESC, short_cnt DESC, total_orders DESC";
            $st = $pdo->prepare($sumSql);
            $st->execute([$branchId, $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $shortageSummary = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $detSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                o.status, o.courier_status, o.consignment_id, o.packed_at,
                DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) AS dt,
                COALESCE(e.name, 'আনঅ্যাসাইনড') AS employee_name
                FROM orders o
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE (o.branch_id = ? OR o.assigned_employee_id IN ({$empIn}))
                  AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ?
                  AND o.deleted_at IS NULL
                  AND {$shortCond}
                ORDER BY o.id DESC
                LIMIT 200";
            $dSt = $pdo->prepare($detSql);
            $dSt->execute([$branchId, $startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $shortOrders = $dSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        return [
            'branch' => $branch,
            'employees' => $employees,
            'start_date' => $startDate,
            'min_ad_date' => $minAd ?: $startDate,
            'end_date' => $endDate,
            'ad_rows' => $adRows,
            'missing_ad_dates' => $missingAdDates,
            'shortage_summary' => $shortageSummary,
            'short_orders' => $shortOrders,
        ];
    }
}
