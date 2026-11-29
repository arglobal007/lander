<?php
declare(strict_types=1);

/**
 * Enterprise Branch Dedicated Courier Store Router
 * Dynamically resolves and governs dedicated Pathao/Steadfast stores for franchise partners.
 * Strictly < 190 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/franchise_branch_schema.php';

class BranchCourierService
{
    public static function ensureSchema(PDO $pdo): void
    {
        FranchiseBranchSchema::ensure($pdo);
    }

    public static function getPartnerStoreDetails(PDO $pdo, int $partnerEmployeeId): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT 
            e.id as partner_id,
            e.name as partner_name,
            e.pathao_store_id as emp_store_id,
            b.id as branch_id,
            b.branch_code,
            b.branch_name,
            b.pathao_store_id as branch_store_id,
            b.address,
            b.city_id,
            b.zone_id,
            b.hub_id,
            b.steadfast_address
        FROM `employees` e
        LEFT JOIN `business_branches` b ON b.id = e.branch_id OR b.partner_employee_id = e.id
        WHERE e.id = ? LIMIT 1");
        $stmt->execute([$partnerEmployeeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return [
                'has_store'       => false,
                'pathao_store_id' => 0,
                'branch_name'     => 'Unassigned Hub',
                'address'         => 'N/A',
            ];
        }

        $activeStoreId = (int)($row['emp_store_id'] ?: ($row['branch_store_id'] ?: 0));

        return [
            'has_store'         => $activeStoreId > 0,
            'partner_id'        => (int)$row['partner_id'],
            'partner_name'      => (string)$row['partner_name'],
            'branch_id'         => (int)($row['branch_id'] ?? 0),
            'branch_code'       => (string)($row['branch_code'] ?? 'main'),
            'branch_name'       => (string)($row['branch_name'] ?? 'Main Hub'),
            'pathao_store_id'   => $activeStoreId,
            'address'           => (string)($row['address'] ?? 'Central Warehouse'),
            'city_id'           => (int)($row['city_id'] ?? 1),
            'zone_id'           => (int)($row['zone_id'] ?? 1),
            'hub_id'            => (int)($row['hub_id'] ?? 2),
            'steadfast_address' => (string)($row['steadfast_address'] ?? ''),
        ];
    }

    public static function resolveStoreForOrder(PDO $pdo, array $order): int
    {
        self::ensureSchema($pdo);
        // Explicit order courier store id
        if (!empty($order['courier_store_id'])) {
            return (int)$order['courier_store_id'];
        }

        // Branch ID mapping
        if (!empty($order['branch_id'])) {
            $stmt = $pdo->prepare("SELECT pathao_store_id FROM `business_branches` WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$order['branch_id']]);
            $store = $stmt->fetchColumn();
            if ($store) return (int)$store;
        }

        // Employee / Sub-Staff mapping
        if (!empty($order['assigned_employee_id'])) {
            $stmt = $pdo->prepare("SELECT COALESCE(e.pathao_store_id, pe.pathao_store_id, b.pathao_store_id, pb.pathao_store_id) as store_id 
                                   FROM `employees` e 
                                   LEFT JOIN `employees` pe ON pe.id = e.parent_employee_id
                                   LEFT JOIN `business_branches` b ON b.id = e.branch_id 
                                   LEFT JOIN `business_branches` pb ON pb.id = pe.branch_id
                                   WHERE e.id = ? LIMIT 1");
            $stmt->execute([(int)$order['assigned_employee_id']]);
            $store = $stmt->fetchColumn();
            if ($store) return (int)$store;
        }

        return 0;
    }

    public static function assignPartnerCourierStore(PDO $pdo, int $partnerEmployeeId, int $pathaoStoreId, ?int $branchId = null): bool
    {
        self::ensureSchema($pdo);
        $updEmp = $pdo->prepare("UPDATE `employees` SET pathao_store_id = ? WHERE id = ?");
        $ok1 = $updEmp->execute([$pathaoStoreId, $partnerEmployeeId]);

        if ($branchId && $branchId > 0) {
            $updBr = $pdo->prepare("UPDATE `business_branches` SET pathao_store_id = ?, partner_employee_id = ? WHERE id = ?");
            $updBr->execute([$pathaoStoreId, $partnerEmployeeId, $branchId]);
        }
        return $ok1;
    }

    public static function dispatchOrder(PDO $pdo, int $orderId, array $options = []): array
    {
        require_once __DIR__ . '/courier_dispatch_service.php';
        $provider = strtolower(trim((string)($options['courier_provider'] ?? 'pathao')));
        $storeId = (int)($options['store_id'] ?? 0);
        $partnerId = (int)($options['partner_id'] ?? 0);

        $actorName = 'Partner #' . ($partnerId > 0 ? $partnerId : 'Desk');
        $extra = [
            'store_id' => $storeId,
            'item_description' => (string)($options['item_description'] ?? ''),
        ];

        return CourierDispatchService::pushOrderToCourier($pdo, $orderId, $provider, $extra, $actorName);
    }
}
