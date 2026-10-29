<?php
declare(strict_types=1);

/**
 * Enterprise Autonomous Return Verification & Safe Restock Engine
 * Handles idempotent return intake, warehouse scanning, auto inventory restock & overdue claim notice.
 * Line limit: Strictly < 280 lines (FAANG Global Rule 3 Compliant).
 * @version 1.2.0 (SemVer 2.0.0)
 */

class ReturnVerificationService
{
    /**
     * Resolves active tenant ID.
     */
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    /**
     * Idempotent return parcel intake and automated stock restoration.
     */
    public static function intakeReturn(PDO $pdo, int $orderId, string $actor = 'Staff', ?string $customNote = null): array
    {
        if ($orderId <= 0) return ['success' => false, 'message' => 'ইনভ্যালিড অর্ডার আইডি।'];

        try {
            $stmt = $pdo->prepare("SELECT id, order_number, customer_name, customer_phone, total_amount, status, courier_status, courier_provider, consignment_id, returned_received_at, tenant_id FROM orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $ord = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ord) return ['success' => false, 'message' => 'অর্ডারটি পাওয়া যায়নি।'];

            $alreadyReturned = !empty($ord['returned_received_at']) || strtolower((string)$ord['status']) === 'return_received';
            if ($alreadyReturned) {
                return ['success' => false, 'already_returned' => true, 'message' => "⚠️ পার্সেলটি পূর্বে রিটার্ন ইনটেক ও রিস্টক করা হয়েছে (" . ($ord['returned_received_at'] ?? 'পূর্বে') . ")!", 'order' => $ord];
            }

            $orderTenantId = !empty($ord['tenant_id']) ? (int)$ord['tenant_id'] : 1;

            // Atomic status update with optimistic lock on returned_received_at
            $upd = $pdo->prepare("UPDATE orders SET status = 'return_received', courier_status = 'return_received', returned_received_at = NOW() WHERE id = :id AND returned_received_at IS NULL");
            $upd->execute(['id' => $orderId]);
            if ($upd->rowCount() === 0) {
                return ['success' => false, 'already_returned' => true, 'message' => "⚠️ পার্সেলটি ইতিমধ্যে অন্য প্রসেসে রিস্টক হয়েছে।", 'order' => $ord];
            }

            // Auto-restock inventory
            require_once __DIR__ . '/inventory_service.php';
            $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $restockedPieces = 0;
            foreach ($items as $it) {
                $pId = (int)($it['product_id'] ?? 0);
                $qty = (int)($it['quantity'] ?? 1);
                if ($pId > 0 && $qty > 0) {
                    InventoryService::quickAddStock($pdo, $pId, $qty, $orderTenantId);
                    $restockedPieces += $qty;
                }
            }

            try {
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'return_received' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}

            try {
                require_once __DIR__ . '/courier_dispatch_service.php';
                CourierDispatchService::logAction($pdo, $orderId, (string)($ord['courier_provider'] ?? 'courier'), (string)($ord['consignment_id'] ?? ''), (string)($ord['consignment_id'] ?? ''), 'return_received', 'return_received', $actor);
            } catch (Throwable $e) {}

            $note = "↩️ কুরিয়ার রিটার্ন গৃহীত: {$actor} কর্তৃক ভেরিফাই ও ইনটেক সম্পন্ন। মোট {$restockedPieces}টি পণ্য ইনভেন্টরিতে রিস্টোর হয়েছে।";
            if ($customNote !== null && trim($customNote) !== '') $note .= " (মন্তব্য: " . trim($customNote) . ")";
            try {
                $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")->execute([$orderId, $note]);
            } catch (Throwable $e) {}

            $ord['status'] = 'return_received';
            $ord['courier_status'] = 'return_received';
            $ord['returned_received_at'] = date('Y-m-d H:i:s');

            try {
                require_once __DIR__ . '/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.status_updated', $orderId, [
                    'status' => 'return_received',
                    'courier_status' => 'return_received',
                    'actor' => $actor,
                    'restocked_count' => $restockedPieces,
                    'source' => 'return_intake'
                ]);
            } catch (Throwable $e) {}

            return ['success' => true, 'already_returned' => false, 'restocked_count' => $restockedPieces, 'message' => "↩️ পার্সেল #{$ord['order_number']} রিটার্ন ইনটেক সফল! ইনভেন্টরি (+{$restockedPieces} পিস) রিস্টোর করা হয়েছে।", 'order' => $ord];
        } catch (Throwable $e) {
            error_log('[ReturnVerificationService::intakeReturn] ' . $e->getMessage());
            return ['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()];
        }
    }

    /**
     * Bulk return parcels intake and restock.
     */
    public static function bulkIntake(PDO $pdo, array $orderIds, string $actor = 'Staff'): array
    {
        $success = 0; $already = 0; $failed = 0; $totalRestocked = 0;
        foreach ($orderIds as $id) {
            $id = (int)$id;
            if ($id <= 0) continue;
            $res = self::intakeReturn($pdo, $id, $actor);
            if (!empty($res['success'])) {
                $success++;
                $totalRestocked += (int)($res['restocked_count'] ?? 0);
            } elseif (!empty($res['already_returned'])) {
                $already++;
            } else {
                $failed++;
            }
        }
        return ['total_attempted' => count($orderIds), 'success_count' => $success, 'already_count' => $already, 'failed_count' => $failed, 'total_restocked' => $totalRestocked];
    }

    /**
     * Retrieves return lifecycle overview and radar parcels list.
     */
    public static function getReturnRadar(PDO $pdo, array $filters = [], ?int $tenantId = null): array
    {
        require_once __DIR__ . '/return_claim_note_helper.php';
        return ReturnClaimNoteHelper::getReturnRadar($pdo, $filters, self::resolveTenantId($tenantId));
    }

    /**
     * Generates overdue return claim note text for courier communication.
     */
    public static function generateOverdueClaimNote(array $overdueParcels, string $courierName = 'Steadfast', ?int $tenantId = null): string
    {
        require_once __DIR__ . '/return_claim_note_helper.php';
        return ReturnClaimNoteHelper::generateOverdueClaimNote($overdueParcels, $courierName, $tenantId);
    }
}
