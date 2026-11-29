<?php
declare(strict_types=1);

/**
 * AbandonedCartService - Real-time Cart Drop-off Capture & Recovery Engine
 * Captures in-progress checkout inputs, computes recoverable revenue, and drives WhatsApp recovery.
 * Multi-Tenant Isolated & Strictly Scoped per Store.
 * 
 * Strict Line Limit: strictly < 210 lines (FAANG Modular Rule 3)
 * @version 2.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/abandoned_cart_schema.php';
require_once __DIR__ . '/abandoned_cart_pitch_builder.php';
require_once __DIR__ . '/abandoned_cart_order_converter.php';

class AbandonedCartService
{
    public static function resolveTenantId(?int $tenantId = null): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        return (int)($GLOBALS['tenant_id'] ?? $_SESSION['tenant_id'] ?? 1);
    }
    public static function getTenantClause(string $prefix, int $tenantId): string {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function ensureSchema(PDO $pdo): void
    {
        AbandonedCartSchema::ensureSchema($pdo);
    }

    public static function captureCart(PDO $pdo, array $data): array
    {
        self::ensureSchema($pdo);
        $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));
        if (strlen($phone) < 10) return ['success' => false, 'message' => 'সঠিক মোবাইল নম্বর প্রয়োজন।'];

        $tenantId = self::resolveTenantId((int)($data['tenant_id'] ?? 0));
        $tCond = self::getTenantClause('', $tenantId);

        $sessionId = trim((string)($data['session_id'] ?? session_id() ?? bin2hex(random_bytes(16))));
        $name = trim((string)($data['name'] ?? 'গ্রাহক'));
        $address = trim((string)($data['address'] ?? ''));
        $product = trim((string)($data['product_name'] ?? 'পণ্য'));
        $total = max(0.0, (float)($data['total_amount'] ?? 0.0));
        $source = trim((string)($data['source_url'] ?? $_SERVER['HTTP_REFERER'] ?? 'checkout'));

        // Check if customer already placed an order recently in THIS tenant
        try {
            $hasCustPhone = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', 'customer_phone') : false;
            $phoneCol = $hasCustPhone ? 'customer_phone' : 'phone';
            $recentOrder = $pdo->prepare("SELECT id FROM `orders` WHERE `{$phoneCol}` LIKE ? AND {$tCond} AND `order_date` >= NOW() - INTERVAL 2 HOUR LIMIT 1");
            $recentOrder->execute(["%{$phone}%"]);
            if ($recentOrder->fetchColumn()) {
                return ['success' => true, 'status' => 'already_ordered'];
            }
        } catch (Throwable $e) {}

        // Upsert by session or phone for recent unrecovered cart in THIS tenant
        $check = $pdo->prepare("SELECT id, recovery_status, customer_name, customer_address, product_name, cart_total FROM `abandoned_checkouts` 
                                WHERE (`session_id` = ? OR `customer_phone` = ?) AND {$tCond} AND `recovery_status` != 'recovered' 
                                ORDER BY id DESC LIMIT 1");
        $check->execute([$sessionId, $phone]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $finalName = ($name !== '' && $name !== 'গ্রাহক') ? $name : ($existing['customer_name'] ?? $name);
            $finalAddress = $address !== '' ? $address : ($existing['customer_address'] ?? '');
            $finalProduct = $product !== '' ? $product : ($existing['product_name'] ?? '');
            $finalTotal = $total > 0 ? $total : (float)($existing['cart_total'] ?? 0.0);

            $up = $pdo->prepare("UPDATE `abandoned_checkouts` SET 
                `customer_name` = ?,
                `customer_address` = ?,
                `product_name` = ?,
                `cart_total` = ?,
                `source_url` = ?,
                `updated_at` = NOW()
                WHERE `id` = ? AND {$tCond}");
            $up->execute([$finalName, $finalAddress, $finalProduct, $finalTotal, $source, (int)$existing['id']]);
            return ['success' => true, 'id' => (int)$existing['id'], 'action' => 'updated'];
        }

        $token = bin2hex(random_bytes(16));
        $ins = $pdo->prepare("INSERT INTO `abandoned_checkouts` 
            (`tenant_id`, `session_id`, `customer_name`, `customer_phone`, `customer_address`, `product_name`, `cart_total`, `source_url`, `recovery_token`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$tenantId, $sessionId, $name, $phone, $address, $product, $total, $source, $token]);

        return ['success' => true, 'id' => (int)$pdo->lastInsertId(), 'token' => $token, 'action' => 'created'];
    }

    public static function markAsRecovered(PDO $pdo, string $phone, int $orderId, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if ($cleanPhone === '') return false;

        $targetTenantId = self::resolveTenantId($tenantId);
        if ($tenantId === null) {
            try {
                $tStmt = $pdo->prepare('SELECT tenant_id FROM `orders` WHERE id = ? LIMIT 1');
                $tStmt->execute([$orderId]);
                $tid = (int)$tStmt->fetchColumn();
                if ($tid > 0) $targetTenantId = $tid;
            } catch (Throwable $e) {}
        }
        $tCond = self::getTenantClause('', $targetTenantId);

        $sql = "UPDATE `abandoned_checkouts` 
                SET `recovery_status` = 'recovered', `recovered_at` = NOW(), `order_id` = ? 
                WHERE `customer_phone` LIKE ? AND `recovery_status` IN ('abandoned', 'contacted') AND {$tCond}";
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([$orderId, "%{$cleanPhone}%"]);
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$targetTenantId}");
        }
        return $ok;
    }

    public static function getAbandonedCarts(PDO $pdo, string $status = 'all', string $search = '', int $limit = 50, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($activeTenantId);
        $tCond = self::getTenantClause('', $tid);

        $sql = "SELECT * FROM `abandoned_checkouts` WHERE {$tCond}";
        $params = [];

        if ($status !== 'all' && in_array($status, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) {
            $sql .= " AND `recovery_status` = ?";
            $params[] = $status;
        }

        if ($search !== '') {
            $sql .= " AND (`customer_name` LIKE ? OR `customer_phone` LIKE ? OR `product_name` LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $sql .= " ORDER BY `updated_at` DESC LIMIT " . (int)$limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function updateStatus(PDO $pdo, int $id, string $newStatus, ?int $activeTenantId = null): bool {
        self::ensureSchema($pdo); if ($id <= 0 || !in_array($newStatus, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) return false;
        $tid = self::resolveTenantId($activeTenantId); $tCond = self::getTenantClause('', $tid);
        $contactedSql = ($newStatus === 'contacted') ? ", `contacted_at` = NOW()" : ""; $recoveredSql = ($newStatus === 'recovered') ? ", `recovered_at` = NOW()" : "";
        $stmt = $pdo->prepare("UPDATE `abandoned_checkouts` SET `recovery_status` = ? {$contactedSql} {$recoveredSql} WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$newStatus, $id]);
        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$tid}");
        }
        return $ok;
    }

    public static function getMetrics(PDO $pdo, ?int $activeTenantId = null): array {
        $tid = self::resolveTenantId($activeTenantId);
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember("abandoned_metrics_t{$tid}", 30, function() use ($pdo, $tid) {
            self::ensureSchema($pdo);
            $tCond = self::getTenantClause('', $tid);
            $totalAbandoned = (int)$pdo->query("SELECT COUNT(*) FROM `abandoned_checkouts` WHERE `recovery_status` = 'abandoned' AND {$tCond}")->fetchColumn();
            $recoverableVal = (float)$pdo->query("SELECT COALESCE(SUM(cart_total), 0) FROM `abandoned_checkouts` WHERE `recovery_status` = 'abandoned' AND {$tCond}")->fetchColumn();
            $totalRecovered = (int)$pdo->query("SELECT COUNT(*) FROM `abandoned_checkouts` WHERE `recovery_status` = 'recovered' AND {$tCond}")->fetchColumn();
            $recoveredVal   = (float)$pdo->query("SELECT COALESCE(SUM(cart_total), 0) FROM `abandoned_checkouts` WHERE `recovery_status` = 'recovered' AND {$tCond}")->fetchColumn();
            $totalAll       = (int)$pdo->query("SELECT COUNT(*) FROM `abandoned_checkouts` WHERE {$tCond}")->fetchColumn();
            $conversionRate = $totalAll > 0 ? round(($totalRecovered / $totalAll) * 100, 1) : 0.0;
            return ['total_abandoned' => $totalAbandoned, 'recoverable_value' => $recoverableVal, 'total_recovered' => $totalRecovered, 'recovered_value' => $recoveredVal, 'recovery_rate' => $conversionRate, 'tenant_id' => $tid];
        });
    }

    public static function buildRecoveryPitch(array $cart): string
    {
        return AbandonedCartPitchBuilder::buildRecoveryPitch($cart);
    }

    public static function convertToOrder(PDO $pdo, int $cartId, ?int $activeTenantId = null, string $actorName = 'Admin', ?int $adminId = null): array
    {
        self::ensureSchema($pdo);
        return AbandonedCartOrderConverter::convertToOrder($pdo, $cartId, $activeTenantId, $actorName, $adminId);
    }
}
