<?php
declare(strict_types=1);

/**
 * AiKnowledgeService - Self-Learning FAQ Knowledge Base & AI Co-Pilot Intelligence
 * Strict Line Limit: < 185 lines (Global Rule 3 Compliant).
 * Dual-Engine Brain Management, Self-Healing Schema, Knowledge Grounding & Heuristics.
 * 
 * @version 3.384.0
 */

require_once __DIR__ . '/ai_knowledge_schema.php';
require_once __DIR__ . '/ai_copilot_draft_helper.php';

class AiKnowledgeService {
    public static function ensureSchema(PDO $pdo): void {
        AiKnowledgeSchema::ensureSchema($pdo);
    }

    public static function getRules(PDO $pdo, int $tenantId, string $category = 'all', string $q = ''): array {
        self::ensureSchema($pdo);
        $sql = "SELECT * FROM \`ai_knowledge_rules\` WHERE \`tenant_id\` = ? AND \`is_active\` = 1";
        $params = [$tenantId];
        if ($category !== 'all' && $category !== '') { $sql .= " AND \`category\` = ?"; $params[] = $category; }
        if ($q !== '') {
            $sql .= " AND (\`topic\` LIKE ? OR \`keywords\` LIKE ? OR \`content\` LIKE ?)";
            $params[] = "%{$q}%"; $params[] = "%{$q}%"; $params[] = "%{$q}%";
        }
        $sql .= " ORDER BY \`usage_count\` DESC, \`id\` DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($list) && $category === 'all' && $q === '') {
            self::seedDemoKnowledge($pdo, $tenantId);
            return self::getRules($pdo, $tenantId, $category, $q);
        }
        return $list;
    }

    public static function saveRule(PDO $pdo, int $tenantId, array $data): int {
        self::ensureSchema($pdo);
        $id = (int)($data['id'] ?? 0);
        $cat = trim((string)($data['category'] ?? 'rules')) ?: 'rules';
        $topic = trim((string)($data['topic'] ?? $data['question'] ?? ''));
        $content = trim((string)($data['content'] ?? $data['answer'] ?? ''));
        $keywords = trim((string)($data['keywords'] ?? ''));
        $source = trim((string)($data['source'] ?? 'manual'));
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

        if ($id > 0) {
            $pdo->prepare("UPDATE \`ai_knowledge_rules\` SET \`category\` = ?, \`topic\` = ?, \`keywords\` = ?, \`content\` = ?, \`is_active\` = ? WHERE \`id\` = ? AND \`tenant_id\` = ?")
                ->execute([$cat, $topic, $keywords, $content, $isActive, $id, $tenantId]);
            return $id;
        }
        $ins = $pdo->prepare("INSERT INTO \`ai_knowledge_rules\` (\`tenant_id\`, \`category\`, \`topic\`, \`keywords\`, \`content\`, \`source\`, \`is_active\`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$tenantId, $cat, $topic, $keywords, $content, $source, $isActive]);
        return (int)$pdo->lastInsertId();
    }

    public static function deleteRule(PDO $pdo, int $tenantId, int $ruleId): bool {
        self::ensureSchema($pdo);
        return $pdo->prepare("DELETE FROM \`ai_knowledge_rules\` WHERE \`id\` = ? AND \`tenant_id\` = ?")->execute([$ruleId, $tenantId]);
    }

    public static function getUnansweredQueries(PDO $pdo, int $tenantId, string $status = 'pending'): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM \`ai_unanswered_queries\` WHERE \`tenant_id\` = ? AND \`status\` = ? ORDER BY \`id\` DESC LIMIT 50");
        $stmt->execute([$tenantId, $status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function teachAi(PDO $pdo, int $tenantId, int $queryId, array $ruleData): int {
        $ruleData['source'] = 'learned';
        $ruleId = self::saveRule($pdo, $tenantId, $ruleData);
        $pdo->prepare("UPDATE \`ai_unanswered_queries\` SET \`status\` = 'answered', \`resolved_at\` = NOW() WHERE \`id\` = ? AND \`tenant_id\` = ?")->execute([$queryId, $tenantId]);
        return $ruleId;
    }

    public static function getRelevantKnowledgeSnippet(PDO $pdo, int $tenantId, string $text): string {
        self::ensureSchema($pdo);
        $rules = self::getRules($pdo, $tenantId, 'all');
        $matched = []; $idsToIncrement = [];

        foreach ($rules as $r) {
            $words = array_filter(array_map('trim', preg_split('/[s,]+/u', (string)$r['keywords'] . ' ' . (string)$r['topic'])));
            foreach ($words as $w) {
                if (mb_strlen($w) >= 3 && mb_stripos($text, $w) !== false) {
                    $matched[] = "- [{$r['topic']}]: {$r['content']}";
                    $idsToIncrement[] = (int)$r['id'];
                    break;
                }
            }
        }
        if (!empty($idsToIncrement)) {
            $inClause = implode(',', array_unique($idsToIncrement));
            $pdo->exec("UPDATE \`ai_knowledge_rules\` SET \`usage_count\` = \`usage_count\` + 1 WHERE \`id\` IN ({$inClause})");
        }
        return implode(PHP_EOL, array_slice($matched, 0, 4));
    }

    public static function testQuestion(PDO $pdo, int $tenantId, string $question): array {
        return AiCopilotDraftHelper::testQuestion($pdo, $tenantId, $question);
    }

    public static function getKnowledgeList(PDO $pdo, int $tenantId, ?string $category = null): array {
        $rules = self::getRules($pdo, $tenantId, ($category === null || $category === 'all') ? 'all' : $category);
        foreach ($rules as &$r) { $r['question'] = $r['topic']; $r['answer'] = $r['content']; }
        return $rules;
    }
    public static function saveKnowledge(PDO $pdo, int $tenantId, array $data): array { return ['ok' => true, 'id' => self::saveRule($pdo, $tenantId, $data)]; }
    public static function deleteKnowledge(PDO $pdo, int $tenantId, int $id): bool { return self::deleteRule($pdo, $tenantId, $id); }
    public static function getUnansweredList(PDO $pdo, int $tenantId, string $status = 'pending'): array {
        $list = self::getUnansweredQueries($pdo, $tenantId, $status);
        foreach ($list as &$q) $q['customer_query'] = $q['query_text'];
        return $list;
    }

    public static function logUnansweredQuery(PDO $pdo, int $tenantId, ?int $conversationId, string $query): int {
        self::ensureSchema($pdo);
        $query = trim($query);
        if ($query === '') return 0;
        $check = $pdo->prepare("SELECT \`id\` FROM \`ai_unanswered_queries\` WHERE \`tenant_id\` = ? AND \`query_text\` = ? AND \`status\` = 'pending' LIMIT 1");
        $check->execute([$tenantId, $query]);
        if ($row = $check->fetch(PDO::FETCH_ASSOC)) return (int)$row['id'];
        $ins = $pdo->prepare("INSERT INTO \`ai_unanswered_queries\` (\`tenant_id\`, \`conversation_id\`, \`query_text\`) VALUES (?, ?, ?)");
        $ins->execute([$tenantId, $conversationId, $query]);
        return (int)$pdo->lastInsertId();
    }

    public static function resolveUnanswered(PDO $pdo, int $tenantId, int $id, string $answer, bool $saveToKnowledge = true, string $category = 'rules'): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM \`ai_unanswered_queries\` WHERE \`id\` = ? AND \`tenant_id\` = ? LIMIT 1");
        $stmt->execute([$id, $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['ok' => false, 'error' => 'অমীমাংসিত প্রশ্ন পাওয়া যায়নি।'];

        $ruleId = null;
        if ($saveToKnowledge && trim($answer) !== '') {
            $ruleId = self::teachAi($pdo, $tenantId, $id, [
                'category' => $category, 'topic' => mb_substr($row['query_text'], 0, 50),
                'content' => $answer, 'keywords' => $row['query_text']
            ]);
        } else {
            $pdo->prepare("UPDATE \`ai_unanswered_queries\` SET \`status\` = 'answered', \`resolved_at\` = NOW() WHERE \`id\` = ?")->execute([$id]);
        }
        return ['ok' => true, 'rule_id' => $ruleId];
    }

    public static function generateCoPilotSuggestions(PDO $pdo, int $tenantId, array $messages, string $customerName = ''): array {
        return AiCopilotDraftHelper::generateCoPilotSuggestions($pdo, $tenantId, $messages, $customerName);
    }

    public static function getKnowledgeRules(PDO $pdo, int $tenantId): array {
        $rules = self::getRules($pdo, $tenantId, 'all');
        foreach ($rules as &$r) { $r['rule_title'] = $r['topic']; $r['rule_content'] = $r['content']; }
        return $rules;
    }

    public static function getUnansweredQuestions(PDO $pdo, int $tenantId): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM \`ai_unanswered_queries\` WHERE \`tenant_id\` = ? ORDER BY \`id\` DESC LIMIT 50");
        $stmt->execute([$tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$q) {
            $q['question_text'] = $q['query_text'];
            $q['customer_name'] = 'গ্রাহক #' . ($q['conversation_id'] ?: $q['id']);
            $q['asked_at'] = $q['created_at'];
            if ($q['status'] === 'answered') $q['status'] = 'learned';
        }
        return $rows;
    }

    public static function teachAnswer(PDO $pdo, int $tenantId, int $qId, string $answer, string $cat = 'general'): array {
        return AiCopilotDraftHelper::teachAnswer($pdo, $tenantId, $qId, $answer, $cat);
    }

    public static function generateCoPilotDraft(PDO $pdo, int $tenantId, int $convoId): array {
        return AiCopilotDraftHelper::generateCoPilotDraft($pdo, $tenantId, $convoId);
    }

    public static function seedDemoKnowledge(PDO $pdo, int $tenantId): void {
        AiKnowledgeSchema::seedDemoKnowledge($pdo, $tenantId);
    }
}
