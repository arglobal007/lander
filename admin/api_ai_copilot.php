<?php
declare(strict_types=1);

/**
 * api_ai_copilot.php - RESTful AJAX Controller for AiPraktor AI Co-Pilot & Knowledge Desk
 * Strict Line Limit: < 190 lines (Global Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

if (function_exists('baby_katha_require_admin')) {
    baby_katha_require_admin();
}

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
AiKnowledgeService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'get_copilot_data':
            $convId = !empty($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
            $custName = trim((string)($_GET['customer_name'] ?? ''));
            $messages = [];

            if ($convId > 0) {
                // Try inbox_messages first
                $stmt = $pdo->prepare("SELECT sender_type, message_text, created_at FROM inbox_messages WHERE conversation_id = ? ORDER BY id ASC LIMIT 20");
                $stmt->execute([$convId]);
                $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // If empty, check fb_messages
                if (empty($messages)) {
                    $fbStmt = $pdo->prepare("SELECT direction, body as message_text, created_at FROM fb_messages WHERE conversation_id = ? ORDER BY id ASC LIMIT 20");
                    $fbStmt->execute([$convId]);
                    $fbRows = $fbStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($fbRows as $r) {
                        $messages[] = [
                            'sender_type' => ($r['direction'] === 'inbound') ? 'customer' : 'agent',
                            'message_text' => $r['message_text'],
                            'created_at' => $r['created_at']
                        ];
                    }
                }
            }

            $copilot = AiKnowledgeService::generateCoPilotSuggestions($pdo, $tenantId, $messages, $custName);
            $unanswered = AiKnowledgeService::getUnansweredList($pdo, $tenantId, 'pending');

            echo json_encode([
                'success' => true,
                'copilot' => $copilot,
                'unanswered_count' => count($unanswered),
                'unanswered' => array_slice($unanswered, 0, 5)
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_knowledge':
            $category = trim((string)($_GET['category'] ?? 'all'));
            $list = AiKnowledgeService::getKnowledgeList($pdo, $tenantId, $category);
            echo json_encode(['success' => true, 'knowledge' => $list], JSON_UNESCAPED_UNICODE);
            break;

        case 'save_knowledge':
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true) ?: $_POST;
            $result = AiKnowledgeService::saveKnowledge($pdo, $tenantId, $data);
            if (!empty($result['ok'])) {
                echo json_encode(['success' => true, 'data' => $result], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => false, 'error' => $result['error'] ?? 'সংরক্ষণ ব্যর্থ হয়েছে।'], JSON_UNESCAPED_UNICODE);
            }
            break;

        case 'delete_knowledge':
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true) ?: $_POST;
            $id = (int)($data['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'ভুল আইডি দেওয়া হয়েছে।'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $deleted = AiKnowledgeService::deleteKnowledge($pdo, $tenantId, $id);
            echo json_encode(['success' => $deleted], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_unanswered':
            $status = trim((string)($_GET['status'] ?? 'pending'));
            $list = AiKnowledgeService::getUnansweredList($pdo, $tenantId, $status);
            echo json_encode(['success' => true, 'unanswered' => $list], JSON_UNESCAPED_UNICODE);
            break;

        case 'resolve_unanswered':
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true) ?: $_POST;
            $id = (int)($data['id'] ?? 0);
            $answer = trim((string)($data['answer'] ?? ''));
            $cat = trim((string)($data['category'] ?? 'general')) ?: 'general';
            $saveToKb = !empty($data['save_to_knowledge']);
            $convId = (int)($data['conversation_id'] ?? 0);

            if ($id <= 0 || $answer === '') {
                echo json_encode(['success' => false, 'error' => 'আইডি এবং উত্তর আবশ্যক।'], JSON_UNESCAPED_UNICODE);
                break;
            }

            $res = AiKnowledgeService::resolveUnanswered($pdo, $tenantId, $id, $answer, $saveToKb, $cat);
            if (!empty($data['send_to_chat']) && $convId > 0 && class_exists('InboxService')) {
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $answer);
                $res['sent_to_chat'] = true;
            }
            echo json_encode(['success' => !empty($res['ok']), 'result' => $res], JSON_UNESCAPED_UNICODE);
            break;

        case 'seed_data':
            AiKnowledgeService::seedDemoKnowledge($pdo, $tenantId);
            echo json_encode(['success' => true, 'message' => 'ডেমো ডাটা সফলভাবে সেট হয়েছে।'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট: ' . $action], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
