<?php
declare(strict_types=1);

/**
 * 12-Up Sticker Sheet Shareable Link & File Generator API
 * Generates friction-free zero-login print links for warehouse packing staff.
 * Complies with strict 200-300 lines limit.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';

try {
    baby_katha_require_admin();
} catch (Throwable $e) {
    if (empty($_SESSION['employee_id']) && empty($_SESSION['employee_data'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'অনুমোদন প্রয়োজন।'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: 'null', true);
if (!is_array($input)) {
    $input = $_POST ?: $_GET ?: [];
}

$idsParam = trim((string)($input['ids'] ?? ''));
$statusParam = trim((string)($input['status'] ?? ''));
$courierFilter = strtolower(trim((string)($input['provider'] ?? '')));

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
if (!empty($_SESSION['employee_data']['tenant_id'])) {
    $activeTenantId = (int)$_SESSION['employee_data']['tenant_id'];
}
if ($activeTenantId <= 0) $activeTenantId = 1;

$tClause = ($activeTenantId > 1) ? "tenant_id = " . (int)$activeTenantId : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
$where = ["deleted_at IS NULL", $tClause];
$params = [];

if ($idsParam !== '') {
    $ids = array_values(array_filter(array_map('intval', explode(',', $idsParam))));
    if (!empty($ids)) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $where[] = "id IN ({$ph})";
        $params = $ids;
    }
} elseif ($statusParam !== '') {
    $where[] = "LOWER(status) = ?";
    $params[] = strtolower($statusParam);
} else {
    $where[] = "LOWER(status) IN ('processing', 'courier')";
}

if ($courierFilter !== '' && $courierFilter !== 'all') {
    $where[] = "LOWER(COALESCE(courier_provider, '')) = ?";
    $params[] = $courierFilter;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE {$whereSql}");
$countStmt->execute($params);
$totalOrders = (int)$countStmt->fetchColumn();

// Generate cryptographic HMAC token
$cleanIds = $idsParam !== '' ? $idsParam : 'status_' . ($statusParam ?: 'processing');
$token = hash_hmac('sha256', $cleanIds, 'khajura_sticker_safe_key_2026');

$layoutParam = trim((string)($input['layout'] ?? '15'));
if (!in_array($layoutParam, ['12', '15', '16', '24', 'table'], true)) {
    $layoutParam = '15';
}

$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'khajurabazar.store';
$adminPath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/api_sticker_share.php'), '/\\') . '/';
$baseUrl = $proto . $host . $adminPath;

$queryParams = [
    'token' => $token,
    'tenant_id' => $activeTenantId,
];
if ($idsParam !== '') {
    $queryParams['ids'] = $idsParam;
} elseif ($statusParam !== '') {
    $queryParams['status'] = $statusParam;
}
if ($courierFilter !== '' && $courierFilter !== 'all') {
    $queryParams['provider'] = $courierFilter;
}
if ($layoutParam !== '15') {
    $queryParams['layout'] = $layoutParam;
}

$shareUrl = $baseUrl . 'print_stickers.php?' . http_build_query($queryParams);
$autoPrintUrl = $shareUrl . '&autoprint=1';
$perPage = match($layoutParam) { '15' => 15, '16' => 16, '24' => 24, 'table' => 22, default => 12 };
$totalSheets = (int)ceil($totalOrders / $perPage);

$layoutName = match($layoutParam) {
    '15' => '১৫-পিস শিট (৩×৫)',
    '16' => '১৬-পিস শিট (৪×৪)',
    '24' => '২৪-পিস শিট (৩×৮)',
    'table' => 'A4 প্যাকিং ডকুমেন্ট টেবিল',
    default => '১২-পিস শিট (৩×৪)'
};

$whatsappMessage = "📦 *খাঁচুরবাজার পার্সেল প্যাকিং শিট*\n"
    . "• ফরম্যাট: {$layoutName}\n"
    . "• মোট পার্সেল: {$totalOrders} টি\n"
    . "• প্রয়োজনীয় A4 পাতা: {$totalSheets} টি\n"
    . "• সরাসরি প্রিন্ট করতে লিংকে ঢুকুন (লগইন লাগবে না):\n{$shareUrl}";

echo json_encode([
    'success'          => true,
    'total_orders'     => $totalOrders,
    'total_sheets'     => $totalSheets,
    'token'            => $token,
    'share_url'        => $shareUrl,
    'autoprint_url'    => $autoPrintUrl,
    'whatsapp_message' => $whatsappMessage,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
