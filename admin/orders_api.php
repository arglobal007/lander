<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';

baby_katha_require_admin();

header('Content-Type: application/json');

$rawPayload = file_get_contents('php://input');
$payload = json_decode($rawPayload ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?? [];
}

$action = baby_katha_array_string($payload, 'action');
$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);

$respond = static function (array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
};

if ($action === '') {
    $respond(['success' => false, 'message' => 'No action specified.'], 400);
}

try {
    switch ($action) {
        case 'list':
            $filters = lander_orders_parse_filters($payload['filters'] ?? [], $scope);
            $ordersResult = lander_orders_fetch_orders($pdo, $filters, $scope);
            $kpis = lander_orders_fetch_metrics($pdo, $filters, $scope);

            $respond([
                'success' => true,
                'orders' => $ordersResult['orders'],
                'pagination' => [
                    'page' => $ordersResult['page'],
                    'per_page' => $ordersResult['per_page'],
                    'pages' => $ordersResult['pages'],
                    'total' => $ordersResult['total'],
                    'from' => $ordersResult['from'],
                    'to' => $ordersResult['to'],
                ],
                'filters' => $filters,
                'kpis' => $kpis,
                'scope_warning' => $scope['warning'],
            ]);
            break;

        case 'status':
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
            }

            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) {
                throw new RuntimeException('Select a valid order.');
            }

            $status = baby_katha_array_string($payload, 'status');
            lander_orders_update_status($pdo, $scope, [$orderId], $status);

            $respond([
                'success' => true,
                'message' => 'Order status updated successfully.',
            ]);
            break;

        case 'bulk_status':
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
            }

            $orderIds = $payload['order_ids'] ?? [];
            if (!is_array($orderIds) || empty($orderIds)) {
                throw new RuntimeException('Select at least one order.');
            }

            $status = baby_katha_array_string($payload, 'status');
            $updated = lander_orders_update_status($pdo, $scope, $orderIds, $status);

            $respond([
                'success' => true,
                'message' => sprintf('Updated %d order(s).', $updated),
            ]);
            break;

        case 'details':
            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) {
                throw new RuntimeException('Invalid order reference.');
            }

            $detail = lander_orders_fetch_detail($pdo, $scope, $orderId);
            $respond([
                'success' => true,
                'order' => $detail['order'],
                'items' => $detail['items'],
                'notes' => $detail['notes'],
            ]);
            break;

        case 'add_note':
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh and try again.');
            }

            $orderId = (int)($payload['order_id'] ?? 0);
            $message = trim((string)($payload['message'] ?? ''));
            if ($orderId <= 0 || $message === '') {
                throw new RuntimeException('Note content cannot be empty.');
            }

            $note = lander_orders_add_note($pdo, $scope, $currentAdmin, $orderId, $message);
            $respond([
                'success' => true,
                'note' => $note,
                'message' => 'Note added.',
            ]);
            break;

        case 'delete':
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh and try again.');
            }

            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) {
                throw new RuntimeException('Select a valid order to delete.');
            }

            $accessible = lander_orders_filter_accessible_ids($pdo, $scope, [$orderId]);
            if (empty($accessible)) {
                throw new RuntimeException('You do not have permission to delete this order.');
            }

            $stmt = $pdo->prepare('DELETE FROM orders WHERE id = ?');
            $stmt->execute([$accessible[0]]);

            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('Order could not be deleted or no longer exists.');
            }

            $respond([
                'success' => true,
                'message' => 'Order deleted successfully.',
            ]);
            break;

        case 'bulk_delete':
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
            }

            $orderIds = $payload['order_ids'] ?? [];
            if (!is_array($orderIds) || empty($orderIds)) {
                throw new RuntimeException('Select at least one order to delete.');
            }

            $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static function ($value) {
                return $value > 0;
            })));

            if (empty($orderIds)) {
                throw new RuntimeException('Select at least one valid order.');
            }

            $accessible = lander_orders_filter_accessible_ids($pdo, $scope, $orderIds);
            if (empty($accessible)) {
                throw new RuntimeException('You do not have permission to delete the selected orders.');
            }

            $placeholders = implode(',', array_fill(0, count($accessible), '?'));
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id IN ($placeholders)");
            $stmt->execute($accessible);

            $deleted = $stmt->rowCount();
            if ($deleted === 0) {
                throw new RuntimeException('No orders were deleted. They may have already been removed.');
            }

            $respond([
                'success' => true,
                'message' => sprintf('Deleted %d order(s).', $deleted),
                'deleted' => $deleted,
            ]);
            break;

        default:
            throw new RuntimeException('Unknown action.');
    }
} catch (RuntimeException $exception) {
    $respond(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    $respond(['success' => false, 'message' => 'Unexpected error: ' . $exception->getMessage()], 500);
}
