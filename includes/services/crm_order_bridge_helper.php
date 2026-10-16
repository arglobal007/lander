<?php
declare(strict_types=1);

/**
 * CRM Order Bridge Helper
 * Handles tenant scoping, catalog resolution, note persistence, and schema integrity for CRM conversions.
 * Extracted from crm_order_bridge_service.php (Global Rule 3: < 80 lines).
 */
class CrmOrderBridgeHelper
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) {
            return $tenantId;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tenantId = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function resolveProductId(PDO $pdo, int $tenantId, int $productId, string $productName): int
    {
        if ($productId > 0) {
            return $productId;
        }
        try {
            $tProdSql = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :tid";
            $pStmt = $pdo->prepare("SELECT id FROM `products` WHERE {$tProdSql} AND `name` LIKE :pname AND deleted_at IS NULL LIMIT 1");
            $pParams = [':pname' => '%' . $productName . '%'];
            if ($tenantId !== 1) $pParams[':tid'] = $tenantId;
            $pStmt->execute($pParams);
            $foundPid = (int)$pStmt->fetchColumn();

            if ($foundPid <= 0) {
                $fStmt = $pdo->prepare("SELECT id FROM `products` WHERE {$tProdSql} AND deleted_at IS NULL LIMIT 1");
                $fParams = [];
                if ($tenantId !== 1) $fParams[':tid'] = $tenantId;
                $fStmt->execute($fParams);
                $foundPid = (int)$fStmt->fetchColumn();
            }
            return $foundPid;
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function insertOrderNote(PDO $pdo, int $orderId, int $leadId, float $totalAmount, string $staffName): void
    {
        try {
            $noteText = "[CRM Lead Conversion] লিড #{$leadId} থেকে সফলভাবে অর্ডার তৈরি হয়েছে। মোট বিল: ৳{$totalAmount}। কর্মকর্তা: {$staffName}";
            try {
                $pdo->prepare("INSERT INTO `order_notes` (`order_id`, `admin_id`, `note`, `created_at`) VALUES (?, 1, ?, NOW())")->execute([$orderId, $noteText]);
            } catch (Throwable $ne2) {
                $pdo->prepare("INSERT INTO `order_notes` (`order_id`, `note`) VALUES (?, ?)")->execute([$orderId, $noteText]);
            }
        } catch (Throwable $ne) {}
    }

    public static function ensureColumns(PDO $pdo): void
    {
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `crm_leads` LIKE 'order_id'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE `crm_leads` ADD COLUMN `order_id` INT UNSIGNED NULL AFTER `stage`, ADD COLUMN `order_number` VARCHAR(64) NULL AFTER `order_id`, ADD COLUMN `assigned_employee_id` INT UNSIGNED NULL AFTER `order_number`, ADD INDEX `idx_crm_order` (`order_id`)");
            }
        } catch (Throwable $e) {
            error_log("[CrmOrderBridgeService] ensureColumns warning: " . $e->getMessage());
        }
    }
}
