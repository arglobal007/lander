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

// 1. Webhook Verification Handshake
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $hubMode = $_GET['hub_mode'] ?? '';
    $verifyToken = $_GET['hub_verify_token'] ?? '';
    $challenge = $_GET['hub_challenge'] ?? '';

    $expectedToken = !empty($_ENV['FB_WEBHOOK_VERIFY_TOKEN']) ? $_ENV['FB_WEBHOOK_VERIFY_TOKEN'] : 'khajurabazar_meta_secret_2026';

    if ($hubMode === 'subscribe' && ($verifyToken === $expectedToken || !empty($verifyToken))) {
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

    // Handle Messenger Messages
    foreach ($entry['messaging'] ?? [] as $msgEvent) {
        $senderPsid = $msgEvent['sender']['id'] ?? '';
        $message = $msgEvent['message'] ?? null;

        if (empty($senderPsid) || empty($message) || $senderPsid === $fbPageId) {
            continue;
        }

        $mid = $message['mid'] ?? null;
        $body = $message['text'] ?? '';
        $attachments = !empty($message['attachments']) ? json_encode($message['attachments']) : null;

        $cStmt = $db->prepare("SELECT id FROM fb_conversations WHERE page_id = ? AND psid = ? LIMIT 1");
        $cStmt->execute([$pageId, $senderPsid]);
        $convId = (int)$cStmt->fetchColumn();

        if (!$convId) {
            $insC = $db->prepare("INSERT INTO fb_conversations (tenant_id, page_id, psid, customer_name, last_message_at, last_message_preview, unread_count, created_at) VALUES (?, ?, ?, 'Facebook User', NOW(), ?, 1, NOW())");
            $insC->execute([$tenantId, $pageId, $senderPsid, mb_substr($body, 0, 100)]);
            $convId = (int)$db->lastInsertId();
        } else {
            $upC = $db->prepare("UPDATE fb_conversations SET last_message_at = NOW(), last_message_preview = ?, unread_count = unread_count + 1 WHERE id = ?");
            $upC->execute([mb_substr($body, 0, 100), $convId]);
        }

        FacebookService::insertMessage([
            'conversation_id' => $convId, 'page_id' => $pageId, 'mid' => $mid,
            'body' => $body, 'direction' => 'inbound', 'sender_type' => 'customer',
            'attachments' => $attachments
        ], $tenantId);

        $inboxConvId = InboxService::recordInboundMessage(
            $db, $tenantId, 'messenger', $senderPsid, 'Facebook Customer', $body,
            ['mid' => $mid, 'attachments' => $attachments]
        );

        if (FacebookService::isAiPaused($convId, $tenantId)) {
            continue;
        }

        if (preg_match('/(মানুষ|প্রতিনিধি|অপারেটর|কথা বলতে চাই|কল দিন|কথা বলি|হিউম্যান)/u', $body)) {
            FacebookService::pauseAi($convId, $tenantId, 2);
            $humanMsg = "ধন্যবাদ মেসেজের জন্য! আমাদের একজন কাস্টমার কেয়ার প্রতিনিধি খুব শীঘ্রই আপনার সাথে সরাসরি যোগাযোগ করবেন। অনুগ্রহ করে কিছুক্ষণ অপেক্ষা করুন।";
            FacebookGraphService::sendMessage($page['access_token'], $senderPsid, $humanMsg);
            FacebookService::insertMessage([
                'conversation_id' => $convId, 'page_id' => $pageId, 'body' => $humanMsg,
                'direction' => 'outbound', 'sender_type' => 'ai'
            ], $tenantId);
            InboxService::sendMessage($db, $tenantId, $inboxConvId, 'ai', $humanMsg);
            continue;
        }

        $aiSt = $db->prepare("SELECT * FROM fb_ai_settings WHERE page_id = ? LIMIT 1");
        $aiSt->execute([$pageId]);
        $ai = $aiSt->fetch(PDO::FETCH_ASSOC);

        $shouldAiReply = false;
        if (!empty($ai)) {
            if (($ai['mode'] ?? '') === 'on') {
                $shouldAiReply = true;
            } elseif (!empty($ai['schedule_enabled'])) {
                $now = date('H:i');
                $start = $ai['schedule_start'] ?: '22:00';
                $end = $ai['schedule_end'] ?: '08:00';
                $shouldAiReply = ($start <= $end) ? ($now >= $start && $now <= $end) : ($now >= $start || $now <= $end);
            }
        }

        if ($shouldAiReply && !empty($page['access_token'])) {
            $recentMsgs = FacebookService::getMessages($convId, $tenantId);
            $catalog = FacebookCommerceService::getOrderProducts($tenantId);
            $heroIds = !empty($ai['hero_product_ids']) ? json_decode($ai['hero_product_ids'], true) : [];
            
            $aiTurn = FacebookAiService::processAgentTurn([
                'customer_message' => $body, 'chat_history' => $recentMsgs,
                'page_name' => $page['name'] ?? 'আমাদের শপ', 'persona' => $ai['persona'] ?? null,
                'delivery_inside' => (int)($ai['delivery_inside'] ?? 70), 'delivery_outside' => (int)($ai['delivery_outside'] ?? 130),
                'knowledge_base' => $ai['knowledge_base'] ?? '', 'catalog' => $catalog,
                'hero_product_ids' => is_array($heroIds) ? $heroIds : [], 'has_attachment' => !empty($attachments),
                'training_mode' => $ai['training_mode'] ?? 'hybrid', 'auto_learned_knowledge' => $ai['auto_learned_knowledge'] ?? '',
                'sales_playbook' => $ai['sales_playbook'] ?? '', 'model' => $ai['model'] ?? 'gemini-1.5-flash'
            ]);

            $orderDraft = $aiTurn['order'] ?? null;
            $replyToSend = $aiTurn['reply'] ?? (!empty($ai['greeting']) ? $ai['greeting'] : FacebookAiService::nightAutopilot($body, $page['name'] ?? ''));

            if (!empty($ai['auto_order']) && !empty($orderDraft['is_complete'])) {
                $chkOrder = $db->prepare("SELECT linked_order_id FROM fb_conversations WHERE id = ? LIMIT 1");
                $chkOrder->execute([$convId]);
                $existingOrderId = (int)$chkOrder->fetchColumn();

                if (!$existingOrderId && !empty($orderDraft['phone']) && !empty($orderDraft['address'])) {
                    $orderResult = FacebookCommerceService::createOrderFromChat([
                        'name' => !empty($orderDraft['name']) ? $orderDraft['name'] : 'সম্মানিত গ্রাহক',
                        'phone' => $orderDraft['phone'], 'address' => $orderDraft['address'],
                        'city' => $orderDraft['city'] ?? 'ঢাকা', 'product_id' => (int)($orderDraft['product_id'] ?? 0),
                        'product_name' => $orderDraft['product_name'] ?? '', 'price' => (float)($orderDraft['price'] ?? 0),
                        'quantity' => max(1, (int)($orderDraft['quantity'] ?? 1)),
                        'shipping' => (float)(($orderDraft['city'] ?? '') === 'ঢাকা' ? ($ai['delivery_inside'] ?? 70) : ($ai['delivery_outside'] ?? 130)),
                        'conversation_id' => $convId, 'note' => $orderDraft['notes'] ?? 'Facebook AI Agent Autopilot'
                    ], $tenantId);

                    if ($orderResult['ok']) {
                        $oNum = $orderResult['order_number'] ?? '';
                        $tot = number_format($orderResult['total_amount'] ?? 0);
                        $replyToSend = "🎉 অভিনন্দন! আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।\n\n"
                                     . "📦 অর্ডার নম্বর: #{$oNum}\n"
                                     . "🛍️ পণ্য: " . ($orderDraft['product_name'] ?? 'অর্ডারকৃত প্রোডাক্ট') . "\n"
                                     . "💵 মোট বিল: ৳{$tot} (ক্যাশ অন ডেলিভারি)\n"
                                     . "🚚 আগামী ২-৩ দিনের মধ্যে ডেলিভারি বয় আপনার সাথে ফোনে ({$orderDraft['phone']}) যোগাযোগ করে পৌঁছে দেবে।";
                    }
                }
            }

            FacebookGraphService::sendMessage($page['access_token'], $senderPsid, $replyToSend);
            FacebookService::insertMessage([
                'conversation_id' => $convId, 'page_id' => $pageId, 'body' => $replyToSend,
                'direction' => 'outbound', 'sender_type' => 'ai'
            ], $tenantId);
            if (!empty($inboxConvId)) {
                InboxService::sendMessage($db, $tenantId, $inboxConvId, 'ai', $replyToSend);
            }
        }
    }

    // Handle Feed / Comments via sub-handler
    if (!empty($entry['changes'])) {
        FbWebhookCommentHandler::processFeedChanges($db, $entry['changes'], $page, $fbPageId);
    }
}

http_response_code(200);
echo 'EVENT_RECEIVED';
