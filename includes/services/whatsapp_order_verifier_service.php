<?php
declare(strict_types=1);

/**
 * WhatsAppOrderVerifierService - Autonomous Order Confirmation & Address Verifier Agent
 * Dispatches verification messages, generates 1-click WhatsApp deep-links,
 * and autonomously processes customer confirmation/cancellation/address edits.
 *
 * Strict Line Limit: 200 - 300 lines (Global Rule 3).
 *
 * @version 1.0.0 (Phase 173 - SemVer 2.0.0)
 */
class WhatsAppOrderVerifierService
{
    /**
     * Ensure database schema includes verification columns and indexes.
     */
    public static function ensureSchema(PDO $pdo): void
    {
        static $schemaChecked = false;
        if ($schemaChecked) return;
        $schemaChecked = true;

        $flagFile = dirname(__DIR__, 2) . '/storage/cache/wa_schema_v2.flag';
        if (file_exists($flagFile)) {
            return;
        }

        try {
            $cols = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'wa_%'")->fetchAll(PDO::FETCH_ASSOC);
            $existing = array_column($cols, 'Field');

            if (!in_array('wa_verification_status', $existing, true)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `wa_verification_status` VARCHAR(40) NOT NULL DEFAULT 'unverified' AFTER `status`");
            }
            if (!in_array('wa_verified_at', $existing, true)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `wa_verified_at` DATETIME NULL AFTER `wa_verification_status`");
            }
            if (!in_array('wa_last_sent_at', $existing, true)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `wa_last_sent_at` DATETIME NULL AFTER `wa_verified_at`");
            }
            if (!in_array('wa_message_id', $existing, true)) {
                $pdo->exec("ALTER TABLE `orders` ADD COLUMN `wa_message_id` VARCHAR(150) NULL AFTER `wa_last_sent_at`");
            }

            $idx = $pdo->query("SHOW INDEX FROM `orders` WHERE Key_name = 'idx_orders_wa_status'")->fetchAll();
            if (empty($idx)) {
                $pdo->exec("ALTER TABLE `orders` ADD INDEX `idx_orders_wa_status` (`tenant_id`, `wa_verification_status`)");
            }

            require_once __DIR__ . '/whatsapp_cloud_service.php';
            WhatsAppCloudService::ensureSchema($pdo);
            @file_put_contents($flagFile, '1');
            $schemaChecked = true;
        } catch (Throwable $e) {
            error_log('[WhatsAppOrderVerifierService] Schema check warning: ' . $e->getMessage());
        }
    }

    /**
     * Resolve store name for tenant.
     */
    public static function getStoreName(PDO $pdo, int $tenantId): string
    {
        if ($tenantId <= 1) return 'KhajuraBazar Shop';
        try {
            $stmt = $pdo->prepare("SELECT name FROM `tenants` WHERE id = ? LIMIT 1");
            $stmt->execute([$tenantId]);
            $name = $stmt->fetchColumn();
            return !empty($name) ? (string)$name : 'আমাদের শপ';
        } catch (Throwable $e) {
            return 'আমাদের শপ';
        }
    }

