<?php
/**
 * api_facebook.php - AJAX Dispatcher for Facebook Hub Operations
 * Strict 200-300 lines limit enforced (Global Rule 3: safe buffer < 130 lines).
 * @version 2.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? $_POST['action'] ?? '';

require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/facebook_graph_service.php';
require_once __DIR__ . '/../includes/services/facebook_ai_service.php';
require_once __DIR__ . '/../includes/services/facebook_commerce_service.php';
require_once __DIR__ . '/includes/controllers/facebook/facebook_api_ai_handler.php';
require_once __DIR__ . '/includes/controllers/facebook/facebook_api_page_handler.php';

try {
    if (FacebookApiAiHandler::handle($action, $tenantId)) {
        exit;
    }
    if (FacebookApiPageHandler::handle($action, $tenantId)) {
        exit;
    }

    switch ($action) {
        case 'get_conversations':
            $pageId = !empty($_GET['page_id']) ? (int)$_GET['page_id'] : null;
            $convs = FacebookService::getConversations($tenantId, $pageId, $_GET['filter'] ?? '');
            echo json_encode(['ok' => true, 'conversations' => $convs]);
            break;

        case 'get_messages':
            $msgs = FacebookService::getMessages((int)($_GET['conversation_id'] ?? 0), $tenantId);
            echo json_encode(['ok' => true, 'messages' => $msgs]);
            break;

        case 'send_message':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $pageId = (int)($_POST['page_id'] ?? 0);
            $body = trim($_POST['body'] ?? '');
            if (empty($body)) throw new Exception('মেসেজ খালি হতে পারে না।');

            $db = baby_katha_db();
            $page = FacebookService::getPage($pageId, $tenantId);
            $convStmt = $db->prepare("SELECT psid FROM fb_conversations WHERE id = ? AND tenant_id = ?");
            $convStmt->execute([$convId, $tenantId]);
            $conv = $convStmt->fetch(PDO::FETCH_ASSOC);

            if ($page && !empty($page['access_token']) && $conv && !empty($conv['psid'])) {
                FacebookGraphService::sendMessage($page['access_token'], $conv['psid'], $body);
            }

            $adminId = $_SESSION['admin_user_id'] ?? null;
            $msgId = FacebookService::insertMessage([
                'conversation_id' => $convId, 'page_id' => $pageId, 'body' => $body,
                'direction' => 'outbound', 'sender_type' => 'agent', 'sent_by' => $adminId
            ], $tenantId);
            echo json_encode(['ok' => true, 'message_id' => $msgId]);
            break;

        case 'create_post':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            $mediaUrl = trim($_POST['media_url'] ?? '');
            $scheduledAt = !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : null;
            if (empty($message)) throw new Exception('পোস্টের টেক্সট লিখুন।');

            $page = FacebookService::getPage($pageId, $tenantId);
            $fbPostId = null;
            $status = $scheduledAt ? 'scheduled' : 'published';
            if (!$scheduledAt && $page && !empty($page['access_token'])) {
                $gRes = FacebookGraphService::publishPost($page['access_token'], $page['fb_page_id'], $message, $mediaUrl ?: null);
                if (!empty($gRes['ok'])) $fbPostId = $gRes['data']['id'] ?? null;
            }

            $db = baby_katha_db();
            $ins = $db->prepare("INSERT INTO fb_posts (tenant_id, page_id, fb_post_id, message, media_url, scheduled_at, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $ins->execute([$tenantId, $pageId, $fbPostId, $message, $mediaUrl ?: null, $scheduledAt, $status]);
            echo json_encode(['ok' => true, 'message' => $scheduledAt ? 'পোস্ট শিডিউল করা হয়েছে!' : 'পোস্ট সফলভাবে পাবলিশ হয়েছে!']);
            break;

        case 'extract_order':
            echo json_encode(FacebookAiService::extractOrderDraft(trim($_POST['chat_history'] ?? '')));
            break;

        case 'create_order_from_chat':
            echo json_encode(FacebookCommerceService::createOrderFromChat($_POST, $tenantId));
            break;

        case 'save_rule':
            $keyword = trim($_POST['keyword'] ?? '');
            if (empty($keyword)) throw new Exception('কিওয়ার্ড আবশ্যক।');
            $db = baby_katha_db();
            $stmt = $db->prepare("INSERT INTO fb_comment_rules (tenant_id, page_id, keyword, reply_text, hide_comment, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$tenantId, !empty($_POST['page_id']) ? (int)$_POST['page_id'] : null, $keyword, trim($_POST['reply_text'] ?? ''), (int)($_POST['hide_comment'] ?? 0)]);
            echo json_encode(['ok' => true, 'message' => 'রুল যুক্ত হয়েছে!']);
            break;

        case 'save_quick_reply':
            $title = trim($_POST['title'] ?? '');
            $body = trim($_POST['body'] ?? '');
            if (empty($title) || empty($body)) throw new Exception('টাইটেল ও টেক্সট আবশ্যক।');
            $db = baby_katha_db();
            $stmt = $db->prepare("INSERT INTO fb_quick_replies (tenant_id, title, shortcut, body) VALUES (?, ?, ?, ?)");
            $stmt->execute([$tenantId, $title, trim($_POST['shortcut'] ?? ''), $body]);
            echo json_encode(['ok' => true, 'message' => 'কুইক রিপ্লাই সেভ হয়েছে!']);
            break;

        case 'reply_comment':
            $commentId = trim($_POST['comment_id'] ?? '');
            $replyText = trim($_POST['reply_text'] ?? '');
            $pageId = (int)($_POST['page_id'] ?? 0);
            if (empty($commentId) || empty($replyText)) throw new Exception('কমেন্ট আইডি ও উত্তর আবশ্যক।');

            $db = baby_katha_db();
            if (!$pageId) {
                $pst = $db->prepare("SELECT page_id FROM fb_comments WHERE comment_id = ? AND tenant_id = ? LIMIT 1");
                $pst->execute([$commentId, $tenantId]);
                $pageId = (int)$pst->fetchColumn();
            }

            $page = FacebookService::getPage($pageId, $tenantId);
            if ($page && !empty($page['access_token'])) {
                FacebookGraphService::replyComment($page['access_token'], $commentId, $replyText);
            }

            $up = $db->prepare("UPDATE fb_comments SET reply_text = ?, status = 'replied' WHERE comment_id = ? AND tenant_id = ?");
            $up->execute([$replyText, $commentId, $tenantId]);
            echo json_encode(['ok' => true, 'message' => 'কমেন্টের উত্তর সফলভাবে পাঠানো হয়েছে!']);
            break;

        case 'sync_conversations':
            $pageId = (int)($_POST['page_id'] ?? 0);
            if (!$pageId) throw new Exception('পেজ নির্বাচন করুন।');
            require_once __DIR__ . '/../includes/services/facebook_sync_service.php';
            echo json_encode(FacebookSyncService::syncPage($pageId, $tenantId));
            break;

        default:
            echo json_encode(['ok' => false, 'error' => 'অজ্ঞাত অ্যাকশন: ' . htmlspecialchars($action)]);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
