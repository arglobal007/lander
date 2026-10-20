<?php
declare(strict_types=1);

/**
 * api_voice_order.php - Public Storefront Audio-to-Cart Voice Submission API
 * Captures browser voice recordings, client transcripts, and converts to leads.
 * 
 * Strict Line Limit: strictly < 100 lines (FAANG Modular Rule 3)
 * @version 1.6.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/voice_order_service.php';

try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST method required.']);
    exit;
}

if (empty($_FILES['audio'])) {
    echo json_encode(['success' => false, 'message' => 'অডিও রেকর্ড পাওয়া যায়নি।']);
    exit;
}

$tenantId = !empty($_POST['tenant_id']) ? (int)$_POST['tenant_id'] : 0;
if ($tenantId <= 0 && function_exists('baby_katha_current_tenant_id')) {
    $tenantId = baby_katha_current_tenant_id();
}
if ($tenantId <= 0) {
    $tenantId = 1;
}

$meta = [
    'tenant_id'  => $tenantId,
    'phone'      => trim((string)($_POST['phone'] ?? '')),
    'name'       => trim((string)($_POST['name'] ?? '')),
    'address'    => trim((string)($_POST['address'] ?? '')),
    'transcript' => trim((string)($_POST['transcript'] ?? '')),
    'duration'   => (int)($_POST['duration'] ?? 0),
];

$res = VoiceOrderService::saveVoiceNote($pdo, $_FILES['audio'], $meta);
echo json_encode($res, JSON_UNESCAPED_UNICODE);
exit;
