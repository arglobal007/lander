<?php
/**
 * FacebookGraphService - Meta Graph API v21.0 Client Engine
 * Modeled after Misty Rani Shop's fb-graph.server.ts & fb-graph-inbox.server.ts
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */

class FacebookGraphService {
    public const GRAPH_VERSION = 'v21.0';
    public const GRAPH_BASE = 'https://graph.facebook.com/' . self::GRAPH_VERSION;

    private static function request(string $endpoint, string $method = 'GET', array $params = [], ?array $body = null, int $timeout = 10): array {
        $url = str_starts_with($endpoint, 'http') ? $endpoint : self::GRAPH_BASE . '/' . ltrim($endpoint, '/');
        
        if (!empty($params)) {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= $separator . http_build_query($params);
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                $payload = json_encode($body);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)]);
            }
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'error' => 'Network / cURL error: ' . $curlError, 'code' => 0];
        }

        $json = json_decode($response, true);
        if ($httpCode >= 400 || !empty($json['error'])) {
            $msg = $json['error']['message'] ?? ('HTTP Error ' . $httpCode);
            $subMsg = $json['error']['error_user_msg'] ?? '';
            return ['ok' => false, 'error' => trim($msg . ' ' . $subMsg), 'code' => $json['error']['code'] ?? $httpCode];
        }

        return ['ok' => true, 'data' => $json ?? []];
    }

    public static function fetchPages(string $userAccessToken): array {
        $res = self::request('me/accounts', 'GET', [
            'access_token' => $userAccessToken,
            'fields' => 'id,name,category,access_token,picture.type(large){url}',
            'limit' => 50
        ]);

        if (!$res['ok']) return $res;

        $pages = [];
        foreach ($res['data']['data'] ?? [] as $item) {
            $pages[] = [
                'fb_page_id' => $item['id'],
                'name' => $item['name'],
                'category' => $item['category'] ?? 'Business',
                'access_token' => $item['access_token'] ?? '',
                'picture_url' => $item['picture']['data']['url'] ?? null
            ];
        }
        return ['ok' => true, 'pages' => $pages];
    }

    public static function fetchConversations(string $pageAccessToken, string $pageFbId, int $limit = 25): array {
        $res = self::request($pageFbId . '/conversations', 'GET', [
            'access_token' => $pageAccessToken,
            'fields' => 'id,updated_time,unread_count,participants,snippet,messages{id,message,created_time,from}',
            'limit' => $limit
        ]);

        if (!$res['ok']) return $res;

        $threads = [];
        foreach ($res['data']['data'] ?? [] as $th) {
            $participant = null;
            foreach ($th['participants']['data'] ?? [] as $p) {
                if ($p['id'] !== $pageFbId) {
                    $participant = $p;
                    break;
                }
            }
            $rawMsgs = [];
            foreach ($th['messages']['data'] ?? [] as $m) {
                $rawMsgs[] = [
                    'mid' => $m['id'] ?? '',
                    'message' => $m['message'] ?? '',
                    'created_time' => $m['created_time'] ?? '',
                    'from_id' => $m['from']['id'] ?? '',
                    'from_name' => $m['from']['name'] ?? '',
                    'is_customer' => ($m['from']['id'] ?? '') !== $pageFbId
                ];
            }
            $threads[] = [
                'id' => $th['id'],
                'psid' => $participant['id'] ?? '',
                'customer_name' => $participant['name'] ?? 'Facebook Customer',
                'last_message' => $th['snippet'] ?? '',
                'updated_time' => $th['updated_time'] ?? '',
                'unread_count' => (int)($th['unread_count'] ?? 0),
                'messages' => $rawMsgs
            ];
        }
        return ['ok' => true, 'threads' => $threads];
    }

    public static function sendMessage(string $pageAccessToken, string $recipientPsid, string $messageText): array {
        return self::request('me/messages', 'POST', [
            'access_token' => $pageAccessToken
        ], [
            'recipient' => ['id' => $recipientPsid],
            'message' => ['text' => $messageText]
        ]);
    }

    public static function sendImage(string $pageAccessToken, string $recipientPsid, string $imageUrl): array {
        return self::request('me/messages', 'POST', [
            'access_token' => $pageAccessToken
        ], [
            'recipient' => ['id' => $recipientPsid],
            'message' => ['attachment' => ['type' => 'image', 'payload' => ['url' => $imageUrl, 'is_reusable' => true]]]
        ]);
    }

    public static function publishPost(string $pageAccessToken, string $pageFbId, string $message, ?string $mediaUrl = null): array {
        if (!empty($mediaUrl)) {
            return self::request($pageFbId . '/photos', 'POST', [
                'access_token' => $pageAccessToken
            ], [
                'url' => $mediaUrl,
                'caption' => $message
            ]);
        }
        return self::request($pageFbId . '/feed', 'POST', [
            'access_token' => $pageAccessToken
        ], [
            'message' => $message
        ]);
    }

    /** Recent published posts with newest top-level comments (+ child authors to detect existing Page reply). */
    public static function fetchRecentPostComments(string $pageAccessToken, string $pageFbId, int $postLimit = 8, int $commentLimit = 25): array {
        return self::request($pageFbId . '/published_posts', 'GET', [
            'access_token' => $pageAccessToken,
            'fields' => 'id,created_time,comments.order(reverse_chronological).limit(' . $commentLimit . '){id,message,from,created_time,is_hidden,parent,comments.limit(3){from}}',
            'limit' => $postLimit
        ], null, 20);
    }

    public static function replyComment(string $pageAccessToken, string $commentId, string $replyText): array {
        return self::request($commentId . '/comments', 'POST', [
            'access_token' => $pageAccessToken
        ], [
            'message' => $replyText
        ]);
    }

    public static function hideComment(string $pageAccessToken, string $commentId, bool $hide = true): array {
        return self::request($commentId, 'POST', [
            'access_token' => $pageAccessToken
        ], [
            'is_hidden' => $hide
        ]);
    }

    public static function testTokenHealth(string $token): array {
        $res = self::request('me', 'GET', ['access_token' => $token, 'fields' => 'id,name']);
        if ($res['ok']) {
            return ['ok' => true, 'id' => $res['data']['id'] ?? '', 'name' => $res['data']['name'] ?? ''];
        }
        return ['ok' => false, 'error' => $res['error']];
    }
}
