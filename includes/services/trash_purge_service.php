<?php
declare(strict_types=1);

/**
 * Trash Purge Engine
 * Executes single item permanent removal, bulk purges, and batch cleanup of expired trash items.
 * Zero-PIN Admin Architecture: Full authorization granted directly to logged-in admin.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 *
 * @version 3.0.0
 */
class TrashPurgeService
{
    public static function purge(PDO $pdo, string $entity, int $id, string $pin = ''): bool
    {
        if ($entity === 'order') {
            $pdo->prepare("DELETE FROM `order_items` WHERE `order_id` = ?")->execute([$id]);
            return $pdo->prepare("DELETE FROM `orders` WHERE `id` = ?")->execute([$id]);
        }
        return ($entity === 'product') ? $pdo->prepare("DELETE FROM `products` WHERE `id` = ?")->execute([$id]) : false;
    }

    public static function purgeBulk(PDO $pdo, array $items, ?int $tenantId = null): int
    {
        $purged = 0;
        foreach ($items as $item) {
            $parts = is_string($item) ? explode(':', $item, 2) : [];
            $entity = $parts[0] ?? ($item['entity'] ?? '');
            $id = (int)($parts[1] ?? ($item['id'] ?? 0));
            if ($id <= 0 || !in_array($entity, ['order', 'product'], true)) continue;

            if (self::purge($pdo, $entity, $id)) {
                $purged++;
            }
        }
        return $purged;
    }

    public static function restoreBulk(PDO $pdo, array $items, ?int $tenantId = null): int
    {
        $restored = 0;
        foreach ($items as $item) {
            $parts = is_string($item) ? explode(':', $item, 2) : [];
            $entity = $parts[0] ?? ($item['entity'] ?? '');
            $id = (int)($parts[1] ?? ($item['id'] ?? 0));
            if ($id <= 0) continue;

            if (TrashService::restore($pdo, $entity, $id)) {
                $restored++;
            }
        }
        return $restored;
    }

    public static function purgeExpired(PDO $pdo, string $pin = '', int $days = 30, ?int $tenantId = null): int
    {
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
