<?php
declare(strict_types=1);

/**
 * KhajuraBazar Meta WhatsApp Cloud API Real-Time Webhook Engine
 * Ingests incoming customer WhatsApp messages and auto-routes to Omnichannel Social Inbox
 * 
 * Strict Line Limit: < 120 lines (Global Rule 3).
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/inbox_service.php';
require_once __DIR__ . '/includes/services/whatsapp_cloud_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// 1. GET Request: Meta Webhook Subscription Verification Handshake
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? ($_GET['hub.mode'] ?? '');
    $token = $_GET['hub_verify_token'] ?? ($_GET['hub.verify_token'] ?? '');
    $challenge = $_GET['hub_challenge'] ?? ($_GET['hub.challenge'] ?? '');

    $settings = WhatsAppCloudService::getSettings($pdo, $tenantId);
    $expectedToken = !empty($settings['verify_token']) ? $settings['verify_token'] : 'khajurabazar_meta_webhook_2026';

    if (!empty($_ENV['META_WEBHOOK_VERIFY_TOKEN'])) {
        $expectedToken = $_ENV['META_WEBHOOK_VERIFY_TOKEN'];
    }

    if ($mode === 'subscribe' && !empty($token) && hash_equals($expectedToken, (string)$token)) {
        http_response_code(200);
        header('Content-Type: text/plain');
        echo $challenge;
        exit;
    }

    http_response_code(403);
    echo "Forbidden: Verification token mismatch.";
    exit;
}

// 2. POST Request: Real-time Inbound WhatsApp Events
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (empty($rawInput)) {
        http_response_code(200);
        echo "EMPTY_PAYLOAD";
        exit;
    }

    $appSecret = !empty($_ENV['META_APP_SECRET']) ? (string)$_ENV['META_APP_SECRET'] : '';
    if ($appSecret !== '') {
        $hubSig = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
        $expected = 'sha256=' . hash_hmac('sha256', (string)$rawInput, $appSecret);
        if (!hash_equals($expected, $hubSig)) {
            http_response_code(401);
            echo "INVALID_SIGNATURE";
            exit;
        }
    }

    $payload = json_decode($rawInput, true);
    if (!is_array($payload)) {
        http_response_code(200);
        echo "INVALID_JSON";
        exit;
    }

    try {
        InboxService::ensureSchema($pdo);
        WhatsAppCloudService::ensureSchema($pdo);

        $entries = $payload['entry'] ?? [];
        $results = [];

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') === 'messages') {
                    $value = $change['value'] ?? [];
                    $res = WhatsAppCloudService::handleInboundPayload($pdo, $tenantId, $value);
                    if (!empty($res)) {
                        $results = array_merge($results, $res);
                    }
                }
            }
        }

        http_response_code(200);
        echo json_encode(['status' => 'EVENT_RECEIVED', 'processed' => count($results)]);
        exit;
    } catch (Throwable $e) {
        error_log("[WhatsApp Webhook Error] " . $e->getMessage());
        http_response_code(200);
        echo json_encode(['status' => 'EVENT_RECEIVED_WITH_ERROR', 'error' => $e->getMessage()]);
        exit;
    }
}
