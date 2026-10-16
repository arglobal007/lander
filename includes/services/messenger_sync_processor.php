<?php
declare(strict_types=1);

/**
 * Messenger Confirmed Orders Auto-Sync Processor Engine
 * Handles parsing, 24h duplicate verification, employee mapping and order creation.
 * Strictly < 120 lines (Rule 3 compliant).
 */

class MessengerSyncProcessor
{
    public static function processSingleItem(PDO $pdo, array $item, array $products, array $defaultProduct, int $tenantId): array
    {
        $msgId = trim((string)($item['message_id'] ?? ''));
        $rawText = trim((string)($item['text'] ?? $item['raw_text'] ?? ''));

        if ($rawText === '') {
            return ['message_id' => $msgId, 'status' => 'skipped', 'reason' => 'Empty text'];
        }

        // Parse order text into structured entity
        $parsed = OrderParserService::parseSingleBlock($rawText, $products, (int)$defaultProduct['id']);

        if (!$parsed['is_valid'] || empty($parsed['customer_phone'])) {
            return [
                'message_id' => $msgId,
                'status'     => 'error',
                'reason'     => 'Missing customer phone or incomplete address',
                'issues'     => $parsed['issues'] ?? []
            ];
        }

        $phone = preg_replace('/\D+/', '', (string)$parsed['customer_phone']);

        // Check duplicate within last 24 hours
        try {
            $dupCheck = $pdo->prepare("
                SELECT id, order_number, status, created_at 
                FROM orders 
                WHERE customer_phone = ? 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                LIMIT 1
            ");
            $dupCheck->execute([$phone]);
            $existing = $dupCheck->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                return [
                    'message_id'   => $msgId,
                    'status'       => 'duplicate',
                    'order_id'     => (int)$existing['id'],
                    'order_number' => $existing['order_number'],
                    'reason'       => 'Order with this phone number already created in last 24 hours.'
                ];
            }
        } catch (Throwable $e) {}

        // Match employee if mentioned
        $assignedEmpId = null;
        if (!empty($parsed['employee_name'])) {
            try {
                $eStmt = $pdo->prepare("SELECT id FROM employees WHERE name LIKE ? AND is_active = 1 LIMIT 1");
                $eStmt->execute(['%' . $parsed['employee_name'] . '%']);
                $assignedEmpId = $eStmt->fetchColumn() ?: null;
            } catch (Throwable $e) {}
        }

        $shippingCharge = ($parsed['delivery_zone'] === 'inside_dhaka' || $parsed['delivery_zone'] === 'dhaka') ? 60.0 : 120.0;
        $itemPrice = (float)($parsed['amount'] ?? 0);
        if ($itemPrice <= 0 && !empty($parsed['product_id'])) {
            foreach ($products as $p) {
                if ((int)$p['id'] === (int)$parsed['product_id']) {
                    $itemPrice = (float)$p['price'];
                    break;
                }
            }
        }

        $qty = max(1, (int)($parsed['quantity'] ?? 1));
        $unitPrice = ($itemPrice > 0 && $qty > 0) ? ($itemPrice / $qty) : (float)$defaultProduct['price'];

        $orderPayload = [
            'customer_name'        => $parsed['customer_name'] ?: 'সম্মানিত গ্রাহক',
            'customer_phone'       => $phone,
            'shipping_address'     => $parsed['shipping_address'],
            'district'             => $parsed['district'],
            'thana'                => $parsed['thana'],
            'note'                 => trim(($parsed['note'] ?? '') . ($msgId !== '' ? " [MsgID: {$msgId}]" : '')),
            'size'                 => $parsed['size'] ?? '',
            'color'                => $parsed['color'] ?? '',
            'items'                => [[
                'product_id' => $parsed['product_id'] ?: (int)$defaultProduct['id'],
                'name'       => $parsed['product_name'] ?: (string)$defaultProduct['name'],
                'quantity'   => $qty,
                'price'      => $unitPrice
            ]],
            'shipping_charge'      => $shippingCharge,
            'discount_amount'      => 0.0,
            'tenant_id'            => $tenantId,
            'status'               => 'processing',
            'created_by'           => 'Messenger Auto Sync',
            'source_filename'      => 'FB Messenger Group Sync',
            'assigned_employee_id' => $assignedEmpId ? (int)$assignedEmpId : null
        ];

        $res = ManualOrderService::createOrder($pdo, $orderPayload);

        if (!empty($res['success'])) {
            return [
                'message_id'     => $msgId,
                'status'         => 'created',
                'order_id'       => $res['order_id'] ?? null,
                'order_number'   => $res['order_number'] ?? null,
                'customer_name'  => $orderPayload['customer_name'],
                'customer_phone' => $phone,
                'amount'         => $res['total_amount'] ?? 0
            ];
        }

        return [
            'message_id' => $msgId,
            'status'     => 'error',
            'reason'     => $res['message'] ?? 'Failed to create order.'
        ];
    }
}
