<?php
declare(strict_types=1);

/**
 * api_webhook_radar.php - Admin RESTful Controller for Webhook Radar & Telemetry
 * Provides live telemetry, payload inspection, event simulation, and log cleanup.
 * Strict Line Limit: < 160 lines (Global Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/webhook_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
WebhookService::ensureSchema($pdo);

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    switch ($action) {
        case 'telemetry':
            $telemetry = WebhookService::getTelemetry($pdo, $tenantId);
            $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store';
            
            $telemetry['webhook_urls'] = [
                'meta'     => $baseUrl . '/webhook_facebook.php',
                'api_meta' => $baseUrl . '/api/fb_webhook.php',
                'whatsapp' => $baseUrl . '/webhook_whatsapp.php'
            ];
            $telemetry['verify_token'] = !empty($_ENV['META_WEBHOOK_VERIFY_TOKEN']) 
                ? $_ENV['META_WEBHOOK_VERIFY_TOKEN'] 
                : (defined('META_WEBHOOK_VERIFY_TOKEN') ? META_WEBHOOK_VERIFY_TOKEN : 'khajurabazar_meta_webhook_2026');
            $telemetry['has_app_secret'] = !empty($_ENV['FACEBOOK_APP_SECRET']) || defined('FACEBOOK_APP_SECRET');

            echo json_encode(['success' => true, 'data' => $telemetry], JSON_UNESCAPED_UNICODE);
            break;

        case 'logs':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 30;
            $status = trim((string)($_GET['status'] ?? ''));
            $logs = WebhookService::getRecentLogs($pdo, $tenantId, $limit, $status);

            echo json_encode(['success' => true, 'logs' => $logs], JSON_UNESCAPED_UNICODE);
            break;

        case 'simulate_event':
            $channel = trim((string)($_POST['channel'] ?? 'messenger'));
            $senderName = trim((string)($_POST['sender_name'] ?? 'সিমুলেটেড গ্রাহক'));
            $message = trim((string)($_POST['message'] ?? 'আসসালামু আলাইকুম, কালেকশন দেখতে চাই।'));
            $senderId = 'sim_' . time();

            if ($channel === 'messenger') {
                $mockEvent = [
                    'sender' => ['id' => $senderId],
                    'recipient' => ['id' => 'page_test_101'],
                    'timestamp' => time() * 1000,
                    'message' => [
                        'mid' => 'mid_sim_' . uniqid(),
                        'text' => $message
                    ]
                ];
                $result = WebhookService::processMessagingEvent($pdo, $tenantId, $mockEvent);
            } else {
                $mockComment = [
                    'item' => 'comment',
                    'verb' => 'add',
                    'comment_id' => 'cmt_sim_' . uniqid(),
                    'post_id' => 'post_demo_99',
                    'from' => ['id' => $senderId, 'name' => $senderName],
                    'message' => $message
                ];
                $result = WebhookService::processFeedComment($pdo, $tenantId, $mockComment);
            }

            echo json_encode([
                'success' => true,
                'message' => 'ইভেন্ট সফলভাবে সিমুলেট এবং প্রসেস করা হয়েছে!',
                'result' => $result
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'clear_logs':
            $del = $pdo->prepare("DELETE FROM `webhook_event_logs` WHERE tenant_id = ? AND created_at < NOW() - INTERVAL 30 DAY");
            $del->execute([$tenantId]);
            $affected = $del->rowCount();

            echo json_encode([
                'success' => true,
                'message' => "৩০ দিনের পুরানো {$affected}টি লগ মুছে ফেলা হয়েছে।"
            ], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid action parameter']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
