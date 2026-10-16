<?php
declare(strict_types=1);

/**
 * Webhook Telemetry & Event Audit Helper
 * Extracted from includes/services/webhook_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class WebhookTelemetryHelper
{
    public static function getTelemetry(PDO $pdo, int $tenantId): array
    {
        WebhookService::ensureSchema($pdo);
        try {
            $clause = WebhookService::getTenantClause('', WebhookService::resolveTenantId($tenantId));
            $st = $pdo->prepare("SELECT 
                COUNT(*) as total_events,
                SUM(CASE WHEN created_at >= NOW() - INTERVAL 24 HOUR THEN 1 ELSE 0 END) as events_24h,
                SUM(CASE WHEN status = 'processed' THEN 1 ELSE 0 END) as processed_count,
                SUM(CASE WHEN status = 'duplicate' THEN 1 ELSE 0 END) as duplicate_shielded,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
                FROM `webhook_event_logs` WHERE {$clause}");
            $st->execute();
            $counts = $st->fetch(PDO::FETCH_ASSOC) ?: [];

            $lastStmt = $pdo->prepare("SELECT created_at FROM `webhook_event_logs` WHERE {$clause} ORDER BY id DESC LIMIT 1");
            $lastStmt->execute();

            return [
                'total_events'       => (int)($counts['total_events'] ?? 0),
                'events_24h'         => (int)($counts['events_24h'] ?? 0),
                'processed_count'    => (int)($counts['processed_count'] ?? 0),
                'duplicate_shielded' => (int)($counts['duplicate_shielded'] ?? 0),
                'failed_count'       => (int)($counts['failed_count'] ?? 0),
                'last_event_at'      => $lastStmt->fetchColumn() ?: null,
                'gateway_status'     => 'healthy',
                'meta_verify_token'  => defined('META_WEBHOOK_VERIFY_TOKEN') ? META_WEBHOOK_VERIFY_TOKEN : 'khajurabazar_meta_webhook_2026'
            ];
        } catch (Throwable $e) {
            return ['error' => $e->getMessage(), 'gateway_status' => 'degraded'];
        }
    }

    public static function getRecentLogs(PDO $pdo, int $tenantId, int $limit = 30, string $status = ''): array
    {
        WebhookService::ensureSchema($pdo);
        try {
            $clause = WebhookService::getTenantClause('', WebhookService::resolveTenantId($tenantId));
            $sql = "SELECT id, source, channel, event_type, event_id, sender_id, sender_name, status, error_message, ip_address, created_at,
                    SUBSTRING(payload_json, 1, 300) as payload_snippet, payload_json FROM `webhook_event_logs` WHERE {$clause}";
            $params = [];
            if ($status !== '') { $sql .= " AND status = ?"; $params[] = $status; }
            $stmt = $pdo->prepare($sql . " ORDER BY id DESC LIMIT " . max(1, min(100, $limit)));
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}
