<?php
/**
 * FacebookSyncService - Omnichannel Graph API Conversation & Message Synchronizer
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
declare(strict_types=1);

require_once __DIR__ . '/facebook_service.php';
require_once __DIR__ . '/facebook_graph_service.php';

class FacebookSyncService {
    public static function syncPage(int $pageDbId, int $tenantId, int $limit = 15): array {
        $db = baby_katha_db();
        $page = FacebookService::getPage($pageDbId, $tenantId);
        if (!$page || empty($page['access_token']) || empty($page['fb_page_id'])) {
            return ['ok' => false, 'error' => 'পেজ বা এক্সেস টোকেন পাওয়া যায়নি।'];
        }

        $res = FacebookGraphService::fetchConversations($page['access_token'], $page['fb_page_id'], $limit);
        if (!$res['ok']) {
            return $res;
        }

        $threads = $res['threads'] ?? [];
        $syncedCount = 0;

        foreach ($threads as $th) {
            $psid = $th['psid'] ?? '';
            if (empty($psid)) continue;

            $custName = $th['customer_name'] ?? 'Facebook Customer';
            $preview = $th['last_message'] ?? '';
            $unread = (int)($th['unread_count'] ?? 0);
            $updatedTime = !empty($th['updated_time']) ? date('Y-m-d H:i:s', strtotime($th['updated_time'])) : date('Y-m-d H:i:s');

            $check = $db->prepare("SELECT id FROM fb_conversations WHERE page_id = ? AND psid = ? AND tenant_id = ? LIMIT 1");
            $check->execute([$pageDbId, $psid, $tenantId]);
            $convId = (int)$check->fetchColumn();

            if ($convId) {
                $up = $db->prepare("UPDATE fb_conversations SET customer_name = ?, last_message_preview = ?, last_message_at = ?, unread_count = ? WHERE id = ? AND tenant_id = ?");
                $up->execute([$custName, $preview, $updatedTime, $unread, $convId, $tenantId]);
            } else {
                $ins = $db->prepare("INSERT INTO fb_conversations (tenant_id, page_id, psid, customer_name, last_message_preview, last_message_at, unread_count, status, ai_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, 'open', 1)");
                $ins->execute([$tenantId, $pageDbId, $psid, $custName, $preview, $updatedTime, $unread]);
                $convId = (int)$db->lastInsertId();
            }

            foreach (array_reverse($th['messages'] ?? []) as $m) {
                $mid = $m['mid'] ?? null;
                $msgBody = $m['message'] ?? '';
                $atts = !empty($m['attachments']) ? json_encode($m['attachments'], JSON_UNESCAPED_SLASHES) : null;
                if ($msgBody === '' && $atts === null) continue;
                if ($msgBody === '' && $atts !== null) $msgBody = '[মিডিয়া অ্যাটাচমেন্ট]';

                if ($mid) {
                    $mCheck = $db->prepare("SELECT id FROM fb_messages WHERE mid = ? AND conversation_id = ? AND tenant_id = ? LIMIT 1");
                    $mCheck->execute([$mid, $convId, $tenantId]);
                    if ($mCheck->fetchColumn()) continue;
                }

                $isCustomer = !empty($m['is_customer']);
                $direction = $isCustomer ? 'inbound' : 'outbound';
                $senderType = $isCustomer ? 'customer' : 'agent';
                $msgCreated = !empty($m['created_time']) ? date('Y-m-d H:i:s', strtotime($m['created_time'])) : $updatedTime;

                $mIns = $db->prepare("INSERT INTO fb_messages (tenant_id, conversation_id, page_id, mid, direction, sender_type, body, attachments, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $mIns->execute([$tenantId, $convId, $pageDbId, $mid, $direction, $senderType, $msgBody, $atts, $msgCreated]);
            }

            $syncedCount++;
        }

        $db->prepare("UPDATE fb_pages SET last_synced_at = NOW() WHERE id = ? AND tenant_id = ?")->execute([$pageDbId, $tenantId]);

        return ['ok' => true, 'synced' => $syncedCount, 'message' => "{$syncedCount}টি মেসেঞ্জার থ্রেড সফলভাবে সিঙ্ক হয়েছে!"];
    }
}
