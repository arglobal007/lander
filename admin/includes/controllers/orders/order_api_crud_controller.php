<?php

declare(strict_types=1);

/**
 * Order API CRUD & Lifecycle Controller
 * Handles list, tracking sync, status mutations, details, duplicate history, notes, deletions, and edits.
 * Rule 3 Compliant: Strictly < 250 lines safe buffer.
 *
 * @package Khajurabazar
 * @version 3.346.0
 */

final class OrderApiCrudController
{
    public static function handleList(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $filters = lander_orders_parse_filters($payload['filters'] ?? [], $scope);
        $ordersResult = lander_orders_fetch_orders($pdo, $filters, $scope);
        $kpis = lander_orders_fetch_metrics($pdo, $filters, $scope);

        $crossTenant = null;
        $scopeWarning = $scope['warning'] ?? null;
        if ($ordersResult['total'] === 0 && !empty($filters['search'])) {
            require_once dirname(__DIR__, 2) . '/services/orders/order_cross_tenant_finder.php';
            $currTenantId = !empty($scope['tenant_id']) ? (int)$scope['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $crossTenant = OrderCrossTenantFinder::find($pdo, (string)$filters['search'], $currTenantId);
            if ($crossTenant !== null) {
                $scopeWarning = "অর্ডার #{$crossTenant['order_number']} টি আপনার '{$crossTenant['tenant_name']}' স্টোরে রয়েছে।";
            }
        }

        $respond([
            'success' => true,
            'orders' => $ordersResult['orders'],
            'pagination' => [
                'page' => $ordersResult['page'], 'per_page' => $ordersResult['per_page'],
                'pages' => $ordersResult['pages'], 'total' => $ordersResult['total'],
                'from' => $ordersResult['from'], 'to' => $ordersResult['to'],
            ],
            'filters' => $filters, 'kpis' => $kpis, 'scope_warning' => $scopeWarning,
            'cross_tenant' => $crossTenant,
        ]);
    }

    public static function handleSyncTracking(PDO $pdo, callable $respond): void
    {
        require_once dirname(__DIR__, 4) . '/includes/services/capi_recovery_service.php';
        $syncRes = CapiRecoveryService::syncPendingOrders($pdo, 25);
        $respond([
            'success' => true,
            'synced_count' => $syncRes['synced_count'] ?? 0,
            'total_scanned' => $syncRes['total_scanned'] ?? 0,
            'remaining' => $syncRes['remaining'] ?? 0,
        ]);
    }

    public static function handleStatus(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        if (empty($scope['is_cli_api'])) {
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
            }
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) throw new RuntimeException('Select a valid order.');

        $status = baby_katha_array_string($payload, 'status');
        lander_orders_update_status($pdo, $scope, [$orderId], $status);
        $respond(['success' => true, 'message' => 'Order status updated successfully.']);
    }

    public static function handleBulkStatus(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        if (empty($scope['is_cli_api'])) {
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
            }
        }

        $orderIds = $payload['order_ids'] ?? [];
        if (!is_array($orderIds) || empty($orderIds)) throw new RuntimeException('Select at least one order.');

