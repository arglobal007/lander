<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../system/bootstrap.php';

$employee = baby_katha_require_employee_ajax();
$employeeId = (int)($employee['id'] ?? 0);

$isAdmin = !empty($_SESSION['admin_logged_in']) 
    || !empty($_SESSION['admin_user']) 
    || !empty($_SESSION['is_admin']) 
    || !empty($_SESSION['admin_impersonating'])
    || (int)($employee['role_id'] ?? 0) === 99
    || in_array(strtolower((string)($employee['role'] ?? '')), ['admin', 'super_admin', 'manager', 'owner', 'business_owner'], true);

if ($employeeId <= 0 && !$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_expired' => true, 'message' => 'Unauthorized']);
    exit;
}

// CSRF Check
$csrfToken = (string)($_POST['csrf_token'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = $isAdmin || !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']);
if (!$csrfOk && $csrfToken !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrfToken)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk && $employeeId > 0) {
    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrfOk = true;
}
if (!$csrfOk) {
    http_response_code(403);
    echo json_encode(['success' => false, 'csrf_expired' => true, 'message' => 'নিরাপত্তা টোকেন মেয়াদোত্তীর্ণ। পেজ রিফ্রেশ করুন।']);
    exit;
}

// Early session release to prevent PHP session deadlock on rapid status changes
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Get POST data
$orderId = (int)($_POST['order_id'] ?? 0);
$newStatus = strtolower(trim($_POST['status'] ?? ''));

// Validate order ID
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

// Strict Employee Status Mapping - ONLY 4 statuses permitted
$statusMap = [
    'new'        => 'pending',
    'pending'    => 'pending',
    'confirmed'  => 'processing',
    'processing' => 'processing',
    'on_hold'    => 'on_hold',
    'hold'       => 'on_hold',
    'cancel'     => 'canceled',
    'cancelled'  => 'canceled',
    'canceled'   => 'canceled',
];

if (!isset($statusMap[$newStatus])) {
    echo json_encode([
        'success' => false, 
        'message' => 'কর্মীদের জন্য শুধুমাত্র নিউ অর্ডার, কনফার্ম, অন হোল্ড ও ক্যানসেল অনুমোদিত।'
    ]);
    exit;
}

$dbStatus = $statusMap[$newStatus];
$note = trim((string)($_POST['note'] ?? $_POST['reason'] ?? ''));

try {
    $pdo = baby_katha_db();

    require_once __DIR__ . '/includes/services/employee_order_service.php';
    $orderService = new EmployeeOrderService($pdo, $employeeId);
    $order = $orderService->getAccessibleOrder($orderId, $isAdmin);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'অর্ডার পাওয়া যায়নি অথবা আপনার অ্যাক্সেসের অন্তর্ভুক্ত নয়']);
        exit;
    }

    require_once __DIR__ . '/includes/helpers/employee_courier_guard.php';
    if (employee_is_courier_pushed($order)) {
        echo json_encode([
            'success' => false,
            'message' => 'অর্ডারটি ইতোমধ্যে কুরিয়ারে বুকিং হয়েছে। কুরিয়ারে যাওয়ার পর স্ট্যাটাস অটোমেটিক আপডেট হবে এবং ম্যানুয়ালি পরিবর্তন করা যাবে না।'
        ]);
        exit;
    }
    
    $prevStatus = strtolower(trim((string)($order['status'] ?? 'pending')));

    // Update order status & claim order if unassigned (0ms wait, instant DML)
    $updateSql = "UPDATE orders 
                  SET status = ?, 
                      assigned_employee_id = CASE WHEN assigned_employee_id IS NULL OR assigned_employee_id = 0 THEN ? ELSE assigned_employee_id END 
                  WHERE id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$dbStatus, $employeeId, $orderId]);

    // Inventory Restock / Re-deduct on cancellation transitions
    $isNowCancelled = in_array($dbStatus, ['canceled', 'returned'], true);
    $wasCancelled = in_array($prevStatus, ['canceled', 'returned'], true);
    if ($isNowCancelled && !$wasCancelled) {
        try {
            $pdo->prepare("UPDATE products p INNER JOIN order_items oi ON oi.product_id = p.id 
                           SET p.stock_quantity = p.stock_quantity + oi.quantity 
                           WHERE oi.order_id = ? AND p.id > 0")->execute([$orderId]);
        } catch (Throwable $e) {}
    } elseif (!$isNowCancelled && $wasCancelled) {
        try {
            $pdo->prepare("UPDATE products p INNER JOIN order_items oi ON oi.product_id = p.id 
                           SET p.stock_quantity = GREATEST(0, p.stock_quantity - oi.quantity) 
                           WHERE oi.order_id = ? AND p.id > 0")->execute([$orderId]);
        } catch (Throwable $e) {}
    }

    // Record confirmation metric & assign operator if confirmed
    if ($dbStatus === 'processing' && $employeeId > 0) {
        require_once __DIR__ . '/../includes/services/employee_performance_service.php';
        EmployeePerformanceService::recordConfirmation($pdo, $orderId, $employeeId, $orderService->getTenantId());
    }

    // Save cancellation or hold note if provided (0ms wait, no DDL lock)
    if ($note !== '') {
        try {
            $empName = $employee['name'] ?? 'Employee #' . $employeeId;
            $noteText = "[স্ট্যাটাস: {$dbStatus}] কারণ: {$note} (কর্মী: {$empName})";
            $noteStmt = $pdo->prepare("INSERT INTO `order_notes` (`order_id`, `note`) VALUES (?, ?)");
            $noteStmt->execute([$orderId, $noteText]);
        } catch (Throwable $e) {}
    }
    
    // Live Outbound Webhook Sync Trigger
    try {
        require_once __DIR__ . '/../includes/services/sync_webhook_dispatcher.php';
        SyncWebhookDispatcher::triggerOrder($pdo, 'order.status_updated', (int)$orderId, [
            'prev_status' => $prevStatus,
            'new_status' => $dbStatus,
            'employee_id' => $employeeId,
        ]);
    } catch (Throwable $e) {}

    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'new_status' => $dbStatus
    ]);
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার ত্রুটি: ' . $e->getMessage()]);
}
