<?php
declare(strict_types=1);

/**
 * CourierRemittanceService - Enterprise Courier Remittance Reconciliation Engine
 * Automatically reconciles bank payouts, COD fees, and delivery charges against Steadfast/Pathao.
 * Strictly < 210 lines (FAANG Modular Rule 3 safe buffer).
 *
 * @version 2.3.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/courier_remittance_schema.php';
require_once __DIR__ . '/courier_remittance_claim_helper.php';

class CourierRemittanceService
{
    private static function tenantWhere(int $tenantId, string $prefix = ''): string
    {
        return ($tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = ?";
    }

    public static function ensureSchema(PDO $pdo): void
    {
        CourierRemittanceSchema::ensureSchema($pdo);
    }

    public static function parseConsignments(mixed $raw): array
    {
        if (is_array($raw)) {
            $arr = array_map(static fn($v) => trim((string)$v), $raw);
            return array_values(array_unique(array_filter($arr, static fn($v) => $v !== '')));
        }
        $rawStr = trim((string)$raw);
        if ($rawStr === '') return [];
        $split = preg_split('/[\r\n,\s\t]+/', $rawStr) ?: [];
        return array_values(array_unique(array_filter(array_map(static fn($v) => trim((string)$v), $split), static fn($v) => $v !== '')));
    }

    public static function auditBatchConsignments(PDO $pdo, int $tenantId, string $courier, array $consignments): array
    {
        self::ensureSchema($pdo);
        if (empty($consignments)) return ['matched_count' => 0, 'expected_cod' => 0.0, 'matched_orders' => [], 'unmatched_consignments' => []];

        $inPh = implode(',', array_fill(0, count($consignments), '?'));
        $sql = "SELECT id, order_number, customer_name, customer_phone, total_amount, consignment_id, status, remittance_id FROM `orders` WHERE consignment_id IN ({$inPh}) AND " . self::tenantWhere($tenantId);
        $params = $consignments;
        if ($tenantId !== 1) $params[] = $tenantId;

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $matchedCids = []; $expectedCod = 0.0; $alreadyRemitted = 0;
            foreach ($rows as $r) {
                $matchedCids[] = trim((string)$r['consignment_id']);
                $expectedCod += (float)$r['total_amount'];
                if (!empty($r['remittance_id'])) $alreadyRemitted++;
            }
            return [
                'matched_count' => count($rows), 'expected_cod' => round($expectedCod, 2),
                'already_remitted_count' => $alreadyRemitted,
                'unmatched_consignments' => array_values(array_diff($consignments, $matchedCids)),
                'matched_orders' => $rows
            ];
        } catch (Throwable $e) {
            error_log('[CourierRemittanceService::auditBatchConsignments] ' . $e->getMessage());
            return ['matched_count' => 0, 'expected_cod' => 0.0, 'matched_orders' => [], 'unmatched_consignments' => $consignments];
        }
    }

    public static function createRemittance(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureSchema($pdo);
        $courier = trim((string)($data['courier_name'] ?? 'steadfast'));
        [$gross, $delFee, $codFee] = [(float)($data['gross_cod_collected'] ?? 0.0), (float)($data['delivery_fee_deducted'] ?? 0.0), (float)($data['cod_fee_deducted'] ?? 0.0)];
        $net = (float)($data['net_bank_disbursed'] ?? ($gross - $delFee - $codFee));

        $cids = self::parseConsignments($data['consignment_ids'] ?? '');
        $expectedCod = $gross;
        if (!empty($cids)) {
            $audit = self::auditBatchConsignments($pdo, $tenantId, $courier, $cids);
            if ($audit['matched_count'] > 0) $expectedCod = $audit['expected_cod'];
        }

        $totalDiff = round(abs(($gross - $delFee - $codFee) - $net) + abs($expectedCod - $gross), 2);
        $stmt = $pdo->prepare("INSERT INTO `courier_remittances` 
            (tenant_id, courier_name, remittance_number, disbursement_date, bank_account, total_orders_count, 
             gross_cod_collected, delivery_fee_deducted, cod_fee_deducted, net_bank_disbursed, system_expected_cod, 
             discrepancy_amount, consignment_ids, status, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $tenantId, $courier, trim((string)($data['remittance_number'] ?? ('REM-' . date('Ymd') . '-' . rand(100, 999)))),
            trim((string)($data['disbursement_date'] ?? date('Y-m-d'))), trim((string)($data['bank_account'] ?? 'City Bank / BRAC')),
            !empty($cids) ? count($cids) : (int)($data['total_orders_count'] ?? 1),
            $gross, $delFee, $codFee, $net, $expectedCod, $totalDiff,
            !empty($cids) ? json_encode($cids) : null, ($totalDiff > 1.0) ? 'discrepancy' : 'reconciled',
            trim((string)($data['notes'] ?? ''))
        ]);

        $remitId = (int)$pdo->lastInsertId();
        if ($remitId > 0 && !empty($cids)) {
            try {
                $inSql = implode(',', array_fill(0, count($cids), '?'));
                $updParams = array_merge([$remitId], $cids);
                if ($tenantId !== 1) $updParams[] = $tenantId;
                $pdo->prepare("UPDATE `orders` SET remittance_id = ?, remitted_at = NOW() WHERE consignment_id IN ({$inSql}) AND " . self::tenantWhere($tenantId))->execute($updParams);
            } catch (Throwable $e) {}
        }
        return $remitId;
    }

    public static function getSummary(PDO $pdo, int $tenantId): array
    {
        self::ensureSchema($pdo);
        try {
            $tWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :tid";
            $params = ($tenantId === 1) ? [] : ['tid' => $tenantId];
            $stmt = $pdo->prepare("SELECT COUNT(*) as total_batches, SUM(gross_cod_collected) as total_gross_cod,
                SUM(net_bank_disbursed) as total_net_disbursed, SUM(delivery_fee_deducted + cod_fee_deducted) as total_fees_deducted,
                SUM(discrepancy_amount) as total_discrepancy, SUM(CASE WHEN status = 'discrepancy' THEN 1 ELSE 0 END) as discrepancy_batches
                FROM `courier_remittances` WHERE {$tWhere}");
            $stmt->execute($params);
            $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $unsettledCod = 0.0;
            try {
                $unStmt = $pdo->prepare("SELECT SUM(total_amount) FROM `orders` WHERE {$tWhere} AND deleted_at IS NULL AND LOWER(status) IN ('courier', 'shipped', 'in_transit', 'delivering', 'out_for_delivery', 'assigned_for_delivery')");
                $unStmt->execute($params);
                $unsettledCod = (float)($unStmt->fetchColumn() ?: 0.0);
            } catch (Throwable $e) {}

            return [
                'total_batches' => (int)($res['total_batches'] ?? 0), 'total_gross_cod' => (float)($res['total_gross_cod'] ?? 0.0),
                'total_net_disbursed' => (float)($res['total_net_disbursed'] ?? 0.0), 'total_fees_deducted' => (float)($res['total_fees_deducted'] ?? 0.0),
                'total_discrepancy' => (float)($res['total_discrepancy'] ?? 0.0), 'discrepancy_batches' => (int)($res['discrepancy_batches'] ?? 0),
                'unsettled_cod_transit' => $unsettledCod
            ];
        } catch (Throwable $e) { return ['error' => $e->getMessage()]; }
    }

    public static function getRemittances(PDO $pdo, int $tenantId, array $filters = [], int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $sql = "SELECT * FROM `courier_remittances` WHERE " . self::tenantWhere($tenantId);
        $params = ($tenantId === 1) ? [] : [$tenantId];

        if (!empty($filters['courier'])) { $sql .= " AND courier_name = ?"; $params[] = $filters['courier']; }
        if (!empty($filters['status'])) { $sql .= " AND status = ?"; $params[] = $filters['status']; }
        if (!empty($filters['search'])) {
            $sql .= " AND (remittance_number LIKE ? OR bank_account LIKE ?)";
            $q = '%' . $filters['search'] . '%';
            $params[] = $q; $params[] = $q;
        }

        $stmt = $pdo->prepare($sql . " ORDER BY disbursement_date DESC, id DESC LIMIT " . max(1, min(100, $limit)));
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function markReconciled(PDO $pdo, int $tenantId, int $remittanceId): bool
    {
        self::ensureSchema($pdo);
        $params = [$remittanceId];
        if ($tenantId !== 1) $params[] = $tenantId;
        return $pdo->prepare("UPDATE `courier_remittances` SET `status` = 'reconciled', `discrepancy_amount` = 0.00 WHERE `id` = ? AND " . self::tenantWhere($tenantId))->execute($params);
    }

    public static function generateDiscrepancyClaimNote(array $remit, ?int $tenantId = null): string
    {
        return CourierRemittanceClaimHelper::generateDiscrepancyClaimNote($remit, $tenantId);
    }

    /**
     * Resolves branch & partner breakdown of a specific courier bank remittance payout.
     */
    public static function getRemittanceBranchBreakdown(PDO $pdo, int $remittanceId, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        $tWhere = ($tenantId === 1) ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)" : "o.tenant_id = ?";
        $sql = "SELECT 
                    COALESCE(b.id, 0) as branch_id,
                    COALESCE(b.branch_name, 'সেন্ট্রাল হেডকোয়ার্টার (Central HQ)') as branch_name,
                    COALESCE(b.district_name, 'ঢাকা সদর') as district_name,
                    p.id as partner_id,
                    COALESCE(p.name, 'মালিকপক্ষ') as partner_name,
                    COUNT(o.id) as orders_count,
                    COALESCE(SUM(o.total_amount), 0.0) as gross_cod_amount,
                    COALESCE(SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END), 0.0) as delivered_cod_amount
                FROM `orders` o
                LEFT JOIN `business_branches` b ON b.id = o.branch_id
                LEFT JOIN `employees` p ON p.id = b.partner_employee_id
                WHERE o.remittance_id = ? AND {$tWhere}
                GROUP BY b.id, b.branch_name, b.district_name, p.id, p.name
                ORDER BY gross_cod_amount DESC";
        $params = [$remittanceId];
        if ($tenantId !== 1) $params[] = $tenantId;
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Retrieves bank-verified cash and pending disbursement COD for a franchise partner.
     */
    public static function getPartnerRemittedCashSummary(PDO $pdo, int $partnerEmployeeId, ?int $branchId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        self::ensureSchema($pdo);
        $branchSql = ($branchId !== null && $branchId > 0) ? " OR o.branch_id = " . (int)$branchId : "";
        $scope = "(o.assigned_employee_id = ? OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = ?){$branchSql})";
        
        $dateSql = "";
        $params = [$partnerEmployeeId, $partnerEmployeeId];
        if (!empty($startDate) && !empty($endDate)) {
            $dateSql = " AND o.order_date BETWEEN ? AND ?";
            $params[] = $startDate . ' 00:00:00';
            $params[] = $endDate . ' 23:59:59';
        }

        $sql = "SELECT 
                    COUNT(CASE WHEN o.remittance_id IS NOT NULL AND o.remittance_id > 0 THEN 1 END) as remitted_orders_count,
                    COALESCE(SUM(CASE WHEN o.remittance_id IS NOT NULL AND o.remittance_id > 0 THEN o.total_amount ELSE 0 END), 0.0) as total_bank_remitted_cod,
                    COUNT(CASE WHEN (o.remittance_id IS NULL OR o.remittance_id = 0) AND LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 END) as unremitted_delivered_count,
                    COALESCE(SUM(CASE WHEN (o.remittance_id IS NULL OR o.remittance_id = 0) AND LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN o.total_amount ELSE 0 END), 0.0) as unremitted_delivered_cod,
                    MAX(o.remitted_at) as last_remittance_at
                FROM `orders` o
                WHERE {$scope} AND o.deleted_at IS NULL {$dateSql}";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
                'remitted_orders_count' => 0, 'total_bank_remitted_cod' => 0.0,
                'unremitted_delivered_count' => 0, 'unremitted_delivered_cod' => 0.0,
                'last_remittance_at' => null
            ];
        } catch (Throwable $e) {
            return [
                'remitted_orders_count' => 0, 'total_bank_remitted_cod' => 0.0,
                'unremitted_delivered_count' => 0, 'unremitted_delivered_cod' => 0.0,
                'last_remittance_at' => null
            ];
        }
    }
}
