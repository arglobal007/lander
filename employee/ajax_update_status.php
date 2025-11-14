<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

header('Content-Type: application/json');

function employee_json_response(bool $success, string $message, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
    ]);
    exit;
}

$employeeData = $_SESSION['employee_data'] ?? null;
if (!is_array($employeeData) || empty($employeeData['id'])) {
    employee_json_response(false, 'Authentication required.', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    employee_json_response(false, 'Invalid request method.', 405);
}

$sessionToken = $_SESSION['employee_csrf_token'] ?? '';
$csrfToken = (string)($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    employee_json_response(false, 'Invalid CSRF token.', 403);
}

$allowedStatuses = [
    'pending',
    'processing',
    'processed',
    'confirmed',
    'shipped',
    'delivered',
    'cancelled',
];

$orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));

if ($orderId <= 0) {
    employee_json_response(false, 'Invalid order ID.', 422);
}

if (!in_array($newStatus, $allowedStatuses, true)) {
    employee_json_response(false, 'Invalid status provided.', 422);
}

$employeeId = (int)$employeeData['id'];

try {
    $pdo = baby_katha_db();

$authSql = <<<SQL
SELECT o.id
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct
    ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback
    ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE o.id = :order_id
  AND lpa.employee_id = :employee_id
LIMIT 1
SQL;

    $authStmt = $pdo->prepare($authSql);
    $authStmt->execute([
        'order_id' => $orderId,
        'employee_id' => $employeeId,
    ]);

    if (!$authStmt->fetchColumn()) {
        employee_json_response(false, 'You are not authorized to update this order.', 403);
    }

    $updateStmt = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :order_id');
    $updateStmt->execute([
        'status' => $newStatus,
        'order_id' => $orderId,
    ]);

    employee_json_response(true, 'Order status updated.');
} catch (PDOException $exception) {
    if (APP_LOG_DEBUG) {
        error_log('[employee/ajax_update_status.php] Database error: ' . $exception->getMessage());
    }
    employee_json_response(false, 'Unexpected error updating status.', 500);
}
