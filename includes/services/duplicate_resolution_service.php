<?php
declare(strict_types=1);

/**
 * Duplicate Order Resolution Service
 * Handles cancellation, merging items, soft deletion, employee reassignment, and dismissing warnings.
 * FAANG Modular Rule 3 Compliant (< 180 lines).
 *
 * @version 2.5.0
 */

require_once __DIR__ . '/duplicate_schema.php';

class DuplicateResolutionService
{
    private static function tenantClause(?int $tenantId, array &$params, string $prefix = ''): string
    {
        $tId = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : 'tenant_id';
        if ($tId !== 1) {
            $params['tenant_id'] = $tId;
            return "{$col} = :tenant_id";
        }
        return "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)";
    }

    public static function cancel_duplicate(PDO $pdo, int $dupId, string $primaryOrderNo, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $params = [
                'note' => "\n[ডুপ্লিকেট বাতিল] অর্ডারটি #{$primaryOrderNo}-এর ডুপ্লিকেট হিসেবে অ্যাডমিন বাতিল করেছেন।",
                'id'   => $dupId
            ];
            $tCond = self::tenantClause($tenantId, $params);
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled', is_duplicate = 0, duplicate_reviewed_at = NOW(), shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND {$tCond}");
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function merge_to_primary(PDO $pdo, int $dupId, int $priId, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $pdo->beginTransaction();
            $dParams = ['id' => $dupId];
            $dup = $pdo->prepare("SELECT order_number, total_amount, tenant_id FROM orders WHERE id = :id AND " . self::tenantClause($tenantId, $dParams));
            $dup->execute($dParams);
            $dupRow = $dup->fetch(PDO::FETCH_ASSOC);

            $pParams = ['id' => $priId];
            $pri = $pdo->prepare("SELECT order_number, total_amount, tenant_id FROM orders WHERE id = :id AND " . self::tenantClause($tenantId, $pParams));
            $pri->execute($pParams);
            $priRow = $pri->fetch(PDO::FETCH_ASSOC);

            if (!$dupRow || !$priRow) {
                $pdo->rollBack();
                return false;
            }

            $pdo->prepare("UPDATE order_items SET order_id = :pri_id WHERE order_id = :dup_id")->execute(['pri_id' => $priId, 'dup_id' => $dupId]);

            $newTotal = ((float)$priRow['total_amount']) + ((float)$dupRow['total_amount']);
            $upPriParams = ['amt' => number_format($newTotal, 2, '.', ''), 'note' => "\n[মার্জ সফল] অর্ডার #{$dupRow['order_number']} থেকে আইটেম মার্জ করা হয়েছে।", 'id' => $priId];
            $pdo->prepare("UPDATE orders SET total_amount = :amt, shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND " . self::tenantClause($tenantId, $upPriParams))->execute($upPriParams);

            $upDupParams = ['note' => "\n[মার্জড ও বাতিল] সম্পূর্ণ অর্ডারটি #{$priRow['order_number']}-তে মার্জ করা হয়েছে।", 'id' => $dupId];
            $pdo->prepare("UPDATE orders SET status = 'Cancelled', is_duplicate = 0, duplicate_reviewed_at = NOW(), shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND " . self::tenantClause($tenantId, $upDupParams))->execute($upDupParams);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return false;
        }
    }

    public static function dismiss_warning(PDO $pdo, int $dupId, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $params = ['id' => $dupId];
            $stmt = $pdo->prepare("UPDATE orders SET is_duplicate = 0, duplicate_reviewed_at = NOW() WHERE id = :id AND " . self::tenantClause($tenantId, $params));
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function delete_primary_and_keep_duplicate(PDO $pdo, int $priId, int $dupId, ?int $assignEmpId = null, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $pdo->beginTransaction();

            // 1. Soft-delete old primary order
            $pParams = ['id' => $priId];
            $tCondP = self::tenantClause($tenantId, $pParams);
            $stmtP = $pdo->prepare("UPDATE orders SET deleted_at = NOW() WHERE id = :id AND {$tCondP}");
            $stmtP->execute($pParams);

            // 2. Unflag duplicate order so it remains as single active valid order
            $dParams = [
                'note' => "\n[পূর্ববর্তী বাতিল] আগের অর্ডার #{$priId} ডিলিট করা হয়েছে। এই অর্ডারটি একক ও সক্রিয় রাখা হলো।",
                'id' => $dupId
            ];
            $tCondD = self::tenantClause($tenantId, $dParams);
            $stmtD = $pdo->prepare("UPDATE orders SET is_duplicate = 0, duplicate_of_id = NULL, duplicate_reviewed_at = NOW(), notes = CONCAT(COALESCE(notes, ''), :note) WHERE id = :id AND {$tCondD}");
            $stmtD->execute($dParams);

            // 3. Assign employee if provided
            if ($assignEmpId !== null && $assignEmpId > 0) {
                self::assign_order_employee($pdo, $dupId, $assignEmpId, $tenantId);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return false;
        }
    }

    public static function delete_duplicate(PDO $pdo, int $dupId, ?int $assignEmpId = null, ?int $tenantId = null, ?int $priId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $pdo->beginTransaction();

            // 1. Soft-delete duplicate order
            $dParams = ['id' => $dupId];
            $tCondD = self::tenantClause($tenantId, $dParams);
            $stmtD = $pdo->prepare("UPDATE orders SET deleted_at = NOW(), is_duplicate = 0, duplicate_reviewed_at = NOW() WHERE id = :id AND {$tCondD}");
            $stmtD->execute($dParams);

            // 2. Assign employee to primary order if provided
            if ($priId !== null && $priId > 0 && $assignEmpId !== null && $assignEmpId > 0) {
                self::assign_order_employee($pdo, $priId, $assignEmpId, $tenantId);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return false;
        }
    }

    public static function assign_order_employee(PDO $pdo, int $orderId, int $employeeId, ?int $tenantId = null): bool
    {
        if ($orderId <= 0 || $employeeId <= 0) return false;
        try {
            $assignmentService = dirname(__DIR__, 2) . '/admin/includes/services/orders/order_assignment_service.php';
            if (file_exists($assignmentService)) {
                require_once $assignmentService;
                $tId = $tenantId ?? 1;
                OrderAssignmentService::assignEmployeesToOrder($pdo, $orderId, [$employeeId], $tId);
            } else {
                $upd = $pdo->prepare("UPDATE orders SET assigned_employee_id = ? WHERE id = ?");
                $upd->execute([$employeeId, $orderId]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
