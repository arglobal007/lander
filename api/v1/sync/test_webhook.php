<?php
declare(strict_types=1);

/**
 * Live Webhook Test & Management Endpoint
 * SemVer 2.0.0 (v3.269.0) - Strictly < 200 lines (Global Rule 3).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../system/bootstrap.php';
require_once __DIR__ . '/../../../includes/services/sync_webhook_dispatcher.php';

$pdo = baby_katha_db();
$config = SyncWebhookDispatcher::getConfig();
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'status'));

// Security Gate: Check Secret or Session Admin
$providedToken = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_REQUEST['token'] ?? ''));
if (str_starts_with($providedToken, 'Bearer ')) {
    $providedToken = substr($providedToken, 7);
}
$isAdmin = isset($_SESSION['admin_logged_in']) || isset($_SESSION['employee_id']);
$isTokenValid = !empty($providedToken) && hash_equals($config['secret_token'], $providedToken);

if (!$isAdmin && !$isTokenValid && $action !== 'status') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Valid Bearer token or Admin session required.']);
    exit;
}

if ($action === 'set_url') {
    $newUrl = trim((string)($_POST['url'] ?? $_GET['url'] ?? ''));
    if (!filter_var($newUrl, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid URL format. Must start with http:// or https://']);
        exit;
    }
    SyncWebhookDispatcher::saveConfig(['webhook_url' => $newUrl, 'enabled' => true]);
    echo json_encode([
        'success' => true,
        'message' => 'Target Webhook URL updated successfully!',
        'webhook_url' => $newUrl
    ]);
    exit;
}

if ($action === 'test_ping') {
    $testPayload = [
        'event_id' => 'ping_' . bin2hex(random_bytes(6)),
        'message' => 'Hello from KhajuraBazar / MistyRani Live Sync Master Engine!',
        'test_time' => date('c'),
        'system' => 'KhajuraBazar-LiveSync-v3.269.0',
    ];
    $result = SyncWebhookDispatcher::dispatch('ping', $testPayload);
    echo json_encode([
        'success' => $result['success'],
        'result' => $result,
        'target_url' => $config['webhook_url'],
    ]);
    exit;
}

if ($action === 'test_latest_order') {
    $stmt = $pdo->query("SELECT id FROM orders ORDER BY id DESC LIMIT 1");
    $latestId = (int)$stmt->fetchColumn();
    if ($latestId <= 0) {
        echo json_encode(['success' => false, 'message' => 'No orders found in database to test with.']);
        exit;
    }
    $dispatched = SyncWebhookDispatcher::dispatchOrderEvent($pdo, 'order.created', $latestId, ['is_test' => true]);
    $updatedConfig = SyncWebhookDispatcher::getConfig();
    echo json_encode([
        'success' => $dispatched,
        'order_id' => $latestId,
        'target_url' => $updatedConfig['webhook_url'],
        'last_status_code' => $updatedConfig['last_status_code'],
        'last_latency_ms' => $updatedConfig['last_latency_ms'],
        'last_error' => $updatedConfig['last_error'],
    ]);
    exit;
}

// Default: Show Configuration & Diagnostics
$logsFile = __DIR__ . '/../../../storage/sync_webhook_logs.json';
$recentLogs = [];
if (file_exists($logsFile)) {
    $recentLogs = json_decode((string)@file_get_contents($logsFile), true) ?: [];
}

echo json_encode([
    'success' => true,
    'engine' => 'Universal Live Master Webhook Sync Engine',
    'version' => '3.269.0',
    'status' => !empty($config['enabled']) ? 'ACTIVE' : 'DISABLED',
    'webhook_url' => $config['webhook_url'] ?: '(Not configured yet - use ?action=set_url&url=...)',
    'secret_token' => $config['secret_token'],
    'subscribed_events' => $config['subscribed_events'],
    'telemetry' => [
        'last_dispatched_at' => $config['last_dispatched_at'],
        'last_status_code' => $config['last_status_code'],
        'last_latency_ms' => $config['last_latency_ms'],
        'last_error' => $config['last_error'],
    ],
    'recent_logs_count' => count($recentLogs),
    'instructions' => [
        'set_webhook_url' => 'POST or GET /api/v1/sync/test_webhook.php?action=set_url&url=https://otherproject.com/api/webhook&token=' . $config['secret_token'],
        'send_test_ping' => 'GET /api/v1/sync/test_webhook.php?action=test_ping&token=' . $config['secret_token'],
        'send_test_order' => 'GET /api/v1/sync/test_webhook.php?action=test_latest_order&token=' . $config['secret_token'],
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
