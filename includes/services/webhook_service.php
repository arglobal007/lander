<?php
declare(strict_types=1);

/**
 * WebhookService - Enterprise Meta & Social Webhook Real-Time Stream Engine
 * Handles cryptographic signature verification, multi-tenant event deduplication, and payload routing.
 * Strict FAANG modular line limit: < 175 lines (Global Rule 3).
 * 
 * @version 3.385.0
 */

require_once __DIR__ . '/inbox_service.php';
require_once __DIR__ . '/inbox_comment_service.php';
require_once __DIR__ . '/facebook_graph_service.php';
require_once __DIR__ . '/facebook_ai_service.php';
require_once __DIR__ . '/webhook_schema.php';
require_once __DIR__ . '/webhook_telemetry_helper.php';

class WebhookService
{
    public static function resolveTenantId(?int $tenantId): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function ensureSchema(PDO $pdo): void
    {
        WebhookSchema::ensureSchema($pdo);
    }

    public static function verifySignature(string $payload, ?string $sigHeader, ?string $secret): bool
    {
        if (empty($secret) || empty($sigHeader)) return true;
        if (strpos($sigHeader, 'sha256=') !== 0) return false;
        return hash_equals(hash_hmac('sha256', $payload, $secret), substr($sigHeader, 7));
    }

