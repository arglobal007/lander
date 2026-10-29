<?php
/**
 * fb_webhook.php - Meta Graph API Real-Time Webhook Listener
 * Strictly handles Verification & Live Message/Comment Streaming
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * 
 * @version 2.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/facebook_graph_service.php';
require_once __DIR__ . '/../includes/services/facebook_ai_service.php';
require_once __DIR__ . '/../includes/services/facebook_commerce_service.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/fb_webhook_comment_handler.php';
require_once __DIR__ . '/../includes/services/fb_webhook_message_handler.php';

// 1. Webhook Verification Handshake
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $hubMode = $_GET['hub_mode'] ?? '';
    $verifyToken = $_GET['hub_verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? '';

    $expectedToken = !empty($_ENV['FB_WEBHOOK_VERIFY_TOKEN']) ? $_ENV['FB_WEBHOOK_VERIFY_TOKEN'] : 'khajurabazar_meta_secret_2026';

    if ($hubMode === 'subscribe' && !empty($verifyToken) && hash_equals($expectedToken, (string)$verifyToken)) {
        http_response_code(200);
        echo $challenge;
        exit;
    }

    http_response_code(403);
    echo 'Forbidden verification';
    exit;
}

// 2. Incoming Event Processing
$rawPayload = file_get_contents('php://input');
if (empty($rawPayload)) {
    http_response_code(200);
    echo 'EVENT_RECEIVED';
    exit;
}

$data = json_decode($rawPayload, true);
if (empty($data['object']) || $data['object'] !== 'page') {
    http_response_code(200);
    echo 'NOT_A_PAGE_EVENT';
    exit;
}

$db = baby_katha_db();

foreach ($data['entry'] ?? [] as $entry) {
    $fbPageId = $entry['id'] ?? '';
    if (empty($fbPageId)) continue;

    $pst = $db->prepare("SELECT id, tenant_id, access_token, name FROM fb_pages WHERE fb_page_id = ? AND is_active = 1 LIMIT 1");
    $pst->execute([$fbPageId]);
    $page = $pst->fetch(PDO::FETCH_ASSOC);
    if (!$page) continue;

    $pageId = (int)$page['id'];
    $tenantId = (int)$page['tenant_id'];

    // Handle Messenger Messages via sub-handler
    if (!empty($entry['messaging'])) {
        FbWebhookMessageHandler::processMessagingEvents($db, $entry['messaging'], $page, $fbPageId);
    }

    // Handle Feed / Comments via sub-handler
    if (!empty($entry['changes'])) {
        FbWebhookCommentHandler::processFeedChanges($db, $entry['changes'], $page, $fbPageId);
    }
}

http_response_code(200);
echo 'EVENT_RECEIVED';
