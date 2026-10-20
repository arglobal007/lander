<?php
declare(strict_types=1);

/**
 * KhajuraBazar Meta Real-Time Webhook Engine
 * Handles Messenger, Instagram Direct, and Feed Comment Webhooks from Meta Graph API
 * Modular Controller Layer delegating to WebhookService
 * 
 * Strict Line Limit: < 120 lines (Global Rule 3).
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/webhook_service.php';

// 1. GET Request: Meta Webhook Subscription Verification Handshake
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $mode = $_GET['hub_mode'] ?? ($_GET['hub.mode'] ?? '');
    $token = $_GET['hub_verify_token'] ?? ($_GET['hub.verify_token'] ?? '');
    $challenge = $_GET['hub_challenge'] ?? ($_GET['hub.challenge'] ?? '');

    $expectedToken = defined('META_WEBHOOK_VERIFY_TOKEN') ? META_WEBHOOK_VERIFY_TOKEN : 'khajurabazar_meta_webhook_2026';
    if (!empty($_ENV['META_WEBHOOK_VERIFY_TOKEN'])) {
        $expectedToken = $_ENV['META_WEBHOOK_VERIFY_TOKEN'];
    }

    if ($mode === 'subscribe' && $token === $expectedToken) {
        http_response_code(200);
        header('Content-Type: text/plain');
        echo $challenge;
        exit;
    }

    http_response_code(403);
    echo "Forbidden: Verification token mismatch.";
    exit;
}

// 2. POST Request: Real-Time Inbound Events from Meta
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (empty($rawInput)) {
        http_response_code(400);
        echo "Bad Request: Empty payload";
        exit;
    }

    // Cryptographic HMAC Signature Verification (X-Hub-Signature-256)
    $sigHeader = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? null;
    $appSecret = !empty($_ENV['FACEBOOK_APP_SECRET']) ? $_ENV['FACEBOOK_APP_SECRET'] : (defined('FACEBOOK_APP_SECRET') ? FACEBOOK_APP_SECRET : null);
    if (!WebhookService::verifySignature($rawInput, $sigHeader, $appSecret)) {
        http_response_code(401);
        echo "Unauthorized: Invalid HMAC signature";
        exit;
    }

    $payload = json_decode($rawInput, true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo "Bad Request: Invalid JSON";
        exit;
    }

    $pdo = baby_katha_db();
    $tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

    try {
        WebhookService::ensureSchema($pdo);
        $entries = $payload['entry'] ?? [];

        foreach ($entries as $entry) {
            // A. Messenger / Instagram Direct Messaging Events
            if (!empty($entry['messaging'])) {
                foreach ($entry['messaging'] as $event) {
                    WebhookService::processMessagingEvent($pdo, $tenantId, $event);
                }
            }

            // B. Post Feed Comment Changes
            if (!empty($entry['changes'])) {
                foreach ($entry['changes'] as $change) {
                    if (($change['field'] ?? '') === 'feed') {
                        WebhookService::processFeedComment($pdo, $tenantId, $change['value'] ?? []);
                    }
                }
            }
        }

        http_response_code(200);
        echo "EVENT_RECEIVED";
        exit;
    } catch (Throwable $e) {
        error_log("[Webhook Error] " . $e->getMessage());
        // Return 200 to prevent Meta retry loops on server errors
        http_response_code(200);
        echo "EVENT_RECEIVED_WITH_ERROR";
        exit;
    }
}
