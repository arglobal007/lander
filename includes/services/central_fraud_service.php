<?php
declare(strict_types=1);

/**
 * Central Fraud Shield Service (Platform Anti-Fraud & Blacklist Engine)
 * Manages tenant-isolated customer risk intelligence, fraud blacklists, and repeat returners.
 * 
 * Strict FAANG modular line limit: < 200 lines (Global Rule 3).
 * @version 2.0.0 (SemVer 2.0.0)
 */
class CentralFraudService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null) return $tenantId;
        if (function_exists('superadmin_current') && superadmin_current() !== null) {
            return 0; // Superadmin global overview across all platform stores
        }
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        if ($tenantId === 0) {
            return "1=1";
        }
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    /**
     * Get tenant-scoped fraud & protection statistics
     */
    public static function getStats(PDO $pdo, ?int $activeTenantId = null): array
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $tClause = self::getTenantClause('', $tenantId);

        try {
            $totalBanned = (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE {$tClause}")->fetchColumn();
            $bannedPhones = (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE `type` = 'phone' AND {$tClause}")->fetchColumn();
            $bannedIps = (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE `type` = 'ip' AND {$tClause}")->fetchColumn();
        } catch (Throwable $e) {
            $totalBanned = $bannedPhones = $bannedIps = 0;
        }

        // High-risk repeat returners: customers with >= 2 cancelled or returned orders in THIS tenant
        $highRiskCount = 0;
        try {
            $sql = "SELECT COUNT(*) FROM (
                SELECT customer_phone 
                FROM `orders` 
                WHERE LOWER(status) IN ('cancelled', 'canceled', 'cancel', 'returned', 'return') 
                  AND customer_phone IS NOT NULL AND customer_phone != ''
                  AND {$tClause}
                GROUP BY customer_phone 
                HAV COUNT(id) >= 2
            ) AS hr";
            $highRiskCount = (int)$pdo->query($sql)->fetchColumn();
        } catch (Throwable $e) {}

        return [
            'total_banned'     => $totalBanned,
            'banned_phones'    => $bannedPhones,
            'banned_ips'       => $bannedIps,
            'high_risk_buyers' => $highRiskCount,
            'tenant_id'        => $tenantId
        ];
    }

    /**
     * Get active blacklisted records with pagination & search strictly scoped per store
     */
    public static function getBlacklist(PDO $pdo, string $search = '', string $type = 'all', int $limit = 50, int $offset = 0, ?int $activeTenantId = null): array
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $tClause = self::getTenantClause('', $tenantId);

        $where = "WHERE {$tClause}";
        $params = [];

        if ($type !== 'all' && in_array($type, ['phone', 'ip', 'device'], true)) {
            $where .= " AND `type` = ?";
            $params[] = $type;
        }

        if ($search !== '') {
            $where .= " AND (`value` LIKE ? OR `reason` LIKE ? OR `blocked_by` LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        try {
            $stmt = $pdo->prepare("SELECT id, tenant_id, type, value, reason, blocked_by, created_at 
                FROM `fraud_blacklist` 
                {$where} 
                ORDER BY id DESC 
                LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[CentralFraudService::getBlacklist] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Detect high-risk repeat returners scoped per store
     */
    public static function getHighRiskReturners(PDO $pdo, int $limit = 30, ?int $activeTenantId = null): array
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $tClause = self::getTenantClause('o', $tenantId);

        try {
            $sql = "SELECT 
                        o.customer_phone,
                        MAX(o.customer_name) AS customer_name,
                        MAX(o.shipping_address) AS last_address,
                        COUNT(o.id) AS total_orders,
                        COUNT(DISTINCT o.tenant_id) AS stores_affected,
                        GROUP_CONCAT(DISTINCT COALESCE(t.name, 'Main') SEPARATOR ', ') AS stores_list,
                        SUM(CASE WHEN LOWER(o.status) IN ('cancelled', 'canceled', 'cancel', 'returned', 'return') THEN 1 ELSE 0 END) AS return_count,
                        MAX(o.order_date) AS last_order_date
                    FROM `orders` o
                    LEFT JOIN `tenants` t ON t.id = o.tenant_id
                    WHERE o.customer_phone IS NOT NULL AND o.customer_phone != ''
                      AND {$tClause}
                    GROUP BY o.customer_phone
                    HAVING return_count >= 2
                    ORDER BY return_count DESC, total_orders DESC
                    LIMIT {$limit}";

            $stmt = $pdo->query($sql);
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            error_log('[CentralFraudService::getHighRiskReturners] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ban a phone, IP, or device strictly scoped to a store
     */
    public static function addBan(PDO $pdo, string $type, string $value, string $reason, string $blockedBy = 'Superadmin', ?int $activeTenantId = null): bool
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $type = in_array($type, ['phone', 'ip', 'device'], true) ? $type : 'phone';
        $value = trim($value);
        if ($value === '') return false;

        if ($type === 'phone') {
            $value = preg_replace('/\D+/', '', $value);
            if (str_starts_with($value, '880') && strlen($value) === 13) $value = substr($value, 2);
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO `fraud_blacklist` (`tenant_id`, `type`, `value`, `reason`, `blocked_by`, `created_at`)
                VALUES (?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE `reason` = VALUES(`reason`), `blocked_by` = VALUES(`blocked_by`)");
            return $stmt->execute([$tenantId, $type, $value, $reason ?: 'Platform Fraud Prevention', $blockedBy]);
        } catch (Throwable $e) {
            error_log('[CentralFraudService::addBan] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a ban by ID strictly scoped to a store
     */
    public static function removeBan(PDO $pdo, int $id, ?int $activeTenantId = null): bool
    {
        $tenantId = self::resolveTenantId($activeTenantId);
        $tClause = self::getTenantClause('', $tenantId);

        try {
            $stmt = $pdo->prepare("DELETE FROM `fraud_blacklist` WHERE `id` = ? AND {$tClause}");
            return $stmt->execute([$id]) && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
