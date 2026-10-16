<?php
/**
 * api_facebook.php - AJAX Dispatcher for Facebook Hub Operations
 * Strict 200-300 lines limit enforced (Global Rule 3: < 195 lines).
 * @version 2.0.0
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

try {
    if (FacebookApiAiHandler::handle($action, $tenantId)) {
        exit;
    }

    switch ($action) {
        case 'fetch_meta_pages':
            $token = trim($_POST['user_token'] ?? '');
            if (strlen($token) < 15) throw new Exception('সঠিক User Access Token দিন।');
            echo json_encode(FacebookGraphService::fetchPages($token));
            break;

        case 'connect_page':
            $pageData = ['fb_page_id' => trim($_POST['fb_page_id'] ?? ''), 'name' => trim($_POST['name'] ?? 'Untitled Page'), 'category' => trim($_POST['category'] ?? 'Business'), 'picture_url' => trim($_POST['picture_url'] ?? ''), 'access_token' => trim($_POST['access_token'] ?? ''), 'is_active' => 1, 'webhook_subscribed' => 1];
            if (empty($pageData['fb_page_id']) || empty($pageData['access_token'])) throw new Exception('Page ID এবং Page Access Token আবশ্যক।');
            $pageId = FacebookService::savePage($pageData, $tenantId);
            echo json_encode(['ok' => true, 'page_id' => $pageId, 'message' => 'পেজ সফলভাবে কানেক্ট হয়েছে!']);
            break;

        case 'toggle_page':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $isActive = (int)($_POST['is_active'] ?? 1);
            baby_katha_db()->prepare("UPDATE fb_pages SET is_active = ? WHERE id = ? AND tenant_id = ?")->execute([$isActive, $pageId, $tenantId]);
            echo json_encode(['ok' => true]);
            break;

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

        case 'test_token':
            echo json_encode(FacebookGraphService::testTokenHealth(trim($_POST['token'] ?? '')));
            break;

        case 'assign_page':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $employeeId = (int)($_POST['employee_id'] ?? 0);
            if (!$pageId || !$employeeId) throw new Exception('পেজ ও কর্মী নির্বাচন আবশ্যক।');
            $ins = baby_katha_db()->prepare("INSERT INTO fb_page_assignments (tenant_id, page_id, employee_id, role) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE role = VALUES(role)");
            $ins->execute([$tenantId, $pageId, $employeeId, trim($_POST['role'] ?? 'operator')]);
            echo json_encode(['ok' => true, 'message' => 'কর্মী পেজে সফলভাবে যুক্ত হয়েছেন!']);
            break;

        case 'remove_assignment':
            $assignmentId = (int)($_POST['assignment_id'] ?? 0);
            if (!$assignmentId) throw new Exception('আইডি পাওয়া যায়নি।');
            baby_katha_db()->prepare("DELETE FROM fb_page_assignments WHERE id = ? AND tenant_id = ?")->execute([$assignmentId, $tenantId]);
            echo json_encode(['ok' => true, 'message' => 'অ্যাসাইনমেন্ট বাতিল করা হয়েছে!']);
            break;

        case 'batch_import_pages':
            $pagesList = json_decode($_POST['pages'] ?? '', true);
            if (!is_array($pagesList) || empty($pagesList)) throw new Exception('অবৈধ পেজ ডেটা।');
            $imported = 0;
            foreach ($pagesList as $p) {
                $fbid = trim($p['facebook_page_id'] ?? '');
                $token = trim($p['page_access_token'] ?? '');
                if (empty($fbid) || empty($token)) continue;
                $pageId = FacebookService::savePage([
                    'fb_page_id' => $fbid, 'name' => trim($p['page_name'] ?? 'Untitled Page'), 'category' => 'E-commerce / Retail',
                    'picture_url' => 'https://graph.facebook.com/v21.0/' . $fbid . '/picture?type=large',
                    'access_token' => $token, 'is_active' => !empty($p['is_token_valid']) ? 1 : 0, 'webhook_subscribed' => 1
                ], $tenantId);
                if (!FacebookService::getAiSettings($tenantId, $pageId)) {
                    FacebookService::saveAiSettings([
                        'page_id' => $pageId, 'mode' => !empty($p['ai_agent_enabled']) ? 'on' : 'off',
                        'persona' => 'বিনয়ী, সৎ, দ্রুত সেলস কনভার্সনে সহায়ক বাংলাদেশি ই-কমার্স এক্সপার্ট',
                        'greeting' => 'ধন্যবাদ মেসেজ দেওয়ার জন্য! আপনার নাম, ফোন নম্বর ও ডেলিভারি ঠিকানা লিখে রাখুন।'
                    ], $tenantId);
                }
                $imported++;
            }
            echo json_encode(['ok' => true, 'count' => $imported, 'message' => "মোট {$imported}টি পেজ সফলভাবে ইমপোর্ট হয়েছে!"]);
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
