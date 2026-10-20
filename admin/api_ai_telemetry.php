<?php
declare(strict_types=1);

/**
 * api_ai_telemetry.php - Admin RESTful Controller for AI Token Telemetry & Prompt Caching
 * Exposes live token metrics, cache savings analysis, model breakdown, and interaction logs.
 * 
 * Strict Line Limit: strictly < 130 lines (FAANG Modular Rule 3)
 * @version 1.7.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ai_telemetry_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
AiTelemetryService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = AiTelemetryService::getMetrics($pdo);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_logs':
            $search = trim((string)($payload['search'] ?? ''));
            $limit = max(1, min(100, (int)($payload['limit'] ?? 50)));
            $logs = AiTelemetryService::getLogs($pdo, $limit, $search);
            echo json_encode(['success' => true, 'logs' => $logs], JSON_UNESCAPED_UNICODE);
            break;

        case 'record_log':
            $res = AiTelemetryService::recordUsage($pdo, $payload);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'clear_cache':
            $cleared = AiTelemetryService::clearCache($pdo);
            echo json_encode([
                'success' => $cleared,
                'message' => $cleared ? 'প্রম্পট ক্যাশ সম্পূর্ণ মুছে ফেলা হয়েছে।' : 'ক্যাশ পরিষ্কার ব্যর্থ।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action: ' . htmlspecialchars($action)], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
