<?php
declare(strict_types=1);

/**
 * Trash Purge Engine
 * Executes single item permanent removal and batch cleanup of expired trash items.
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 *
 * @version 2.0.0
 */
class TrashPurgeService
{
    public static function purge(PDO $pdo, string $entity, int $id, string $pin): bool
    {
        TrashService::verifyPin($pdo, $pin);
        if ($entity === 'order') {
            $pdo->prepare("DELETE FROM `order_items` WHERE `order_id` = ?")->execute([$id]);
            return $pdo->prepare("DELETE FROM `orders` WHERE `id` = ?")->execute([$id]);
        }
        return ($entity === 'product') ? $pdo->prepare("DELETE FROM `products` WHERE `id` = ?")->execute([$id]) : false;
    }

    public static function purgeExpired(PDO $pdo, string $pin, int $days = 30, ?int $tenantId = null): int
    {
        TrashService::verifyPin($pdo, $pin);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) $tenantId = baby_katha_current_tenant_id();
        $tenantId = ($tenantId !== null && $tenantId > 0) ? $tenantId : null;
        $threshold = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $purged = 0;

        $orderSql = "SELECT id FROM `orders` WHERE `deleted_at` IS NOT NULL AND `deleted_at` < ?";
        $orderParams = [$threshold];
        if ($tenantId !== null) { $orderSql .= " AND `tenant_id` = ?"; $orderParams[] = $tenantId; }
        $stmt = $pdo->prepare($orderSql);
        $stmt->execute($orderParams);
        $orderIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($orderIds as $oid) {
            $pdo->prepare("DELETE FROM `order_items` WHERE `order_id` = ?")->execute([$oid]);
            $pdo->prepare("DELETE FROM `orders` WHERE `id` = ?")->execute([$oid]);
            $purged++;
        }

        $prodSql = "DELETE FROM `products` WHERE `deleted_at` IS NOT NULL AND `deleted_at` < ?";
        $prodParams = [$threshold];
        if ($tenantId !== null) { $prodSql .= " AND `tenant_id` = ?"; $prodParams[] = $tenantId; }
        $stmtP = $pdo->prepare($prodSql);
        $stmtP->execute($prodParams);
        $purged += $stmtP->rowCount();

        return $purged;
    }
}
