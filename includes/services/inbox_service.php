<?php
declare(strict_types=1);

/**
 * KhajuraBazar Omnichannel Social Inbox Service
 * AiPraktor-Grade Multi-Channel Messaging & Dossier Intelligence (Multi-Tenant Isolated)
 * @version 1.2.2 - Strict FAANG Rule 3 (< 210 lines)
 */

require_once __DIR__ . '/ai_knowledge_service.php';

class InboxService
{
    private static bool $schemaEnsured = false;

    public static function resolveTenantId(?int $tenantId = null): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) { $t = (int)baby_katha_current_tenant_id(); if ($t > 0) return $t; }
        return 1;
    }
    public static function getTenantClause(string $prefix, int $tenantId): string {
        $tenantId = self::resolveTenantId($tenantId); $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `inbox_conversations` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `channel` ENUM('messenger', 'instagram', 'whatsapp', 'website', 'comment') NOT NULL DEFAULT 'messenger', `external_sender_id` VARCHAR(150) NOT NULL, `customer_name` VARCHAR(150) NOT NULL DEFAULT 'Customer', `customer_phone` VARCHAR(30) NULL, `customer_avatar` VARCHAR(255) NULL, `status` ENUM('waiting', 'unread', 'open', 'done', 'snoozed') NOT NULL DEFAULT 'open', `assigned_employee_id` INT UNSIGNED NULL, `ai_mode` ENUM('ai_active', 'human_takeover', 'disabled') NOT NULL DEFAULT 'ai_active', `snoozed_until` DATETIME NULL, `snooze_reason` VARCHAR(255) NULL, `team_note` TEXT NULL, `last_message_text` TEXT NULL, `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX `idx_tenant_status` (`tenant_id`, `status`), INDEX `idx_tenant_channel` (`tenant_id`, `channel`), INDEX `idx_last_msg` (`last_message_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col1 = $pdo->query("SHOW COLUMNS FROM `inbox_conversations` LIKE 'tenant_id'");
            if ($col1 && $col1->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `inbox_conversations` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_status` (`tenant_id`, `status`)");
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `inbox_messages` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `conversation_id` INT UNSIGNED NOT NULL, `sender_type` ENUM('customer', 'ai', 'agent') NOT NULL, `sender_name` VARCHAR(100) NULL, `message_type` ENUM('text', 'image', 'audio', 'card', 'receipt', 'system') NOT NULL DEFAULT 'text', `message_text` TEXT NULL, `metadata_json` JSON NULL, `is_read` TINYINT(1) NOT NULL DEFAULT 0, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_conv_time` (`conversation_id`, `created_at`), INDEX `idx_tenant` (`tenant_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $col2 = $pdo->query("SHOW COLUMNS FROM `inbox_messages` LIKE 'tenant_id'");
            if ($col2 && $col2->rowCount() === 0) {
                $pdo->exec("ALTER TABLE `inbox_messages` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
            }
        } catch (Throwable $e) {
            error_log('[InboxService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getConversations(PDO $pdo, int $tenantId, array $filters = []): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);
        $status = $filters['status'] ?? 'open';
        $channel = $filters['channel'] ?? 'all';
        $search = trim((string)($filters['search'] ?? ''));
        $assigned = $filters['assigned'] ?? 'all';

        $tCond = self::getTenantClause('', $tenantId);
        $pdo->prepare("UPDATE `inbox_conversations` SET `status` = 'open', `snoozed_until` = NULL WHERE {$tCond} AND `status` = 'snoozed' AND `snoozed_until` <= NOW()")->execute();

        $cTCond = self::getTenantClause('c', $tenantId);
        $sql = "SELECT c.*, e.name as assigned_agent_name, (SELECT COUNT(*) FROM `inbox_messages` m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_type = 'customer') as unread_count FROM `inbox_conversations` c LEFT JOIN `employees` e ON e.id = c.assigned_employee_id WHERE {$cTCond}";
        $params = [];

        if ($status !== 'all') { $sql .= " AND c.status = ?"; $params[] = $status; }
        if ($channel !== 'all') { $sql .= " AND c.channel = ?"; $params[] = $channel; }
        if ($assigned === 'unassigned') { $sql .= " AND c.assigned_employee_id IS NULL"; }
        elseif (is_numeric($assigned) && (int)$assigned > 0) { $sql .= " AND c.assigned_employee_id = ?"; $params[] = (int)$assigned; }
        if ($search !== '') {
            $sql .= " AND (c.customer_name LIKE ? OR c.customer_phone LIKE ? OR c.last_message_text LIKE ? OR EXISTS (SELECT 1 FROM `inbox_messages` m2 WHERE m2.conversation_id = c.id AND m2.message_text LIKE ?))";
            $like = "%{$search}%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }

        $stmt = $pdo->prepare($sql . " ORDER BY c.last_message_at DESC LIMIT 100");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getMessages(PDO $pdo, int $tenantId, int $conversationId): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);
        $check = $pdo->prepare("SELECT id FROM `inbox_conversations` WHERE id = ? AND {$tCond} LIMIT 1");
        $check->execute([$conversationId]);
        if (!$check->fetchColumn()) return [];

        $mCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `inbox_messages` WHERE {$mCond} AND `conversation_id` = ? ORDER BY `id` ASC");
        $stmt->execute([$conversationId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $pdo->prepare("UPDATE `inbox_messages` SET `is_read` = 1 WHERE `conversation_id` = ? AND {$mCond}")->execute([$conversationId]);
        return $rows;
    }

    public static function sendMessage(PDO $pdo, int $tenantId, int $convId, string $senderType, string $text, array $metadata = []): int
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);
        $check = $pdo->prepare("SELECT id FROM `inbox_conversations` WHERE id = ? AND {$tCond} LIMIT 1");
        $check->execute([$convId]);
        if (!$check->fetchColumn()) return 0;

        $senderName = $senderType === 'ai' ? 'AiPraktor' : ($senderType === 'agent' ? 'মডারেটর' : 'গ্রাহক');
        $msgType = !empty($metadata['type']) ? (string)$metadata['type'] : 'text';
        $metaJson = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null;

        $stmt = $pdo->prepare("INSERT INTO `inbox_messages` (`tenant_id`, `conversation_id`, `sender_type`, `sender_name`, `message_type`, `message_text`, `metadata_json`, `is_read`) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$tenantId, $convId, $senderType, $senderName, $msgType, $text, $metaJson]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare("UPDATE `inbox_conversations` SET `last_message_text` = ?, `last_message_at` = NOW() WHERE `id` = ? AND {$tCond}")->execute([$text, $convId]);
        if ($senderType === 'customer' && class_exists('AiKnowledgeService')) {
            self::checkAndLogUnansweredQuestion($pdo, $tenantId, $convId, $text);
        }
        return $msgId;
    }

    private static function checkAndLogUnansweredQuestion(PDO $pdo, int $tenantId, int $convId, string $text): void {
        $trimmed = trim($text); if (mb_strlen($trimmed) < 6) return;
        if (strpos($trimmed, '?') !== false || preg_match('/(কি|কী|কেন|কোথায়|কবে|কত|কখন|কেমন|হবে|পাওয়া যাবে|আছে কি|শোরুম|আউটলেট|গ্যারান্টি|ওয়ারেন্টি)/u', $trimmed)) {
            $snippet = AiKnowledgeService::getRelevantKnowledgeSnippet($pdo, $tenantId, $trimmed);
            if (empty($snippet)) AiKnowledgeService::logUnansweredQuery($pdo, $tenantId, $convId, $trimmed);
        }
    }

    public static function updateStatus(PDO $pdo, int $tenantId, int $convId, string $status): bool {
        self::ensureSchema($pdo); $status = in_array($status, ['waiting', 'unread', 'open', 'done', 'snoozed'], true) ? $status : 'open';
        $tCond = self::getTenantClause('', $tenantId); $stmt = $pdo->prepare("UPDATE `inbox_conversations` SET `status` = ?, `snoozed_until` = NULL WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$status, $convId]); return $stmt->rowCount() > 0;
    }
    public static function snooze(PDO $pdo, int $tenantId, int $convId, string $untilDatetime, string $reason = ''): bool {
        self::ensureSchema($pdo); $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `inbox_conversations` SET `status` = 'snoozed', `snoozed_until` = ?, `snooze_reason` = ? WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$untilDatetime, $reason, $convId]); return $stmt->rowCount() > 0;
    }
    public static function assignAgent(PDO $pdo, int $tenantId, int $convId, ?int $empId): bool {
        self::ensureSchema($pdo); $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `inbox_conversations` SET `assigned_employee_id` = ? WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$empId > 0 ? $empId : null, $convId]); return $stmt->rowCount() > 0;
    }
    public static function toggleAi(PDO $pdo, int $tenantId, int $convId, string $mode): bool {
        self::ensureSchema($pdo); $mode = in_array($mode, ['ai_active', 'human_takeover', 'disabled'], true) ? $mode : 'ai_active';
        $tCond = self::getTenantClause('', $tenantId); $stmt = $pdo->prepare("UPDATE `inbox_conversations` SET `ai_mode` = ? WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$mode, $convId]); return $stmt->rowCount() > 0;
    }
    public static function saveTeamNote(PDO $pdo, int $tenantId, int $convId, string $note): bool {
        self::ensureSchema($pdo); $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `inbox_conversations` SET `team_note` = ? WHERE `id` = ? AND {$tCond}");
        $stmt->execute([$note, $convId]); return $stmt->rowCount() > 0;
    }

    public static function getCustomerDossier(PDO $pdo, int $tenantId, ?string $phone, int $convId): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);
        $convStmt = $pdo->prepare("SELECT * FROM `inbox_conversations` WHERE `id` = ? AND {$tCond} LIMIT 1");
        $convStmt->execute([$convId]);
        $conv = $convStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $orders = []; $totalOrders = 0; $totalDelivered = 0; $totalReturned = 0; $trustScore = 100;
        $targetPhone = $phone ?: ($conv['customer_phone'] ?? '');

        if ($targetPhone !== '') {
            $ordTCond = self::getTenantClause('', $tenantId);
            $ordStmt = $pdo->prepare("SELECT id, order_number, total_amount, status, order_date AS created_at FROM `orders` WHERE `customer_phone` = ? AND {$ordTCond} ORDER BY `id` DESC LIMIT 5");
            $ordStmt->execute([$targetPhone]);
            $orders = $ordStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $statStmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN LOWER(status) = 'delivered' THEN 1 ELSE 0 END) as delivered, SUM(CASE WHEN LOWER(status) IN ('returned', 'return') THEN 1 ELSE 0 END) as returned, MAX(courier_rate) as courier_trust FROM `orders` WHERE `customer_phone` = ? AND {$ordTCond}");
            $statStmt->execute([$targetPhone]);
            $st = $statStmt->fetch(PDO::FETCH_ASSOC);
            $totalOrders = (int)($st['total'] ?? 0);
            $totalDelivered = (int)($st['delivered'] ?? 0);
            $totalReturned = (int)($st['returned'] ?? 0);

            if (!empty($st['courier_trust']) && (float)$st['courier_trust'] > 0) {
                $trustScore = (int)round((float)$st['courier_trust']);
            } elseif ($totalOrders > 0) {
                $trustScore = (int)round(($totalDelivered / $totalOrders) * 100);
            }
        }

        return ['conversation' => $conv, 'orders' => $orders, 'total_orders' => $totalOrders, 'delivered_count' => $totalDelivered, 'returned_count' => $totalReturned, 'trust_score' => $trustScore];
    }

    public static function recordInboundMessage(PDO $pdo, int $tenantId, string $channel, string $externalSenderId, string $customerName, string $messageText, array $metadata = []): int
    {
        self::ensureSchema($pdo);
        $channel = in_array($channel, ['messenger', 'instagram', 'whatsapp', 'website', 'comment'], true) ? $channel : 'messenger';
        $customerName = trim($customerName) ?: 'Customer';
        $messageText = trim($messageText);

        $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT id FROM `inbox_conversations` WHERE {$tCond} AND `channel` = ? AND `external_sender_id` = ? LIMIT 1");
        $stmt->execute([$channel, $externalSenderId]);
        $convId = (int)$stmt->fetchColumn();

        if ($convId > 0) {
            $pdo->prepare("UPDATE `inbox_conversations` SET `last_message_text` = ?, `last_message_at` = NOW(), `status` = 'open', `snoozed_until` = NULL WHERE `id` = ? AND {$tCond}")->execute([$messageText, $convId]);
        } else {
            $ins = $pdo->prepare("INSERT INTO `inbox_conversations` (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `last_message_text`, `status`, `last_message_at`) VALUES (?, ?, ?, ?, ?, 'open', NOW())");
            $ins->execute([$tenantId, $channel, $externalSenderId, $customerName, $messageText]);
            $convId = (int)$pdo->lastInsertId();
        }

        $msgType = !empty($metadata['type']) ? (string)$metadata['type'] : 'text';
        $metaJson = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null;
        $pdo->prepare("INSERT INTO `inbox_messages` (`tenant_id`, `conversation_id`, `sender_type`, `sender_name`, `message_type`, `message_text`, `metadata_json`, `is_read`) VALUES (?, ?, 'customer', ?, ?, ?, ?, 0)")->execute([$tenantId, $convId, $customerName, $msgType, $messageText, $metaJson]);

        return $convId;
    }
}
