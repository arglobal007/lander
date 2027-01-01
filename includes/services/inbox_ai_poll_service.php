<?php
declare(strict_types=1);
/**
 * Inbox AI polling (tenant 2 only, opt-in per Page): cron pulls recent
 * Messenger threads via Graph with stored Page tokens — no webhook/App
 * Review needed (same proven path as CommentAgentService). A Page is
 * served ONLY when fb_ai_settings.mode='on' (existing Facebook Hub AI tab
 * toggle); no settings row / mode off = inbox stays 100% human.
 * Double-reply guards: processed-mid table + fb_messages mid dedupe in
 * FbWebhookMessageHandler, GET_LOCK per tenant, skip thread when the
 * latest message is from the Page (employee/AI already replied), skip
 * when conversation ai_mode != ai_active or AI paused (handler checks).
 * Replies/order creation reuse FbWebhookMessageHandler unchanged.
 */
class InboxAiPollService
{
    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS fb_inbox_poll_processed (
            mid VARCHAR(191) PRIMARY KEY, tenant_id INT NOT NULL, page_id INT NOT NULL,
            status VARCHAR(48) NOT NULL DEFAULT 'processing',
            processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_inbox_poll_tenant (tenant_id, processed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /** Poll opt-in Pages of tenant 2. Never throws. */
    public static function runPolling(PDO $db, int $tenantId = 2, int $maxReplies = 25, int $windowHours = 24): array
    {
        $out = ['status' => 'success', 'pages_polled' => 0, 'threads_seen' => 0,
                'replied_or_handled' => 0, 'skipped' => 0, 'errors' => 0];
        if ($tenantId !== 2) { $out['status'] = 'skipped_tenant'; return $out; }
        try {
            self::ensureSchema($db);
            $lock = $db->query("SELECT GET_LOCK('inbox_ai_poll_tenant_2', 0)")->fetchColumn();
            if ((int)$lock !== 1) { $out['status'] = 'skipped_locked'; return $out; }
            try {
                require_once __DIR__ . '/facebook_service.php';
                require_once __DIR__ . '/facebook_graph_service.php';
                require_once __DIR__ . '/facebook_ai_service.php';
                require_once __DIR__ . '/facebook_commerce_service.php';
                require_once __DIR__ . '/inbox_service.php';
                require_once __DIR__ . '/fb_webhook_message_handler.php';

                // Schedule window: ALL regular Pages ON. Outside: manual mode='on' only.
                require_once __DIR__ . '/ai_schedule_service.php';
                $q = $db->prepare("SELECT p.*, s.mode AS ai_mode FROM fb_pages p
                    LEFT JOIN fb_ai_settings s ON s.page_id = p.id AND s.tenant_id = p.tenant_id
                    WHERE p.tenant_id = 2 AND p.is_active = 1
                      AND p.access_token IS NOT NULL AND p.access_token <> '' ORDER BY (s.mode='on') DESC, MD5(CONCAT(p.id, FLOOR(UNIX_TIMESTAMP()/300)))");
                $q->execute();
                $pages = array_values(array_filter($q->fetchAll(PDO::FETCH_ASSOC), function($pg) use ($db) {
                    if (AiScheduleService::isAlwaysOff($db, 2, (int)$pg['id'])) return false;
                    return AiScheduleService::isActive($db, 2, (int)$pg['id']) || ($pg['ai_mode'] ?? '') === 'on';
                }));
                $since = time() - $windowHours * 3600;
                $deadline = time() + 100;

                foreach ($pages as $page) {
                    if (time() > $deadline || $out['replied_or_handled'] >= $maxReplies) break;
                    $pageId = (int)$page['id']; $fbId = (string)$page['fb_page_id'];
                    $res = FacebookGraphService::fetchConversations((string)$page['access_token'], $fbId, 50);
                    $out['pages_polled']++;
                    if (empty($res['ok'])) { $out['errors']++; continue; }

                    foreach ($res['threads'] ?? [] as $th) {
                        if (time() > $deadline || $out['replied_or_handled'] >= $maxReplies) break;
                        $out['threads_seen']++;
                        $msgs = $th['messages'] ?? [];
                        if (!$msgs || empty($th['psid'])) { $out['skipped']++; continue; }
                        usort($msgs, fn($a, $b) => strcmp((string)($a['created_time'] ?? ''), (string)($b['created_time'] ?? '')));
                        $last = end($msgs);
                        $mid = (string)($last['mid'] ?? '');
                        $created = strtotime((string)($last['created_time'] ?? '')) ?: 0;
                        // Employee/AI already replied last, stale, or empty: never reply.
                        if (empty($last['is_customer']) || $mid === '' || trim((string)($last['message'] ?? '')) === ''
                            || $created < $since) { $out['skipped']++; continue; }
                        // Claim mid before handling so webhook+poll cannot both reply.
                        $claim = $db->prepare("INSERT INTO fb_inbox_poll_processed (mid, tenant_id, page_id, status) VALUES (?, 2, ?, 'processing')
                            ON DUPLICATE KEY UPDATE status = IF(status='error' AND processed_at < NOW() - INTERVAL 30 MINUTE, 'processing', status)");
                        $claim->execute([$mid, $pageId]);
                        if ($claim->rowCount() === 0) { $out['skipped']++; continue; }
                        // All customer messages since last Page reply, so an earlier
                        // price/picture question is not lost behind a later short msg.
                        $pending = [];
                        foreach (array_reverse($msgs) as $m) {
                            if (empty($m['is_customer'])) break;
                            if (trim((string)($m['message'] ?? '')) !== '') array_unshift($pending, trim((string)$m['message']));
                        }
                        $bodyText = $pending ? implode("\n", array_slice($pending, -5)) : (string)$last['message'];
                        try {
                            FbWebhookMessageHandler::processMessagingEvents($db, [[
                                'sender' => ['id' => (string)$th['psid']],
                                'message' => ['mid' => $mid, 'text' => $bodyText],
                            ]], $page, $fbId);
                            $db->prepare("UPDATE fb_inbox_poll_processed SET status='handled' WHERE mid=?")->execute([$mid]);
                            $out['replied_or_handled']++;
                        } catch (Throwable $e) {
                            $db->prepare("UPDATE fb_inbox_poll_processed SET status='error' WHERE mid=?")->execute([$mid]);
                            $out['errors']++;
                            error_log('[InboxAiPoll] ' . $e->getMessage());
                        }
                    }
                }
            } finally {
                $db->query("SELECT RELEASE_LOCK('inbox_ai_poll_tenant_2')");
            }
        } catch (Throwable $e) {
            $out['status'] = 'error'; $out['message'] = $e->getMessage();
            error_log('[InboxAiPoll] ' . $e->getMessage());
        }
        return $out;
    }
}
