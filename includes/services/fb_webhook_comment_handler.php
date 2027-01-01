<?php
declare(strict_types=1);

/**
 * Facebook Webhook Comments & Feed Event Handler
 * Modular sub-handler extracted from api/fb_webhook.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class FbWebhookCommentHandler
{
    public static function processFeedChanges(PDO $db, array $changes, array $page, string $fbPageId): void
    {
        $pageId = (int)$page['id'];
        $tenantId = (int)$page['tenant_id'];

        foreach ($changes as $change) {
            if (($change['field'] ?? '') !== 'feed') continue;
            $val = $change['value'] ?? [];
            if (($val['item'] ?? '') !== 'comment' || ($val['verb'] ?? '') !== 'add') continue;

            $commentId = $val['comment_id'] ?? '';
            $message = $val['message'] ?? '';
            $fromName = $val['from']['name'] ?? 'Visitor';
            $fromId = $val['from']['id'] ?? '';
            $postId = $val['post_id'] ?? '';

            if (empty($commentId) || $fromId === $fbPageId) continue;

            // AI Comment Agent (public comment only; inbox = human employees):
            // tenant 2 default ON per Page (Agent Desk toggle can turn a Page OFF);
            // other tenants only when fb_ai_settings mode=auto/agent (unchanged).
            // When OFF, processComment returns 'agent_off' with no reply/hide/lead,
            // and legacy keyword rules below are NOT run for that comment.
            $agentOn = ($tenantId === 2);
            if (!$agentOn) {
                try { $ms = $db->prepare("SELECT mode FROM fb_ai_settings WHERE page_id=? LIMIT 1");
                      $ms->execute([$pageId]); $agentOn = in_array((string)$ms->fetchColumn(), ['auto','agent'], true);
                } catch (Throwable $e) {}
            }
            if ($agentOn) {
                require_once __DIR__ . '/comment_agent_service.php';
                $status = CommentAgentService::processComment($db, $page + ['name' => $page['name'] ?? 'Page'], $val);
                $hidden = str_starts_with($status, 'hidden') ? 1 : 0;
                try { $db->prepare("INSERT INTO fb_comments (tenant_id, page_id, post_id, comment_id, from_id, from_name, message, is_hidden, reply_text, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())")
                    ->execute([$tenantId, $pageId, $postId, $commentId, $fromId, $fromName, $message, $hidden, $status]); } catch (Throwable $e) {}
                if (class_exists('InboxService')) InboxService::recordInboundMessage($db, $tenantId, 'comment', $fromId, $fromName, $message, ['post_id' => $postId, 'comment_id' => $commentId, 'agent_status' => $status]);
                continue;
            }

            // Legacy keyword rules for non-agent tenants
            // Auto-Hide Shield: Detect Phone Numbers
            $shouldHide = (bool)preg_match('/(?:01[3-9]\d{8})/', $message);

            // Auto-Hide Rules
            $rules = FacebookService::getRules($tenantId, $pageId);
            $replyText = null;
            foreach ($rules as $r) {
                if (!empty($r['keyword']) && stripos($message, $r['keyword']) !== false) {
                    if (!empty($r['hide_comment'])) $shouldHide = true;
                    if (!empty($r['reply_text'])) $replyText = $r['reply_text'];
                    break;
                }
            }

            if ($shouldHide && !empty($page['access_token'])) {
                FacebookGraphService::hideComment($page['access_token'], $commentId, true);
            }
            if ($replyText && !empty($page['access_token'])) {
                FacebookGraphService::replyComment($page['access_token'], $commentId, $replyText);
            }

            $insCom = $db->prepare("INSERT INTO fb_comments (tenant_id, page_id, post_id, comment_id, from_id, from_name, message, is_hidden, reply_text, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $insCom->execute([$tenantId, $pageId, $postId, $commentId, $fromId, $fromName, $message, $shouldHide ? 1 : 0, $replyText]);

            InboxService::recordInboundMessage($db, $tenantId, 'comment', $fromId, $fromName, $message, [
                'post_id' => $postId, 'comment_id' => $commentId, 'reply_text' => $replyText
            ]);
        }
    }
}
