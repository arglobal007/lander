<?php
declare(strict_types=1);

/**
 * KhajuraBazar In-Chat Checkout & Digital Receipt Service (AiPraktor-Grade Engine)
 * Zero-latency order placement inside social chat with automatic receipt card generation
 * Multi-Tenant Isolated & Strict Courier Invariant Compliant
 * 
 * Strict Line Limit: < 200 lines
 */

require_once __DIR__ . '/inbox_service.php';

class InboxCheckoutService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) {
            return $tenantId;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tenantId = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function searchProducts(PDO $pdo, int $tenantId, string $query, int $limit = 6): array
    {
        $q = trim($query);
        $tCond = self::getTenantClause('', $tenantId);

        if ($q === '') {
            $stmt = $pdo->prepare("SELECT id, name, price, image_url, sku FROM `products` WHERE {$tCond} AND `deleted_at` IS NULL ORDER BY `id` DESC LIMIT ?");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT id, name, price, image_url, sku FROM `products` WHERE {$tCond} AND `deleted_at` IS NULL AND (`name` LIKE ? OR `sku` LIKE ?) ORDER BY `id` DESC LIMIT ?");
            $term = '%' . $q . '%';
            $stmt->bindValue(1, $term, PDO::PARAM_STR);
            $stmt->bindValue(2, $term, PDO::PARAM_STR);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
        }

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function ($p) {
            return [
                'id'             => (int)$p['id'],
                'name'           => (string)$p['name'],
                'price'          => (float)$p['price'],
                'original_price' => (float)$p['price'],
                'image_url'      => (string)($p['image_url'] ?? ''),
                'code'           => (string)($p['sku'] ?? 'P-' . $p['id']),
            ];
        }, $items);
    }

    public static function createOrder(PDO $pdo, int $tenantId, int $convId, array $data): array
    {
        $name = trim((string)($data['customer_name'] ?? ''));
        $phone = trim((string)($data['customer_phone'] ?? ''));
        $address = trim((string)($data['shipping_address'] ?? ''));
        $productId = (int)($data['product_id'] ?? 0);
        $qty = max(1, (int)($data['quantity'] ?? 1));
        $size = trim((string)($data['size'] ?? ''));
        $deliveryCharge = (float)($data['delivery_charge'] ?? 70.0);

        if ($name === '' || $phone === '' || $address === '' || $productId <= 0) {
            throw new InvalidArgumentException('নাম, মোবাইল নম্বর, সম্পূর্ণ ঠিকানা এবং পণ্য আবশ্যক।');
        }

        $pCond = self::getTenantClause('', $tenantId);
        $pStmt = $pdo->prepare("SELECT id, name, price, sku, image_url FROM `products` WHERE `id` = ? AND {$pCond} AND `deleted_at` IS NULL LIMIT 1");
        $pStmt->execute([$productId]);
        $prod = $pStmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            throw new RuntimeException('পণ্যটি খুঁজে পাওয়া যায়নি বা স্টক শেষ।');
        }

        $cCond = self::getTenantClause('', $tenantId);
        $cStmt = $pdo->prepare("SELECT id, customer_phone FROM `inbox_conversations` WHERE `id` = ? AND {$cCond} LIMIT 1");
        $cStmt->execute([$convId]);
        if (!$cStmt->fetch(PDO::FETCH_ASSOC)) {
            throw new RuntimeException('কথোপকথন পাওয়া যায়নি।');
        }

        $unitPrice = (float)$prod['price'];
        $subtotal = $unitPrice * $qty;
        $totalAmount = $subtotal + $deliveryCharge;
        $orderNumber = 'KB' . date('ymd') . strtoupper(substr(uniqid(), -4));

        InboxService::ensureSchema($pdo);
        $pdo->beginTransaction();
        try {
            $fullAddress = $address . ($size ? " (সাইজ: {$size})" : "");

            // Invariant: Orders stay in 'processing'. Strict Courier Invariant: NOT pushed to courier.
            $ordStmt = $pdo->prepare("INSERT INTO `orders` (
                `tenant_id`, `order_number`, `order_date`, `customer_name`, `customer_phone`,
                `shipping_address`, `billing_address`, `total_amount`, `status`,
                `source_filename`, `trust_badge`
            ) VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, 'processing', 'chat_inbox', 'VERIFIED')");

            $ordStmt->execute([
                $tenantId,
                $orderNumber,
                $name,
                $phone,
                $fullAddress,
                $address,
                $totalAmount
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $oiStmt = $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `price_per_unit`) VALUES (?, ?, ?, ?)");
            $oiStmt->execute([$orderId, $productId, $qty, $unitPrice]);

            $pdo->prepare("UPDATE `inbox_conversations` SET `customer_phone` = COALESCE(NULLIF(`customer_phone`, ''), ?), `status` = 'open' WHERE `id` = ? AND {$cCond}")
                ->execute([$phone, $convId]);

            $pdo->commit();

            try {
                require_once __DIR__ . '/abandoned_cart_service.php';
                AbandonedCartService::markAsRecovered($pdo, $phone, $orderId, (int)$tenantId);
            } catch (Throwable) {}
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Generate Digital Receipt
        $receiptMeta = [
            'type'           => 'receipt',
            'order_id'       => $orderId,
            'order_number'   => $orderNumber,
            'product_name'   => $prod['name'],
            'size'           => $size,
            'quantity'       => $qty,
            'subtotal'       => $subtotal,
            'delivery'       => $deliveryCharge,
            'total'          => $totalAmount,
            'address'        => $address,
            'estimated_days' => '২-৩ দিন'
        ];

        $receiptText = "🎉 অভিনন্দন {$name}! আপনার অর্ডার সফলভাবে কনফার্ম করা হয়েছে।\n"
            . "📦 পণ্য: {$prod['name']}" . ($size ? " (সাইজ: {$size})" : "") . " x {$qty}\n"
            . "💰 মোট মূল্য: ৳{$totalAmount} (ক্যাশ অন ডেলিভারি)\n"
            . "🚚 ঠিকানা: {$address}\n"
            . "অর্ডার আইডি: #{$orderNumber}";

        InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $receiptText, $receiptMeta);

        return [
            'success'      => true,
            'order_id'     => $orderId,
            'order_number' => $orderNumber,
            'total_amount' => $totalAmount,
            'receipt_meta' => $receiptMeta
        ];
    }
}
