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
        require_once __DIR__ . '/inbox_schema.php';
        InboxSchema::ensure($pdo);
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
        $sql = "SELECT c.*, e.name as assigned_agent_name, (SELECT COUNT(*) FROM `inbox_messages` m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_type = 'customer') as unread_count, (SELECT m_last.sender_type FROM `inbox_messages` m_last WHERE m_last.conversation_id = c.id ORDER BY m_last.id DESC LIMIT 1) as last_sender_type FROM `inbox_conversations` c LEFT JOIN `employees` e ON e.id = c.assigned_employee_id WHERE {$cTCond}";
        $params = [];

        if ($status !== 'all') { $sql .= " AND c.status = ?"; $params[] = $status; }
        if ($channel !== 'all') { $sql .= " AND c.channel = ?"; $params[] = $channel; }
        if ($assigned === 'unassigned') { $sql .= " AND c.assigned_employee_id IS NULL"; }
        elseif (is_numeric($assigned) && (int)$assigned > 0) { $sql .= " AND c.assigned_employee_id = ?"; $params[] = (int)$assigned; }
        elseif (!empty($filters['assigned_employee_ids']) && is_array($filters['assigned_employee_ids'])) {
            $eIn = implode(',', array_map('intval', $filters['assigned_employee_ids']));
            $sql .= " AND c.assigned_employee_id IN ({$eIn})";
        }
        if ($search !== '') {
            $sql .= " AND (c.customer_name LIKE ? OR c.customer_phone LIKE ? OR c.last_message_text LIKE ? OR EXISTS (SELECT 1 FROM `inbox_messages` m2 WHERE m2.conversation_id = c.id AND m2.message_text LIKE ?))";
            $like = "%{$search}%";
            $params = array_merge($params, [$like, $like, $like, $like]);
        }

        $stmt = $pdo->prepare($sql . " ORDER BY c.last_message_at DESC LIMIT 100");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (empty($rows) && $status === 'open' && $channel === 'all' && $search === '') {
            require_once __DIR__ . '/inbox_seed_service.php';
            InboxSeedService::seedStarterConversations($pdo, $tenantId);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        return $rows;
    }

    public static function getMessages(PDO $pdo, int $tenantId, int $conversationId): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);
        $check = $pdo->prepare("SELECT id FROM `inbox_conversations` WHERE id = ? AND {$tCond} LIMIT 1");
        $check->execute([$conversationId]);
        if (!$check->fetchColumn()) return [];

        $mCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `inbox_messages` WHERE {$mCond} AND `conversation_id` = ? ORDER BY `created_at` ASC, `id` ASC");
        $stmt->execute([$conversationId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $pdo->prepare("UPDATE `inbox_messages` SET `is_read` = 1 WHERE `conversation_id` = ? AND {$mCond}")->execute([$conversationId]);
        return self::hydrateMediaAttachments($pdo, $tenantId, $conversationId, $rows);
    }

    private static function hydrateMediaAttachments(PDO $pdo, int $tenantId, int $convId, array $rows): array {
        $needsMedia = array_filter($rows, static fn($r) => empty($r['metadata_json']) && str_contains((string)($r['message_text'] ?? ''), 'অ্যাটাচমেন্ট'));
        if (empty($needsMedia)) return $rows;

        $cStmt = $pdo->prepare("SELECT external_sender_id FROM `inbox_conversations` WHERE id = ? AND tenant_id = ? LIMIT 1");
        $cStmt->execute([$convId, $tenantId]);
        $psid = (string)$cStmt->fetchColumn();
        if ($psid === '') return $rows;

        $fStmt = $pdo->prepare("SELECT m.attachments, m.created_at FROM `fb_messages` m INNER JOIN `fb_conversations` c ON c.id = m.conversation_id WHERE c.tenant_id = ? AND c.psid = ? AND m.attachments IS NOT NULL AND m.attachments != '' ORDER BY m.id DESC LIMIT 30");
        $fStmt->execute([$tenantId, $psid]);
        $fbAtts = $fStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (empty($fbAtts)) return $rows;

        foreach ($rows as &$r) {
            if (!empty($r['metadata_json']) || !str_contains((string)($r['message_text'] ?? ''), 'অ্যাটাচমেন্ট')) continue;
            $rTs = strtotime((string)($r['created_at'] ?? '')) ?: 0;
            foreach ($fbAtts as $fa) {
                $fTs = strtotime((string)($fa['created_at'] ?? '')) ?: 0;
                if (abs($rTs - $fTs) <= 10 || count($fbAtts) === 1) {
                    $dec = json_decode((string)$fa['attachments'], true);
                    if (is_array($dec) && !empty($dec)) {
                        $r['metadata_json'] = json_encode(['attachments' => $dec], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $pdo->prepare("UPDATE `inbox_messages` SET `metadata_json` = ?, `message_type` = ? WHERE id = ?")
                            ->execute([$r['metadata_json'], (string)($dec[0]['type'] ?? 'file'), (int)$r['id']]);
                        break;
                    }
                }
            }
        }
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

        $nowDhaka = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO `inbox_messages` (`tenant_id`, `conversation_id`, `sender_type`, `sender_name`, `message_type`, `message_text`, `metadata_json`, `is_read`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)");
        $stmt->execute([$tenantId, $convId, $senderType, $senderName, $msgType, $text, $metaJson, $nowDhaka]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare("UPDATE `inbox_conversations` SET `last_message_text` = ?, `last_message_at` = ? WHERE `id` = ? AND {$tCond}")->execute([$text, $nowDhaka, $convId]);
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
        require_once __DIR__ . '/inbox_dossier_service.php';
        return InboxDossierService::getCustomerDossier($pdo, $tenantId, $phone, $convId);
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

        $nowDhaka = date('Y-m-d H:i:s');
        if ($convId > 0) {
            $pdo->prepare("UPDATE `inbox_conversations` SET `last_message_text` = ?, `last_message_at` = ?, `status` = 'open', `snoozed_until` = NULL WHERE `id` = ? AND {$tCond}")->execute([$messageText, $nowDhaka, $convId]);
        } else {
            $ins = $pdo->prepare("INSERT INTO `inbox_conversations` (`tenant_id`, `channel`, `external_sender_id`, `customer_name`, `last_message_text`, `status`, `last_message_at`) VALUES (?, ?, ?, ?, ?, 'open', ?)");
            $ins->execute([$tenantId, $channel, $externalSenderId, $customerName, $messageText, $nowDhaka]);
            $convId = (int)$pdo->lastInsertId();
        }

        $msgType = !empty($metadata['type']) ? (string)$metadata['type'] : 'text';
        $metaJson = !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null;
        $pdo->prepare("INSERT INTO `inbox_messages` (`tenant_id`, `conversation_id`, `sender_type`, `sender_name`, `message_type`, `message_text`, `metadata_json`, `is_read`, `created_at`) VALUES (?, ?, 'customer', ?, ?, ?, ?, 0, ?)")->execute([$tenantId, $convId, $customerName, $msgType, $messageText, $metaJson, $nowDhaka]);

        return $convId;
    }
}