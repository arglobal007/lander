<?php
declare(strict_types=1);

/**
 * api_ai_brain.php - RESTful AJAX Controller for AI Brain, Knowledge Base & Co-Pilot
 * Strict 200-300 lines limit enforced (Global Rule 3: safe buffer < 130 lines).
 * Security: baby_katha_require_admin(), Tenant isolation, JSON sanitized response.
 * 
 * @version 2.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';
require_once __DIR__ . '/../includes/services/ai_copilot_service.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/includes/controllers/ai_brain/ai_brain_copilot_handler.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    if (AiBrainCopilotHandler::handle($action, $pdo, $tenantId)) {
        exit;
    }

    switch ($action) {
        case 'get_rules':
            $cat = $_GET['category'] ?? 'all';
            $q = trim((string)($_GET['q'] ?? ''));
            $rules = AiKnowledgeService::getRules($pdo, $tenantId, $cat, $q);
            echo json_encode(['success' => true, 'rules' => $rules]);
            break;

        case 'save_rule':
            $data = [
                'id' => (int)($_POST['id'] ?? 0),
                'category' => trim((string)($_POST['category'] ?? 'rules')),
                'topic' => trim((string)($_POST['topic'] ?? '')),
                'keywords' => trim((string)($_POST['keywords'] ?? '')),
                'content' => trim((string)($_POST['content'] ?? '')),
                'is_active' => isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ];
            $savedId = AiKnowledgeService::saveRule($pdo, $tenantId, $data);
            echo json_encode(['success' => true, 'id' => $savedId, 'message' => 'নলেজ রুল সফলভাবে সংরক্ষিত হয়েছে।']);
            break;

        case 'delete_rule':
            $ruleId = (int)($_POST['id'] ?? 0);
            if ($ruleId <= 0) {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড রুল আইডি।']);
                exit;
            }
            AiKnowledgeService::deleteRule($pdo, $tenantId, $ruleId);
            echo json_encode(['success' => true, 'message' => 'রুল ডিলিট করা হয়েছে।']);
            break;

        case 'get_unanswered':
            $status = (string)($_GET['status'] ?? 'pending');
            $list = AiKnowledgeService::getUnansweredQueries($pdo, $tenantId, $status);
            echo json_encode(['success' => true, 'queries' => $list]);
            break;

        case 'teach_ai':
            $queryId = (int)($_POST['query_id'] ?? 0);
            $content = trim((string)($_POST['content'] ?? ''));
            $topic = trim((string)($_POST['topic'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'rules')) ?: 'rules';
            $keywords = trim((string)($_POST['keywords'] ?? ''));

            if ($queryId <= 0 || $content === '') {
                echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড কোয়েরি আইডি বা খালি উত্তর।']);
                exit;
            }

            if ($topic === '') {
                $qStmt = $pdo->prepare("SELECT `query_text` FROM `ai_unanswered_queries` WHERE `id` = ? AND `tenant_id` = ?");
                $qStmt->execute([$queryId, $tenantId]);
                $qText = (string)($qStmt->fetchColumn() ?: 'অজানা প্রশ্ন');
                $topic = mb_substr($qText, 0, 50);
                if ($keywords === '') $keywords = $qText;
            }

            $ruleData = [
                'topic' => $topic,
                'content' => $content,
                'category' => $category,
                'keywords' => $keywords
            ];

            $newRuleId = AiKnowledgeService::teachAi($pdo, $tenantId, $queryId, $ruleData);
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $sent = false;
            if ($convId > 0 && !empty($_POST['send_message']) && class_exists('InboxService')) {
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $content);
                $sent = true;
            }

            echo json_encode([
                'success' => true,
                'rule_id' => $newRuleId,
                'content' => $content,
                'sent' => $sent,
                'message' => 'এআই নতুন উত্তর সফলভাবে শিখে নিয়েছে!'
            ]);
            break;

        case 'ignore_unanswered':
            $queryId = (int)($_POST['query_id'] ?? 0);
            if ($queryId > 0) {
                $up = $pdo->prepare("UPDATE `ai_unanswered_queries` SET `status` = 'ignored' WHERE `id` = ? AND `tenant_id` = ?");
                $up->execute([$queryId, $tenantId]);
            }
            echo json_encode(['success' => true]);
            break;

        case 'test_brain':
            require_once __DIR__ . '/../includes/services/ai_intent_service.php';
            $question = trim((string)($_POST['question'] ?? ''));
            $res = AiIntentService::evaluateAndRespond($pdo, $tenantId, $question);
            echo json_encode(['success' => true, 'result' => $res]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট।']);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
