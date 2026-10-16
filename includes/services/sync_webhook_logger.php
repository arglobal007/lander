<?php
declare(strict_types=1);

/**
 * Sync Webhook Logger & Config Storage Service
 * Handles config persistence, telemetry metrics, and delivery history logs.
 * Extracted from sync_webhook_dispatcher.php (Global Rule 3: < 90 lines).
 */
class SyncWebhookLogger
{
    public const CONFIG_FILE = __DIR__ . '/../../storage/sync_webhook_config.json';
    public const LOGS_FILE = __DIR__ . '/../../storage/sync_webhook_logs.json';

    public static function getConfig(): array
    {
        $default = [
            'enabled' => true,
            'webhook_url' => '',
            'secret_token' => 'kb_live_sync_6eb750167aa406290e8534c2e00214e6',
            'subscribed_events' => [
                'order.created', 'order.updated', 'order.status_updated', 'order.courier_dispatched'
            ],
            'timeout_ms' => 2000,
            'last_dispatched_at' => null,
            'last_status_code' => null,
            'last_latency_ms' => null,
            'last_error' => null,
        ];

        if (file_exists(self::CONFIG_FILE)) {
            $data = json_decode((string)@file_get_contents(self::CONFIG_FILE), true);
            if (is_array($data)) {
                return array_merge($default, $data);
            }
        }
        return $default;
    }

    public static function saveConfig(array $config): bool
    {
        $dir = dirname(self::CONFIG_FILE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $existing = self::getConfig();
        $merged = array_merge($existing, $config);
        return (bool)@file_put_contents(self::CONFIG_FILE, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public static function recordTelemetry(int $httpCode, float $latencyMs, ?string $error): void
    {
        try {
            $config = self::getConfig();
            $config['last_dispatched_at'] = date('Y-m-d H:i:s');
            $config['last_status_code'] = $httpCode;
            $config['last_latency_ms'] = $latencyMs;
            $config['last_error'] = $error;
            @file_put_contents(self::CONFIG_FILE, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (Throwable $e) {}
    }

    public static function logDelivery(array $logEntry): void
    {
        try {
            $logs = [];
            if (file_exists(self::LOGS_FILE)) {
                $content = @file_get_contents(self::LOGS_FILE);
                $logs = json_decode((string)$content, true) ?: [];
            }
            array_unshift($logs, $logEntry);
            if (count($logs) > 30) {
                $logs = array_slice($logs, 0, 30);
            }
            @file_put_contents(self::LOGS_FILE, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (Throwable $e) {}
    }
}
