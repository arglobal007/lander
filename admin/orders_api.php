<?php

declare(strict_types=1);

/**
 * Admin Orders API Router & Gateway
 * Dispatches AJAX requests to modular Orders Hub controllers.
 *
 * @package Khajurabazar
 * @version 3.534.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';
require_once __DIR__ . '/includes/controllers/orders/order_api_crud_controller.php';
require_once __DIR__ . '/includes/controllers/orders/order_api_dispatch_controller.php';
require_once __DIR__ . '/includes/controllers/orders/order_api_fraud_controller.php';
require_once dirname(__DIR__) . '/includes/services/autonomous_sync_worker.php';

$currentAdmin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if ($currentAdmin === null) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $cliAdmin = baby_katha_try_cli_api_auth();
    if ($cliAdmin !== null) {
        $currentAdmin = $cliAdmin + ['is_cli_api' => true];
    } else {
        baby_katha_require_admin();
        $currentAdmin = baby_katha_current_admin() ?? [];
    }
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header('Content-Type: application/json; charset=utf-8');

$rawPayload = file_get_contents('php://input');
$payload = json_decode($rawPayload ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?? [];
}

$action = baby_katha_array_string($payload, 'action');
$pdo = baby_katha_db();
$scope = lander_orders_scope($pdo, $currentAdmin);
$scope['is_cli_api'] = !empty($currentAdmin['is_cli_api']);

// Release session lock immediately so background AJAX never blocks UI navigation or parallel tabs
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$respond = static function (array $data, int $status = 200): void {
    http_response_code($status);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        http_response_code(500);
        $json = json_encode([
            'success' => false,
            'message' => 'JSON encode error: ' . json_last_error_msg(),
            'code' => json_last_error()
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    echo $json;
    if (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    } elseif (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    exit;
};

if ($action === '') {
    $respond(['success' => false, 'message' => 'No action specified.'], 400);
}

try {
    switch ($action) {
        // CRUD Operations
        case 'list':
            OrderApiCrudController::handleList($pdo, $scope, $payload, $respond);
            break;
        case 'sync_tracking':
            OrderApiCrudController::handleSyncTracking($pdo, $respond);
            break;
        case 'status':
            OrderApiCrudController::handleStatus($pdo, $scope, $payload, $respond);
            break;
        case 'bulk_status':
            OrderApiCrudController::handleBulkStatus($pdo, $scope, $payload, $respond);
            break;
        case 'details':
            OrderApiCrudController::handleDetails($pdo, $scope, $payload, $respond);
            break;
        case 'duplicate_history':
            OrderApiCrudController::handleDuplicateHistory($pdo, $payload, $respond);
            break;
        case 'add_note':
            OrderApiCrudController::handleAddNote($pdo, $scope, $currentAdmin, $payload, $respond);
            break;
        case 'delete':
            OrderApiCrudController::handleDelete($pdo, $scope, $payload, $respond);
            break;
        case 'bulk_delete':
            OrderApiCrudController::handleBulkDelete($pdo, $scope, $payload, $respond);
            break;
        case 'edit_order':
            OrderApiCrudController::handleEditOrder($pdo, $currentAdmin, $payload, $respond);
            break;
        case 'create_manual_order':
            OrderApiCrudController::handleCreateManualOrder($pdo, $currentAdmin, $payload, $respond);
            break;
        case 'assign_order':
            OrderApiCrudController::handleAssignOrder($pdo, $scope, $currentAdmin, $payload, $respond);
            break;
        case 'bulk_assign':
            OrderApiCrudController::handleBulkAssign($pdo, $scope, $currentAdmin, $payload, $respond);
            break;
        case 'get_order_assignments':
            OrderApiCrudController::handleGetOrderAssignments($pdo, $scope, $payload, $respond);
            break;

        // Courier Logistics
        case 'push_steadfast':
            OrderApiDispatchController::handlePushSteadfast($pdo, $scope, $currentAdmin, $payload, $respond);
            break;
        case 'get_pathao_cities':
            OrderApiDispatchController::handleGetPathaoCities($respond);
            break;
        case 'get_pathao_zones':
            OrderApiDispatchController::handleGetPathaoZones($payload, $respond);
            break;
        case 'push_pathao':
            OrderApiDispatchController::handlePushPathao($pdo, $scope, $currentAdmin, $payload, $respond);
            break;
        case 'test_courier':
            OrderApiDispatchController::handleTestCourier($payload, $respond);
            break;
        case 'sync_courier_status':
            OrderApiDispatchController::handleSyncCourierStatus($pdo, $currentAdmin, $payload, $respond);
            break;
        case 'get_courier_tracking':
            OrderApiDispatchController::handleGetCourierTracking($pdo, $scope, $payload, $respond);
            break;
        case 'cancel_courier_pickup':
            require_once __DIR__ . '/includes/controllers/orders/order_api_courier_canceller.php';
            OrderApiCourierCanceller::handleCancelPickup($pdo, $scope, $currentAdmin, $payload, $respond);
            break;

        // Fraud & Risk Radar
        case 'check_fraud':
            OrderApiFraudController::handleCheckFraud($pdo, $payload, $respond);
            break;
        case 'batch_check_fraud':
            OrderApiFraudController::handleBatchCheckFraud($pdo, $payload, $respond);
            break;
        case 'ban_fraud':
            OrderApiFraudController::handleBanFraud($pdo, $currentAdmin, $payload, $respond);
            break;
        case 'unban_fraud':
            OrderApiFraudController::handleUnbanFraud($pdo, $payload, $respond);
            break;

        // Employee Live & Historical Performance Breakdown
        case 'employee_breakdown':
            require_once __DIR__ . '/includes/services/orders/order_employee_breakdown_service.php';
            $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($scope['tenant_id'] ?? 1);
            $range = (string)($payload['range'] ?? 'today');
            $customStart = !empty($payload['start_date']) ? (string)$payload['start_date'] : null;
            $customEnd = !empty($payload['end_date']) ? (string)$payload['end_date'] : null;
            $allowedStaffIds = !empty($scope['is_partner']) ? ($scope['team_ids'] ?? []) : null;
            $partnerScope = !empty($scope['is_partner']) ? $scope : null;
            $data = OrderEmployeeBreakdownService::getEmployeeBreakdown($pdo, $activeTenantId, $range, $customStart, $customEnd, $allowedStaffIds, $partnerScope);
            $respond([
                'success' => true,
                'data' => $data,
            ]);
            break;

        case 'update_employee_phone':
            $empId = (int)($payload['employee_id'] ?? 0);
            $phone = preg_replace('/[^\d+]/', '', (string)($payload['phone'] ?? ''));
            $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($scope['tenant_id'] ?? 1);
            if ($empId > 0 && strlen($phone) >= 10) {
                $stmt = $pdo->prepare("UPDATE employees SET phone = :phone WHERE id = :id AND (tenant_id = :tid OR tenant_id = 1)");
                $stmt->execute(['phone' => $phone, 'id' => $empId, 'tid' => $activeTenantId]);
                $respond(['success' => true, 'message' => 'কর্মীর ফোন নম্বর সফলভাবে সেভ হয়েছে!']);
            } else {
                $respond(['success' => false, 'message' => 'সঠিক ফোন নম্বর দিন।'], 422);
            }
            break;

        default:
            throw new RuntimeException('Unknown action.');
    }
} catch (RuntimeException $exception) {
    $respond(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    $respond(['success' => false, 'message' => 'Unexpected error: ' . $exception->getMessage()], 500);
}
