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
require_once __DIR__ . '/abandoned_cart_task_helper.php';

class AbandonedCartService
{
    public static function resolveTenantId(?int $tenantId = null): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) return (int)baby_katha_current_tenant_id();
        return (int)($GLOBALS['tenant_id'] ?? $_SESSION['active_tenant_id'] ?? $_SESSION['tenant_id'] ?? 1);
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

        // Check if customer already placed an order in the last 24h in THIS tenant
        $variants = AbandonedCartTaskHelper::phoneVariants($phone);
        if (!empty($variants)) {
            try {
                $phIn = implode(',', array_fill(0, count($variants), '?'));
                $hasCustPhone = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', 'customer_phone') : true;
                $phoneCol = $hasCustPhone ? 'customer_phone' : 'phone';
                $recentOrder = $pdo->prepare("SELECT id FROM `orders` WHERE `{$phoneCol}` IN ({$phIn}) AND {$tCond} AND `deleted_at` IS NULL AND `order_date` >= NOW() - INTERVAL 24 HOUR ORDER BY id DESC LIMIT 1");
                $recentOrder->execute($variants);
                $ordId = (int)$recentOrder->fetchColumn();
                if ($ordId > 0) {
                    self::markAsRecovered($pdo, $phone, $ordId, $tenantId);
                    return ['success' => true, 'status' => 'already_ordered'];
                }
            } catch (Throwable $e) {}
        }

        // Upsert by session or normalized phone for recent unrecovered cart in THIS tenant
        $normPhone = $variants[1] ?? $phone;
        $phIn = !empty($variants) ? implode(',', array_fill(0, count($variants), '?')) : '?';
        $check = $pdo->prepare("SELECT id, recovery_status, customer_name, customer_address, product_name, cart_total FROM `abandoned_checkouts` 
                                WHERE (`session_id` = ? OR `customer_phone` IN ({$phIn})) AND {$tCond} AND `recovery_status` != 'recovered' 
                                ORDER BY id DESC LIMIT 1");
        $check->execute(array_merge([$sessionId], !empty($variants) ? $variants : [$phone]));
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
        $defaultEmpId = AbandonedCartTaskHelper::resolveDefaultAssigneeId($pdo, $tenantId);
        $assignedAt = $defaultEmpId ? gmdate('Y-m-d H:i:s') : null;
        $ins = $pdo->prepare("INSERT INTO `abandoned_checkouts` 
            (`tenant_id`, `session_id`, `customer_name`, `customer_phone`, `customer_address`, `product_name`, `cart_total`, `source_url`, `recovery_token`, `assigned_employee_id`, `assigned_at`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$tenantId, $sessionId, $name, $phone, $address, $product, $total, $source, $token, $defaultEmpId, $assignedAt]);

        return ['success' => true, 'id' => (int)$pdo->lastInsertId(), 'token' => $token, 'action' => 'created', 'assigned_employee_id' => $defaultEmpId];
    }

    public static function markAsRecovered(PDO $pdo, string $phone, int $orderId, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $variants = AbandonedCartTaskHelper::phoneVariants($phone);
        if (empty($variants)) return false;
        $last10 = $variants[0];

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

        $phIn = implode(',', array_fill(0, count($variants), '?'));
        $sql = "UPDATE `abandoned_checkouts` 
                SET `recovery_status` = 'recovered',
                    `recovered_at` = COALESCE(`recovered_at`, NOW()),
                    `order_id` = COALESCE(`order_id`, ?),
                    `follow_up_outcome` = COALESCE(NULLIF(`follow_up_outcome`, ''), 'auto_ordered')
                WHERE (`customer_phone` IN ({$phIn}) OR RIGHT(`customer_phone`, 10) = ?)
                  AND `recovery_status` IN ('abandoned', 'contacted')
                  AND {$tCond}";
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute(array_merge([$orderId], $variants, [$last10]));
        if ($ok && $stmt->rowCount() > 0) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$targetTenantId}");
        }
        return $ok;
    }

    public static function getAbandonedCarts(PDO $pdo, string $status = 'all', string $search = '', int $limit = 50, ?int $activeTenantId = null, array $extraFilters = []): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($activeTenantId);
        require_once __DIR__ . '/fast_transient_cache.php';
        FastTransientCache::remember("abandoned_ghost_sync_t{$tid}", 30, static function () use ($pdo, $tid) {
            try { AbandonedCartTaskHelper::syncGhostOrders($pdo, $tid, false); } catch (Throwable) {}
            return true;
        });
        return AbandonedCartTaskHelper::getFilteredCarts($pdo, $tid, array_merge($extraFilters, [
            'status' => $status,
            'search' => $search,
            'limit'  => $limit,
        ]));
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
            try { AbandonedCartTaskHelper::syncGhostOrders($pdo, $tid, false); } catch (Throwable) {}
            $tCond = self::getTenantClause('', $tid);
            $sql = "SELECT
                SUM(CASE WHEN recovery_status = 'abandoned' THEN 1 ELSE 0 END) AS total_abandoned,
                SUM(CASE WHEN recovery_status = 'abandoned' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) AS abandoned_24h,
                SUM(CASE WHEN recovery_status = 'abandoned' AND (assigned_employee_id IS NULL OR assigned_employee_id = 0) THEN 1 ELSE 0 END) AS unassigned_abandoned,
                SUM(CASE WHEN recovery_status IN ('abandoned', 'contacted') AND assigned_employee_id > 0 THEN 1 ELSE 0 END) AS assigned_pending,
                COALESCE(SUM(CASE WHEN recovery_status = 'abandoned' THEN cart_total ELSE 0 END), 0) AS recoverable_value,
                SUM(CASE WHEN recovery_status = 'recovered' THEN 1 ELSE 0 END) AS total_recovered,
                SUM(CASE WHEN recovery_status = 'recovered' AND COALESCE(follow_up_outcome, '') != 'auto_ordered' THEN 1 ELSE 0 END) AS team_recovered,
                SUM(CASE WHEN recovery_status = 'recovered' AND follow_up_outcome = 'auto_ordered' THEN 1 ELSE 0 END) AS auto_resolved,
                COALESCE(SUM(CASE WHEN recovery_status = 'recovered' THEN cart_total ELSE 0 END), 0) AS recovered_value,
                COUNT(*) AS total_all
                FROM `abandoned_checkouts` WHERE {$tCond}";
            $r = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            $totalAbandoned = (int)($r['total_abandoned'] ?? 0);
            $teamRecovered = (int)($r['team_recovered'] ?? 0);
            $totalRecovered = (int)($r['total_recovered'] ?? 0);
            $denom = $totalAbandoned + $teamRecovered;
            $conversionRate = $denom > 0 ? round(($teamRecovered / $denom) * 100, 1) : 0.0;
            return [
                'total_abandoned'      => $totalAbandoned,
                'abandoned_24h'        => (int)($r['abandoned_24h'] ?? 0),
                'unassigned_abandoned' => (int)($r['unassigned_abandoned'] ?? 0),
                'assigned_pending'     => (int)($r['assigned_pending'] ?? 0),
                'recoverable_value'    => (float)($r['recoverable_value'] ?? 0),
                'total_recovered'      => $teamRecovered > 0 ? $teamRecovered : $totalRecovered,
                'team_recovered'       => $teamRecovered,
                'auto_resolved'        => (int)($r['auto_resolved'] ?? 0),
                'recovered_value'      => (float)($r['recovered_value'] ?? 0),
                'recovery_rate'        => $conversionRate,
                'tenant_id'            => $tid,
            ];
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
