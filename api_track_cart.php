<?php
declare(strict_types=1);

/**
 * api_track_cart.php - Real-time In-progress Cart Beacon & Drop-off Tracker
 * Automatically captures phone numbers and cart states on checkout input.
 * Strict Line Limit: < 70 lines (Rule 3 compliant)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/abandoned_cart_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: [];
}

$rawPhone = (string)($payload['phone'] ?? '');
$cleanPhone = str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], ['0','1','2','3','4','5','6','7','8','9'], $rawPhone);
$phone = preg_replace('/\D+/', '', $cleanPhone);
if (str_starts_with($phone, '880') && strlen($phone) === 13) {
    $phone = substr($phone, 2);
}
if (strlen($phone) === 10 && str_starts_with($phone, '1')) {
    $phone = '0' . $phone;
}
if (strlen($phone) < 10) {
    echo json_encode(['success' => false, 'message' => 'Phone required']);
    exit;
}

try {
    $pdo = baby_katha_db();
    $tenantId = !empty($payload['tenant_id']) ? (int)$payload['tenant_id'] : 0;
    if ($tenantId <= 0 && function_exists('baby_katha_current_tenant_id')) {
        $tenantId = baby_katha_current_tenant_id();
    }
    if ($tenantId <= 0) $tenantId = 1;

    $data = [
        'tenant_id'    => $tenantId,
        'session_id'   => session_id() ?: bin2hex(random_bytes(16)),
        'phone'        => $phone,
        'name'         => trim((string)($payload['name'] ?? 'গ্রাহক')),
        'address'      => trim((string)($payload['address'] ?? '')),
        'product_name' => trim((string)($payload['product_name'] ?? 'পণ্য')),
        'total_amount' => (float)($payload['total_amount'] ?? 0.0),
        'source_url'   => trim((string)($payload['source_url'] ?? $_SERVER['HTTP_REFERER'] ?? 'checkout')),
    ];

    $res = AbandonedCartService::captureCart($pdo, $data);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[api_track_cart] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
