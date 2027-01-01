<?php
declare(strict_types=1);

/**
 * ErrorRadarService - Deduplicated Self-Healing Error Telemetry & Report Store
 */
final class ErrorRadarService
{
    public static function ensureSchema(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS system_error_reports (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT NOT NULL DEFAULT 1,
                fingerprint CHAR(40) NOT NULL,
                error_type VARCHAR(40) NOT NULL DEFAULT 'js_error',
                severity VARCHAR(20) NOT NULL DEFAULT 'warning',
                message TEXT NOT NULL,
                stack_trace MEDIUMTEXT NULL,
                page_url VARCHAR(500) NOT NULL DEFAULT '',
                api_endpoint VARCHAR(300) NOT NULL DEFAULT '',
                http_status SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                user_role VARCHAR(40) NOT NULL DEFAULT 'guest',
                device_info VARCHAR(255) NOT NULL DEFAULT '',
                occurrence_count INT UNSIGNED NOT NULL DEFAULT 1,
                status ENUM('open','resolved','ignored') NOT NULL DEFAULT 'open',
                resolution_note VARCHAR(500) NULL,
                first_seen_at DATETIME NOT NULL,
                last_seen_at DATETIME NOT NULL,
                resolved_at DATETIME NULL,
                UNIQUE KEY uq_tenant_fp (tenant_id, fingerprint),
                KEY idx_status_last (tenant_id, status, last_seen_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $done = true;
    }

    public static function recordError(PDO $pdo, int $tenantId, array $data): array
    {
        self::ensureSchema($pdo);
        $errorType = substr(preg_replace('/[^a-z0-9_]/i', '', (string)($data['error_type'] ?? 'js_error')), 0, 40) ?: 'js_error';
        $message = self::redactSecrets(trim(mb_substr((string)($data['message'] ?? ''), 0, 2000)));
        if ($message === '') {
            return ['success' => false, 'message' => 'Empty error message'];
        }
        $pageUrl = self::redactSecrets(trim(mb_substr((string)($data['page_url'] ?? ''), 0, 500)));
        $apiEndpoint = self::redactSecrets(trim(mb_substr((string)($data['api_endpoint'] ?? ''), 0, 300)));
        $httpStatus = max(0, min(599, (int)($data['http_status'] ?? 0)));
        $severity = in_array($data['severity'] ?? '', ['critical', 'warning', 'info'], true)
            ? (string)$data['severity']
            : ($httpStatus >= 500 || $errorType === 'php_fatal' ? 'critical' : 'warning');
        $stackTrace = self::redactSecrets(trim(mb_substr((string)($data['stack_trace'] ?? ''), 0, 4000)));
        $userRole = substr(preg_replace('/[^a-z0-9_]/i', '', (string)($data['user_role'] ?? 'guest')), 0, 40) ?: 'guest';
        $deviceInfo = trim(mb_substr((string)($data['device_info'] ?? ''), 0, 255));

        $pagePath = (string)(parse_url($pageUrl, PHP_URL_PATH) ?: $pageUrl);
        $fp = sha1($tenantId . '|' . $errorType . '|' . mb_substr($message, 0, 250) . '|' . $pagePath . '|' . $apiEndpoint);

        $sql = "INSERT INTO system_error_reports
                    (tenant_id, fingerprint, error_type, severity, message, stack_trace, page_url, api_endpoint, http_status, user_role, device_info, occurrence_count, status, first_seen_at, last_seen_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'open', NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    occurrence_count = occurrence_count + 1,
                    last_seen_at = NOW(),
                    stack_trace = COALESCE(NULLIF(VALUES(stack_trace), ''), stack_trace),
                    page_url = VALUES(page_url),
                    device_info = VALUES(device_info),
                    status = IF(status = 'resolved', 'open', status),
                    resolved_at = IF(status = 'open', NULL, resolved_at)";
        $pdo->prepare($sql)->execute([
            $tenantId, $fp, $errorType, $severity, $message, $stackTrace ?: null,
            $pageUrl, $apiEndpoint, $httpStatus, $userRole, $deviceInfo
        ]);

        return ['success' => true, 'fingerprint' => $fp];
    }

    /** Strip credentials/tokens from anything persisted or shown in Error Radar. */
    public static function redactSecrets(string $text): string
    {
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9._~+\/-]+/i', '$1[redacted]', $text) ?? $text;
        $text = preg_replace('/([?&](?:token|access_token|api_key|apikey|key|secret|password|passwd|auth|session|cookie|verify_token|signature|sig)=)[^&\s\'"]+/i', '$1[redacted]', $text) ?? $text;
        $text = preg_replace('/\b(token|access_token|api_key|secret|password)\b(\s*[:=]\s*)[^\s,&\'"]+/i', '$1$2[redacted]', $text) ?? $text;
        return $text;
    }

    public static function getSummary(PDO $pdo, int $tenantId): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("
            SELECT
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_unique,
                SUM(CASE WHEN status = 'open' AND severity = 'critical' THEN 1 ELSE 0 END) AS critical_open,
                SUM(CASE WHEN status = 'open' THEN occurrence_count ELSE 0 END) AS open_hits,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
            FROM system_error_reports
            WHERE tenant_id = ?
        ");
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'open_unique'    => (int)($row['open_unique'] ?? 0),
            'critical_open'  => (int)($row['critical_open'] ?? 0),
            'open_hits'      => (int)($row['open_hits'] ?? 0),
            'resolved_count' => (int)($row['resolved_count'] ?? 0),
        ];
    }

    public static function listErrors(PDO $pdo, int $tenantId, string $status = 'open', int $limit = 60): array
    {
        self::ensureSchema($pdo);
        $limit = max(1, min(200, $limit));
        $where = "tenant_id = ?";
        $params = [$tenantId];
        if (in_array($status, ['open', 'resolved', 'ignored'], true)) {
            $where .= " AND status = ?";
            $params[] = $status;
        }
        $sql = "SELECT id, error_type, severity, message, stack_trace, page_url, api_endpoint, http_status, user_role, device_info, occurrence_count, status, resolution_note, first_seen_at, last_seen_at, resolved_at
                FROM system_error_reports
                WHERE {$where}
                ORDER BY FIELD(severity, 'critical', 'warning', 'info'), last_seen_at DESC
                LIMIT {$limit}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            foreach (['message', 'stack_trace', 'page_url', 'api_endpoint'] as $col) {
                if (!empty($row[$col])) $row[$col] = self::redactSecrets((string)$row[$col]);
            }
        }
        unset($row);
        return $rows;
    }

