<?php
declare(strict_types=1);

/**
 * Enterprise Partner Monthly Settlement & Formal Payout Service
 * Locks monthly realized financial records and manages verified payout disbursements.
 * Strictly < 200 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/partner_profit_service.php';

class PartnerSettlementService
{
    public static function lockMonthlySettlement(PDO $pdo, int $employeeId, string $month, int $tenantId = 2, string $actor = 'SuperAdmin'): array
    {
        PartnerProfitService::ensureSchema($pdo);
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return ['success' => false, 'message' => 'অবৈধ মাসের ফরম্যাট (প্রত্যাশিত: YYYY-MM)'];
        }

        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $pnl = PartnerProfitService::calculatePartnerPnL($pdo, $employeeId, $startDate, $endDate, $tenantId);

        $sql = "INSERT INTO partner_monthly_settlements (
            tenant_id, employee_id, settlement_month, delivered_orders_count, delivered_revenue,
            cogs_amount, courier_delivery_cost, returned_orders_count, courier_return_cost,
            ad_spend_usd, ad_spend_bdt, net_profit, partner_share_pct, partner_gross_share,
            sub_staff_salary_deduction, partner_net_payable, status, notes
        ) VALUES (
            :tenant_id, :employee_id, :settlement_month, :delivered_orders_count, :delivered_revenue,
            :cogs_amount, :courier_delivery_cost, :returned_orders_count, :courier_return_cost,
            :ad_spend_usd, :ad_spend_bdt, :net_profit, :partner_share_pct, :partner_gross_share,
            :sub_staff_salary_deduction, :partner_net_payable, 'calculated', :notes
        ) ON DUPLICATE KEY UPDATE
            delivered_orders_count = VALUES(delivered_orders_count),
            delivered_revenue = VALUES(delivered_revenue),
            cogs_amount = VALUES(cogs_amount),
            courier_delivery_cost = VALUES(courier_delivery_cost),
            returned_orders_count = VALUES(returned_orders_count),
            courier_return_cost = VALUES(courier_return_cost),
            ad_spend_usd = VALUES(ad_spend_usd),
            ad_spend_bdt = VALUES(ad_spend_bdt),
            net_profit = VALUES(net_profit),
            partner_share_pct = VALUES(partner_share_pct),
            partner_gross_share = VALUES(partner_gross_share),
            sub_staff_salary_deduction = VALUES(sub_staff_salary_deduction),
            partner_net_payable = VALUES(partner_net_payable),
            status = IF(status = 'paid', 'paid', 'calculated'),
            notes = VALUES(notes)";

        $stmt = $pdo->prepare($sql);
        $note = "Audit Locked by {$actor} at " . date('Y-m-d H:i:s');
        $stmt->execute([
            'tenant_id'                  => $tenantId,
            'employee_id'                => $employeeId,
            'settlement_month'           => $month,
            'delivered_orders_count'     => $pnl['delivered_count'],
            'delivered_revenue'          => $pnl['delivered_revenue'],
            'cogs_amount'                => $pnl['cogs'],
            'courier_delivery_cost'      => $pnl['courier_delivery_cost'],
            'returned_orders_count'      => $pnl['returned_count'],
            'courier_return_cost'        => $pnl['courier_return_cost'],
            'ad_spend_usd'               => $pnl['ad_spend_usd'],
            'ad_spend_bdt'               => $pnl['ad_spend_bdt'],
            'net_profit'                 => $pnl['business_net_profit'],
            'partner_share_pct'          => $pnl['partner_share_pct'],
            'partner_gross_share'        => $pnl['partner_gross_share'],
            'sub_staff_salary_deduction' => $pnl['total_branch_deductions'],
            'partner_net_payable'        => $pnl['partner_net_payable'],
            'notes'                      => $note,
        ]);

        return [
            'success' => true,
            'message' => "মাস {$month}-এর সেটেলমেন্ট স্টেটমেন্ট সফলভাবে লক করা হয়েছে!",
            'month'   => $month,
            'payable' => $pnl['partner_net_payable'],
        ];
    }

    public static function markSettlementPaid(PDO $pdo, int $settlementId, float $paidAmount, string $method, string $txRef, string $notes, string $actor): array
    {
        PartnerProfitService::ensureSchema($pdo);
        if ($settlementId <= 0 || $paidAmount < 0) {
            return ['success' => false, 'message' => 'বৈধ আইডি ও পরিশোধের পরিমাণ আবশ্যক।'];
        }

        $stmt = $pdo->prepare("UPDATE partner_monthly_settlements SET 
            status = 'paid', 
            paid_amount = ?, 
            payment_method = ?, 
            transaction_ref = ?, 
            paid_by = ?, 
            paid_at = NOW(),
            notes = CONCAT(COALESCE(notes, ''), '\n[PAID] Ref: ', ?, ' by ', ?)
            WHERE id = ?");

        $ok = $stmt->execute([$paidAmount, $method, $txRef, $actor, $txRef, $actor, $settlementId]);
        return ['success' => $ok, 'message' => $ok ? 'পার্টনারের লভ্যাংশ সফলভাবে পরিশোধ হিসেবে রেকর্ড করা হয়েছে!' : 'পরিশোধ আপডেট ব্যর্থ হয়েছে।'];
    }

    public static function getSettlements(PDO $pdo, ?int $employeeId = null, int $limit = 30): array
    {
        PartnerProfitService::ensureSchema($pdo);
        $empClause = $employeeId ? "WHERE s.employee_id = " . (int)$employeeId : "";
        $sql = "SELECT s.*, e.name as employee_name, e.phone as employee_phone 
                FROM partner_monthly_settlements s 
                JOIN employees e ON e.id = s.employee_id 
                {$empClause} 
                ORDER BY s.settlement_month DESC, s.id DESC 
                LIMIT {$limit}";

        try {
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function getSettlementById(PDO $pdo, int $settlementId): ?array
    {
        PartnerProfitService::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT s.*, e.name as employee_name, e.phone as employee_phone, e.email as employee_email 
                               FROM partner_monthly_settlements s 
                               JOIN employees e ON e.id = s.employee_id 
                               WHERE s.id = ? LIMIT 1");
        $stmt->execute([$settlementId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getPreviousMonthUnadjustedDeficit(PDO $pdo, int $employeeId, string $currentMonth): float
    {
        PartnerProfitService::ensureSchema($pdo);
        if (!preg_match('/^\d{4}-\d{2}$/', $currentMonth)) return 0.0;

        $prevMonth = date('Y-m', strtotime($currentMonth . '-01 -1 month'));
        try {
            $stmt = $pdo->prepare("SELECT net_profit, partner_share_pct, partner_net_payable, sub_staff_salary_deduction, partner_gross_share 
                                   FROM partner_monthly_settlements 
                                   WHERE employee_id = ? AND settlement_month = ? LIMIT 1");
            $stmt->execute([$employeeId, $prevMonth]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $netProfit = (float)($row['net_profit'] ?? 0.0);
                $sharePct  = (float)($row['partner_share_pct'] ?? 50.0);
                $lossShare = ($netProfit < 0.0) ? round(abs($netProfit) * ($sharePct / 100.0), 2) : 0.0;
                $gross = (float)($row['partner_gross_share'] ?? 0.0);
                $deduct = (float)($row['sub_staff_salary_deduction'] ?? 0.0);
                $payable = (float)($row['partner_net_payable'] ?? 0.0);
                if ($payable <= 0.0 && ($deduct + $lossShare) > $gross) {
                    return round(($deduct + $lossShare) - $gross, 2);
                }
            }
        } catch (Throwable) {}

        return 0.0;
    }
}
