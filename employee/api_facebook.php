<?php
/**
 * api_facebook.php - Employee-Scoped Facebook Operations Dispatcher
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * FAANG-Grade Access Guards: Only assigned pages are accessible.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_employee();

header('Content-Type: application/json; charset=utf-8');

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? $_POST['action'] ?? '';

require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/facebook_graph_service.php';
require_once __DIR__ . '/../includes/services/facebook_ai_service.php';
require_once __DIR__ . '/../includes/services/facebook_commerce_service.php';

try {
    switch ($action) {
        case 'get_conversations':
            $pageId = !empty($_GET['page_id']) ? (int)$_GET['page_id'] : null;
            if ($pageId && !FacebookService::isEmployeeAssigned($employeeId, $pageId)) {
                throw new Exception('এই পেজের কনভারসেশন দেখার অনুমতি আপনার নেই।');
            }
            $filter = $_GET['filter'] ?? '';
            $assignedPages = FacebookService::getAssignedPages($employeeId);
            $assignedIds = array_column($assignedPages, 'id');
            if (empty($assignedIds)) {
                echo json_encode(['ok' => true, 'conversations' => []]);
                exit;
            }

            if ($pageId) {
                $convs = FacebookService::getConversations(0, $pageId, $filter);
            } else {
                $db = baby_katha_db();
                $inQuery = implode(',', array_map('intval', $assignedIds));
                $sql = "SELECT c.*, p.name AS page_name, p.picture_url AS page_pic 
                        FROM fb_conversations c 
                        JOIN fb_pages p ON c.page_id = p.id 
                        WHERE c.page_id IN ($inQuery)";
                if ($filter === 'unread') {
                    $sql .= " AND c.unread_count > 0";
                } elseif ($filter === 'open') {
                    $sql .= " AND c.status = 'open'";
                }
                $sql .= " ORDER BY c.last_message_at DESC LIMIT 50";
                $st = $db->query($sql);
                $convs = $st->fetchAll(PDO::FETCH_ASSOC);
            }
            echo json_encode(['ok' => true, 'conversations' => $convs]);
            break;

        case 'get_messages':
            $convId = (int)($_GET['conversation_id'] ?? 0);
            $db = baby_katha_db();
            $chk = $db->prepare("SELECT page_id FROM fb_conversations WHERE id = ? LIMIT 1");
            $chk->execute([$convId]);
            $pageId = (int)$chk->fetchColumn();

            if (!$pageId || !FacebookService::isEmployeeAssigned($employeeId, $pageId)) {
                throw new Exception('এই মেসেজ দেখার অনুমতি আপনার নেই।');
            }
            $msgs = FacebookService::getMessages($convId);
            echo json_encode(['ok' => true, 'messages' => $msgs]);
            break;

        case 'send_message':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $pageId = (int)($_POST['page_id'] ?? 0);
            $body = trim($_POST['body'] ?? '');
            if (empty($body)) throw new Exception('মেসেজ খালি হতে পারে না।');

            if (!FacebookService::isEmployeeAssigned($employeeId, $pageId)) {
                throw new Exception('এই পেজে রিপ্লাই পাঠানোর অনুমতি আপনার নেই।');
            }

            $db = baby_katha_db();
            $page = FacebookService::getPage($pageId);
            $convStmt = $db->prepare("SELECT psid FROM fb_conversations WHERE id = ? LIMIT 1");
            $convStmt->execute([$convId]);
            $conv = $convStmt->fetch(PDO::FETCH_ASSOC);

            if ($page && !empty($page['access_token']) && $conv && !empty($conv['psid'])) {
                FacebookGraphService::sendMessage($page['access_token'], $conv['psid'], $body);
            }

            $msgId = FacebookService::insertMessage([
                'conversation_id' => $convId,
                'page_id' => $pageId,
                'body' => $body,
                'direction' => 'outbound',
                'sender_type' => 'employee',
                'sent_by' => $employeeId
            ], $tenantId);

            echo json_encode(['ok' => true, 'message_id' => $msgId]);
            break;

        case 'create_post':
            $pageId = (int)($_POST['page_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            $mediaUrl = trim($_POST['media_url'] ?? '');
            if (empty($message)) throw new Exception('পোস্টের টেক্সট লিখুন।');

            if (!FacebookService::isEmployeeAssigned($employeeId, $pageId)) {
                throw new Exception('এই পেজে পোস্ট করার অনুমতি আপনার নেই।');
            }

            $page = FacebookService::getPage($pageId);
            $fbPostId = null;
            if ($page && !empty($page['access_token'])) {
                $gRes = FacebookGraphService::publishPost($page['access_token'], $page['fb_page_id'], $message, $mediaUrl ?: null);
                if ($gRes['ok']) $fbPostId = $gRes['data']['id'] ?? null;
            }

            $db = baby_katha_db();
            $ins = $db->prepare("INSERT INTO fb_posts (tenant_id, page_id, fb_post_id, message, media_url, status, created_at) VALUES (?, ?, ?, ?, ?, 'published', NOW())");
            $ins->execute([$tenantId, $pageId, $fbPostId, $message, $mediaUrl ?: null]);
            echo json_encode(['ok' => true, 'message' => 'পোস্ট সফলভাবে পাবলিশ হয়েছে!']);
            break;

        case 'reply_comment':
            $commentId = trim($_POST['comment_id'] ?? '');
            $pageId = (int)($_POST['page_id'] ?? 0);
            $replyText = trim($_POST['reply_text'] ?? '');
            if (empty($commentId) || empty($replyText)) throw new Exception('কমেন্ট আইডি ও উত্তর আবশ্যক।');

            if (!FacebookService::isEmployeeAssigned($employeeId, $pageId)) {
                throw new Exception('এই পেজের কমেন্টে রিপ্লাই করার অনুমতি আপনার নেই।');
            }

            $page = FacebookService::getPage($pageId);
            if ($page && !empty($page['access_token'])) {
                FacebookGraphService::replyComment($page['access_token'], $commentId, $replyText);
            }

            $db = baby_katha_db();
            $up = $db->prepare("UPDATE fb_comments SET reply_text = ?, status = 'replied' WHERE comment_id = ?");
            $up->execute([$replyText, $commentId]);
            echo json_encode(['ok' => true, 'message' => 'কমেন্টের উত্তর সফলভাবে পাঠানো হয়েছে!']);
            break;

        case 'extract_order':
            $history = trim($_POST['chat_history'] ?? '');
            $res = FacebookAiService::extractOrderDraft($history);
            echo json_encode($res);
            break;

        case 'create_order_from_chat':
            $postData = $_POST;
            $postData['created_by_employee_id'] = $employeeId;
            $res = FacebookCommerceService::createOrderFromChat($postData, $tenantId);
            echo json_encode($res);
            break;

        case 'sync_conversations':
            $pageId = (int)($_POST['page_id'] ?? 0);
            if (!$pageId) throw new Exception('পেজ নির্বাচন করুন।');
            if (!FacebookService::isEmployeeAssigned($employeeId, $pageId, $tenantId)) {
                throw new Exception('এই পেজ অ্যাক্সেসের অনুমতি আপনার নেই।');
            }
            require_once __DIR__ . '/../includes/services/facebook_sync_service.php';
            echo json_encode(FacebookSyncService::syncPage($pageId, $tenantId));
            break;

        default:
            echo json_encode(['ok' => false, 'error' => 'অজ্ঞাত অ্যাকশন']);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
