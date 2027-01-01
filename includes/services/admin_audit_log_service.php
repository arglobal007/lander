<?php
declare(strict_types=1);

/** AdminAuditLogService - append-only record of sensitive admin actions (e.g. switch-to-employee). */
final class AdminAuditLogService
{
    public static function ensureSchema(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin_audit_logs (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL DEFAULT 1,
                actor_id INT NOT NULL DEFAULT 0,
                actor_name VARCHAR(190) NOT NULL DEFAULT '',
                actor_role VARCHAR(60) NOT NULL DEFAULT '',
                action VARCHAR(80) NOT NULL,
                target_type VARCHAR(60) NOT NULL DEFAULT '',
                target_id INT NOT NULL DEFAULT 0,
                target_name VARCHAR(190) NOT NULL DEFAULT '',
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                KEY idx_tenant_created (tenant_id, created_at),
                KEY idx_action (action, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $done = true;
    }

    /** Best-effort: never blocks the action being audited. */
    public static function record(PDO $pdo, int $tenantId, array $actor, string $action, string $targetType = '', int $targetId = 0, string $targetName = ''): void
    {
        try {
            self::ensureSchema($pdo);
            $pdo->prepare("INSERT INTO admin_audit_logs
                    (tenant_id, actor_id, actor_name, actor_role, action, target_type, target_id, target_name, ip_address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
                ->execute([
                    $tenantId,
                    (int)($actor['id'] ?? 0),
                    mb_substr((string)($actor['name'] ?? ''), 0, 190),
                    mb_substr((string)($actor['role'] ?? ''), 0, 60),
                    mb_substr($action, 0, 80),
                    mb_substr($targetType, 0, 60),
                    $targetId,
                    mb_substr($targetName, 0, 190),
                    mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64),
                ]);
        } catch (Throwable $e) {
            error_log('AdminAuditLogService::record failed: ' . $e->getMessage());
        }
    }

    public static function listRecent(PDO $pdo, int $tenantId, int $limit = 100): array
    {
        self::ensureSchema($pdo);
        $limit = max(1, min(500, $limit));
        $stmt = $pdo->prepare("SELECT id, actor_id, actor_name, actor_role, action, target_type, target_id, target_name, ip_address, created_at
            FROM admin_audit_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT {$limit}");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
