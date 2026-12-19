<?php

declare(strict_types=1);

/**
 * Order API Mutation & Deletion Handler
 * Handles single/bulk deletion to Trash, order editing, and manual order creation.
 * FAANG Modular Rule 3 Compliant (< 115 lines).
 *
 * @package Khajurabazar
 * @version 3.412.0
 */

final class OrderApiMutationHandler
{
    public static function handleDelete(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) throw new RuntimeException('Select a valid order to delete.');

        $accessible = lander_orders_filter_accessible_ids($pdo, $scope, [$orderId]);
        if (empty($accessible)) throw new RuntimeException('You do not have permission to delete this order.');

        require_once dirname(__DIR__, 4) . '/includes/services/trash_service.php';
        TrashService::ensureSchema($pdo);

        $stmt = $pdo->prepare('UPDATE orders SET deleted_at = NOW() WHERE id = ?');
        $stmt->execute([$accessible[0]]);
        if ($stmt->rowCount() === 0) throw new RuntimeException('Order could not be deleted or no longer exists.');

        try {
            require_once dirname(__DIR__, 4) . '/includes/services/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.deleted', (int)$accessible[0], [
                'source' => 'admin_orders_hub_trash',
                'actor' => (string)($scope['admin_name'] ?? 'Admin')
            ]);
        } catch (Throwable $e) {}

        $respond(['success' => true, 'message' => 'অর্ডারটি ট্র্যাশ বিনে পাঠানো হয়েছে। (Moved to Trash)']);
    }

    public static function handleBulkDelete(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh the page and try again.');
        }

        $orderIds = $payload['order_ids'] ?? [];
        if (!is_array($orderIds) || empty($orderIds)) throw new RuntimeException('Select at least one order to delete.');

        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn ($v) => $v > 0)));
        if (empty($orderIds)) throw new RuntimeException('Select at least one valid order.');

        $accessible = lander_orders_filter_accessible_ids($pdo, $scope, $orderIds);
        if (empty($accessible)) throw new RuntimeException('You do not have permission to delete the selected orders.');

        require_once dirname(__DIR__, 4) . '/includes/services/trash_service.php';
        TrashService::ensureSchema($pdo);

        $placeholders = implode(',', array_fill(0, count($accessible), '?'));
        $stmt = $pdo->prepare("UPDATE orders SET deleted_at = NOW() WHERE id IN ($placeholders)");
        $stmt->execute($accessible);

        $deleted = $stmt->rowCount();
        if ($deleted === 0) throw new RuntimeException('No orders were deleted. They may have already been removed.');

        try {
            require_once dirname(__DIR__, 4) . '/includes/services/sync_webhook_dispatcher.php';
            foreach ($accessible as $delOid) {
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.deleted', (int)$delOid, [
                    'source' => 'admin_orders_hub_bulk_trash',
                    'actor' => (string)($scope['admin_name'] ?? 'Admin')
                ]);
            }
        } catch (Throwable $e) {}

        $respond([
            'success' => true,
            'message' => sprintf('%d টি অর্ডার ট্র্যাশ বিনে পাঠানো হয়েছে।', $deleted),
            'deleted' => $deleted,
        ]);
    }

    public static function handleEditOrder(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        if (empty($currentAdmin['is_cli_api'])) {
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('Security token mismatch. Refresh and try again.');
            }
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) throw new RuntimeException('Invalid order ID.');

        $scope = lander_orders_scope($pdo, $currentAdmin);
        if (!empty($scope['is_partner']) || !empty($scope['restricted'])) {
            require_once dirname(__DIR__, 2) . '/services/orders/order_mutation_service.php';
            if (!lander_orders_order_is_accessible($scope, $orderId)) {
                throw new RuntimeException('You do not have permission to edit this order.');
            }
        }

        require_once dirname(__DIR__, 4) . '/includes/services/order_modification_service.php';
        $adminName = trim((string)($currentAdmin['name'] ?? $currentAdmin['admin_name'] ?? 'Admin'));
        $res = OrderModificationService::updateOrder($pdo, $orderId, $payload, 0, $adminName, true);
        if (!$res['success']) throw new RuntimeException($res['message'] ?? 'Failed to update order.');

        $respond($res);
    }

    public static function handleCreateManualOrder(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        $token = baby_katha_array_string($payload, 'csrf_token');
        if (!lander_orders_validate_csrf($token)) {
            throw new RuntimeException('Security token mismatch. Refresh and try again.');
        }

        require_once dirname(__DIR__, 4) . '/includes/services/manual_order_service.php';
        $adminName = trim((string)($currentAdmin['name'] ?? $currentAdmin['admin_name'] ?? 'Admin'));
        $payload['created_by'] = "Admin ({$adminName})";
        $res = ManualOrderService::createOrder($pdo, $payload);
        if (!$res['success']) throw new RuntimeException($res['message'] ?? 'Failed to create manual order.');

        $respond($res);
    }
}
