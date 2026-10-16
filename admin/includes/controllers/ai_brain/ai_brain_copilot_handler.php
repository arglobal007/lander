<?php
declare(strict_types=1);

/**
 * AI Brain Co-Pilot and Bulk Knowledge Handler
 * Handles smart suggestions, conversation summaries, and knowledge export/import.
 * Extracted from api_ai_brain.php respecting FAANG Modular Rule 3 (< 100 lines safe buffer).
 * 
 * @version 1.0.0
 */

final class AiBrainCopilotHandler
{
    public static function handle(string $action, PDO $pdo, int $tenantId): bool
    {
        switch ($action) {
            case 'copilot_suggest':
                $convId = (int)($_GET['conversation_id'] ?? ($_POST['conversation_id'] ?? 0));
                if ($convId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড চ্যাট আইডি।']);
                    return true;
                }
                $messages = InboxService::getMessages($pdo, $tenantId, $convId);
                $suggestions = AiCopilotService::generateSmartReplies($pdo, $tenantId, $messages);

                $unStmt = $pdo->prepare("SELECT id, conversation_id, query_text, created_at FROM `ai_unanswered_queries` WHERE `tenant_id` = ? AND `status` = 'pending' AND (`conversation_id` = ? OR `conversation_id` IS NULL) ORDER BY (`conversation_id` = ?) DESC, id DESC LIMIT 2");
                $unStmt->execute([$tenantId, $convId, $convId]);
                $unanswered = $unStmt->fetchAll(PDO::FETCH_ASSOC);

                $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `ai_unanswered_queries` WHERE `tenant_id` = ? AND `status` = 'pending'");
                $cntStmt->execute([$tenantId]);
                $pendingCount = (int)$cntStmt->fetchColumn();

                echo json_encode([
                    'success' => true,
                    'suggestions' => $suggestions,
                    'unanswered' => $unanswered,
                    'unanswered_count' => $pendingCount
                ]);
                return true;

            case 'copilot_summarize':
                $convId = (int)($_GET['conversation_id'] ?? ($_POST['conversation_id'] ?? 0));
                if ($convId <= 0) {
                    echo json_encode(['success' => false, 'message' => 'ইনভ্যালিড চ্যাট আইডি।']);
                    return true;
                }
                $messages = InboxService::getMessages($pdo, $tenantId, $convId);
                $summaryRes = AiCopilotService::summarizeConversation($pdo, $tenantId, $messages);
                echo json_encode(['success' => true, 'data' => $summaryRes]);
                return true;

            case 'export_knowledge':
                require_once __DIR__ . '/../../../../includes/services/ai_knowledge_bulk_service.php';
                $format = (string)($_GET['format'] ?? 'json');
                if ($format === 'csv') {
                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="ai_knowledge_rules.csv"');
                    echo AiKnowledgeBulkService::exportRulesCsv($pdo, $tenantId);
                } else {
                    header('Content-Type: application/json; charset=utf-8');
                    header('Content-Disposition: attachment; filename="ai_knowledge_rules.json"');
                    echo AiKnowledgeBulkService::exportRulesJson($pdo, $tenantId);
                }
                exit;

            case 'import_knowledge':
                require_once __DIR__ . '/../../../../includes/services/ai_knowledge_bulk_service.php';
                $format = (string)($_POST['format'] ?? 'json');
                $content = '';
                if (!empty($_FILES['file']['tmp_name'])) {
                    $content = (string)file_get_contents($_FILES['file']['tmp_name']);
                    $origName = strtolower((string)($_FILES['file']['name'] ?? ''));
                    if (str_ends_with($origName, '.csv')) $format = 'csv';
                } elseif (!empty($_POST['content'])) {
                    $content = trim((string)$_POST['content']);
                }

                if ($content === '') {
                    echo json_encode(['success' => false, 'message' => 'কোনো ফাইল বা ডাটা পাওয়া যায়নি।']);
                    return true;
                }

                $res = ($format === 'csv')
                    ? AiKnowledgeBulkService::importRulesCsv($pdo, $tenantId, $content)
                    : AiKnowledgeBulkService::importRulesJson($pdo, $tenantId, $content);

                echo json_encode(['success' => true, 'result' => $res]);
                return true;

            default:
                return false;
        }
    }
}
