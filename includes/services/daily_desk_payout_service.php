<?php
declare(strict_types=1);

/**
 * Sector 4: Employee Daily Desk - Live Payout Ledger Engine
 * Queries payout transaction history and logs approved bonus/commissions.
 * Strictly < 40 lines (Rule 3 compliant).
 */

class DailyDeskPayoutService
{
    public static function getPayoutLedger(PDO $pdo, int $tenantId = 1, ?int $employeeId = null): array
    {
        DailyDeskService::ensureSchema($pdo);
        $tCond = DailyDeskService::getTenantClause('', $tenantId);
        $empClause = ($employeeId !== null && $employeeId > 0) ? " AND employee_id = " . (int)$employeeId : "";
        try {
            $stmt = $pdo->query("SELECT * FROM employee_payout_ledger WHERE {$tCond} {$empClause} ORDER BY id DESC LIMIT 100");
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) { return []; }
    }

    public static function addPayout(PDO $pdo, int $tenantId, int $employeeId, string $employeeName, float $amount, string $note, string $actorName): bool
    {
        DailyDeskService::ensureSchema($pdo);
        if ($employeeId <= 0 || $amount <= 0) return false;
        return $pdo->prepare("INSERT INTO employee_payout_ledger (tenant_id, employee_id, employee_name, type, amount, status, note, approved_at, approved_by) VALUES (?, ?, ?, 'bonus', ?, 'approved', ?, NOW(), ?)")
            ->execute([$tenantId, $employeeId, $employeeName, $amount, $note, $actorName]);
    }
}
