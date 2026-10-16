<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM Order Bridge Service
 * Converts warm CRM leads directly into confirmed COD orders (AR-XXXXX)
 * Strict FAANG modular line limit: < 185 lines (Global Rule 3).
 *
 * @version 3.407.0
 */

require_once __DIR__ . '/crm_lead_service.php';
require_once __DIR__ . '/trust_score_service.php';
require_once __DIR__ . '/crm_order_bridge_helper.php';

class CrmOrderBridgeService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        return CrmOrderBridgeHelper::resolveTenantId($tenantId);
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        return CrmOrderBridgeHelper::getTenantClause($prefix, $tenantId);
    }

    public static function convertLeadToOrder(PDO $pdo, int $tenantId, int $leadId, array $data): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        CrmLeadService::ensureSchema($pdo);
        self::ensureColumns($pdo);

        $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `crm_leads` WHERE id = :id AND {$tCond} LIMIT 1");
        $stmt->execute([':id' => $leadId]);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$lead) {
            return ['success' => false, 'message' => 'সিআরএম লিডটি খুঁজে পাওয়া যায়নি।'];
        }

        $name = trim((string)($data['customer_name'] ?? $lead['customer_name']));
        $phone = preg_replace('/\D+/', '', (string)($data['customer_phone'] ?? $lead['customer_phone']));
        $address = trim((string)($data['shipping_address'] ?? ''));
        $productId = (int)($data['product_id'] ?? 0);
        $productName = trim((string)($data['product_name'] ?? $lead['interested_product']));
        $quantity = max(1, (int)($data['quantity'] ?? 1));
        $unitPrice = max(0.0, (float)($data['unit_price'] ?? $lead['deal_value']));
        $shippingCharge = max(0.0, (float)($data['shipping_charge'] ?? 70.0));
        $discount = max(0.0, (float)($data['discount_amount'] ?? 0.0));
        $note = trim((string)($data['note'] ?? $lead['notes'] ?? ''));
        $staffName = trim((string)($data['created_by'] ?? 'CRM Operator'));

        if ($name === '' || strlen($phone) < 11) {
            return ['success' => false, 'message' => 'গ্রাহকের নাম ও সঠিক ১১ ডিজিটের মোবাইল নম্বর আবশ্যক।'];
        }
        if ($address === '') {
            return ['success' => false, 'message' => 'ডেলিভারি ঠিকানা প্রদান করুন।'];
        }

        $subtotal = $unitPrice * $quantity;
        $totalAmount = max(0.0, $subtotal + $shippingCharge - $discount);

        $trust = TrustScoreService::get_or_fetch($phone, false, $tenantId);

        $fullAddress = $address;
        $deliveryLabel = ($shippingCharge == 70.0) ? 'ঢাকার ভেতরে (৳70)' : (($shippingCharge == 130.0) ? 'ঢাকার বাইরে (৳130)' : "ডেলিভারি: ৳{$shippingCharge}");
        $fullAddress .= "\nডেলিভারি জোন: " . $deliveryLabel;
        if ($note !== '') {
            $fullAddress .= "\nনোট: " . $note;
        }

        try {
            $pdo->beginTransaction();

            $accessToken = bin2hex(random_bytes(32));
            $orderInsert = $pdo->prepare("
                INSERT INTO `orders` (
                    `tenant_id`, `order_number`, `customer_name`, `customer_phone`,
                    `shipping_address`, `billing_address`, `total_amount`, `discount_amount`,
                    `status`, `source_filename`, `access_token`,
                    `courier_total`, `courier_delivered`, `courier_cancelled`,
                    `courier_rate`, `trust_badge`, `trust_guide`, `trust_checked_at`
                ) VALUES (
                    :tenant_id, 'TEMP', :name, :phone,
                    :shipping_address, :billing_address, :total, :discount,
                    'Processing', 'CRM Lead Pipeline', :token,
                    :c_total, :c_del, :c_can,
                    :c_rate, :badge, :guide, NOW()
                )
            ");

            $orderInsert->execute([
                ':tenant_id' => $tenantId,
                ':name' => $name,
                ':phone' => $phone,
                ':shipping_address' => $fullAddress,
                ':billing_address' => $address,
                ':total' => number_format($totalAmount, 2, '.', ''),
                ':discount' => number_format($discount, 2, '.', ''),
                ':token' => $accessToken,
                ':c_total' => (int)($trust['total'] ?? 0),
                ':c_del' => (int)($trust['delivered'] ?? 0),
                ':c_can' => (int)($trust['cancelled'] ?? 0),
                ':c_rate' => (string)($trust['rate'] ?? 'New'),
                ':badge' => (string)($trust['badge'] ?? 'new'),
                ':guide' => (string)($trust['guide'] ?? ''),
            ]);

            $orderId = (int)$pdo->lastInsertId();
            $orderNumber = 'AR-' . $orderId;

            $pdo->prepare("UPDATE `orders` SET `order_number` = :num WHERE `id` = :id")->execute([
                ':num' => $orderNumber,
                ':id' => $orderId
            ]);

            $productId = CrmOrderBridgeHelper::resolveProductId($pdo, $tenantId, $productId, $productName);
            if ($productId > 0) {
                try {
                    $itemStmt = $pdo->prepare("
                        INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `price_per_unit`)
                        VALUES (:order_id, :product_id, :quantity, :price)
                    ");
                    $itemStmt->execute([
                        ':order_id' => $orderId,
                        ':product_id' => $productId,
                        ':quantity' => $quantity,
                        ':price' => number_format($unitPrice, 2, '.', '')
                    ]);
                } catch (Throwable $ie) {}
            }

            CrmOrderBridgeHelper::insertOrderNote($pdo, $orderId, $leadId, $totalAmount, $staffName);

            $updateLead = $pdo->prepare("
                UPDATE `crm_leads`
                SET `stage` = 'won',
                    `order_id` = :order_id,
                    `order_number` = :order_number,
                    `deal_value` = :total,
                    `to_chase` = 0,
                    `notes` = CONCAT(COALESCE(`notes`, ''), '\n[Converted to Order #', :note_ord_num, ' by ', :staff, ']'),
                    `last_activity_at` = NOW()
                WHERE `id` = :lead_id AND {$tCond}
            ");
            $updateLead->execute([
                ':order_id' => $orderId,
                ':order_number' => $orderNumber,
                ':note_ord_num' => $orderNumber,
                ':total' => number_format($totalAmount, 2, '.', ''),
                ':lead_id' => $leadId,
                ':staff' => $staffName
            ]);

            $pdo->commit();

            return [
                'success' => true, 'order_id' => $orderId, 'order_number' => $orderNumber,
                'total_amount' => $totalAmount, 'message' => "অর্ডার {$orderNumber} সফলভাবে তৈরি হয়েছে এবং লিড Won স্টেজে নেওয়া হয়েছে!"
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'অর্ডার রূপান্তর ব্যর্থ হয়েছে: ' . $e->getMessage()];
        }
    }

    public static function ensureColumns(PDO $pdo): void
    {
        CrmOrderBridgeHelper::ensureColumns($pdo);
    }
}
