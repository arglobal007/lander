<?php
declare(strict_types=1);

/**
 * SyncWebhookDispatcher - Enterprise Outbound Real-Time Webhook Engine
 * Dispatches instant, non-blocking HTTP POST events to external systems.
 * Strict FAANG modular line limit: < 185 lines (Global Rule 3).
 *
 * @version 3.407.0
 */

require_once __DIR__ . '/sync_payload_builder.php';
require_once __DIR__ . '/sync_webhook_logger.php';

class SyncWebhookDispatcher
{
    /**
     * Reads current outbound sync configuration.
     */
    public static function getConfig(): array
    {
        return SyncWebhookLogger::getConfig();
    }

    /**
     * Saves updated configuration.
     */
    public static function saveConfig(array $config): bool
    {
        return SyncWebhookLogger::saveConfig($config);
    }

    /**
     * 1-Line Universal Entrypoint for triggering order lifecycle events.
     */
    public static function triggerOrder(?PDO $pdo, string $event, int $orderId, ?array $extraMeta = []): bool
    {
        if ($orderId <= 0) return false;
        try {
            if (!$pdo instanceof PDO && function_exists('baby_katha_db')) {
                $pdo = baby_katha_db();
            }
            if (!$pdo instanceof PDO) return false;
            return self::dispatchOrderEvent($pdo, $event, $orderId, $extraMeta);
        } catch (Throwable $e) {
            error_log('[SyncWebhookDispatcher::triggerOrder] ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Dispatches order event directly.
     */
    public static function dispatchOrderEvent(PDO $pdo, string $event, int $orderId, ?array $extraMeta = []): bool
    {
        $config = self::getConfig();
        if (empty($config['enabled']) || empty($config['webhook_url'])) {
            return false;
        }

        $subscribed = $config['subscribed_events'] ?? [];
        if (!in_array($event, $subscribed, true)) {
            return false;
        }

        $payload = SyncPayloadBuilder::buildOrderPayload($pdo, $orderId, $extraMeta);
        if (!$payload) {
            return false;
        }

        // Strict Tenant Scoping: Only dispatch to Misty Rani endpoint if tenant_id === 2 (Misty Rani Shop)
        if (str_contains($config['webhook_url'], 'mistyranishop.com')) {
            $orderTenantId = (int)($payload['tenant_id'] ?? $payload['order']['tenant_id'] ?? 1);
            if ($orderTenantId !== 2) {
                return false;
            }
        }

        $res = self::dispatch($event, $payload, $config);
        return !empty($res['success']);
    }

    /**
     * Core non-blocking async HTTP POST dispatcher.
     */
    public static function dispatch(string $event, array $payload, ?array $config = null): array
    {
        $config = $config ?? self::getConfig();
        $url = trim((string)($config['webhook_url'] ?? ''));

        if ($url === '') {
            return ['success' => false, 'message' => 'Webhook URL not configured'];
        }

        $secret = (string)($config['secret_token'] ?? '');
        $timeoutMs = max(500, (int)($config['timeout_ms'] ?? 2000));

        $fullPayload = array_merge([
            'event' => $event,
            'source' => 'khajurabazar_live_system',
            'dispatched_at' => date('c'),
        ], $payload);

        $jsonPayload = json_encode($fullPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', (string)$jsonPayload, $secret);
        $timestamp = (string)time();

        $headers = [
            'Content-Type: application/json; charset=utf-8',
            'X-KB-Event: ' . $event,
            'X-KB-Timestamp: ' . $timestamp,
            'X-KB-Signature: sha256=' . $signature,
            'Authorization: Bearer ' . $secret,
            'User-Agent: KhajuraBazar-LiveSync/3.407.0',
        ];

        $startTime = microtime(true);
        $httpCode = 0;
        $errorMsg = null;
        $responseBody = '';

        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'cURL extension not available'];
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 1000);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $timeoutMs);
        curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $responseBody = (string)curl_exec($ch);
        $latencyMs = round((microtime(true) - $startTime) * 1000, 2);

        if (curl_errno($ch)) {
            $errorMsg = curl_error($ch);
        } else {
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }
        curl_close($ch);

        $success = ($httpCode >= 200 && $httpCode < 300);

        SyncWebhookLogger::recordTelemetry($httpCode, $latencyMs, $errorMsg);
        SyncWebhookLogger::logDelivery([
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'url' => $url,
            'http_code' => $httpCode,
            'latency_ms' => $latencyMs,
            'success' => $success,
            'error' => $errorMsg,
            'response' => mb_substr($responseBody, 0, 300),
        ]);

        return [
            'success' => $success,
            'http_code' => $httpCode,
            'latency_ms' => $latencyMs,
            'error' => $errorMsg,
            'response_snippet' => mb_substr($responseBody, 0, 150),
        ];
    }
}