    /**
     * Build polite Bengali WhatsApp verification message and 1-click deep-link.
     */
    public static function buildVerificationPayload(PDO $pdo, array $order): array
    {
        self::ensureSchema($pdo);
        require_once __DIR__ . '/whatsapp_cloud_service.php';

        $tenantId = (int)($order['tenant_id'] ?? 1);
        $storeName = self::getStoreName($pdo, $tenantId);
        $custName = trim((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        $orderNumber = (string)($order['order_number'] ?? ('#' . ($order['id'] ?? '')));
        $cleanPhone = WhatsAppCloudService::normalizePhone((string)($order['customer_phone'] ?? ''));
        $totalAmount = number_format((float)($order['total_amount'] ?? 0), 0, '.', '');

        // Fetch ordered items summary
        $itemsText = 'অর্ডারকৃত পণ্য';
        if (!empty($order['id'])) {
            try {
                $stmt = $pdo->prepare("SELECT oi.quantity, p.name FROM `order_items` oi LEFT JOIN `products` p ON p.id = oi.product_id WHERE oi.order_id = ?");
                $stmt->execute([(int)$order['id']]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($items)) {
                    $itemStrings = [];
                    foreach ($items as $it) {
                        $qty = (int)($it['quantity'] ?? 1);
                        $pName = trim((string)($it['name'] ?? 'প্রোডাক্ট'));
                        $itemStrings[] = "{$pName} ({$qty}টি)";
                    }
                    $itemsText = implode(', ', $itemStrings);
                }
            } catch (Throwable $e) {}
        }

        // Clean customer address (first line or clean text)
        $rawAddr = (string)($order['shipping_address'] ?? ($order['billing_address'] ?? ''));
        $addrLines = array_values(array_filter(array_map('trim', explode("\n", $rawAddr))));
        $cleanAddr = $addrLines[0] ?? $rawAddr;

        $msg = "🌸 আসসালামু আলাইকুম {$custName}!\n"
             . "{$storeName}-এ আপনার অর্ডারটি সফলভাবে গৃহীত হয়েছে।\n\n"
             . "📦 অর্ডার নম্বর: #{$orderNumber}\n"
             . "🛍️ পণ্য: {$itemsText}\n"
             . "💵 মোট প্রদেয় (COD): ৳{$totalAmount}\n"
             . "📍 ডেলিভারির ঠিকানা: {$cleanAddr}\n\n"
             . "আপনার অর্ডারটি কনফার্ম করতে ও দ্রুত পার্সেল পেতে দয়া করে নিচের বাটনে চাপুন অথবা রিপ্লাই দিন:\n"
             . "১. ✅ হ্যাঁ, অর্ডার ও ঠিকানা কনফার্ম\n"
             . "২. ✏️ ঠিকানা পরিবর্তন করতে চাই\n"
             . "৩. ❌ অর্ডার বাতিল করুন";

        $deepLink = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($msg);

        return [
            'store_name' => $storeName,
            'customer_name' => $custName,
            'target_phone' => $cleanPhone,
            'message' => $msg,
            'deep_link' => $deepLink,
            'order_number' => $orderNumber
        ];
    }

    /**
     * Dispatch WhatsApp Order Confirmation (via Meta Cloud API if active, or log ready deep-link).
     */
    public static function dispatchOrderConfirmation(PDO $pdo, int $orderId, bool $isManual = false): array
    {
        self::ensureSchema($pdo);
        require_once __DIR__ . '/whatsapp_cloud_service.php';

        $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE id = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return ['ok' => false, 'error' => 'Order not found'];
        }

        $payload = self::buildVerificationPayload($pdo, $order);
        $tenantId = (int)($order['tenant_id'] ?? 1);
        $targetPhone = $payload['target_phone'];

        $buttons = [
            ['id' => 'btn_confirm', 'title' => '✅ কনফার্ম করুন'],
            ['id' => 'btn_address_change', 'title' => '✏️ ঠিকানা বদল'],
            ['id' => 'btn_cancel', 'title' => '❌ বাতিল করুন']
        ];

        // Send via Meta API with interactive buttons
        $dispatchRes = WhatsAppCloudService::sendInteractiveButtons($pdo, $tenantId, $targetPhone, $payload['message'], $buttons);
        $wamid = $dispatchRes['wamid'] ?? ($dispatchRes['wa_message_id'] ?? null);
        $isSimulated = !empty($dispatchRes['simulated']);

        // Do not trap simulated dispatches in 'pending_reply' without live Meta API credentials
        $newStatus = $isSimulated ? 'unverified' : 'pending_reply';

        // Update order status in database
        $upd = $pdo->prepare("UPDATE `orders` SET `wa_verification_status` = ?, `wa_last_sent_at` = NOW(), `wa_message_id` = ? WHERE id = ?");
        $upd->execute([$newStatus, $wamid, $orderId]);

        return [
            'ok' => true,
            'dispatched' => !empty($dispatchRes['ok']),
            'wamid' => $wamid,
            'deep_link' => $payload['deep_link'],
            'payload' => $payload
        ];
    }

    /**
     * Autonomously parse customer WhatsApp reply and execute order action.
     */
    public static function processCustomerResponse(PDO $pdo, int $tenantId, string $phone, string $rawText, string $replyId = ''): ?array
    {
        self::ensureSchema($pdo);
        require_once __DIR__ . '/whatsapp_cloud_service.php';

        $cleanPhone = WhatsAppCloudService::normalizePhone($phone);
        $cleanPhoneRaw = preg_replace('/[^\d]/', '', $phone);
        $phoneSuffix = substr($cleanPhoneRaw, -10); // last 10 digits for robust match

        // Find recent pending order for this customer
        $sql = "SELECT id, tenant_id, order_number, customer_name, status, wa_verification_status, shipping_address
                FROM `orders`
                WHERE (customer_phone LIKE ? OR customer_phone = ?)
                  AND (deleted_at IS NULL)
                ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['%' . $phoneSuffix, $cleanPhone]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            require_once __DIR__ . '/abandoned_cart_drip_service.php';
            return AbandonedCartDripService::handleInboundRecoveryReply($pdo, $tenantId, $phone, $rawText, $replyId);
        }

        $orderId = (int)$order['id'];
        $currStatus = strtolower((string)$order['status']);
        $custName = trim((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        require_once __DIR__ . '/whatsapp_nlp_intent_service.php';
        $classification = WhatsAppNlpIntentService::classify($rawText, $replyId);
        $intent = $classification['intent'];

        if ($intent === 'confirm') {
            $pdo->prepare("UPDATE `orders` SET `status` = 'Confirmed', `wa_verification_status` = 'confirmed', `wa_verified_at` = NOW() WHERE id = ?")
                ->execute([$orderId]);

            $reply = "ধন্যবাদ {$custName}! আপনার অর্ডারটি (#{$order['order_number']}) সফলভাবে কনফার্ম করা হয়েছে। আমরা দ্রুত পার্সেলটি প্যাকিং করে কুরিয়ারে পাঠিয়ে দেব। ইনভয়েস ও ট্র্যাকিং আপডেট পেয়ে যাবেন। 😊";
            return ['action' => 'confirmed', 'order_id' => $orderId, 'reply' => $reply];
        }

        if ($intent === 'cancel') {
            $pdo->prepare("UPDATE `orders` SET `status` = 'Cancelled', `wa_verification_status` = 'cancelled_by_customer' WHERE id = ?")
                ->execute([$orderId]);

            $reply = "জি {$custName}, আপনার অনুরোধ অনুযায়ী অর্ডারটি (#{$order['order_number']}) বাতিল করা হয়েছে। ভবিষ্যতে আবারও আমাদের সাথে থাকার আমন্ত্রণ রইল। 🌸";
            return ['action' => 'cancelled', 'order_id' => $orderId, 'reply' => $reply];
        }

        if ($intent === 'address_change' || $order['wa_verification_status'] === 'address_correction_requested') {
            if ($order['wa_verification_status'] === 'address_correction_requested' && mb_strlen($rawText) > 6) {
                // Update with new address
                $newAddr = trim($rawText);
                $pdo->prepare("UPDATE `orders` SET `shipping_address` = ?, `wa_verification_status` = 'confirmed', `status` = 'Confirmed', `wa_verified_at` = NOW() WHERE id = ?")
                    ->execute([$newAddr, $orderId]);

                $reply = "ধন্যবাদ {$custName}! আপনার নতুন ডেলিভারি ঠিকানা আপডেট করে অর্ডারটি কনফার্ম করা হয়েছে:\n📍 {$newAddr}\nশীঘ্রই পার্সেলটি পাঠিয়ে দেওয়া হবে।";
                return ['action' => 'address_updated', 'order_id' => $orderId, 'reply' => $reply];
            }

            $pdo->prepare("UPDATE `orders` SET `wa_verification_status` = 'address_correction_requested' WHERE id = ?")
                ->execute([$orderId]);

            $reply = "জি {$custName}! অনুগ্রহ করে এই মেসেজে আপনার নতুন সম্পূর্ণ ডেলিভারি ঠিকানাটি (বাসা/গ্রাম, থানা, জেলা) লিখে পাঠান।";
            return ['action' => 'address_prompted', 'order_id' => $orderId, 'reply' => $reply];
        }

        if ($intent === 'support' || $intent === 'inquiry') {
            $pdo->prepare("UPDATE `orders` SET `wa_verification_status` = 'agent_handover' WHERE id = ?")
                ->execute([$orderId]);

            $storePhone = '01836291136';
            if (function_exists('kintecay_store_info')) {
                $sInfo = kintecay_store_info();
                if (!empty($sInfo['phone'])) $storePhone = (string)$sInfo['phone'];
            }
            $reply = "ধন্যবাদ {$custName}! আপনার বার্তাটি আমাদের কাস্টমার কেয়ার প্রতিনিধির কাছে হস্তান্তর করা হয়েছে। খুব দ্রুত আমাদের প্রতিনিধি আপনার সাথে কথা বলবেন। যেকোনো জরুরি প্রয়োজনে কল করতে পারেন: {$storePhone} 😊";
            return ['action' => 'agent_handover', 'order_id' => $orderId, 'reply' => $reply];
        }

        return null;
    }
}
