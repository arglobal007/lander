<?php
declare(strict_types=1);

/**
 * Enterprise Branch Expense & Payroll Service
 * Tracks staff salaries, MB/data allowances, and local branch overheads deducted from partner profits.
 * Strictly < 210 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/franchise_branch_schema.php';

class BranchExpenseService
{
    public static function ensureSchema(PDO $pdo): void
    {
        FranchiseBranchSchema::ensure($pdo);
    }

    public static function logExpense(PDO $pdo, int $partnerEmployeeId, array $data): array
    {
        self::ensureSchema($pdo);
        $amount       = max(0.0, (float)($data['amount'] ?? 0.0));
        $category     = trim((string)($data['category'] ?? 'misc'));
        $expenseDate  = trim((string)($data['expense_date'] ?? date('Y-m-d')));
        $recipientId  = !empty($data['recipient_employee_id']) ? (int)$data['recipient_employee_id'] : null;
        $paymentMethod= trim((string)($data['payment_method'] ?? 'cash'));
        $notes        = trim((string)($data['notes'] ?? ''));
        $receiptUrl   = trim((string)($data['receipt_url'] ?? ''));
        $branchId     = !empty($data['branch_id']) ? (int)$data['branch_id'] : null;
        $tenantId     = !empty($data['tenant_id']) ? (int)$data['tenant_id'] : 1;

        if ($amount <= 0.0) {
            return ['success' => false, 'message' => 'খরচের পরিমাণ শূন্যের বেশি হতে হবে।'];
        }

        // Allowed categories
        $validCats = ['salary', 'mb_bill', 'tea_snacks', 'packaging', 'transport', 'misc'];
        if (!in_array($category, $validCats, true)) {
            $category = 'misc';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO `branch_expenses` 
                (tenant_id, branch_id, partner_employee_id, recipient_employee_id, category, amount, expense_date, payment_method, notes, receipt_url, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Partner')");
            $stmt->execute([
                $tenantId, $branchId, $partnerEmployeeId, $recipientId, $category, $amount, $expenseDate, $paymentMethod, $notes, $receiptUrl
            ]);
            $newId = (int)$pdo->lastInsertId();

            return [
                'success' => true,
                'id'      => $newId,
                'message' => '✓ ব্রাঞ্চের খরচ সফলভাবে যুক্ত হয়েছে এবং পার্টনার লাভ থেকে সমন্বিত হবে!'
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function getMonthlyExpenseSummary(PDO $pdo, int $partnerEmployeeId, ?string $month = null): array
    {
        self::ensureSchema($pdo);
        $month = $month ?: date('Y-m');
        $start = $month . '-01';
        $end   = date('Y-m-t', strtotime($start));

        try {
            $stmt = $pdo->prepare("SELECT 
                category,
                COUNT(*) as count,
                SUM(amount) as total_amount
            FROM `branch_expenses`
            WHERE partner_employee_id = ? AND expense_date BETWEEN ? AND ?
            GROUP BY category");
            $stmt->execute([$partnerEmployeeId, $start, $end]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $summary = [
                'month'          => $month,
                'salary'         => 0.0,
                'mb_bill'        => 0.0,
                'tea_snacks'     => 0.0,
                'packaging'      => 0.0,
                'transport'      => 0.0,
                'misc'           => 0.0,
                'total_expenses' => 0.0,
            ];

            foreach ($rows as $r) {
                $cat = (string)$r['category'];
                $amt = (float)$r['total_amount'];
                if (isset($summary[$cat])) {
                    $summary[$cat] = $amt;
                }
                $summary['total_expenses'] += $amt;
            }

            return $summary;
        } catch (Throwable) {
            return [
                'month'          => $month,
                'salary'         => 0.0,
                'mb_bill'        => 0.0,
                'tea_snacks'     => 0.0,
                'packaging'      => 0.0,
                'transport'      => 0.0,
                'misc'           => 0.0,
                'total_expenses' => 0.0,
            ];
        }
    }

    public static function getRecentExpenses(PDO $pdo, int $partnerEmployeeId, ?string $startDate = null, ?string $endDate = null, int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $startDate = $startDate ?: date('Y-m-01');
        $endDate   = $endDate ?: date('Y-m-d');

        try {
            $stmt = $pdo->prepare("SELECT be.*, e.name as recipient_name, e.phone as recipient_phone 
                                   FROM `branch_expenses` be
                                   LEFT JOIN `employees` e ON e.id = be.recipient_employee_id
                                   WHERE be.partner_employee_id = ? AND be.expense_date BETWEEN ? AND ?
                                   ORDER BY be.expense_date DESC, be.id DESC
                                   LIMIT ?");
            $stmt->bindValue(1, $partnerEmployeeId, PDO::PARAM_INT);
            $stmt->bindValue(2, $startDate, PDO::PARAM_STR);
            $stmt->bindValue(3, $endDate, PDO::PARAM_STR);
            $stmt->bindValue(4, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function deleteExpense(PDO $pdo, int $partnerEmployeeId, int $expenseId): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("DELETE FROM `branch_expenses` WHERE id = ? AND partner_employee_id = ?");
            return $stmt->execute([$expenseId, $partnerEmployeeId]);
        } catch (Throwable) {
            return false;
        }
    }
}
