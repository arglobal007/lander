<?php
declare(strict_types=1);

/**
 * Employee -> Branch -> Courier Store Lock Helper
 * Enforces strict multi-tenant & branch isolation on order creation/import
 * so branch-bound employees can never leak orders into HQ/Jashore or wrong stores.
 */
final class EmployeeBranchLockHelper
{
    /**
     * Resolve and lock tenant-scoped branch_id, branch_code, and courier_store_id.
     *
     * @return array{ok:bool,error?:string,branch_id:?int,branch_code:?string,courier_store_id:?int,locked_by_employee:bool}
     */
    public static function resolveAndLock(
        PDO $pdo,
        int $tenantId,
        ?int $employeeId,
        ?int $requestedBranchId = null,
        ?int $requestedStoreId = null
    ): array {
        $tCond = ($tenantId > 1)
            ? 'tenant_id = ' . (int)$tenantId
            : '(tenant_id = 1 OR tenant_id = 0 OR tenant_id IS NULL)';

        $empRow = null;
        if ($employeeId !== null && $employeeId > 0) {
            $st = $pdo->prepare(
                'SELECT id, tenant_id, branch_id, pathao_store_id, is_partner, parent_employee_id, role_key, role_id '
                . 'FROM employees WHERE id = ? LIMIT 1'
            );
            $st->execute([$employeeId]);
            $empRow = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($empRow && (int)($empRow['tenant_id'] ?? 0) > 0 && (int)$empRow['tenant_id'] !== $tenantId) {
                return [
                    'ok' => false,
                    'error' => "Cross-tenant mismatch: Employee #{$employeeId} belongs to tenant #{$empRow['tenant_id']}, not #{$tenantId}.",
                    'branch_id' => null,
                    'branch_code' => null,
                    'courier_store_id' => null,
                    'locked_by_employee' => false,
                ];
            }
        }

        $empBranch = $empRow ? self::resolveEmployeeBranch($pdo, $empRow, $tCond) : null;
        if ($empBranch !== null) {
            $bId = (int)$empBranch['id'];
            $bCode = (string)($empBranch['branch_code'] ?? '');
            $storeId = !empty($empBranch['pathao_store_id'])
                ? (int)$empBranch['pathao_store_id']
                : ($requestedStoreId ?: null);
            return [
                'ok' => true,
                'branch_id' => $bId,
                'branch_code' => $bCode,
                'courier_store_id' => $storeId,
                'locked_by_employee' => true,
            ];
        }

        $branchRow = null;
        if ($requestedBranchId !== null && $requestedBranchId > 0) {
            $bStmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE id = ? AND {$tCond} LIMIT 1");
            $bStmt->execute([$requestedBranchId]);
            $branchRow = $bStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if ($branchRow === null) {
            require_once __DIR__ . '/../services/branch_service.php';
            $branchRow = BranchService::getDefaultBranch($pdo, $tenantId) ?: null;
        }

        $bId = $branchRow ? (int)$branchRow['id'] : null;
        $bCode = $branchRow ? (string)($branchRow['branch_code'] ?? '') : null;
        $storeId = ($branchRow && !empty($branchRow['pathao_store_id']))
            ? (int)$branchRow['pathao_store_id']
            : ($requestedStoreId ?: null);

        return [
            'ok' => true,
            'branch_id' => $bId,
            'branch_code' => $bCode,
            'courier_store_id' => $storeId,
            'locked_by_employee' => false,
        ];
    }

    private static function resolveEmployeeBranch(PDO $pdo, array $emp, string $tCond): ?array
    {
        $rk = strtolower(trim((string)($emp['role_key'] ?? '')));
        $rid = (int)($emp['role_id'] ?? 0);
        if ($rid === 99 || in_array($rk, ['owner', 'business_owner', 'super_admin'], true)) {
            return null;
        }

        $empId = (int)($emp['id'] ?? 0);
        $parentId = (int)($emp['parent_employee_id'] ?? 0);
        $partnerId = !empty($emp['is_partner']) ? $empId : $parentId;

        $candidateBranchId = (int)($emp['branch_id'] ?? 0);
        if ($candidateBranchId <= 0 && $parentId > 0) {
            $pStmt = $pdo->prepare('SELECT branch_id, pathao_store_id FROM employees WHERE id = ? LIMIT 1');
            $pStmt->execute([$parentId]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $candidateBranchId = (int)($pRow['branch_id'] ?? 0);
            if (empty($emp['pathao_store_id']) && !empty($pRow['pathao_store_id'])) {
                $emp['pathao_store_id'] = $pRow['pathao_store_id'];
            }
        }

        if ($candidateBranchId > 0) {
            $bStmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE id = ? AND {$tCond} LIMIT 1");
            $bStmt->execute([$candidateBranchId]);
            $row = $bStmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;
        }

        if ($partnerId > 0) {
            $bStmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE partner_employee_id = ? AND {$tCond} ORDER BY id ASC LIMIT 1");
            $bStmt->execute([$partnerId]);
            $row = $bStmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;
        }

        $storeId = (int)($emp['pathao_store_id'] ?? 0);
        if ($storeId > 0) {
            $bStmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE pathao_store_id = ? AND {$tCond} ORDER BY id ASC LIMIT 1");
            $bStmt->execute([$storeId]);
            $row = $bStmt->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;
        }

        return null;
    }
}
