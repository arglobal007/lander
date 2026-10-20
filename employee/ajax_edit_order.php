<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = (string)($employee['name'] ?? 'Employee #' . $employeeId);

if ($employeeId <= 0) {
    echo json_encode(['success' => false, 'message' => 'অনুমোদিত নয় (Unauthorized)']);
    exit;
}

$rawBody = file_get_contents('php://input');
$input = json_decode((string)$rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

$csrfToken = (string)($input['csrf_token'] ?? $_POST['csrf_token'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']);
if (!$csrfOk && $csrfToken !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrfToken)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk) {
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা টোকেন অমিল (Invalid CSRF)']);
    exit;
}

$orderId = (int)($input['order_id'] ?? 0);
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'সঠিক অর্ডার আইডি পাওয়া যায়নি।']);
    exit;
}

try {
    $pdo = baby_katha_db();
    require_once __DIR__ . '/../includes/services/order_modification_service.php';

    $isAdmin = !empty($_SESSION['admin_logged_in']) 
        || !empty($_SESSION['admin_user']) 
        || !empty($_SESSION['is_admin']) 
        || (int)($employee['role_id'] ?? 0) === 99
        || in_array(strtolower((string)($employee['role'] ?? '')), ['admin', 'super_admin', 'manager', 'owner', 'business_owner'], true);

    $activeTenantId = function_exists('baby_katha_current_tenant_id') 
        ? (int)baby_katha_current_tenant_id() 
        : (int)($employee['tenant_id'] ?? 1);

    $result = OrderModificationService::updateOrder($pdo, $orderId, $input, $employeeId, $employeeName, $isAdmin, $activeTenantId);
    echo json_encode($result);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'সার্ভার প্রক্রিয়াকরণে ত্রুটি হয়েছে।']);
}
