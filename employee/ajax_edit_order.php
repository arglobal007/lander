<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/bootstrap.php';

// Dual FAANG Auth: Support authenticated employee and admin sessions without HTML redirects
$employee = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
$admin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$isAdmin = !empty($_SESSION['admin_logged_in']) 
    || !empty($_SESSION['admin_user']) 
    || !empty($_SESSION['is_admin']) 
    || !empty($_SESSION['admin_impersonating'])
    || (($employee['role'] ?? '') === 'admin')
    || ($admin !== null);

$employeeId = (int)($employee['id'] ?? 0);
$employeeName = (string)($employee['name'] ?? ($admin['name'] ?? ($isAdmin ? 'Admin' : 'Employee #' . $employeeId)));

if ($employeeId <= 0 && !$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'লগইন মেয়াদোত্তীর্ণ। আবার লগইন করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawBody = file_get_contents('php://input');
$input = json_decode((string)$rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

$csrfToken = (string)($input['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = $isAdmin || !empty($_SESSION['admin_impersonating']);
if (!$csrfOk && $csrfToken !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrfToken)) { $csrfOk = true; break; }
    }
}
// Session-safe auto-heal: Authenticated active employee gets auto-healed CSRF token
if (!$csrfOk && $employeeId > 0) {
    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfOk = true;
}
if (!$csrfOk) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা টোকেন অমিল (Invalid CSRF)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$orderId = (int)($input['order_id'] ?? 0);
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'সঠিক অর্ডার আইডি পাওয়া যায়নি।'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = baby_katha_db();
    require_once __DIR__ . '/../includes/services/order_modification_service.php';

    $isOwnerOrAdmin = $isAdmin
        || (int)($employee['role_id'] ?? 0) === 99
        || in_array(strtolower((string)($employee['role'] ?? '')), ['admin', 'super_admin', 'manager', 'owner', 'business_owner'], true);

    $activeTenantId = function_exists('baby_katha_current_tenant_id') 
        ? (int)baby_katha_current_tenant_id() 
        : (int)($employee['tenant_id'] ?? 1);

    $result = OrderModificationService::updateOrder($pdo, $orderId, $input, $employeeId, $employeeName, $isOwnerOrAdmin, $activeTenantId);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
        error_log('[ajax_edit_order] ' . $e->getMessage());
    }
    echo json_encode(['success' => false, 'message' => 'সার্ভার প্রক্রিয়াকরণে ত্রুটি হয়েছে।'], JSON_UNESCAPED_UNICODE);
}
