<?php
declare(strict_types=1);

/**
 * Facebook API AI Operations Handler
 * Handles AI copy generation, turn responses, auto-learning and AI mode toggling.
 * Modular controller extracted from api_facebook.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

final class FacebookApiAiHandler
{
    public static function handle(string $action, int $tenantId): bool
    {
        switch ($action) {
            case 'generate_ai_copy':
                echo json_encode(FacebookAiService::generatePostCopy(trim($_POST['product'] ?? ''), trim($_POST['price'] ?? ''), trim($_POST['offer'] ?? '')));
                return true;

            case 'generate_ai_reply':
                $pid = (int)($_POST['page_id'] ?? 0);
                $ai = $pid ? (FacebookService::getAiSettings($tenantId, $pid) ?: []) : [];
                $page = $pid ? (FacebookService::getPage($pid, $tenantId) ?: []) : [];
                $heroIds = !empty($ai['hero_product_ids']) ? json_decode($ai['hero_product_ids'], true) : [];
                echo json_encode(FacebookAiService::processAgentTurn([
                    'customer_message' => trim($_POST['message'] ?? ''), 'page_name' => $page['name'] ?? 'আমাদের শপ',
                    'persona' => $ai['persona'] ?? null, 'model' => $ai['model'] ?? 'gemini-1.5-flash',
                    'delivery_inside' => (int)($ai['delivery_inside'] ?? 70), 'delivery_outside' => (int)($ai['delivery_outside'] ?? 130),
                    'knowledge_base' => $ai['knowledge_base'] ?? '', 'sales_playbook' => $ai['sales_playbook'] ?? '',
                    'auto_learned_knowledge' => $ai['auto_learned_knowledge'] ?? '', 'training_mode' => $ai['training_mode'] ?? 'hybrid',
                    'hero_product_ids' => is_array($heroIds) ? $heroIds : [], 'catalog' => FacebookCommerceService::getOrderProducts($tenantId)
                ]));
                return true;

            case 'run_ai_auto_learning':
                $pid = (int)($_POST['page_id'] ?? 0);
                if (!$pid) throw new Exception('পেজ নির্বাচন করুন।');
                require_once __DIR__ . '/../../../../includes/services/facebook_ai_learn_service.php';
                echo json_encode(FacebookAiLearnService::learnFromEmployeeChats($pid, $tenantId));
                return true;

            case 'save_ai_settings':
                $pageId = (int)($_POST['page_id'] ?? 0);
                if (!$pageId) throw new Exception('পেজ নির্বাচন করুন।');
                FacebookService::saveAiSettings($_POST, $tenantId);
                echo json_encode(['ok' => true, 'message' => 'AI সেটিংস সফলভাবে সংরক্ষিত হয়েছে!']);
                return true;

            case 'toggle_ai_page':
                $pageId = (int)($_POST['page_id'] ?? 0);
                $mode = trim($_POST['mode'] ?? 'off');
                if (!$pageId) throw new Exception('পেজ নির্বাচন করুন।');
                $existing = FacebookService::getAiSettings($tenantId, $pageId) ?: ['page_id' => $pageId];
                $existing['mode'] = $mode;
                FacebookService::saveAiSettings($existing, $tenantId);
                echo json_encode(['ok' => true, 'mode' => $mode]);
                return true;

            default:
                return false;
        }
    }
}
