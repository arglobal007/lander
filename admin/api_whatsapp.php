<?php
declare(strict_types=1);

/**
 * api_whatsapp.php - Meta WhatsApp Cloud API Admin Controller
 * Multi-Tenant Settings, Live Test Dispatcher, Logs Telemetry & Webhook Simulator.
 * Strict Line Limit: 120 - 180 lines (< 300 Global Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/whatsapp_cloud_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'get_status':
        case 'get_settings':
            $settings = WhatsAppCloudService::getSettings($pdo, $tenantId);
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'khajurabazar.store';
            $webhookUrl = "{$protocol}://{$host}/webhook_whatsapp.php";

            echo json_encode([
                'success' => true,
                'settings' => [
                    'phone_number_id'      => $settings['phone_number_id'] ?? '',
                    'waba_id'              => $settings['waba_id'] ?? '',
                    'verify_token'         => $settings['verify_token'] ?? 'khajurabazar_meta_webhook_2026',
                    'display_phone_number' => $settings['display_phone_number'] ?? '+880 1700-000000',
                    'has_token'            => !empty($settings['access_token']),
                    'token_preview'        => !empty($settings['access_token']) ? substr($settings['access_token'], 0, 6) . '...' . substr($settings['access_token'], -4) : '',
                    'is_active'            => (int)($settings['is_active'] ?? 1),
                    'webhook_url'          => $webhookUrl,
                    'updated_at'           => $settings['updated_at'] ?? null,
                ]
            ]);
            break;

        case 'get_logs':
            $logs = WhatsAppCloudService::getRecentLogs($pdo, $tenantId, 50);
            echo json_encode(['success' => true, 'logs' => $logs]);
            break;

        case 'save_settings':
            require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
            if (!baby_katha_is_owner()) {
                throw new RuntimeException('অননুমোদিত অ্যাক্সেস! শুধুমাত্র স্টোর ওনার হোয়াটসঅ্যাপ এপিআই পরিবর্তন করতে পারেন।');
            }
            $phoneId = trim((string)($_POST['phone_number_id'] ?? ''));
            $wabaId = trim((string)($_POST['waba_id'] ?? ''));
            $token = trim((string)($_POST['access_token'] ?? ''));
            $verify = trim((string)($_POST['verify_token'] ?? ''));
            $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

            $current = WhatsAppCloudService::getSettings($pdo, $tenantId);
            if ($token === '' && !empty($current['access_token'])) {
                $token = $current['access_token'];
            }

            $saved = WhatsAppCloudService::saveSettings($pdo, $tenantId, [
                'phone_number_id' => $phoneId,
                'waba_id'         => $wabaId,
                'access_token'    => $token,
                'verify_token'    => $verify,
                'is_active'       => $isActive
            ]);

            echo json_encode([
                'success' => $saved,
                'message' => $saved ? 'WhatsApp Cloud API সেটিংস সফলভাবে সংরক্ষিত হয়েছে!' : 'সেটিংস সংরক্ষণ ব্যর্থ হয়েছে।'
            ]);
            break;

        case 'send_test_text':
        case 'send_test':
            $phone = trim((string)($_POST['recipient_phone'] ?? ($_POST['phone'] ?? '')));
            $text = trim((string)($_POST['message_text'] ?? ($_POST['message'] ?? '')));
            if ($phone === '' || $text === '') {
                throw new InvalidArgumentException("মোবাইল নম্বর ও মেসেজ টেক্সট আবশ্যক।");
            }

            $res = WhatsAppCloudService::sendMessage($pdo, $tenantId, $phone, $text);
            echo json_encode(['success' => !empty($res['ok']), 'result' => $res]);
            break;

        case 'send_test_interactive':
            $phone = trim((string)($_POST['recipient_phone'] ?? ($_POST['phone'] ?? '')));
            $body = trim((string)($_POST['message_body'] ?? ($_POST['message'] ?? '')));
            if ($phone === '' || $body === '') {
                throw new InvalidArgumentException("মোবাইল নম্বর ও মেসেজ টেক্সট আবশ্যক।");
            }

            $res = WhatsAppCloudService::sendInteractiveButtons($pdo, $tenantId, $phone, $body);
            echo json_encode(['success' => !empty($res['ok']), 'result' => $res]);
            break;

        case 'simulate_inbound':
            $phone = trim((string)($_POST['phone'] ?? '01712345678'));
            $name = trim((string)($_POST['name'] ?? 'তানভীর আহমেদ'));
            $text = trim((string)($_POST['message'] ?? 'ভাইয়া, প্রিমিয়াম পাঞ্জাবি কালেকশনের দাম কত?'));

            $cleanPhone = WhatsAppCloudService::normalizePhone($phone);
            $mockValue = [
                'contacts' => [['wa_id' => $cleanPhone, 'profile' => ['name' => $name]]],
                'messages' => [[
                    'from' => $cleanPhone,
                    'id' => 'wamid.SIMULATED_' . time() . '_' . rand(100, 999),
                    'timestamp' => (string)time(),
                    'type' => 'text',
                    'text' => ['body' => $text]
                ]]
            ];

            $processed = WhatsAppCloudService::handleInboundPayload($pdo, $tenantId, $mockValue);
            echo json_encode([
                'success' => true,
                'message' => 'ইনবাউন্ড হোয়াটসঅ্যাপ মেসেজ সফলভাবে Omnichannel Inbox-এ রেকর্ড হয়েছে!',
                'processed' => $processed
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজানা কমান্ড']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
