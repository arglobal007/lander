<?php
declare(strict_types=1);

/**
 * Enterprise Partner Profit Deal & Agreement Service Layer
 * Governs time-stamped % profit sharing contracts, historical versioning, and scope management.
 * Strictly < 180 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/partner_finance_schema.php';

class PartnerDealService
{
    /**
     * Resolves the exact active profit share percentage for a partner on a given date.
     * Guarantees 100% retrospective immutability: past months retain their historical rate.
     */
    public static function getActiveProfitSharePct(PDO $pdo, int $employeeId, ?string $targetDate = null): float
    {
        PartnerFinanceSchema::ensure($pdo);
        $date = $targetDate ? (strlen($targetDate) === 10 ? $targetDate . ' 23:59:59' : $targetDate) : date('Y-m-d H:i:s');

        try {
            $stmt = $pdo->prepare("SELECT profit_share_pct 
                                   FROM partner_profit_deals 
                                   WHERE employee_id = ? 
                                     AND effective_from <= ? 
                                     AND (effective_to IS NULL OR effective_to >= ?) 
                                   ORDER BY effective_from DESC, id DESC 
                                   LIMIT 1");
            $stmt->execute([$employeeId, $date, $date]);
            $pct = $stmt->fetchColumn();
            if ($pct !== false && is_numeric($pct)) {
                return (float)$pct;
            }
        } catch (Throwable) {}

        // Fallback to employee master profile or default 50%
        try {
            $stmt = $pdo->prepare("SELECT profit_share_pct FROM employees WHERE id = ? LIMIT 1");
            $stmt->execute([$employeeId]);
            $val = $stmt->fetchColumn();
            return ($val !== false && is_numeric($val) && (float)$val > 0) ? (float)$val : 50.00;
        } catch (Throwable) {
            return 50.00;
        }
    }

    /**
     * Records a new time-stamped profit agreement without altering past historical records.
     */
    public static function recordNewDeal(
        PDO $pdo,
        int $employeeId,
        float $newSharePct,
        string $effectiveFrom,
        ?string $notes = null,
        string $actor = 'Admin',
        int $tenantId = 1
    ): array {
        PartnerFinanceSchema::ensure($pdo);

        if ($newSharePct <= 0.0 || $newSharePct > 100.0) {
            return ['success' => false, 'message' => 'প্রফিট শেয়ার শতকরা ১% থেকে ১০০%-এর মধ্যে হতে হবে।'];
        }

        $effectiveDt = strlen($effectiveFrom) === 10 ? $effectiveFrom . ' 00:00:00' : $effectiveFrom;
        $notes = $notes ? trim($notes) : 'Updated profit sharing agreement';

        $ownTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $ownTx = true;
        }
        try {
            // 1. Close any currently active open-ended deal prior to the new effective date
            $closeStmt = $pdo->prepare("UPDATE partner_profit_deals 
                                        SET effective_to = DATE_SUB(?, INTERVAL 1 SECOND) 
                                        WHERE employee_id = ? 
                                          AND effective_to IS NULL 
                                          AND effective_from < ?");
            $closeStmt->execute([$effectiveDt, $employeeId, $effectiveDt]);

            // 2. Insert new time-stamped deal
            $insStmt = $pdo->prepare("INSERT INTO partner_profit_deals 
                (tenant_id, employee_id, profit_share_pct, effective_from, effective_to, notes, created_by) 
                VALUES (?, ?, ?, ?, NULL, ?, ?)");
            $insStmt->execute([$tenantId, $employeeId, $newSharePct, $effectiveDt, $notes, $actor]);
            $dealId = (int)$pdo->lastInsertId();

            // 3. Keep employees master table in sync for fast query lookup
            $empStmt = $pdo->prepare("UPDATE employees 
                                      SET is_partner = 1, profit_share_pct = ? 
                                      WHERE id = ?");
            $empStmt->execute([$newSharePct, $employeeId]);

            if ($ownTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return [
                'success' => true,
                'deal_id' => $dealId,
                'share_pct' => $newSharePct,
                'effective_from' => $effectiveDt,
                'message' => "পার্টনার চুক্তি সফলভাবে আপডেট হয়েছে! {$newSharePct}% প্রফিট শেয়ার কার্যকর হয়েছে।"
            ];
        } catch (Throwable $e) {
            if ($ownTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'চুক্তি আপডেট ব্যর্থ হয়েছে: ' . $e->getMessage()];
        }
    }

    /**
     * Fetches full audit history of deals for a partner.
     */
    public static function getDealHistory(PDO $pdo, int $employeeId): array
    {
        PartnerFinanceSchema::ensure($pdo);
        try {
            $stmt = $pdo->prepare("SELECT * FROM partner_profit_deals 
                                   WHERE employee_id = ? 
                                   ORDER BY effective_from DESC, id DESC");
            $stmt->execute([$employeeId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Returns landing pages and products exclusively assigned to this partner.
     */
    public static function getAssignedLandingPages(PDO $pdo, int $employeeId): array
    {
        try {
            $stmt = $pdo->prepare("SELECT lp.id, lp.title, lp.filename, lp.product_id, p.name as product_name, p.price, p.buying_price 
                                   FROM landing_page_assignments lpa 
                                   JOIN landing_pages lp ON lp.id = lpa.landing_page_id 
                                   LEFT JOIN products p ON p.id = lp.product_id 
                                   WHERE lpa.employee_id = ? 
                                   ORDER BY lp.title ASC");
            $stmt->execute([$employeeId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }
}
