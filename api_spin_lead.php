<?php
declare(strict_types=1);

/**
 * api_spin_lead.php - Storefront Gamified Spin-Wheel & Push Lead API
 * Captures lucky draw leads, issues discount coupons, and registers push subscribers.
 * 
 * Strict Line Limit: strictly < 300 lines (FAANG Modular Rule 3)
 * @version 1.4.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/gamified_funnel_service.php';

try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: $_POST;
$action = trim((string)($data['action'] ?? $_GET['action'] ?? 'spin'));

$tenantId = !empty($data['tenant_id']) ? (int)$data['tenant_id'] : 0;
if ($tenantId <= 0 && function_exists('baby_katha_current_tenant_id')) {
    $tenantId = baby_katha_current_tenant_id();
}
if ($tenantId <= 0) {
    $tenantId = 1;
}

if ($action === 'subscribe_push') {
    $res = GamifiedFunnelService::registerPushSubscriber($pdo, [
        'tenant_id' => $tenantId,
        'endpoint'  => $data['endpoint'] ?? '',
        'p256dh'    => $data['p256dh'] ?? '',
        'auth'      => $data['auth'] ?? '',
        'phone'     => $data['phone'] ?? '',
    ]);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

// Default action: Record Spin Wheel Lead
$rawPhone = trim((string)($data['phone'] ?? ''));
$cleanPhone = str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], ['0','1','2','3','4','5','6','7','8','9'], $rawPhone);
$phone = preg_replace('/\D+/', '', $cleanPhone);
if (str_starts_with($phone, '880') && strlen($phone) === 13) {
    $phone = substr($phone, 2);
}
if (strlen($phone) === 10 && str_starts_with($phone, '1')) {
    $phone = '0' . $phone;
}
$name = trim((string)($data['name'] ?? ''));
$code = trim((string)($data['code'] ?? $data['prize_code'] ?? 'SPIN50'));
$label = trim((string)($data['label'] ?? $data['prize_label'] ?? '৳৫০ স্পেশাল ছাড়'));
$discount = (float)($data['discount'] ?? 50.0);

if ($phone === '') {
    echo json_encode(['success' => false, 'message' => 'অনুগ্রহ করে মোবাইল নম্বর প্রদান করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = GamifiedFunnelService::recordSpinLead($pdo, $phone, $name, $code, $label, $discount, $tenantId);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
exit;
