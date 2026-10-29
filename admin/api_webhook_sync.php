<?php
declare(strict_types=1);

/**
 * api_webhook_sync.php - RESTful Controller for Meta Webhook Stream & Omnichannel Auto-Sync
 * Strict Line Limit: < 190 lines (Global Rule 3).
 * Dual-Engine: Real-time Webhook Status, Inbound Simulation & Backfill Sync.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
InboxService::ensureSchema($pdo);
AiKnowledgeService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'status':
            $siteUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store';
            $webhookUrl = $siteUrl . '/webhook_facebook.php';
            $verifyToken = !empty($_ENV['META_WEBHOOK_VERIFY_TOKEN']) ? $_ENV['META_WEBHOOK_VERIFY_TOKEN'] : (defined('META_WEBHOOK_VERIFY_TOKEN') ? META_WEBHOOK_VERIFY_TOKEN : 'khajurabazar_meta_webhook_2026');

            $pagesStmt = $pdo->prepare("SELECT id, name, fb_page_id, is_active FROM fb_pages WHERE tenant_id = ? ORDER BY id ASC");
            $pagesStmt->execute([$tenantId]);
            $pages = $pagesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $statStmt = $pdo->prepare("SELECT 
                COUNT(*) as total_convs,
                SUM(CASE WHEN channel = 'messenger' THEN 1 ELSE 0 END) as messenger_convs,
                SUM(CASE WHEN channel = 'whatsapp' THEN 1 ELSE 0 END) as whatsapp_convs,
                SUM(CASE WHEN channel = 'comment' THEN 1 ELSE 0 END) as comment_convs
                FROM inbox_conversations WHERE tenant_id = ?");
            $statStmt->execute([$tenantId]);
            $stats = $statStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $lastMsgStmt = $pdo->prepare("SELECT created_at FROM inbox_messages WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
            $lastMsgStmt->execute([$tenantId]);
            $lastActivity = $lastMsgStmt->fetchColumn() ?: 'কোনো মেসেজ নেই';

            echo json_encode([
                'success' => true,
                'webhook_url' => $webhookUrl,
                'verify_token' => $verifyToken,
                'connected_pages' => $pages,
                'stats' => $stats,
                'last_activity' => $lastActivity
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'sync_recent_messages':
            // Backfill any unsynced fb_conversations into inbox_conversations
            $fbStmt = $pdo->prepare("SELECT c.*, p.name as page_name FROM fb_conversations c 
                LEFT JOIN fb_pages p ON p.id = c.page_id 
                WHERE c.tenant_id = ? ORDER BY c.last_message_at DESC LIMIT 50");
            $fbStmt->execute([$tenantId]);
            $fbConvs = $fbStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $syncedCount = 0;
            foreach ($fbConvs as $fbC) {
                $psid = (string)$fbC['psid'];
                $custName = (string)($fbC['customer_name'] ?: 'Facebook User');
                $lastMsg = (string)($fbC['last_message_preview'] ?: 'মেসেজ');

                // Check if already in inbox_conversations
                $inbStmt = $pdo->prepare("SELECT id FROM inbox_conversations WHERE tenant_id = ? AND channel = 'messenger' AND external_sender_id = ? LIMIT 1");
                $inbStmt->execute([$tenantId, $psid]);
                $inbConvId = (int)$inbStmt->fetchColumn();

                if (!$inbConvId) {
                    $ins = $pdo->prepare("INSERT INTO inbox_conversations (tenant_id, channel, external_sender_id, customer_name, last_message_text, last_message_at, status) 
                        VALUES (?, 'messenger', ?, ?, ?, ?, 'open')");
                    $ins->execute([$tenantId, $psid, $custName, $lastMsg, $fbC['last_message_at'] ?: date('Y-m-d H:i:s')]);
                    $inbConvId = (int)$pdo->lastInsertId();
                    $syncedCount++;

                    // Pull messages for this conversation
                    $mStmt = $pdo->prepare("SELECT * FROM fb_messages WHERE conversation_id = ? ORDER BY id ASC LIMIT 20");
                    $mStmt->execute([(int)$fbC['id']]);
                    $msgs = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    foreach ($msgs as $m) {
                        $sType = ($m['direction'] === 'inbound') ? 'customer' : (($m['sender_type'] === 'ai') ? 'ai' : 'agent');
                        $mIns = $pdo->prepare("INSERT INTO inbox_messages (tenant_id, conversation_id, sender_type, sender_name, message_type, message_text, is_read, created_at) 
                            VALUES (?, ?, ?, ?, 'text', ?, 1, ?)");
                        $mIns->execute([$tenantId, $inbConvId, $sType, ($sType === 'customer' ? $custName : 'AiPraktor'), $m['body'], $m['created_at']]);
                    }
                }
            }

            echo json_encode(['success' => true, 'synced_conversations' => $syncedCount, 'message' => "{$syncedCount}টি ফেসবুক কনভার্সন অমনি-ইনবক্সে সিঙ্ক হয়েছে।"], JSON_UNESCAPED_UNICODE);
            break;

        case 'simulate_inbound':
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true) ?: $_POST;

            $channel = trim((string)($data['channel'] ?? 'messenger')) ?: 'messenger';
            $senderId = trim((string)($data['sender_id'] ?? 'sim_' . time()));
            $name = trim((string)($data['customer_name'] ?? 'সিমুলেশন গ্রাহক'));
            $text = trim((string)($data['message_text'] ?? 'হ্যালো, ডেলিভারি চার্জ কত এবং পণ্য পেতে কত দিন লাগবে?'));

            // Record into Omnichannel Inbox
            $convId = InboxService::recordInboundMessage($pdo, $tenantId, $channel, $senderId, $name, $text, [
                'type' => 'text',
                'source' => 'simulation'
            ]);

            // Autonomous AI response generator
            $autoReply = !empty($data['auto_reply']);
            $aiReplyText = null;
            if ($autoReply) {
                $copilot = AiKnowledgeService::generateCoPilotSuggestions($pdo, $tenantId, [
                    ['sender_type' => 'customer', 'message_text' => $text]
                ], $name);

                $aiReplyText = $copilot['suggestions'][0]['text'] ?? "জি {$name}, আমাদের শপে স্বাগতম! আমরা দ্রুত আপনার প্রশ্নের উত্তর দিচ্ছি।";
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $aiReplyText);
            }

            echo json_encode([
                'success' => true,
                'conversation_id' => $convId,
                'customer_message' => $text,
                'ai_reply' => $aiReplyText,
                'message' => 'ইনকামিং মেসেজ সফলভাবে সিমুলেট এবং অমনি-ইনবক্সে রেকর্ড হয়েছে।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'অজ্ঞাত অ্যাকশন: ' . $action], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
