<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'load_conversations':
            $filters = [
                'status'   => $_GET['status'] ?? 'open',
                'channel'  => $_GET['channel'] ?? 'all',
                'search'   => $_GET['q'] ?? '',
                'assigned' => $_GET['assigned'] ?? 'all',
            ];
            $list = InboxService::getConversations($pdo, $tenantId, $filters);
            echo json_encode(['success' => true, 'conversations' => $list]);
            break;

        case 'load_messages':
            $convId = (int)($_GET['conversation_id'] ?? 0);
            if ($convId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid conversation ID']);
                exit;
            }
            $messages = InboxService::getMessages($pdo, $tenantId, $convId);
            $dossier = InboxService::getCustomerDossier($pdo, $tenantId, null, $convId);
            echo json_encode(['success' => true, 'messages' => $messages, 'dossier' => $dossier]);
            break;

        case 'send_message':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $text = trim((string)($_POST['message_text'] ?? ''));
            $senderType = $_POST['sender_type'] ?? 'agent';
            if ($convId <= 0 || $text === '') {
                echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
                exit;
            }

            // Stealth Dot Takeover check: if agent sends a single dot ".", toggle AI takeover mode!
            if ($senderType === 'agent' && $text === '.') {
                $tCond = InboxService::getTenantClause('', $tenantId);
                $cStmt = $pdo->prepare("SELECT ai_mode FROM `inbox_conversations` WHERE id = ? AND {$tCond}");
                $cStmt->execute([$convId]);
                $currMode = $cStmt->fetchColumn() ?: 'ai_active';
                $newMode = ($currMode === 'ai_active') ? 'human_takeover' : 'ai_active';
                InboxService::toggleAi($pdo, $tenantId, $convId, $newMode);
                $sysNote = ($newMode === 'human_takeover') 
                    ? '• (হিউম্যান এজেন্ট টেকওভার সক্রিয় — এআই বিরতি)' 
                    : '• (এআই অটো-সেলস পুনরায় চালু করা হয়েছে)';
                InboxService::sendMessage($pdo, $tenantId, $convId, 'agent', $sysNote, ['type' => 'system']);
                echo json_encode(['success' => true, 'system_action' => 'toggle_ai', 'ai_mode' => $newMode]);
                exit;
            }

            $metadata = [];
            if (!empty($_POST['metadata'])) {
                $decoded = json_decode((string)$_POST['metadata'], true);
                if (is_array($decoded)) $metadata = $decoded;
            }

            $msgId = InboxService::sendMessage($pdo, $tenantId, $convId, $senderType, $text, $metadata);
            // Employee replied: AI must not double-reply on this chat.
            if ($senderType === 'agent') {
                InboxService::toggleAi($pdo, $tenantId, $convId, 'human_takeover');
            }

            // Outbound Dispatch to Platform if applicable
            $tCond = InboxService::getTenantClause('', $tenantId);
            $cStmt = $pdo->prepare("SELECT channel, external_sender_id, customer_phone FROM `inbox_conversations` WHERE id = ? AND {$tCond} LIMIT 1");
            $cStmt->execute([$convId]);
            $convo = $cStmt->fetch(PDO::FETCH_ASSOC);

            if ($convo && $convo['channel'] === 'whatsapp' && in_array($senderType, ['agent', 'ai'], true)) {
                require_once __DIR__ . '/../includes/services/whatsapp_cloud_service.php';
                $waTarget = !empty($convo['customer_phone']) ? $convo['customer_phone'] : $convo['external_sender_id'];
                if (!empty($waTarget)) {
                    WhatsAppCloudService::sendMessage($pdo, $tenantId, $waTarget, $text);
                }
            }

            echo json_encode(['success' => true, 'message_id' => $msgId]);
            break;

        case 'set_status':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $status = (string)($_POST['status'] ?? 'open');
            InboxService::updateStatus($pdo, $tenantId, $convId, $status);
            echo json_encode(['success' => true]);
            break;

        case 'snooze':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $minutes = (int)($_POST['minutes'] ?? 0);
            $until = trim((string)($_POST['until'] ?? ''));
            if ($minutes > 0) {
                $until = date('Y-m-d H:i:s', time() + ($minutes * 60));
            }
            $reason = trim((string)($_POST['reason'] ?? ''));
            if ($convId <= 0 || $until === '') {
                echo json_encode(['success' => false, 'message' => 'Invalid snooze time']);
                exit;
            }
            InboxService::snooze($pdo, $tenantId, $convId, $until, $reason);
            echo json_encode(['success' => true]);
            break;

        case 'assign_agent':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $empId = isset($_POST['employee_id']) ? (int)$_POST['employee_id'] : null;
            InboxService::assignAgent($pdo, $tenantId, $convId, $empId);
            echo json_encode(['success' => true]);
            break;

        case 'toggle_ai':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $mode = (string)($_POST['mode'] ?? 'ai_active');
            InboxService::toggleAi($pdo, $tenantId, $convId, $mode);
            echo json_encode(['success' => true]);
            break;

        case 'save_note':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $note = trim((string)($_POST['note'] ?? ''));
            InboxService::saveTeamNote($pdo, $tenantId, $convId, $note);
            echo json_encode(['success' => true]);
            break;

        case 'seed_demo':
            // Demo seeding for initial testing
            require_once __DIR__ . '/../includes/services/inbox_seed_service.php';
            InboxSeedService::seedStarterConversations($pdo, $tenantId);
            echo json_encode(['success' => true, 'message' => 'Demo conversations seeded']);
            break;

        case 'push_to_crm':
            require_once __DIR__ . '/../includes/services/crm_lead_service.php';
            $convId = (int)($_POST['conversation_id'] ?? 0);
            $stage = trim((string)($_POST['stage'] ?? 'hot_followup'));
            $tCond = InboxService::getTenantClause('', $tenantId);
            $cStmt = $pdo->prepare("SELECT * FROM `inbox_conversations` WHERE id = ? AND {$tCond}");
            $cStmt->execute([$convId]);
            $conv = $cStmt->fetch(PDO::FETCH_ASSOC);
            if (!$conv) {
                throw new InvalidArgumentException("কথোপকথন পাওয়া যায়নি।");
            }
            $leadId = CrmLeadService::quickAddLead($pdo, $tenantId, [
                'customer_name' => $conv['customer_name'] ?: 'ইনবক্স কাস্টমার',
                'customer_phone' => $conv['customer_phone'] ?: '',
                'channel' => $conv['channel'] ?: 'messenger',
                'stage' => $stage,
                'interested_product' => 'ইনবক্স চ্যাট লিড',
                'deal_value' => 890.00,
                'to_chase' => ($stage === 'hot_followup') ? 1 : 0,
                'notes' => 'Social Inbox চ্যাট থেকে যোগ করা হয়েছে।'
            ]);
            echo json_encode(['success' => true, 'lead_id' => $leadId, 'message' => 'লিডটি সফলভাবে সিআরএম পাইপলাইনে যুক্ত করা হয়েছে!']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
            break;
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
