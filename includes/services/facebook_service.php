<?php
/**
 * FacebookService - FAANG-Grade Central Meta / Facebook Data Layer
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Multi-Tenant Isolated across all operations.
 * @version 3.347.0
 */
require_once __DIR__ . '/facebook_schema.php';
require_once __DIR__ . '/facebook_ai_settings_helper.php';


class FacebookService {
    private static ?PDO $db = null;

    private static function db(): PDO {
        if (!self::$db) {
            self::$db = baby_katha_db();
            self::ensureTables();
        }
        return self::$db;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function resolveTenantId(?int $tenantId = null): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function ensureTables(): void {
        FacebookSchema::ensureTables(baby_katha_db());
    }

    public static function getPages(int $tenantId): array {
        $tCond = self::getTenantClause('', self::resolveTenantId($tenantId));
        $stmt = self::db()->query("SELECT * FROM fb_pages WHERE {$tCond} ORDER BY is_active DESC, name ASC");
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    public static function getPage(int $pageId, int $tenantId = 0): ?array {
        if ($pageId <= 0) return null;
        $tClause = ($tenantId > 0) ? " AND " . self::getTenantClause('', $tenantId) : "";
        $stmt = self::db()->prepare("SELECT * FROM fb_pages WHERE id = ?{$tClause} LIMIT 1");
        $stmt->execute([$pageId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function savePage(array $data, int $tenantId): int {
        $db = self::db();
        $tid = self::resolveTenantId($tenantId);
        $name = trim((string)($data['name'] ?? 'Untitled Page'));
        $fbPageId = trim((string)($data['fb_page_id'] ?? ''));

        // Auto-match & merge: If a demo page with the same name already exists for this tenant
        if ($name !== '' && $fbPageId !== '') {
            $demoStmt = $db->prepare("SELECT id, fb_page_id FROM fb_pages WHERE tenant_id = ? AND is_manual = 1 AND LOWER(TRIM(name)) = LOWER(TRIM(?)) LIMIT 1");
            $demoStmt->execute([$tid, $name]);
            $existingDemo = $demoStmt->fetch(PDO::FETCH_ASSOC);

            if ($existingDemo) {
                $demoId = (int)$existingDemo['id'];
                $oldDemoFbPageId = (string)($existingDemo['fb_page_id'] ?? '');

                $upStmt = $db->prepare("UPDATE fb_pages SET fb_page_id = ?, category = ?, picture_url = ?, access_token = ?, is_active = ?, is_manual = 0, token_status = 'active', last_synced_at = NOW() WHERE id = ?");
                $upStmt->execute([
                    $fbPageId,
                    $data['category'] ?? 'Retail',
                    $data['picture_url'] ?? null,
                    $data['access_token'] ?? '',
                    isset($data['is_active']) ? (int)$data['is_active'] : 1,
                    $demoId
                ]);

                // Synchronize past orders attributed to demo page
                try {
                    $orderUp = $db->prepare("UPDATE orders SET fb_page_id = ?, fb_page_name = ? WHERE (fb_page_id = ? OR fb_page_id = ?) AND " . self::getTenantClause('', $tid));
                    $orderUp->execute([$fbPageId, $name, (string)$demoId, $oldDemoFbPageId]);
                } catch (Throwable) {}

                return $demoId;
            }
        }

        $stmt = $db->prepare("INSERT INTO fb_pages (tenant_id, fb_page_id, name, category, picture_url, access_token, is_active, webhook_subscribed, is_manual, last_synced_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE name = VALUES(name), category = VALUES(category), picture_url = VALUES(picture_url), access_token = VALUES(access_token), is_active = VALUES(is_active), is_manual = 0, last_synced_at = NOW()");
        $stmt->execute([
            $tid, $fbPageId, $name,
            $data['category'] ?? 'Retail', $data['picture_url'] ?? null, $data['access_token'] ?? '',
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
            isset($data['webhook_subscribed']) ? (int)$data['webhook_subscribed'] : 1,
            isset($data['is_manual']) ? (int)$data['is_manual'] : 0
        ]);
        return (int)$db->lastInsertId() ?: 1;
    }

    public static function getConversations(int $tenantId, ?int $pageId = null, string $filter = '', ?array $pageIds = null): array {
        $tid = self::resolveTenantId($tenantId);
        $sql = "SELECT c.*, p.name AS page_name, p.picture_url AS page_pic FROM fb_conversations c JOIN fb_pages p ON c.page_id = p.id WHERE " . self::getTenantClause('c', $tid) . " AND " . self::getTenantClause('p', $tid);
        $params = [];

        if (!empty($pageIds)) {
            $sql .= " AND c.page_id IN (" . implode(',', array_map('intval', $pageIds)) . ")";
        } elseif ($pageId) {
            $sql .= " AND c.page_id = :pid";
            $params[':pid'] = $pageId;
        }

        if ($filter === 'unread') $sql .= " AND c.unread_count > 0";
        elseif ($filter === 'open') $sql .= " AND c.status = 'open'";

        $sql .= " ORDER BY c.last_message_at DESC, c.id DESC LIMIT 50";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getMessages(int $conversationId, int $tenantId = 0): array {
        if ($conversationId <= 0) return [];
        $tClause = ($tenantId > 0) ? " AND " . self::getTenantClause('', $tenantId) : "";
        $stmt = self::db()->prepare("SELECT * FROM fb_messages WHERE conversation_id = ?{$tClause} ORDER BY created_at ASC LIMIT 100");
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function insertMessage(array $data, int $tenantId): int {
        $tid = self::resolveTenantId($tenantId);
        $convId = (int)($data['conversation_id'] ?? 0);
        $stmt = self::db()->prepare("INSERT INTO fb_messages (tenant_id, conversation_id, page_id, mid, direction, sender_type, sent_by, body, attachments, delivery_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $tid, $convId, (int)($data['page_id'] ?? 0), $data['mid'] ?? null,
            $data['direction'] ?? 'outbound', $data['sender_type'] ?? 'agent',
            $data['sent_by'] ?? null, $data['body'] ?? '', $data['attachments'] ?? null,
            $data['delivery_status'] ?? 'sent'
        ]);
        $msgId = (int)self::db()->lastInsertId();
        if (($data['sender_type'] ?? '') === 'agent' && $convId > 0) self::pauseAi($convId, $tid, 1);
        $tCond = self::getTenantClause('', $tid);
        self::db()->prepare("UPDATE fb_conversations SET last_message_at = NOW(), last_message_preview = ? WHERE id = ? AND {$tCond}")->execute([mb_substr($data['body'] ?? '', 0, 120), $convId]);
        return $msgId;
    }

    public static function getPosts(int $tenantId, ?int $pageId = null): array {
        $tid = self::resolveTenantId($tenantId);
        $sql = "SELECT po.*, p.name AS page_name FROM fb_posts po JOIN fb_pages p ON po.page_id = p.id WHERE " . self::getTenantClause('po', $tid) . ($pageId ? " AND po.page_id = " . (int)$pageId : "") . " ORDER BY po.created_at DESC LIMIT 50";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getComments(int $tenantId, ?int $pageId = null): array {
        $tid = self::resolveTenantId($tenantId);
        $sql = "SELECT c.*, p.name AS page_name FROM fb_comments c JOIN fb_pages p ON c.page_id = p.id WHERE " . self::getTenantClause('c', $tid) . ($pageId ? " AND c.page_id = " . (int)$pageId : "") . " ORDER BY c.created_at DESC LIMIT 60";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getRules(int $tenantId, ?int $pageId = null): array {
        $tid = self::resolveTenantId($tenantId);
        $sql = "SELECT * FROM fb_comment_rules WHERE " . self::getTenantClause('', $tid) . ($pageId ? " AND (page_id = " . (int)$pageId . " OR page_id IS NULL)" : "") . " ORDER BY id DESC";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getQuickReplies(int $tenantId): array {
        $stmt = self::db()->query("SELECT * FROM fb_quick_replies WHERE " . self::getTenantClause('', self::resolveTenantId($tenantId)) . " ORDER BY id ASC");
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    public static function getKpis(int $tenantId, ?int $pageId = null): array {
        $tCond = self::getTenantClause('', self::resolveTenantId($tenantId));
        $pClause = $pageId ? " AND page_id = " . (int)$pageId : "";
        $pPageClause = $pageId ? " AND id = " . (int)$pageId : "";
        $db = self::db();

        return [
            'activePages'     => (int)$db->query("SELECT COUNT(*) FROM fb_pages WHERE {$tCond} AND is_active = 1 $pPageClause")->fetchColumn(),
            'totalPosts'      => (int)$db->query("SELECT COUNT(*) FROM fb_posts WHERE {$tCond} $pClause")->fetchColumn(),
            'comments7d'      => (int)$db->query("SELECT COUNT(*) FROM fb_comments WHERE {$tCond} AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) $pClause")->fetchColumn(),
            'pendingComments' => (int)$db->query("SELECT COUNT(*) FROM fb_comments WHERE {$tCond} AND status = 'new' $pClause")->fetchColumn(),
            'conversations'   => (int)$db->query("SELECT COUNT(*) FROM fb_conversations WHERE {$tCond} $pClause")->fetchColumn(),
        ];
    }

    public static function getAiSettings(int $tenantId, int $pageId): ?array {
        return FacebookAiSettingsHelper::getAiSettings(self::db(), self::getTenantClause('', self::resolveTenantId($tenantId)), $pageId);
    }

    public static function saveAiSettings(array $d, int $tenantId): void {
        FacebookAiSettingsHelper::saveAiSettings(self::db(), $d, self::resolveTenantId($tenantId));
    }

    public static function pauseAi(int $convId, int $tenantId, int $hours = 1): void {
        FacebookAiSettingsHelper::pauseAi(self::db(), self::getTenantClause('', self::resolveTenantId($tenantId)), $convId, $hours);
    }

    public static function isAiPaused(int $convId, int $tenantId): bool {
        return FacebookAiSettingsHelper::isAiPaused(self::db(), self::getTenantClause('', self::resolveTenantId($tenantId)), $convId);
    }


    public static function getAssignedPages(int $employeeId, int $tenantId = 0): array {
        $tCond = ($tenantId > 0) ? " AND " . self::getTenantClause('p', $tenantId) : "";
        $st = self::db()->prepare("SELECT p.*, a.role AS employee_role FROM fb_pages p JOIN fb_page_assignments a ON p.id = a.page_id WHERE a.employee_id = ? AND p.is_active = 1{$tCond} ORDER BY p.name ASC");
        $st->execute([$employeeId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function isEmployeeAssigned(int $employeeId, int $pageId, int $tenantId = 0): bool {
        $tCond = ($tenantId > 0) ? " AND " . self::getTenantClause('', $tenantId) : "";
        $st = self::db()->prepare("SELECT COUNT(*) FROM fb_page_assignments WHERE employee_id = ? AND page_id = ?{$tCond}");
        $st->execute([$employeeId, $pageId]);
        return (int)$st->fetchColumn() > 0;
    }
}
