<?php
declare(strict_types=1);

/**
 * KhajuraBazar Post Comment Price Auto-Reply & 20-Hour Reminder Bump Service
 * Automates comment price responses, private inbox drops, and 20h gentle reminder bumps
 * Multi-Tenant Isolated Architecture
 * 
 * Strict Line Limit: 200-300 lines (Rule 3 safe buffer ~195 lines)
 * @version 3.383.0
 */

require_once __DIR__ . '/inbox_service.php';
require_once __DIR__ . '/inbox_checkout_service.php';

class InboxCommentService
{
    private static bool $schemaEnsured = false;

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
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

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `post_comments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `post_id` VARCHAR(100) NOT NULL DEFAULT 'post_default', `comment_id` VARCHAR(100) NOT NULL,
                `commenter_id` VARCHAR(100) NOT NULL, `commenter_name` VARCHAR(150) NOT NULL DEFAULT 'User',
                `comment_text` TEXT NOT NULL, `matched_product_id` INT UNSIGNED NULL, `public_reply_text` TEXT NULL,
                `inbox_conversation_id` INT UNSIGNED NULL, `reminder_bump_at` DATETIME NOT NULL,
                `bump_status` ENUM('scheduled', 'sent', 'cancelled_converted') NOT NULL DEFAULT 'scheduled',
                `bump_reply_text` TEXT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant_bump` (`tenant_id`, `bump_status`, `reminder_bump_at`), INDEX `idx_comment_id` (`comment_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col = $pdo->query("SHOW COLUMNS FROM `post_comments` LIKE 'tenant_id'");
            if ($col && $col->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `post_comments` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_bump` (`tenant_id`, `bump_status`, `reminder_bump_at`)");
            }
        } catch (Throwable $e) {
            error_log('[InboxCommentService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function handleComment(PDO $pdo, int $tenantId, array $data): array
    {
        self::ensureSchema($pdo);

        $commenterName = trim((string)($data['commenter_name'] ?? 'গ্রাহক'));
        $commenterId = trim((string)($data['commenter_id'] ?? 'user_' . uniqid()));
        $commentText = trim((string)($data['comment_text'] ?? 'দাম কত?'));
        $postId = trim((string)($data['post_id'] ?? 'post_101'));
        $commentId = trim((string)($data['comment_id'] ?? 'cmt_' . uniqid()));
        $productId = (int)($data['product_id'] ?? 0);

        $pCond = self::getTenantClause('', $tenantId);
        if ($productId <= 0) {
            $catalog = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 1);
            $product = $catalog[0] ?? ['id' => 65, 'name' => 'Baby Katha Special', 'price' => 890, 'code' => 'P-65'];
            $productId = (int)$product['id'];
        } else {
            $pStmt = $pdo->prepare("SELECT id, name, price, sku, image_url FROM `products` WHERE `id` = ? AND {$pCond} LIMIT 1");
            $pStmt->execute([$productId]);
            $product = $pStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $productId, 'name' => 'পণ্য', 'price' => 890, 'sku' => 'P-01'];
        }

        $price = $product['price'] ?? 890;
        $prodName = $product['name'] ?? 'পণ্য';

        // 1. Generate Public Comment Auto-Reply
        $publicReply = "জি {$commenterName}! এটির বর্তমান অফার মূল্য মাত্র ৳{$price} টাকা। বিস্তারিত তথ্য ও অর্ডার লিঙ্ক আপনার ইনবক্সে পাঠিয়ে দেওয়া হয়েছে, দয়া করে মেসেজ চেক করুন! 💖";

        // 2. Open / Find Conversation in Inbox (channel = 'comment')
        $cCond = self::getTenantClause('', $tenantId);
        $cStmt = $pdo->prepare("SELECT id FROM `inbox_conversations` WHERE `external_sender_id` = ? AND {$cCond} LIMIT 1");
        $cStmt->execute([$commenterId]);
        $convId = (int)$cStmt->fetchColumn();

        if ($convId <= 0) {
            $inStmt = $pdo->prepare("INSERT INTO `inbox_conversations` (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `status`, `last_message_text`) VALUES (?, 'comment', ?, ?, 'open', ?)");
            $inStmt->execute([$tenantId, $commenterId, $commenterName, "পোস্টে কমেন্ট করেছেন: {$commentText}"]);
            $convId = (int)$pdo->lastInsertId();
        }

        // 3. Drop product card into private inbox
        $inboxText = "হ্যালো {$commenterName}! আপনি আমাদের ফেসবুক পোস্টে '{$prodName}'-এর দাম জানতে চেয়েছিলেন।\n"
            . "বর্তমান ডিসকাউন্ট অফারে এটি মাত্র ৳{$price} টাকায় পাচ্ছেন! নিচে থেকে সরাসরি অর্ডার কনফার্ম করতে পারেন:";

        $cardMeta = [
            'type' => 'card', 'product_id' => $productId, 'product_name' => $prodName, 'price' => $price,
            'image_url' => (string)($product['image_url'] ?? ''), 'code' => (string)($product['sku'] ?? $product['code'] ?? 'P-' . $productId)
        ];
        InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $inboxText, $cardMeta);

        // 4. Schedule 20-Hour Gentle Reminder Bump
        $bumpAt = date('Y-m-d H:i:s', time() + (20 * 3600));
        $insCmt = $pdo->prepare("INSERT INTO `post_comments` (`tenant_id`, `post_id`, `comment_id`, `commenter_id`, `commenter_name`, `comment_text`, `matched_product_id`, `public_reply_text`, `inbox_conversation_id`, `reminder_bump_at`, `bump_status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')");
        $insCmt->execute([$tenantId, $postId, $commentId, $commenterId, $commenterName, $commentText, $productId, $publicReply, $convId, $bumpAt]);
        $recordId = (int)$pdo->lastInsertId();

        return [
            'success' => true, 'comment_record_id' => $recordId, 'public_reply' => $publicReply,
            'inbox_conversation_id' => $convId, 'reminder_bump_at' => $bumpAt, 'matched_product' => $prodName
        ];
    }

    public static function run20HourBump(PDO $pdo, int $tenantId, ?int $targetCommentId = null): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);

        if ($targetCommentId) {
            $stmt = $pdo->prepare("SELECT * FROM `post_comments` WHERE `id` = ? AND {$tCond} LIMIT 1");
            $stmt->execute([$targetCommentId]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM `post_comments` WHERE {$tCond} AND `bump_status` = 'scheduled' AND `reminder_bump_at` <= NOW() LIMIT 10");
            $stmt->execute();
        }

        $pending = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $fired = [];

        foreach ($pending as $c) {
            $cId = (int)$c['id'];
            $convId = (int)($c['inbox_conversation_id'] ?? 0);
            $name = $c['commenter_name'];
            $hasOrder = false;
            if ($convId > 0) {
                $cConvStmt = $pdo->prepare("SELECT customer_phone FROM `inbox_conversations` WHERE id = ? AND {$tCond} LIMIT 1");
                $cConvStmt->execute([$convId]);
                $cConv = $cConvStmt->fetch(PDO::FETCH_ASSOC);
                $phone = $cConv['customer_phone'] ?? '';
                if ($phone !== '') {
                    $ordTCond = self::getTenantClause('', $tenantId);
                    $ordStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE customer_phone = ? AND {$ordTCond}");
                    $ordStmt->execute([$phone]);
                    if ((int)$ordStmt->fetchColumn() > 0) $hasOrder = true;
                }
            }

            if ($hasOrder) {
                $pdo->prepare("UPDATE `post_comments` SET `bump_status` = 'cancelled_converted' WHERE `id` = ? AND {$tCond}")->execute([$cId]);
                $fired[] = ['id' => $cId, 'status' => 'cancelled_converted'];
                continue;
            }

            $bumpText = "আপু/ভাইয়া {$name}, আমাদের এই অফারটির স্টক কিন্তু দ্রুত শেষ হয়ে আসছে! আপনি কি এটি বুকিং করতে চান? ইনবক্স মেসেজে চেক করে অর্ডার কনফার্ম করে নিতে পারেন। ✨";
            $pdo->prepare("UPDATE `post_comments` SET `bump_status` = 'sent', `bump_reply_text` = ? WHERE `id` = ? AND {$tCond}")->execute([$bumpText, $cId]);

            if ($convId > 0) {
                $inboxNudge = "👋 প্রিয় {$name}, আপনি কি গতকালের প্রোডাক্টটি অর্ডার করতে চান? সীমিত স্টক আছে, শেষ হওয়ার আগেই নিয়ে নিতে পারেন!";
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $inboxNudge, ['type' => 'bump']);
            }

            $fired[] = ['id' => $cId, 'status' => 'sent', 'bump_text' => $bumpText];
        }

        return ['success' => true, 'processed' => count($fired), 'results' => $fired];
    }

    public static function getComments(PDO $pdo, int $tenantId, int $limit = 20): array
    {
        self::ensureSchema($pdo);
        $cTCond = self::getTenantClause('c', $tenantId);
        $stmt = $pdo->prepare("SELECT c.*, p.name as product_name, p.price as product_price FROM `post_comments` c LEFT JOIN `products` p ON p.id = c.matched_product_id WHERE {$cTCond} ORDER BY c.id DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
