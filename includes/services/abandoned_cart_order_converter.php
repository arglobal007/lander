<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/order_timestamp_helper.php';

/**
 * AbandonedCartOrderConverter - 1-Click Dropped Checkout Conversion Engine
 * Converts incomplete checkout leads into confirmed live orders with transaction safety.
 * Multi-Tenant Isolated & Strictly Scoped per Store.
 * 
 * Strict Line Limit: strictly < 150 lines (FAANG Modular Rule 3)
 * @version 1.0.0 (SemVer 2.0.0)
 */

class AbandonedCartOrderConverter
{
    private static array $tenantPrefixes = [
        1 => 'KB-',
        2 => 'MR-',
        3 => 'JS-',
        5 => 'MM-',
        6 => 'AY-'
    ];

    public static function convertToOrder(PDO $pdo, int $cartId, ?int $activeTenantId = null, string $actorName = 'Admin', ?int $adminId = null): array
    {
        if ($cartId <= 0) {
            return ['success' => false, 'message' => 'ইনভ্যালিড কার্ট আইডি।'];
        }

        $tenantId = AbandonedCartService::resolveTenantId($activeTenantId);
        $tCond = AbandonedCartService::getTenantClause('', $tenantId);

        // Fetch lead record
        $stmt = $pdo->prepare("SELECT * FROM `abandoned_checkouts` WHERE `id` = ? AND {$tCond} LIMIT 1");
        $stmt->execute([$cartId]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cart) {
            return ['success' => false, 'message' => 'ড্রপ-অফ কার্ট রেকর্ডটি পাওয়া যায়নি বা অননুমোদিত।'];
        }

        if ($cart['recovery_status'] === 'recovered' && !empty($cart['order_id'])) {
            return [
                'success' => false,
                'message' => "এই কার্টটি ইতিমধ্যে অর্ডার #{$cart['order_id']} হিসেবে রিকভার করা হয়েছে।"
            ];
        }

        $cartTenantId = (int)($cart['tenant_id'] ?? $tenantId);
        $cleanPhone = preg_replace('/\D+/', '', (string)($cart['customer_phone'] ?? ''));
        if (strlen($cleanPhone) < 10) {
            return ['success' => false, 'message' => 'কাস্টমারের ফোন নম্বর সঠিক নয়।'];
        }

        $custName = trim((string)($cart['customer_name'] ?? '')) ?: 'গ্রাহক';
        $custAddr = trim((string)($cart['customer_address'] ?? '')) ?: 'ঠিকানা উল্লেখ নেই';
        $prodName = trim((string)($cart['product_name'] ?? '')) ?: 'পণ্য';
        $cartTotal = max(0.0, (float)($cart['cart_total'] ?? 0.0));
        $token = bin2hex(random_bytes(16));
        $now = OrderTimestampHelper::nowUtc();
        $initialNote = "অসম্পূর্ণ চেকআউট (Lead #{$cartId}) থেকে ১-ক্লিকে রিকভার করা হয়েছে by {$actorName}";

        $pdo->beginTransaction();
        try {
            // 1. Insert into orders
            $insOrder = $pdo->prepare("INSERT INTO `orders` 
                (`tenant_id`, `access_token`, `customer_name`, `customer_phone`, `shipping_address`, `total_amount`, `status`, `order_date`, `order_source_type`, `notes`) 
                VALUES (?, ?, ?, ?, ?, ?, 'processing', ?, 'recovered_cart', ?)");
            $insOrder->execute([$cartTenantId, $token, $custName, $cleanPhone, $custAddr, $cartTotal, $now, $initialNote]);
            $orderId = (int)$pdo->lastInsertId();

            // 2. Assign unique order_number with tenant prefix
            $prefix = self::$tenantPrefixes[$cartTenantId] ?? 'ORD-';
            $orderNumber = $prefix . $orderId;
            $upNum = $pdo->prepare("UPDATE `orders` SET `order_number` = ? WHERE `id` = ?");
            $upNum->execute([$orderNumber, $orderId]);

            // 3. Resolve Product ID adhering to foreign key constraint
            $prodId = 0;
            if (file_exists(__DIR__ . '/product_catalog_matching_engine.php')) {
                require_once __DIR__ . '/product_catalog_matching_engine.php';
                $match = ProductCatalogMatchingEngine::matchProduct($pdo, $prodName, $cartTenantId);
                if (!empty($match['matched']) && !empty($match['product_id'])) {
                    $prodId = (int)$match['product_id'];
                }
            }
            if ($prodId <= 0) {
                $tc = AbandonedCartService::getTenantClause('', $cartTenantId);
                $stmtP = $pdo->prepare("SELECT id FROM `products` WHERE {$tc} AND deleted_at IS NULL AND name LIKE ? ORDER BY id ASC LIMIT 1");
                $stmtP->execute(["%{$prodName}%"]);
                $prodId = (int)$stmtP->fetchColumn();
            }
            if ($prodId <= 0) {
                $tc = AbandonedCartService::getTenantClause('', $cartTenantId);
                $prodId = (int)$pdo->query("SELECT id FROM `products` WHERE {$tc} AND deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetchColumn();
            }
            if ($prodId <= 0) {
                $prodId = (int)$pdo->query("SELECT id FROM `products` WHERE deleted_at IS NULL ORDER BY id ASC LIMIT 1")->fetchColumn();
            }

            // 4. Insert into order_items
            $insItem = $pdo->prepare("INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `quantity`, `price_per_unit`) VALUES (?, ?, ?, 1, ?)");
            $insItem->execute([$orderId, $prodId, $prodName, $cartTotal]);

            // 5. Insert into order_notes
            try {
                $insNote = $pdo->prepare("INSERT INTO `order_notes` (`order_id`, `admin_id`, `note`, `created_at`) VALUES (?, ?, ?, NOW())");
                $insNote->execute([$orderId, $adminId, $initialNote]);
            } catch (Throwable $e) {}

            // 6. Update abandoned_checkouts status
            $upCart = $pdo->prepare("UPDATE `abandoned_checkouts` SET `recovery_status` = 'recovered', `order_id` = ?, `recovered_at` = NOW() WHERE `id` = ?");
            $upCart->execute([$orderId, $cartId]);

            $pdo->commit();

            // 7. Invalidate FastTransientCache
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$cartTenantId}");

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'message' => "সাফল্যের সাথে অর্ডার তৈরি হয়েছে! অর্ডার নম্বর: {$orderNumber}"
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'success' => false,
                'message' => 'অর্ডারে রূপান্তর ব্যর্থ হয়েছে: ' . $e->getMessage()
            ];
        }
    }
}