    public static function updateStatus(PDO $pdo, int $tenantId, int $id, string $status, string $note = ''): bool
    {
        self::ensureSchema($pdo);
        if (!in_array($status, ['open', 'resolved', 'ignored'], true)) {
            return false;
        }
        $resolvedAt = ($status === 'resolved') ? date('Y-m-d H:i:s') : null;
        $stmt = $pdo->prepare("
            UPDATE system_error_reports
            SET status = ?, resolution_note = ?, resolved_at = ?
            WHERE id = ? AND tenant_id = ?
        ");
        $stmt->execute([$status, trim(mb_substr($note, 0, 500)) ?: null, $resolvedAt, $id, $tenantId]);
        return $stmt->rowCount() > 0;
    }

    public static function resolveFixedAndNoise(PDO $pdo, int $tenantId): int
    {
        self::ensureSchema($pdo);
        $patterns = [
            '%button:has(%', '%a.run.app%', '%on.aws%', '%facebook.com/tr%', '%google.com/rmkt%',
            '%google.com/ccm%', '%googleadservices.com%', '%tiktok.com%', '%jsdelivr.net%',
            '%cdnjs.cloudflare.com%', '%Java object is gone%', '%iabjs://%', '%webkit.messageHandlers%',
            '%/api_version.php%', '%/api_track_cart.php%', '%/api/order_pulse.php%', '%ajax_get_performance.php%'
        ];
        $conds = [];
        $params = [$tenantId];
        foreach ($patterns as $p) {
            $conds[] = "(message LIKE ? OR api_endpoint LIKE ? OR stack_trace LIKE ?)";
            $params[] = $p;
            $params[] = $p;
            $params[] = $p;
        }
        $sql = "UPDATE system_error_reports
                SET status = 'resolved', resolution_note = 'Auto-resolved: fixed or 3rd-party/IAB noise', resolved_at = NOW()
                WHERE tenant_id = ? AND status = 'open' AND (" . implode(' OR ', $conds) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
