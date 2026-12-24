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
require_once __DIR__ . '/../includes/services/facebook_sync_service.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
InboxService::ensureSchema($pdo);
AiKnowledgeService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'status':
            $siteUrl = function_exists('baby_katha_tenant_base_url') ? baby_katha_tenant_base_url() : (defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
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
            // Throttled Graph API pull for active pages when background auto-sync runs
            $graphPagesSynced = 0;
            if (!empty($_GET['auto_graph']) || !empty($_GET['sync_graph'])) {
                $pStmt = $pdo->prepare("SELECT id FROM fb_pages WHERE tenant_id = ? AND is_active = 1 AND access_token != '' AND (last_synced_at IS NULL OR last_synced_at <= DATE_SUB(NOW(), INTERVAL 20 SECOND)) ORDER BY COALESCE(last_synced_at, '1970-01-01 00:00:00') ASC LIMIT 2");
                $pStmt->execute([$tenantId]);
                $duePages = $pStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                foreach ($duePages as $pId) {
                    $gRes = FacebookSyncService::syncPage((int)$pId, $tenantId, 10);
                    if (!empty($gRes['ok'])) $graphPagesSynced++;
                }
            }

            // Backfill & incremental update from fb_conversations into inbox_conversations
            $fbStmt = $pdo->prepare("SELECT c.*, p.name as page_name FROM fb_conversations c 
                LEFT JOIN fb_pages p ON p.id = c.page_id 
                WHERE c.tenant_id = ? ORDER BY c.last_message_at DESC LIMIT 50");
            $fbStmt->execute([$tenantId]);
            $fbConvs = $fbStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $syncedCount = 0;
            $newMsgsCount = 0;
            foreach ($fbConvs as $fbC) {
                $psid = (string)$fbC['psid'];
                $custName = (string)($fbC['customer_name'] ?: 'Facebook User');
                $lastMsg = (string)($fbC['last_message_preview'] ?: 'মেসেজ');
                $fbLastAt = (string)($fbC['last_message_at'] ?: date('Y-m-d H:i:s'));

                $inbStmt = $pdo->prepare("SELECT id, last_message_at FROM inbox_conversations WHERE tenant_id = ? AND channel = 'messenger' AND external_sender_id = ? LIMIT 1");
                $inbStmt->execute([$tenantId, $psid]);
                $inbRow = $inbStmt->fetch(PDO::FETCH_ASSOC);
                $inbConvId = $inbRow ? (int)$inbRow['id'] : 0;

                if (!$inbConvId) {
                    $ins = $pdo->prepare("INSERT INTO inbox_conversations (tenant_id, channel, external_sender_id, customer_name, last_message_text, last_message_at, status) 
                        VALUES (?, 'messenger', ?, ?, ?, ?, 'open')");
                    $ins->execute([$tenantId, $psid, $custName, $lastMsg, $fbLastAt]);
                    $inbConvId = (int)$pdo->lastInsertId();
                    $syncedCount++;
                    $sinceAt = '1970-01-01 00:00:00';
                } else {
                    $inbLastAt = (string)($inbRow['last_message_at'] ?: '1970-01-01 00:00:00');
                    if (strtotime($fbLastAt) <= strtotime($inbLastAt)) {
                        continue;
                    }
                    $maxStmt = $pdo->prepare("SELECT COALESCE(MAX(created_at), '1970-01-01 00:00:00') FROM inbox_messages WHERE tenant_id = ? AND conversation_id = ?");
                    $maxStmt->execute([$tenantId, $inbConvId]);
                    $sinceAt = (string)$maxStmt->fetchColumn();
                    $pdo->prepare("UPDATE inbox_conversations SET customer_name = ?, last_message_text = ?, last_message_at = ?, status = 'open' WHERE id = ? AND tenant_id = ?")
                        ->execute([$custName, $lastMsg, $fbLastAt, $inbConvId, $tenantId]);
                    $syncedCount++;
                }

                $mStmt = $pdo->prepare("SELECT * FROM fb_messages WHERE conversation_id = ? AND created_at > ? ORDER BY created_at ASC, id ASC LIMIT 20");
                $mStmt->execute([(int)$fbC['id'], $sinceAt]);
                $msgs = $mStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($msgs as $m) {
                    $sType = ($m['direction'] === 'inbound') ? 'customer' : (($m['sender_type'] === 'ai') ? 'ai' : 'agent');
                    $metaJson = null;
                    $msgType = 'text';
                    if (!empty($m['attachments'])) {
                        $decodedAtts = json_decode((string)$m['attachments'], true);
                        if (is_array($decodedAtts) && !empty($decodedAtts)) {
                            $msgType = (string)($decodedAtts[0]['type'] ?? 'file');
                            $metaJson = json_encode(['attachments' => $decodedAtts], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        }
                    }
                    $mIns = $pdo->prepare("INSERT INTO inbox_messages (tenant_id, conversation_id, sender_type, sender_name, message_type, message_text, metadata_json, is_read, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)");
                    $mIns->execute([$tenantId, $inbConvId, $sType, ($sType === 'customer' ? $custName : 'AiPraktor'), $msgType, $m['body'], $metaJson, $m['created_at']]);
                    $newMsgsCount++;
                }
            }

            echo json_encode([
                'success' => true,
                'graph_pages_synced' => $graphPagesSynced,
                'synced_conversations' => $syncedCount,
                'new_messages' => $newMsgsCount,
                'message' => "{$syncedCount}টি ফেসবুক কনভার্সন ও {$newMsgsCount}টি নতুন মেসেজ অমনি-ইনবক্সে সিঙ্ক হয়েছে।"
            ], JSON_UNESCAPED_UNICODE);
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
