<?php
declare(strict_types=1);

/**
 * Courier Webhook Real-Time Push Notification Helper
 * Sends OS-level WebPush alerts for high-signal courier status transitions
 * (on_hold, returned, return_received, delivered, assigned_for_delivery).
 * Strictly < 80 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class CourierPushNotifier
{
    public static function notifyStatusChange(PDO $pdo, array $order, string $provider, string $newStatus, string $rawStatus): void
    {
        if (!in_array($newStatus, ['on_hold', 'returned', 'return_received', 'delivered', 'assigned_for_delivery'], true)) {
            return;
        }

        $pushSvc = __DIR__ . '/../services/push_notification_service.php';
        if (!is_file($pushSvc)) {
            return;
        }
        require_once $pushSvc;

        $tenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1;
        $ordNo = (string)(!empty($order['order_number']) ? $order['order_number'] : ($order['id'] ?? ''));
        $provLabel = ucfirst(strtolower(trim($provider)));
        $rawLabel = strtoupper(trim($rawStatus ?: $newStatus));

        [$title, $body, $urgent] = match ($newStatus) {
            'on_hold'               => ["⚠️ পার্সেল হোল্ড! #{$ordNo}", "{$provLabel}: {$rawLabel} • দ্রুত কাস্টমারকে কল করুন", true],
            'returned',
            'return_received'       => ["↩️ পার্সেল রিটার্ন! #{$ordNo}", "{$provLabel}: {$rawLabel} • রিটার্ন স্ট্যাটাস আপডেট", true],
            'delivered'             => ["✅ ডেলিভার্ড! #{$ordNo}", "{$provLabel}: পার্সেল সফলভাবে ডেলিভারি হয়েছে", false],
            default                 => ["🚚 ডেলিভারি রাইডারে #{$ordNo}", "{$provLabel}: {$rawLabel}", false],
        };

        $payload = [
            'title'              => $title,
            'body'               => $body,
            'url'                => '/employee/orders.php?q=' . rawurlencode($ordNo),
            'tag'                => 'bebshabd-courier-' . ($order['id'] ?? $ordNo) . '-' . $newStatus,
            'requireInteraction' => $urgent,
        ];

        try {
            // Notify tenant admins/employees subscribed to WebPush
            PushNotificationService::dispatchNotification($pdo, ['tenant_id' => $tenantId], $payload);
        } catch (Throwable $e) {
            error_log('[CourierPushNotifier] ' . $e->getMessage());
        }
    }
}
