<?php
declare(strict_types=1);

/**
 * Trash & Recovery Service
 * FAANG-grade data protection, soft-delete management, and bulk recovery/purge engine.
 * Full Admin Authority: No secondary PIN roadblock required.
 * 
 * @version 3.0.0 (SemVer 2.0.0)
 * Strict line limit: < 200 lines (Global Rule 3 compliant)
 */
require_once __DIR__ . '/trash_pin_service.php';
require_once __DIR__ . '/trash_purge_service.php';

class TrashService
{
    private static bool $bootstrapped = false;
    private static ?bool $hasDeletedAt = null;

    public static function hasDeletedAtColumn(PDO $pdo): bool
    {
        if (self::$hasDeletedAt !== null) return self::$hasDeletedAt;
        self::ensureSchema($pdo);
        self::$hasDeletedAt = baby_katha_table_has_column($pdo, 'orders', 'deleted_at');
        return self::$hasDeletedAt;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;

        try {
            if (!baby_katha_table_has_column($pdo, 'orders', 'deleted_at')) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL");
                try { $pdo->exec("ALTER TABLE `orders` ADD INDEX `idx_orders_deleted_at` (`deleted_at`)"); } catch (Throwable $e) {}
            }
            self::$hasDeletedAt = true;
        } catch (Throwable $e) { error_log('[TrashService::ensureSchema] ' . $e->getMessage()); }
    }

    public static function verifyPin(PDO $pdo, string $pin = ''): bool
    {
        return TrashPinService::verifyPin($pdo, $pin);
    }

    public static function updatePin(PDO $pdo, string $newPin, string $currentPin = ''): bool
    {
        return TrashPinService::updatePin($pdo, $newPin, $currentPin);
    }

    public static function getCounts(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) $tenantId = baby_katha_current_tenant_id();
        $tenantId = ($tenantId !== null && $tenantId > 0) ? $tenantId : null;
        $orderCount = 0; $prodCount = 0;

        try {
            $tClause = $tenantId !== null ? " AND `tenant_id` = " . (int)$tenantId : "";
            $q1 = $pdo->query("SELECT COUNT(*) FROM `orders` WHERE `deleted_at` IS NOT NULL{$tClause}");
            if ($q1) $orderCount = (int)$q1->fetchColumn();
            $q2 = $pdo->query("SELECT COUNT(*) FROM `products` WHERE `deleted_at` IS NOT NULL{$tClause}");
            if ($q2) $prodCount = (int)$q2->fetchColumn();
        } catch (Throwable $e) { error_log('[TrashService::getCounts] ' . $e->getMessage()); }

        return ['orders' => $orderCount, 'products' => $prodCount, 'total' => $orderCount + $prodCount];
    }

    public static function getTrashItems(PDO $pdo, string $entity = 'all', string $search = '', int $limit = 50, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) $tenantId = baby_katha_current_tenant_id();
        $tenantId = ($tenantId !== null && $tenantId > 0) ? $tenantId : null;
        $items = [];

        if ($entity === 'all' || $entity === 'order') {
            $sql = "SELECT id, order_number, customer_name, customer_phone, total_amount, deleted_at, 'order' AS entity_type FROM `orders` WHERE `deleted_at` IS NOT NULL";
            $params = [];
            if ($tenantId !== null) { $sql .= " AND `tenant_id` = ?"; $params[] = $tenantId; }
            if ($search !== '') {
                $sql .= " AND (order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)";
                $q = "%$search%"; $params = array_merge($params, [$q, $q, $q]);
            }
            $sql .= " ORDER BY deleted_at DESC LIMIT " . (int)$limit;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $items[] = [
                    'id' => (int)$row['id'], 'entity' => 'order', 'title' => 'অর্ডার #' . $row['order_number'],
                    'subtitle' => $row['customer_name'] . ' (' . ($row['customer_phone'] ?? 'N/A') . ')',
                    'amount' => (float)$row['total_amount'], 'deleted_at' => $row['deleted_at'],
                    'days_remaining' => max(0, 30 - (int)floor((time() - strtotime($row['deleted_at'])) / 86400))
                ];
            }
        }

        if ($entity === 'all' || $entity === 'product') {
            $sql = "SELECT id, name, price, deleted_at, 'product' AS entity_type FROM `products` WHERE `deleted_at` IS NOT NULL";
            $params = [];
            if ($tenantId !== null) { $sql .= " AND `tenant_id` = ?"; $params[] = $tenantId; }
            if ($search !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$search%"; }
            $sql .= " ORDER BY deleted_at DESC LIMIT " . (int)$limit;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $items[] = [
                    'id' => (int)$row['id'], 'entity' => 'product', 'title' => $row['name'],
                    'subtitle' => 'মূল্য: ৳' . number_format((float)$row['price'], 2), 'amount' => (float)$row['price'],
                    'deleted_at' => $row['deleted_at'],
                    'days_remaining' => max(0, 30 - (int)floor((time() - strtotime($row['deleted_at'])) / 86400))
                ];
            }
        }

        usort($items, static fn($a, $b) => strcmp($b['deleted_at'], $a['deleted_at']));
        return array_slice($items, 0, $limit);
    }

    public static function restore(PDO $pdo, string $entity, int $id): bool
    {
        self::ensureSchema($pdo);
        $tbl = ($entity === 'order') ? 'orders' : (($entity === 'product') ? 'products' : null);
        return $tbl ? $pdo->prepare("UPDATE `{$tbl}` SET `deleted_at` = NULL WHERE `id` = ?")->execute([$id]) : false;
    }

    public static function restoreBulk(PDO $pdo, array $items, ?int $tenantId = null): int
    {
        return TrashPurgeService::restoreBulk($pdo, $items, $tenantId);
    }

    public static function purge(PDO $pdo, string $entity, int $id, string $pin = ''): bool
    {
        return TrashPurgeService::purge($pdo, $entity, $id, $pin);
    }

    public static function purgeBulk(PDO $pdo, array $items, ?int $tenantId = null): int
    {
        return TrashPurgeService::purgeBulk($pdo, $items, $tenantId);
    }

    public static function purgeExpired(PDO $pdo, string $pin = '', int $days = 30, ?int $tenantId = null): int
    {
        return TrashPurgeService::purgeExpired($pdo, $pin, $days, $tenantId);
    }
}
