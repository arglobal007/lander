<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../system/bootstrap.php';

$employee = baby_katha_require_employee_ajax();
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = (string)($employee['name'] ?? 'Employee #' . $employeeId);

$isAdmin = !empty($_SESSION['admin_logged_in']) 
    || !empty($_SESSION['admin_user']) 
    || !empty($_SESSION['is_admin']) 
    || !empty($_SESSION['admin_impersonating'])
    || (($employee['role'] ?? '') === 'admin');

if ($employeeId <= 0 && !$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'Unauthorized']);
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

$isValidCsrf = $isAdmin || !empty($_SESSION['admin_impersonating']);
if (!empty($csrfToken) && !empty($validTokens)) {
    foreach ($validTokens as $vt) {
        if (hash_equals($vt, $csrfToken)) {
            $isValidCsrf = true;
            break;
        }
    }
}
if (!$isValidCsrf && $employeeId > 0) {
    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }
    $isValidCsrf = true;
}

if (!$isValidCsrf) {
    http_response_code(403);
    echo json_encode([
        'success'      => false,
        'csrf_expired' => true,
        'message'      => 'নিরাপত্তা টোকেন মেয়াদোত্তীর্ণ। টোকেন অটো-রিফ্রেশ হচ্ছে...'
    ]);
    exit;
}

try {
    $pdo = baby_katha_db();
    require_once __DIR__ . '/includes/services/employee_order_service.php';
    require_once __DIR__ . '/../includes/services/manual_order_service.php';

    $empTenantId = (int)($employee['tenant_id'] ?? ($_SESSION['employee_data']['tenant_id'] ?? 1));
    if ($empTenantId <= 0) {
        $empTenantId = 1;
    }

    $orderService = new EmployeeOrderService($pdo, $employeeId);
    $assignedPages = $orderService->getAssignedPages();
    $assignedIds = array_map(static fn($p) => (int)$p['id'], $assignedPages);

    $requestedLpId = (int)($input['landing_page_id'] ?? 0);
    $finalLpId = null;
    $lpFilename = 'Manual Order';

    if (!empty($assignedIds)) {
        $finalLpId = in_array($requestedLpId, $assignedIds, true) ? $requestedLpId : $assignedIds[0];
        foreach ($assignedPages as $ap) {
            if ((int)$ap['id'] === $finalLpId && !empty($ap['filename'])) {
                $lpFilename = (string)$ap['filename'];
                break;
            }
        }
    } else {
        // Fallback for employee with no explicit landing page assignments
        try {
            $fallbackStmt = $pdo->prepare('SELECT id, filename, title FROM landing_pages WHERE tenant_id = ? ORDER BY id ASC LIMIT 1');
            $fallbackStmt->execute([$empTenantId]);
            $fallbackLp = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
            if ($fallbackLp) {
                $finalLpId = (int)$fallbackLp['id'];
                $lpFilename = (string)($fallbackLp['filename'] ?: 'Manual Order');
            } elseif ($requestedLpId > 0) {
                $finalLpId = $requestedLpId;
            }
        } catch (Throwable $eLp) {
            $finalLpId = $requestedLpId > 0 ? $requestedLpId : null;
        }
    }

    $payload = [
        'customer_name'          => $input['customer_name'] ?? '',
        'customer_phone'         => $input['customer_phone'] ?? '',
        'shipping_address'       => $input['shipping_address'] ?? '',
        'district'               => $input['district'] ?? '',
        'thana'                  => $input['thana'] ?? '',
        'size'                   => $input['size'] ?? '',
        'color'                  => $input['color'] ?? '',
        'note'                   => $input['note'] ?? '',
        'shipping_charge'        => $input['shipping_charge'] ?? 0,
        'discount_amount'        => $input['discount_amount'] ?? 0,
        'status'                 => $input['status'] ?? 'processing',
        'source_landing_page_id' => $finalLpId,
        'fb_page_id'             => !empty($input['fb_page_id']) ? (int)$input['fb_page_id'] : null,
        'source_filename'        => $lpFilename,
        'created_by'             => "কর্মী: {$employeeName}",
        'assigned_employee_id'   => $employeeId,
        'branch_id'              => !empty($input['branch_id']) ? (int)$input['branch_id'] : (!empty($employee['branch_id']) ? (int)$employee['branch_id'] : null),
        'courier_store_id'       => !empty($input['courier_store_id']) ? (int)$input['courier_store_id'] : (!empty($employee['pathao_store_id']) ? (int)$employee['pathao_store_id'] : null),
        'push_courier'           => !empty($input['push_courier']),
        'courier_provider'       => !empty($input['courier_provider']) ? trim((string)$input['courier_provider']) : null,
        'tenant_id'              => $empTenantId,
        'items'                  => $input['items'] ?? [],
    ];

    $result = ManualOrderService::createOrder($pdo, $payload);
    echo json_encode($result);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('[ajax_create_order] Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
