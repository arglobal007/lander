<?php
declare(strict_types=1);

/**
 * KhajuraBazar AI Knowledge Desk & Co-Pilot API Controller
 * Provides endpoints for business rules management, self-learning, and co-pilot drafts
 * 
 * Strict Line Limit: < 120 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'get_rules':
            $rules = AiKnowledgeService::getKnowledgeRules($pdo, $tenantId);
            echo json_encode(['success' => true, 'rules' => $rules]);
            break;

        case 'save_rule':
            $ruleId = AiKnowledgeService::saveRule($pdo, $tenantId, $_POST);
            echo json_encode(['success' => true, 'rule_id' => $ruleId, 'message' => 'ব্যবসার নিয়ম সফলভাবে সংরক্ষিত হয়েছে।']);
            break;

        case 'delete_rule':
            $ruleId = (int)($_POST['rule_id'] ?? 0);
            $ok = AiKnowledgeService::deleteRule($pdo, $tenantId, $ruleId);
            echo json_encode(['success' => $ok, 'message' => 'নিয়মটি মুছে ফেলা হয়েছে।']);
            break;

        case 'get_unanswered':
            $questions = AiKnowledgeService::getUnansweredQuestions($pdo, $tenantId);
            echo json_encode(['success' => true, 'questions' => $questions]);
            break;

        case 'teach_answer':
            $qId = (int)($_POST['question_id'] ?? 0);
            $answer = trim((string)($_POST['answer'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'general'));
            if ($qId <= 0 || empty($answer)) {
                throw new InvalidArgumentException("প্রশ্ন আইডি এবং উত্তর আবশ্যক।");
            }
            $res = AiKnowledgeService::teachAnswer($pdo, $tenantId, $qId, $answer, $category);
            echo json_encode($res);
            break;

        case 'copilot_suggest':
            $convoId = (int)($_GET['conversation_id'] ?? ($_POST['conversation_id'] ?? 0));
            $draft = AiKnowledgeService::generateCoPilotDraft($pdo, $tenantId, $convoId);
            echo json_encode(['success' => true, 'data' => $draft]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown AI Knowledge action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
