<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/comment_agent_service.php';
require_once __DIR__ . '/../includes/services/ai_schedule_service.php';
header('Content-Type: application/json');
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 2;
$body = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['action'] ?? '';
try {
    if ($action === 'register_page') {
        $id = CommentAgentService::registerPage($pdo, $tenantId, trim((string)$body['fb_page_id']), trim((string)$body['name']), trim((string)$body['access_token']));
        echo json_encode(['ok' => true, 'page_id' => $id]);
    } elseif ($action === 'toggle_page') {
        // Per-Page AI comment agent on/off (default ON). Tenant-scoped in service.
        $ok = CommentAgentService::setEnabled($pdo, $tenantId, (int)($body['page_id'] ?? 0), !empty($body['enabled']));
        echo json_encode(['ok' => $ok, 'enabled' => !empty($body['enabled'])] + ($ok ? [] : ['error' => 'page not found for tenant']));
    } elseif ($action === 'save_schedule') {
        $ok = AiScheduleService::save($pdo, $tenantId, (int)($body['page_id'] ?? 0),
            (string)($body['mode'] ?? 'schedule'), (string)($body['start_time'] ?? '23:20'), (string)($body['end_time'] ?? '07:20'));
        echo json_encode(['ok' => $ok] + ($ok ? [] : ['error' => 'invalid mode/time (HH:MM)']));
    } elseif ($action === 'lead_status') {
        $pdo->prepare("UPDATE fb_comment_leads SET status=? WHERE id=? AND tenant_id=?")
            ->execute([(string)$body['status'], (int)$body['id'], $tenantId]);
        echo json_encode(['ok' => true]);
    } elseif ($action === 'simulate') {
        // Dry-run classify+reply without sending (no token used)
        $cls = CommentAgentService::classify((string)$body['message']);
        $reply = $cls['type'] === 'normal'
            ? CommentAgentService::generateReply($pdo, ['tenant_id' => $tenantId, 'id' => 0, 'name' => 'Misty Rani Shop'], 'Test Customer', (string)$body['message'], $cls)
            : ['text' => '(hide হবে: ' . $cls['type'] . ')', 'engine' => 'shield'];
        echo json_encode(['ok' => true, 'classify' => $cls, 'reply' => $reply]);
    } else echo json_encode(['ok' => false, 'error' => 'unknown action']);
} catch (Throwable $e) { echo json_encode(['ok' => false, 'error' => $e->getMessage()]); }