    public static function isDuplicate(PDO $pdo, int $tenantId, string $eventId): bool
    {
        if (empty($eventId)) return false;
        try {
            $clause = self::getTenantClause('', self::resolveTenantId($tenantId));
            $stmt = $pdo->prepare("SELECT id FROM `webhook_event_logs` WHERE {$clause} AND event_id = ? AND status = 'processed' LIMIT 1");
            $stmt->execute([$eventId]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) { return false; }
    }

    public static function logEvent(
        PDO $pdo, int $tenantId, string $source, string $channel,
        string $eventType, ?string $eventId, ?string $senderId,
        ?string $senderName, array $payload, string $status, ?string $error = null
    ): int {
        try {
            self::ensureSchema($pdo);
            $stmt = $pdo->prepare("INSERT INTO `webhook_event_logs` (tenant_id, source, channel, event_type, event_id, sender_id, sender_name, payload_json, status, error_message, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                self::resolveTenantId($tenantId), $source, $channel, $eventType, $eventId, $senderId,
                $senderName, json_encode($payload, JSON_UNESCAPED_UNICODE), $status, $error, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
            return (int)$pdo->lastInsertId();
        } catch (Throwable $e) { return 0; }
    }

    public static function processMessagingEvent(PDO $pdo, int $tenantId, array $event): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        $senderId = $event['sender']['id'] ?? '';
        $recipientId = $event['recipient']['id'] ?? '';
        $message = $event['message'] ?? null;
        if (!$senderId || !$message || !empty($message['is_echo'])) return ['status' => 'ignored'];

        $mid = $message['mid'] ?? ('mid_' . uniqid('', true));
        $text = trim((string)($message['text'] ?? ''));

        if (self::isDuplicate($pdo, $tenantId, $mid)) {
            self::logEvent($pdo, $tenantId, 'meta', 'messenger', 'message', $mid, $senderId, 'Customer', $event, 'duplicate');
            return ['status' => 'duplicate', 'mid' => $mid];
        }

        $mediaUrl = null; $mediaType = 'text';
        if (!empty($message['attachments'][0])) {
            $att = $message['attachments'][0];
            $attType = $att['type'] ?? '';
            $mediaUrl = $att['payload']['url'] ?? null;
            $mediaType = ($attType === 'audio') ? 'audio' : (($attType === 'image') ? 'image' : 'file');
        }

        $customerName = "FB User (" . substr($senderId, -4) . ")";
        $msgContent = $text !== '' ? $text : ($mediaType === 'audio' ? '[ভয়েস মেসেজ]' : '[ছবি পাঠানো হয়েছে]');

        $inboxConvId = InboxService::recordInboundMessage(
            $pdo, $tenantId, 'messenger', $senderId, $customerName, $msgContent,
            ['mid' => $mid, 'media_url' => $mediaUrl, 'media_type' => $mediaType]
        );

        self::logEvent($pdo, $tenantId, 'meta', 'messenger', 'message', $mid, $senderId, $customerName, $event, 'processed');

        $aiReplySent = false;
        try {
            $cStmt = $pdo->prepare("SELECT ai_active FROM `inbox_conversations` WHERE id = ? LIMIT 1");
            $cStmt->execute([$inboxConvId]);
            if ((int)$cStmt->fetchColumn() === 1 && class_exists('FacebookAiService') && method_exists('FacebookAiService', 'generateSalesReply')) {
                $gen = FacebookAiService::generateSalesReply($pdo, $tenantId, $msgContent);
                $aiReply = $gen['reply'] ?? "জি সম্মানিত গ্রাহক! আপনার বার্তার জন্য ধন্যবাদ। আমাদের ক্যাটালগ দেখতে বা অর্ডার করতে অনুগ্রহ করে আপনার পছন্দের পণ্যটি জানান।";
                $token = self::getPageAccessToken($pdo, $tenantId, $recipientId);
                if (!empty($token) && class_exists('FacebookGraphService')) {
                    FacebookGraphService::sendMessage($token, $senderId, $aiReply);
                }
                InboxService::sendMessage($pdo, $tenantId, $inboxConvId, 'ai', $aiReply);
                $aiReplySent = true;
            }
        } catch (Throwable $e) {}

        return ['status' => 'processed', 'conversation_id' => $inboxConvId, 'ai_replied' => $aiReplySent];
    }

    public static function processFeedComment(PDO $pdo, int $tenantId, array $val): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        if (($val['item'] ?? '') !== 'comment' || ($val['verb'] ?? '') !== 'add') return ['status' => 'ignored'];

        $commentId = $val['comment_id'] ?? ('cmt_' . uniqid());
        $postId = $val['post_id'] ?? 'post_meta_feed';
        $senderName = $val['from']['name'] ?? 'গ্রাহক';
        $message = trim((string)($val['message'] ?? ''));
        if (empty($commentId) || empty($message)) return ['status' => 'ignored'];

        if (self::isDuplicate($pdo, $tenantId, $commentId)) {
            self::logEvent($pdo, $tenantId, 'meta', 'comment', 'feed_comment', $commentId, $commentId, $senderName, $val, 'duplicate');
            return ['status' => 'duplicate', 'comment_id' => $commentId];
        }

        $res = InboxCommentService::handleComment($pdo, $tenantId, [
            'commenter_name' => $senderName, 'comment_text' => $message,
            'post_id' => $postId, 'comment_id' => $commentId
        ]);

        if (!empty($res['public_reply'])) {
            $token = self::getPageAccessToken($pdo, $tenantId);
            if (!empty($token) && class_exists('FacebookGraphService')) {
                FacebookGraphService::replyComment($token, $commentId, $res['public_reply']);
            }
        }

        self::logEvent($pdo, $tenantId, 'meta', 'comment', 'feed_comment', $commentId, $commentId, $senderName, $val, 'processed');
        return ['status' => 'processed', 'comment_id' => $commentId, 'replied' => !empty($res['public_reply'])];
    }

    public static function getPageAccessToken(PDO $pdo, int $tenantId, string $pageFbId = ''): ?string
    {
        try {
            $clause = self::getTenantClause('', self::resolveTenantId($tenantId));
            $query = "SELECT access_token FROM `facebook_pages` WHERE is_active = 1 AND {$clause}";
            $params = [];
            if ($pageFbId !== '') { $query .= " AND fb_page_id = :pId"; $params[':pId'] = $pageFbId; }
            $stmt = $pdo->prepare($query . " ORDER BY id DESC LIMIT 1");
            $stmt->execute($params);
            $token = $stmt->fetchColumn();
            return $token ? (string)$token : null;
        } catch (Throwable $e) { return null; }
    }

    public static function getTelemetry(PDO $pdo, int $tenantId): array
    {
        return WebhookTelemetryHelper::getTelemetry($pdo, $tenantId);
    }

    public static function getRecentLogs(PDO $pdo, int $tenantId, int $limit = 30, string $status = ''): array
    {
        return WebhookTelemetryHelper::getRecentLogs($pdo, $tenantId, $limit, $status);
    }
}