        $status = baby_katha_array_string($payload, 'status');
        $updated = lander_orders_update_status($pdo, $scope, $orderIds, $status);
        $respond(['success' => true, 'message' => sprintf('Updated %d order(s).', $updated)]);
    }

    public static function handleDetails(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) throw new RuntimeException('Invalid order reference.');

        $detail = lander_orders_fetch_detail($pdo, $scope, $orderId);
        $respond([
            'success' => true, 'order' => $detail['order'],
            'items' => $detail['items'], 'notes' => $detail['notes'],
            'trust' => $detail['trust'] ?? ($detail['order']['trust'] ?? null),
        ]);
    }

    public static function handleDuplicateHistory(PDO $pdo, array $payload, callable $respond): void
    {
        $phone = trim((string)($payload['phone'] ?? $_GET['phone'] ?? ''));
        $currentOrderId = (int)($payload['order_id'] ?? $_GET['order_id'] ?? 0);
        if ($phone === '') throw new RuntimeException('Phone number is required.');

        require_once dirname(__DIR__, 4) . '/includes/services/duplicate_order_service.php';
        $history = DuplicateOrderService::getFullHistoryForPhone($pdo, $phone, $currentOrderId);
        $respond([
            'success'        => true,
            'phone'          => $phone,
            'orders'         => $history['orders'] ?? [],
            'summary'        => $history['summary'] ?? [],
            'decision_guide' => $history['decision_guide'] ?? null,
        ]);
    }

    public static function handleAddNote(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        if (empty($scope['is_cli_api']) && empty($currentAdmin['is_cli_api'])) {
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh and try again.');
            }
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        $message = trim((string)($payload['message'] ?? ''));
        if ($orderId <= 0 || $message === '') throw new RuntimeException('Note content cannot be empty.');

        $note = lander_orders_add_note($pdo, $scope, $currentAdmin, $orderId, $message);
        $respond(['success' => true, 'note' => $note, 'message' => 'Note added.']);
    }

    public static function handleDelete(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        require_once __DIR__ . '/order_api_mutation_handler.php';
        OrderApiMutationHandler::handleDelete($pdo, $scope, $payload, $respond);
    }

    public static function handleBulkDelete(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        require_once __DIR__ . '/order_api_mutation_handler.php';
        OrderApiMutationHandler::handleBulkDelete($pdo, $scope, $payload, $respond);
    }

    public static function handleEditOrder(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        require_once __DIR__ . '/order_api_mutation_handler.php';
        OrderApiMutationHandler::handleEditOrder($pdo, $currentAdmin, $payload, $respond);
    }

    public static function handleCreateManualOrder(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        require_once __DIR__ . '/order_api_mutation_handler.php';
        OrderApiMutationHandler::handleCreateManualOrder($pdo, $currentAdmin, $payload, $respond);
    }

    public static function handleAssignOrder(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Select a valid order.');
        }

        $employeeIds = $payload['employee_ids'] ?? [];
        if (!is_array($employeeIds)) {
            $employeeIds = !empty($payload['employee_id']) ? [(int)$payload['employee_id']] : [];
        }

        require_once dirname(__DIR__, 2) . '/services/orders/order_assignment_service.php';
        $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($scope['tenant_id'] ?? 1);
        $adminId = !empty($currentAdmin['id']) ? (int)$currentAdmin['id'] : null;

        $result = OrderAssignmentService::assignEmployeesToOrder($pdo, $orderId, $employeeIds, $activeTenantId, $adminId);

        $respond([
            'success' => true,
            'message' => 'কর্মীর অ্যাসাইনমেন্ট সফলভাবে আপডেট করা হয়েছে।',
            'order_id' => $orderId,
            'assigned_employees' => $result['assigned_employees'],
            'assigned_employee_ids' => $result['assigned_employee_ids'],
        ]);
    }

    public static function handleBulkAssign(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        $orderIds = $payload['order_ids'] ?? [];
        if (!is_array($orderIds) || empty($orderIds)) {
            throw new RuntimeException('Select at least one order.');
        }

        $employeeIds = $payload['employee_ids'] ?? [];
        if (!is_array($employeeIds)) {
            $employeeIds = !empty($payload['employee_id']) ? [(int)$payload['employee_id']] : [];
        }

        require_once dirname(__DIR__, 2) . '/services/orders/order_assignment_service.php';
        $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : (int)($scope['tenant_id'] ?? 1);
        $adminId = !empty($currentAdmin['id']) ? (int)$currentAdmin['id'] : null;

        $result = OrderAssignmentService::bulkAssignEmployees($pdo, $orderIds, $employeeIds, $activeTenantId, $adminId);

        $respond([
            'success' => true,
            'message' => sprintf('মোট %d টি অর্ডারে কর্মী সফলভাবে অ্যাসাইন করা হয়েছে।', $result['updated_orders_count']),
            'data' => $result,
        ]);
    }

    public static function handleGetOrderAssignments(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $orderId = (int)($payload['order_id'] ?? $_GET['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Invalid order reference.');
        }

        require_once dirname(__DIR__, 2) . '/services/orders/order_assignment_service.php';
        $result = OrderAssignmentService::getOrderAssignments($pdo, $orderId);

        $respond([
            'success' => true,
            'data' => $result,
        ]);
    }
}
