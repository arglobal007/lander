<?php
declare(strict_types=1);

/**
 * KhajuraBazar Post Comment Automation API Controller
 * Provides endpoints for live comment logging, auto-reply simulation, and 20h bump triggering
 * 
 * Strict Line Limit: < 160 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/inbox_comment_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'load_comments':
            $comments = InboxCommentService::getComments($pdo, $tenantId, 30);
            echo json_encode(['success' => true, 'comments' => $comments]);
            break;

        case 'simulate_comment':
            $name = trim((string)($_POST['name'] ?? 'নুসরাত জাহান'));
            $text = trim((string)($_POST['comment_text'] ?? 'আপু এটার প্রাইস কত? ঢাকার বাইরে ডেলিভারি হবে?'));
            $productId = (int)($_POST['product_id'] ?? 65);

            $data = [
                'commenter_name' => $name,
                'comment_text'   => $text,
                'post_id'        => 'post_reel_' . date('md'),
                'product_id'     => $productId
            ];

            $res = InboxCommentService::handleComment($pdo, $tenantId, $data);
            echo json_encode($res);
            break;

        case 'trigger_bump':
            $commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : null;
            $res = InboxCommentService::run20HourBump($pdo, $tenantId, $commentId);
            echo json_encode($res);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown comment action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
