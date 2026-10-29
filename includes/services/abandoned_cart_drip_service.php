<?php
declare(strict_types=1);

/**
 * AbandonedCartDripService - Automated WhatsApp Drop-Off Drip & Recovery Agent
 * Periodically identifies eligible dropped-off carts, dispatches conversion-boosting WhatsApp pitches,
 * and processes inbound WhatsApp customer replies.
 *
 * Strict Line Limit: 120-180 lines (Global Rule 3).
 * Multi-Tenant Isolated & Strictly Scoped per Store.
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/abandoned_cart_schema.php';
require_once __DIR__ . '/abandoned_cart_service.php';
require_once __DIR__ . '/abandoned_cart_pitch_builder.php';
require_once __DIR__ . '/whatsapp_cloud_service.php';

class AbandonedCartDripService
{
    /**
     * Run periodic background drip sweep for eligible abandoned carts.
     */
    public static function runDripSweep(PDO $pdo, int $limit = 15): array
    {
        AbandonedCartSchema::ensureSchema($pdo);

        $stats = [
            'scanned' => 0,
            'dispatched' => 0,
            'already_ordered' => 0,
            'errors' => 0,
        ];

        try {
            // Find carts abandoned at least 20 minutes ago, max 2 attempts, spaced >= 12 hours
            $sql = "SELECT * FROM `abandoned_checkouts`
                    WHERE `recovery_status` = 'abandoned'
                      AND `created_at` <= DATE_SUB(NOW(), INTERVAL 20 MINUTE)
                      AND (`last_drip_at` IS NULL OR `last_drip_at` <= DATE_SUB(NOW(), INTERVAL 12 HOUR))
                      AND `recovery_attempts` < 2
                    ORDER BY `id` ASC LIMIT " . (int)$limit;
            $carts = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $stats['scanned'] = count($carts);

            if (empty($carts)) {
                return $stats;
            }

            $orderCheckStmt = $pdo->prepare(
                "SELECT id FROM `orders` 
                 WHERE `customer_phone` LIKE ? AND `tenant_id` = ? AND `order_date` >= DATE_SUB(NOW(), INTERVAL 24 HOUR) 
                 LIMIT 1"
            );

            $updateDripStmt = $pdo->prepare(
                "UPDATE `abandoned_checkouts` 
                 SET `recovery_status` = 'contacted',
                     `contacted_at` = COALESCE(`contacted_at`, NOW()),
                     `last_drip_at` = NOW(),
                     `recovery_attempts` = `recovery_attempts` + 1
                 WHERE `id` = ?"
            );

            foreach ($carts as $cart) {
                $cartId = (int)$cart['id'];
                $tenantId = AbandonedCartService::resolveTenantId((int)($cart['tenant_id'] ?? 1));
                $phone = preg_replace('/\D+/', '', (string)($cart['customer_phone'] ?? ''));

                if (strlen($phone) < 10) {
                    continue;
                }

                // Check if customer already completed an order in this store in the last 24h
                $phoneSuffix = substr($phone, -10);
                $orderCheckStmt->execute(['%' . $phoneSuffix, $tenantId]);
                $recentOrderId = $orderCheckStmt->fetchColumn();

                if ($recentOrderId) {
                    AbandonedCartService::markAsRecovered($pdo, $phone, (int)$recentOrderId, $tenantId);
                    $stats['already_ordered']++;
                    continue;
                }

                // Build tailored recovery pitch
                $pitch = AbandonedCartPitchBuilder::buildRecoveryPitch($cart);
                $buttons = [
                    ['id' => 'btn_cart_order', 'title' => '🛒 অর্ডার কনফার্ম'],
                    ['id' => 'btn_cart_cancel', 'title' => '❌ প্রয়োজন নেই'],
                ];

                $dispatch = WhatsAppCloudService::sendInteractiveButtons($pdo, $tenantId, $phone, $pitch, $buttons);
                if (!empty($dispatch['ok'])) {
                    $updateDripStmt->execute([$cartId]);
                    $stats['dispatched']++;
                } else {
                    $stats['errors']++;
                }
            }
        } catch (Throwable $e) {
            error_log('[AbandonedCartDripService::runDripSweep] Error: ' . $e->getMessage());
            $stats['errors']++;
        }

        return $stats;
    }

    /**
     * Process inbound customer WhatsApp replies matching an unrecovered cart.
     */
    public static function handleInboundRecoveryReply(PDO $pdo, int $tenantId, string $phone, string $rawText, string $replyId): ?array
    {
        AbandonedCartSchema::ensureSchema($pdo);
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if (strlen($cleanPhone) < 10) return null;

        $phoneSuffix = substr($cleanPhone, -10);
        $tCond = AbandonedCartService::getTenantClause('', $tenantId);

        $stmt = $pdo->prepare(
            "SELECT * FROM `abandoned_checkouts` 
             WHERE (`customer_phone` LIKE ? OR `customer_phone` = ?) 
               AND `recovery_status` IN ('abandoned', 'contacted') 
               AND {$tCond}
             ORDER BY `id` DESC LIMIT 1"
        );
        $stmt->execute(['%' . $phoneSuffix, $cleanPhone]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cart) {
            return null;
        }

        $cartId = (int)$cart['id'];
        $name = trim((string)($cart['customer_name'] ?? 'গ্রাহক'));
        $product = trim((string)($cart['product_name'] ?? 'পণ্য'));
        $total = number_format((float)($cart['cart_total'] ?? 0), 2);
        $normText = mb_strtolower(trim($rawText));
        $normId = strtolower(trim($replyId));

        // 1. CONFIRMATION INTENT
        $isConfirm = ($normId === 'btn_cart_order')
                  || preg_match('/^(1|১|yes|yeah|ha|haa|হাঁ|হ্যাঁ|অর্ডার|অর্ডার করব|কনফার্ম|confirm|done)$/iu', $normText)
                  || str_contains($normText, 'অর্ডার করব') || str_contains($normText, 'কনফার্ম');

        // 2. CANCELLATION INTENT
        $isCancel = ($normId === 'btn_cart_cancel')
                 || preg_match('/^(2|২|no|na|না|বাতিল|cancel|লাগবে না|প্রয়োজন নেই)$/iu', $normText)
                 || str_contains($normText, 'লাগবে না') || str_contains($normText, 'বাতিল') || str_contains($normText, 'প্রয়োজন নেই');

        if ($isConfirm) {
            $token = (string)($cart['recovery_token'] ?? '');
            $recUrl = "https://khajurabazar.store/?recover=" . urlencode($token);
            $reply = "ধন্যবাদ {$name}! 🛍️\n\nআপনার কার্টের '{$product}' (৳{$total}) অর্ডারটি সম্পন্ন করতে অনুগ্রহ করে নিচের লিংকে ক্লিক করুন:\n👉 {$recUrl}\n\nঅথবা আপনার পূর্ণ ডেলিভারির ঠিকানা (বাসা/গ্রাম, থানা, জেলা) লিখে পাঠান, আমরা সরাসরি অর্ডারটি কনফার্ম করে দিচ্ছি!";
            return ['action' => 'cart_order_prompted', 'cart_id' => $cartId, 'reply' => $reply];
        }

        if ($isCancel) {
            $pdo->prepare("UPDATE `abandoned_checkouts` SET `recovery_status` = 'dismissed' WHERE `id` = ?")->execute([$cartId]);
            $reply = "ধন্যবাদ {$name}! আপনার অনুরোধ অনুযায়ী কার্টটি ডিসমিস করা হয়েছে। পরবর্তীতে যেকোনো কেনাকাটায় আমরা সবসময় আপনার পাশে আছি। 🌸";
            return ['action' => 'cart_dismissed', 'cart_id' => $cartId, 'reply' => $reply];
        }

        // 3. ADDRESS SUBMISSION: Customer sent address text
        if (mb_strlen($rawText) > 10 && (str_contains($normText, 'জেলা') || str_contains($normText, 'থানা') || str_contains($normText, 'রোড') || str_contains($normText, 'বাসা') || str_contains($normText, 'গ্রাম') || preg_match('/\d{1,4}/', $rawText))) {
            $pdo->prepare("UPDATE `abandoned_checkouts` SET `customer_address` = ?, `updated_at` = NOW() WHERE `id` = ?")->execute([trim($rawText), $cartId]);
            $token = (string)($cart['recovery_token'] ?? '');
            $recUrl = "https://khajurabazar.store/?recover=" . urlencode($token);
            $reply = "ধন্যবাদ {$name}! আপনার ঠিকানা নোট করা হয়েছে:\n📍 " . trim($rawText) . "\n\n১-ক্লিকে অর্ডার সম্পন্ন করতে ক্লিক করুন:\n👉 {$recUrl}\n\nআমাদের কাস্টমার কেয়ার টিমও আপনার সাথে যোগাযোগ করছে। 😊";
            return ['action' => 'cart_address_updated', 'cart_id' => $cartId, 'reply' => $reply];
        }

        return null;
    }
}
