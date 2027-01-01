<?php
/**
 * FacebookCommerceService - 1-Click Direct Order Engine from Messenger
 * Modeled after Misty Rani Shop's fb-commerce.functions.ts & FbOrderFromChatDialog.tsx
 * Multi-Tenant Isolated & Strict Courier Invariant Compliant (< 160 lines).
 * 
 * @version 2.0.0
 */

class FacebookCommerceService {
    public static function createOrderFromChat(array $params, int $tenantId): array {
        $db = baby_katha_db();
        if ($tenantId <= 0) $tenantId = 1;

        $name = trim($params['name'] ?? '');
        $phone = trim($params['phone'] ?? '');
        $address = trim($params['address'] ?? '');
        $city = trim($params['city'] ?? 'ঢাকা');
        $note = trim($params['note'] ?? '');
        $productId = (int)($params['product_id'] ?? 0);
        $productName = trim($params['product_name'] ?? '');
        $price = (float)($params['price'] ?? 0);
        $qty = max(1, (int)($params['quantity'] ?? 1));
        $shipping = (float)($params['shipping'] ?? (str_contains($city, 'ঢাকা') ? 70 : 130));
        $conversationId = (int)($params['conversation_id'] ?? 0);

        if (empty($name) || empty($phone) || empty($address)) {
            return ['ok' => false, 'error' => 'কাস্টমারের নাম, ফোন নম্বর ও পূর্ণাঙ্গ ঠিকানা আবশ্যক।'];
        }

        $phone = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($phone, '880')) {
            $phone = substr($phone, 2);
        }
        if (strlen($phone) !== 11) {
            return ['ok' => false, 'error' => 'ফোন নম্বরটি অবশ্যই ১১ ডিজিটের হতে হবে (যেমন: 017...)।'];
        }

        if ($productId > 0 && empty($productName)) {
            $tProdCond = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
            $pst = $db->prepare("SELECT name AS product_name, price FROM products WHERE id = ? AND {$tProdCond} LIMIT 1");
            $pst->execute([$productId]);
            $pRow = $pst->fetch(PDO::FETCH_ASSOC);
            if ($pRow) {
                $productName = $pRow['product_name'];
                if ($price <= 0) $price = (float)$pRow['price'];
            }
        }

        if (empty($productName)) {
            $productName = 'ফেসবুক চ্যাট অর্ডার';
        }

        $subtotal = $price * $qty;
        $totalAmount = $subtotal + $shipping;

        $orderNumber = function_exists('baby_katha_generate_order_number')
            ? baby_katha_generate_order_number()
            : ('AR-' . time());

        try {
            $db->beginTransaction();

            $fullAddress = $address . ($city ? " ({$city})" : '');
            $empId = !empty($params['created_by_employee_id']) ? (int)$params['created_by_employee_id'] : null;

            // Strict Courier Dispatch Invariant: stays in 'processing' status, never pushed automatically
            $sql = "INSERT INTO orders (
                tenant_id, order_number, customer_name, customer_phone, shipping_address, billing_address,
                total_amount, status, notes, assigned_employee_id, source_filename
            ) VALUES (
                :tenant_id, :order_number, :customer_name, :customer_phone, :shipping_address, :billing_address,
                :total_amount, 'processing', :notes, :assigned_employee_id, 'facebook_chat'
            )";

            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':tenant_id' => $tenantId,
                ':order_number' => $orderNumber,
                ':customer_name' => $name,
                ':customer_phone' => $phone,
                ':shipping_address' => $fullAddress,
                ':billing_address' => $address,
                ':total_amount' => $totalAmount,
                ':notes' => $note . " [FB Messenger Chat Order]",
                ':assigned_employee_id' => $empId
            ]);

            $orderId = (int)$db->lastInsertId();

            if ($productId > 0) {
                $itemSql = "INSERT INTO order_items (
                    order_id, product_id, quantity, price_per_unit
                ) VALUES (
                    :order_id, :product_id, :quantity, :price_per_unit
                )";
                $itemStmt = $db->prepare($itemSql);
                $itemStmt->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $productId,
                    ':quantity' => $qty,
                    ':price_per_unit' => $price
                ]);
            }

            if ($conversationId > 0) {
                $tConvCond = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
                $up = $db->prepare("UPDATE fb_conversations SET linked_order_id = ?, customer_name = ?, customer_phone = ?, customer_address = ? WHERE id = ? AND {$tConvCond}");
                $up->execute([$orderId, $name, $phone, $address, $conversationId]);
            }

            try {
                $noteStmt = $db->prepare("INSERT INTO order_notes (order_id, note, employee_name, created_at) VALUES (?, ?, ?, NOW())");
                $noteStmt->execute([$orderId, "অর্ডারটি সরাসরি ফেসবুক মেসেঞ্জার চ্যাট থেকে ১-ক্লিকে তৈরি করা হয়েছে।", "Facebook Hub"]);
            } catch (Throwable $e) {}

            $db->commit();

            if (class_exists('TrustScoreService')) {
                try {
                    TrustScoreService::get_or_fetch($phone);
                } catch (Throwable $e) {}
            }

            return [
                'ok' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'total_amount' => $totalAmount,
                'message' => "অর্ডার #{$orderNumber} সফলভাবে তৈরি হয়েছে!"
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return ['ok' => false, 'error' => 'অর্ডার তৈরিতে ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function getOrderProducts(int $tenantId): array {
        $db = baby_katha_db();
        if ($tenantId <= 0) $tenantId = 1;
        $tCond = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
        try {
            $stmt = $db->query("SELECT id, name AS product_name, price, image_url FROM products WHERE {$tCond} ORDER BY name ASC LIMIT 100");
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
