<?php
declare(strict_types=1);

/**
 * Order Post-Submission Event Dispatcher
 * Dispatches async/sync webhooks, push notifications, and analytics events
 * after an order is atomically committed to the database.
 *
 * @package KhajuraBazar
 * @version 3.404.0
 */
class OrderPostSubmissionDispatcher
{
    /**
     * Dispatch all notifications and webhooks for a newly created order.
     */
    public static function dispatch(PDO $pdo, int $orderId, string $orderNumber, array $checkoutData, int $orderTenantId): void
    {
        // 1. Dispatch Push Notification to Store/Tenant Employees
        try {
            if (class_exists('PushNotificationService') || file_exists(__DIR__ . '/push_notification_service.php')) {
                require_once __DIR__ . '/push_notification_service.php';
                PushNotificationService::dispatchNotification(
                    $pdo,
                    ['tenant_id' => $orderTenantId],
                    [
                        'title' => 'নতুন অর্ডার আসলো! #' . $orderNumber,
                        'body'  => ($checkoutData['customer_name'] ?? 'গ্রাহক') . ' (৳' . number_format((float)($checkoutData['total'] ?? 0), 0) . ') অর্ডার করেছেন।',
                        'url'   => '/employee/orders.php?q=' . rawurlencode($orderNumber),
                        'tag'   => 'bebshabd-new-order-' . $orderId,
                    ]
                );
            }
        } catch (Throwable $pushErr) {
            error_log('[OrderPostSubmissionDispatcher] Push notification error: ' . $pushErr->getMessage());
        }

        // 2. Trigger Sync Webhook for Multi-Tenant / Messenger CRM
        try {
            if (class_exists('SyncWebhookDispatcher') || file_exists(__DIR__ . '/sync_webhook_dispatcher.php')) {
                require_once __DIR__ . '/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', $orderId, ['source' => 'storefront']);
            }
        } catch (Throwable $syncErr) {
            error_log('[OrderPostSubmissionDispatcher] Sync webhook error: ' . $syncErr->getMessage());
        }
    }
}
