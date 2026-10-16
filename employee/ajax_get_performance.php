<?php
declare(strict_types=1);

/**
 * Ajax Endpoint: Get Live Employee Confirmation Performance & Leaderboard
 * Strictly < 80 lines (Rule 3 compliant).
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_employee();

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);

if ($employeeId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../includes/services/employee_performance_service.php';
require_once __DIR__ . '/includes/services/employee_order_service.php';

try {
    $pdo = baby_katha_db();
    $orderService = new EmployeeOrderService($pdo, $employeeId);
    $assignedPages = $orderService->getAssignedPages();
    $assignedPageIds = array_column($assignedPages, 'id');

    $payload = EmployeePerformanceService::getPerformancePayload($pdo, $employeeId, $assignedPageIds, $orderService->getTenantId());
    echo json_encode($payload);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
