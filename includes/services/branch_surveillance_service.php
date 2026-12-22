<?php
declare(strict_types=1);

/**
 * Enterprise Owner Branch Surveillance & Anti-Fraud Expense Guard
 * Audits all 64-district sub-staff, detects suspicious inflated expenses, and reroutes orders.
 * Strictly < 220 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/district_franchise_service.php';

class BranchSurveillanceService
{
    public static function getAllSubStaffMasterList(PDO $pdo, int $tenantId = 1): array
    {
        DistrictFranchiseService::ensureSchema($pdo);
        $sql = "SELECT 
            e.id as staff_id,
            e.name as staff_name,
            e.email as staff_email,
            e.phone as staff_phone,
            e.role_key,
            e.monthly_salary,
            e.mb_allowance,
            e.is_active,
            e.created_at,
            p.id as partner_id,
            p.name as partner_name,
            p.phone as partner_phone,
            b.id as branch_id,
            b.branch_name,
            b.district_name,
            b.division
        FROM `employees` e
        JOIN `employees` p ON p.id = e.parent_employee_id
        LEFT JOIN `business_branches` b ON b.id = COALESCE(NULLIF(e.branch_id, 0), (
            SELECT b2.id FROM `business_branches` b2
            WHERE b2.partner_employee_id = p.id AND b2.tenant_id = e.tenant_id
            ORDER BY b2.id ASC LIMIT 1
        ))
        WHERE e.tenant_id = ?
        ORDER BY b.district_name ASC, e.is_active DESC, e.id ASC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function getExpenseAuditRadar(PDO $pdo, ?string $month = null, int $tenantId = 1): array
    {
        DistrictFranchiseService::ensureSchema($pdo);
        $month = $month ?: date('Y-m');
        $start = $month . '-01';
        $end   = date('Y-m-t', strtotime($start));

        $sql = "SELECT 
            be.*,
            p.name as partner_name,
            p.phone as partner_phone,
            st.name as recipient_name,
            b.branch_name,
            b.district_name
        FROM `branch_expenses` be
        JOIN `employees` p ON p.id = be.partner_employee_id
        LEFT JOIN `employees` st ON st.id = be.recipient_employee_id
        LEFT JOIN `business_branches` b ON b.id = COALESCE(NULLIF(be.branch_id, 0), (
            SELECT b2.id FROM `business_branches` b2
            WHERE b2.partner_employee_id = p.id AND b2.tenant_id = p.tenant_id
            ORDER BY b2.id ASC LIMIT 1
        ))
        WHERE be.expense_date BETWEEN ? AND ? AND p.tenant_id = ?
        ORDER BY be.expense_date DESC, be.amount DESC LIMIT 100";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$start, $end, $tenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $flagged = [];
            foreach ($rows as $r) {
                $amt = (float)$r['amount'];
                $cat = (string)$r['category'];
                $isSuspicious = false;
                $reason = '';

                if ($cat === 'mb_bill' && $amt > 400.0) {
                    $isSuspicious = true;
                    $reason = 'অতিরিক্ত MB বিল (৳৪০০-এর বেশি)';
                } elseif ($cat === 'tea_snacks' && $amt > 1000.0) {
                    $isSuspicious = true;
                    $reason = 'উচ্চ আপ্যায়ন বিল (৳১,০০০-এর বেশি)';
                } elseif ($amt >= 5000.0 && $cat !== 'salary') {
                    $isSuspicious = true;
                    $reason = 'বড় অঙ্কের খুচরা খরচ (৳৫,০০০+)';
                }

                $r['is_suspicious']   = $isSuspicious;
                $r['suspicious_reason']= $reason;
                $flagged[] = $r;
            }

            return $flagged;
        } catch (Throwable) {
            return [];
        }
    }

    public static function reassignOrdersToHQ(PDO $pdo, int $fromBranchId, int $hqBranchId = 1): array
    {
        DistrictFranchiseService::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("UPDATE `orders` 
                SET branch_id = ?, branch_code = (SELECT branch_code FROM business_branches WHERE id = ?) 
                WHERE branch_id = ? AND LOWER(status) NOT IN ('delivered','complete','completed','returned','canceled','cancelled')");
            $stmt->execute([$hqBranchId, $hqBranchId, $fromBranchId]);
            $count = $stmt->rowCount();

            return [
                'success' => true,
                'count'   => $count,
                'message' => "✓ {$count}টি পেন্ডিং অর্ডার সফলভাবে সেন্ট্রাল হেডকোয়ার্টারে রি-রুট করা হয়েছে!"
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'রি-রুট ত্রুটি: ' . $e->getMessage()];
        }
    }
}
