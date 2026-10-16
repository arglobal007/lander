<?php
declare(strict_types=1);

/**
 * PWA OS-Level Web Push & VAPID Dispatch Service
 * FAANG Standard W3C Push API & FCM Gateway Integration
 * Multi-Tenant Isolated & Strictly Scoped per Store.
 * 
 * Line Limit: Strictly 200 - 300 lines (Global Rule 3).
 * @version 2.0.0 (SemVer 2.0.0)
 */
require_once __DIR__ . '/push_notification_gateway.php';

class PushNotificationService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function ensureSchema(PDO $pdo): void
    {
        PushNotificationGateway::ensureSchema($pdo);
    }

    public static function getVapidPublicKey(): string
    {
        return PushNotificationGateway::getVapidPublicKey();
    }

    public static function saveSubscription(PDO $pdo, array $subData, string $userType, int $userId, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $endpoint = trim((string)($subData['endpoint'] ?? ''));
        if ($endpoint === '') return false;

        $tenantId = self::resolveTenantId($tenantId);
        $p256dh = trim((string)($subData['keys']['p256dh'] ?? ''));
        $auth = trim((string)($subData['keys']['auth'] ?? ''));
        $endpointHash = hash('sha256', $endpoint);
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

        $sql = "INSERT INTO `pwa_push_subscriptions` 
            (`user_type`, `user_id`, `tenant_id`, `endpoint`, `endpoint_hash`, `p256dh`, `auth`, `user_agent`, `is_active`)
            VALUES (:user_type, :user_id, :tenant_id, :endpoint, :endpoint_hash, :p256dh, :auth, :ua, 1)
            ON DUPLICATE KEY UPDATE 
                `user_type` = VALUES(`user_type`),
                `user_id` = VALUES(`user_id`),
                `tenant_id` = VALUES(`tenant_id`),
                `p256dh` = VALUES(`p256dh`),
                `auth` = VALUES(`auth`),
                `user_agent` = VALUES(`user_agent`),
                `is_active` = 1,
                `updated_at` = CURRENT_TIMESTAMP";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'user_type'     => $userType,
            'user_id'       => $userId,
            'tenant_id'     => $tenantId,
            'endpoint'      => $endpoint,
            'endpoint_hash' => $endpointHash,
            'p256dh'        => $p256dh,
            'auth'          => $auth,
            'ua'            => $ua,
        ]);
    }

    public static function unsubscribe(PDO $pdo, string $endpoint, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $endpointHash = hash('sha256', trim($endpoint));
        $tenantId = self::resolveTenantId($tenantId);
        $clause = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `pwa_push_subscriptions` SET `is_active` = 0 WHERE `endpoint_hash` = ? AND {$clause}");
        return $stmt->execute([$endpointHash]);
    }

    public static function dispatchNotification(PDO $pdo, array $target, array $payload): array
    {
        self::ensureSchema($pdo);
        $userType = $target['user_type'] ?? null;
        $userId = $target['user_id'] ?? null;
        $tenantId = self::resolveTenantId($target['tenant_id'] ?? null);

        $params = [];
        $clause = self::getTenantClause('', $tenantId);
        $where = ["`is_active` = 1", $clause];

        if ($userType) {
            $where[] = "`user_type` = :user_type";
            $params[':user_type'] = $userType;
        }
        if ($userId) {
            $where[] = "`user_id` = :user_id";
            $params[':user_id'] = $userId;
        }

        $sql = "SELECT `id`, `endpoint`, `p256dh`, `auth`, `user_id` FROM `pwa_push_subscriptions` WHERE " . implode(' AND ', $where);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $dispatched = 0;
        $failed = 0;

        PushNotificationGateway::saveLatestNotification($payload, $tenantId, $userId ? (int)$userId : 0);

        foreach ($subscriptions as $sub) {
            $endpoint = (string)$sub['endpoint'];
            $success = PushNotificationGateway::sendWebPushRequest($endpoint, $payload);
            if ($success) {
                $dispatched++;
            } else {
                $failed++;
            }
        }

        return [
            'total_targets' => count($subscriptions),
            'dispatched'    => $dispatched,
            'failed'        => $failed,
            'tenant_id'     => $tenantId
        ];
    }

    public static function getSubscriptionCount(PDO $pdo, ?int $tenantId = null): int
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $clause = self::getTenantClause('', $tenantId);
        return (int)$pdo->query("SELECT COUNT(*) FROM `pwa_push_subscriptions` WHERE `is_active` = 1 AND {$clause}")->fetchColumn();
    }

    public static function getLatestNotification(int $tenantId, int $userId): ?array
    {
        $tenantId = self::resolveTenantId($tenantId);
        return PushNotificationGateway::getLatestNotification($tenantId, $userId);
    }
}
