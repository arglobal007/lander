<?php
declare(strict_types=1);

/**
 * KhajuraBazar In-Chat Multimodal API Controller
 * Provides endpoints for Voice Note Transcription and Customer Photo AI Recognition
 * 
 * Strict Line Limit: < 170 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inbox_service.php';
require_once __DIR__ . '/../includes/services/inbox_multimodal_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    switch ($action) {
        case 'simulate_voice_note':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if ($convId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid conversation']);
                exit;
            }

            $base64 = trim((string)($_POST['audio_base64'] ?? ''));
            $res = InboxMultimodalService::processVoiceNote($pdo, $tenantId, $convId, $base64 ?: 'dummy_audio_data');
            echo json_encode($res);
            break;

        case 'simulate_customer_photo':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if ($convId <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid conversation']);
                exit;
            }

            $base64 = trim((string)($_POST['image_base64'] ?? ''));
            $res = InboxMultimodalService::processCustomerPhoto($pdo, $tenantId, $convId, $base64 ?: 'dummy_image_data');
            echo json_encode($res);
            break;

        case 'upload_media':
            $convId = (int)($_POST['conversation_id'] ?? 0);
            if ($convId <= 0 || empty($_FILES['media']['tmp_name'])) {
                echo json_encode(['success' => false, 'message' => 'No media file provided']);
                exit;
            }

            $tmpFile = $_FILES['media']['tmp_name'];
            $mimeType = mime_content_type($tmpFile) ?: 'application/octet-stream';
            $data = base64_encode(file_get_contents($tmpFile));

            if (str_starts_with($mimeType, 'audio/')) {
                $res = InboxMultimodalService::processVoiceNote($pdo, $tenantId, $convId, $data, $mimeType);
            } else {
                $res = InboxMultimodalService::processCustomerPhoto($pdo, $tenantId, $convId, $data, $mimeType);
            }

            echo json_encode($res);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown multimodal action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
