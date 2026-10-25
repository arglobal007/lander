<?php
declare(strict_types=1);

/**
 * Ajax Rename Landing Page Controller
 * Handles 1-click atomic slug and URL renaming from the admin tables.
 *
 * @version 1.0.0 (SemVer 2.0.0)
 * Strict lines limit: < 100 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/landing_slug_service.php';
require_once __DIR__ . '/includes/services/landing_pages_service.php';

if (function_exists('baby_katha_require_admin_ajax')) {
    baby_katha_require_admin_ajax();
} else {
    baby_katha_require_admin();
}

header('Content-Type: application/json; charset=utf-8');

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput ?: 'null', true);
if (!is_array($data)) {
    $data = $_POST ?? [];
}

$oldFilename = baby_katha_array_string($data, 'old_filename');
$newSlug     = baby_katha_array_string($data, 'new_slug');

if ($oldFilename === '' || $newSlug === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'পুরাতন ফাইলের নাম ও নতুন স্লাগ উভয়ই প্রদান করতে হবে।',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'ডাটাবেজ কানেকশন ব্যর্থ হয়েছে।',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if ($activeTenantId > 1 && !lander_can_manage_page($pdo, $oldFilename, $activeTenantId)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'এই ল্যান্ডিং পেজটি রিনেম করার অনুমতি আপনার নেই।',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$result = LandingSlugService::renameLandingPage($pdo, $oldFilename, $newSlug, null, $activeTenantId);

http_response_code($result['success'] ? 200 : 422);
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
