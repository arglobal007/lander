<?php
declare(strict_types=1);

/**
 * Ajax Save Tracking Profile Handler
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 100 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    echo json_encode(['success' => false, 'message' => 'অনুরোধের তথ্য সঠিক নয়।']);
    exit;
}

// CSRF Validation Guard
$receivedCsrf = (string)($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$validCsrf = (string)($_SESSION['tracking_profile_csrf'] ?? $_SESSION['landing_pages_csrf'] ?? '');

if ($validCsrf === '' || !hash_equals($validCsrf, $receivedCsrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা টোকেন (CSRF) মেলেনি বা মেয়াদোত্তীর্ণ হয়েছে। দয়া করে পেজটি রিফ্রেশ করুন।']);
    exit;
}

require_once __DIR__ . '/includes/services/tracking_profile_service.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

$id = !empty($input['id']) ? (int)$input['id'] : null;
$name = (string)($input['name'] ?? '');
$config = is_array($input['config'] ?? null) ? $input['config'] : [];

$result = TrackingProfileService::saveProfile($pdo, $activeTenantId, $id, $name, $config);

echo json_encode($result, JSON_UNESCAPED_UNICODE);
