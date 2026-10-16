<?php
declare(strict_types=1);

/**
 * AiKnowledgeService - Self-Learning FAQ Knowledge Base & AI Co-Pilot Intelligence
 * Strict Line Limit: < 240 lines (Global Rule 3).
 * Dual-Engine Brain Management, Self-Healing Schema, Knowledge Grounding & Heuristics.
 * 
 * @version 3.375.0
 */

class AiKnowledgeService {
    public static function ensureSchema(PDO $pdo): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_knowledge_rules` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `category` VARCHAR(60) NOT NULL DEFAULT 'rules',
            `topic` VARCHAR(255) NOT NULL, `keywords` VARCHAR(255) NULL, `content` TEXT NOT NULL, `usage_count` INT NOT NULL DEFAULT 0,
            `source` VARCHAR(50) NOT NULL DEFAULT 'manual', `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tenant_cat (`tenant_id`, `category`), INDEX idx_active (`tenant_id`, `is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS `ai_unanswered_queries` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `conversation_id` INT NULL, `query_text` TEXT NOT NULL,
            `status` ENUM('pending', 'answered', 'ignored') NOT NULL DEFAULT 'pending', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `resolved_at` DATETIME NULL, INDEX idx_tenant_status (`tenant_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public static function getRules(PDO $pdo, int $tenantId, string $category = 'all', string $q = ''): array {
        self::ensureSchema($pdo);
        $sql = "SELECT * FROM `ai_knowledge_rules` WHERE `tenant_id` = ? AND `is_active` = 1";
        $params = [$tenantId];
        if ($category !== 'all' && $category !== '') { $sql .= " AND `category` = ?"; $params[] = $category; }
        if ($q !== '') {
            $sql .= " AND (`topic` LIKE ? OR `keywords` LIKE ? OR `content` LIKE ?)";
            $params[] = "%{$q}%"; $params[] = "%{$q}%"; $params[] = "%{$q}%";
        }
        $sql .= " ORDER BY `usage_count` DESC, `id` DESC";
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
            $pdo->prepare("UPDATE `ai_knowledge_rules` SET `category` = ?, `topic` = ?, `keywords` = ?, `content` = ?, `is_active` = ? WHERE `id` = ? AND `tenant_id` = ?")
                ->execute([$cat, $topic, $keywords, $content, $isActive, $id, $tenantId]);
            return $id;
        }
        $ins = $pdo->prepare("INSERT INTO `ai_knowledge_rules` (`tenant_id`, `category`, `topic`, `keywords`, `content`, `source`, `is_active`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$tenantId, $cat, $topic, $keywords, $content, $source, $isActive]);
        return (int)$pdo->lastInsertId();
    }

    public static function deleteRule(PDO $pdo, int $tenantId, int $ruleId): bool {
        self::ensureSchema($pdo);
        return $pdo->prepare("DELETE FROM `ai_knowledge_rules` WHERE `id` = ? AND `tenant_id` = ?")->execute([$ruleId, $tenantId]);
    }

    public static function getUnansweredQueries(PDO $pdo, int $tenantId, string $status = 'pending'): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `ai_unanswered_queries` WHERE `tenant_id` = ? AND `status` = ? ORDER BY `id` DESC LIMIT 50");
        $stmt->execute([$tenantId, $status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function teachAi(PDO $pdo, int $tenantId, int $queryId, array $ruleData): int {
        $ruleData['source'] = 'learned';
        $ruleId = self::saveRule($pdo, $tenantId, $ruleData);
        $pdo->prepare("UPDATE `ai_unanswered_queries` SET `status` = 'answered', `resolved_at` = NOW() WHERE `id` = ? AND `tenant_id` = ?")->execute([$queryId, $tenantId]);
        return $ruleId;
    }

    public static function getRelevantKnowledgeSnippet(PDO $pdo, int $tenantId, string $text): string {
        self::ensureSchema($pdo);
        $rules = self::getRules($pdo, $tenantId, 'all');
        $matched = []; $idsToIncrement = [];

        foreach ($rules as $r) {
            $words = array_filter(array_map('trim', preg_split('/[\s,]+/u', (string)$r['keywords'] . ' ' . (string)$r['topic'])));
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
            $pdo->exec("UPDATE `ai_knowledge_rules` SET `usage_count` = `usage_count` + 1 WHERE `id` IN ({$inClause})");
        }
        return implode("\n", array_slice($matched, 0, 4));
    }

    public static function testQuestion(PDO $pdo, int $tenantId, string $question): array {
        $snippet = self::getRelevantKnowledgeSnippet($pdo, $tenantId, $question);
        $prompt = "Customer: {$question}\n" . ($snippet !== '' ? "Shop Rules:\n{$snippet}\n" : "") . "Provide a warm, polite Bengali e-commerce reply answering accurately:";
        if (class_exists('FacebookAiService') && method_exists('FacebookAiService', 'callGemini')) {
            $res = FacebookAiService::callGemini($prompt, "You are a professional Bengali e-commerce sales consultant.");
            if ($res['ok']) return ['ok' => true, 'knowledge_snippet' => $snippet, 'reply' => $res['text']];
        }
        $fallback = $snippet !== '' 
            ? "জি ভাইয়া/আপু! আমাদের অফিশিয়াল পলিসি অনুযায়ী: " . strip_tags($snippet) . " বিস্তারিত জানতে জানাতে পারেন।"
            : "জি ভাইয়া/আপু, আপনার প্রশ্নটি পেয়েছি। বিস্তারিত জানতে আমাদের ইনবক্সে জানান, আমরা দ্রুত সাহায্য করছি।";
        return ['ok' => true, 'knowledge_snippet' => $snippet, 'reply' => $fallback];
    }

    public static function getKnowledgeList(PDO $pdo, int $tenantId, ?string $category = null): array {
        $rules = self::getRules($pdo, $tenantId, ($category === null || $category === 'all') ? 'all' : $category);
        foreach ($rules as &$r) { $r['question'] = $r['topic']; $r['answer'] = $r['content']; }
        return $rules;
    }

    public static function saveKnowledge(PDO $pdo, int $tenantId, array $data): array {
        return ['ok' => true, 'id' => self::saveRule($pdo, $tenantId, $data)];
    }

    public static function deleteKnowledge(PDO $pdo, int $tenantId, int $id): bool {
        return self::deleteRule($pdo, $tenantId, $id);
    }

    public static function getUnansweredList(PDO $pdo, int $tenantId, string $status = 'pending'): array {
        $list = self::getUnansweredQueries($pdo, $tenantId, $status);
        foreach ($list as &$q) $q['customer_query'] = $q['query_text'];
        return $list;
    }

    public static function logUnansweredQuery(PDO $pdo, int $tenantId, ?int $conversationId, string $query): int {
        self::ensureSchema($pdo);
        $query = trim($query);
        if ($query === '') return 0;
        $check = $pdo->prepare("SELECT `id` FROM `ai_unanswered_queries` WHERE `tenant_id` = ? AND `query_text` = ? AND `status` = 'pending' LIMIT 1");
        $check->execute([$tenantId, $query]);
        if ($row = $check->fetch(PDO::FETCH_ASSOC)) return (int)$row['id'];
        $ins = $pdo->prepare("INSERT INTO `ai_unanswered_queries` (`tenant_id`, `conversation_id`, `query_text`) VALUES (?, ?, ?)");
        $ins->execute([$tenantId, $conversationId, $query]);
        return (int)$pdo->lastInsertId();
    }

    public static function resolveUnanswered(PDO $pdo, int $tenantId, int $id, string $answer, bool $saveToKnowledge = true, string $category = 'rules'): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `ai_unanswered_queries` WHERE `id` = ? AND `tenant_id` = ? LIMIT 1");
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
            $pdo->prepare("UPDATE `ai_unanswered_queries` SET `status` = 'answered', `resolved_at` = NOW() WHERE `id` = ?")->execute([$id]);
        }
        return ['ok' => true, 'rule_id' => $ruleId];
    }

    public static function generateCoPilotSuggestions(PDO $pdo, int $tenantId, array $messages, string $customerName = ''): array {
        $recent = array_slice($messages, -5);
        $lastInbound = '';
        foreach (array_reverse($recent) as $m) {
            if (($m['sender_type'] ?? '') === 'customer' || ($m['direction'] ?? '') === 'inbound') {
                $lastInbound = trim((string)($m['message_text'] ?? $m['body'] ?? ''));
                if ($lastInbound !== '') break;
            }
        }

        $snippet = ($lastInbound !== '') ? self::getRelevantKnowledgeSnippet($pdo, $tenantId, $lastInbound) : '';
        $cust = $customerName ?: 'সম্মানিত গ্রাহক';
        $suggestions = [];
        if ($snippet !== '') $suggestions[] = ['title' => 'পলিসি তথ্য', 'text' => "জি {$cust}! " . strip_tags($snippet), 'type' => 'knowledge'];
        $suggestions[] = ['title' => 'ডেলিভারি চার্জ', 'text' => "জি {$cust}, ঢাকার ভেতরে চার্জ ৭০ টাকা, বাইরে ১৩০ টাকা। পণ্য হাতে পেয়ে দেখে মূল্য পরিশোধ করবেন।", 'type' => 'shipping'];
        $suggestions[] = ['title' => 'অর্ডার কনফার্ম', 'text' => "পণ্যটি কনফার্ম করতে আপনার নাম, মোবাইল নম্বর এবং সম্পূর্ণ ঠিকানা লিখে পাঠান।", 'type' => 'closing'];

        $summary = ($lastInbound !== '') 
            ? "গ্রাহকের সাম্প্রতিক জিজ্ঞাসা: \"" . mb_substr($lastInbound, 0, 45) . (mb_strlen($lastInbound) > 45 ? '...' : '') . "\""
            : "গ্রাহক অনুসন্ধানে আছেন।";

        return ['summary' => $summary, 'suggestions' => array_slice($suggestions, 0, 3), 'matched_snippet' => $snippet];
    }

    public static function getKnowledgeRules(PDO $pdo, int $tenantId): array {
        $rules = self::getRules($pdo, $tenantId, 'all');
        foreach ($rules as &$r) { $r['rule_title'] = $r['topic']; $r['rule_content'] = $r['content']; }
        return $rules;
    }

    public static function getUnansweredQuestions(PDO $pdo, int $tenantId): array {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `ai_unanswered_queries` WHERE `tenant_id` = ? ORDER BY `id` DESC LIMIT 50");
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
        $qStmt = $pdo->prepare("SELECT `query_text` FROM `ai_unanswered_queries` WHERE `id` = ? LIMIT 1");
        $qStmt->execute([$qId]);
        $qText = (string)($qStmt->fetchColumn() ?: "অজানা প্রশ্ন #{$qId}");
        return ['success' => true, 'rule_id' => self::teachAi($pdo, $tenantId, $qId, ['category' => $cat, 'topic' => mb_substr($qText, 0, 50), 'content' => $answer, 'keywords' => $qText])];
    }

    public static function generateCoPilotDraft(PDO $pdo, int $tenantId, int $convoId): array {
        $messages = ($convoId > 0 && class_exists('InboxService')) ? InboxService::getMessages($pdo, $tenantId, $convoId) : [];
        return self::generateCoPilotSuggestions($pdo, $tenantId, $messages);
    }

    public static function seedDemoKnowledge(PDO $pdo, int $tenantId): void {
        $pdo->beginTransaction();
        try {
            $demoRules = [
                ['shipping', 'ডেলিভারি চার্জ ও সময়', 'চার্জ, খরচ, ডেলিভারি, shipping, delivery', 'ঢাকার ভিতরে ৭০ টাকা এবং ঢাকার বাইরে ১৩০ টাকা। ঢাকার ভিতরে ২৪-৪৮ ঘণ্টা ও বাইরে ২-৩ কার্যদিবসের মধ্যে ডেলিভারি সম্পন্ন হয়।'],
                ['policy', '৭ দিনের রিটার্ন ও সাইজ এক্সচেঞ্জ', 'রিটার্ন, ফেরত, পরিবর্তন, সাইজ, এক্সচেঞ্জ', 'ডেলিভারিম্যানের সামনে চেক করে নিতে পারবেন। কোনো ত্রুটি বা সাইজ সমস্যা হলে তাৎক্ষণিক অথবা ৪৮ ঘণ্টার মধ্যে জানালে বিনামূল্যে পরিবর্তন করা হবে।'],
                ['policy', 'ক্যাশ অন ডেলিভারি (সিওডি)', 'ক্যাশ, অগ্রিম, এডভান্স, পেমেন্ট, বিকাশ', 'আমাদের শপে ১০০% ক্যাশ অন ডেলিভারি সুবিধা রয়েছে। কোনো অগ্রিম টাকা ছাড়াই অর্ডার করতে পারবেন এবং পণ্য দেখে মূল্য পরিশোধ করবেন।'],
                ['product_qa', 'পণ্যের কোয়ালিটি গ্যারান্টি', 'কোয়ালিটি, মান, কাপড়, কেমন, অরিজিনাল', 'আমাদের প্রতিটি পণ্য ১০০% অরিজিনাল এবং প্রিমিয়াম কোয়ালিটি নিশ্চিত করে নিজস্ব কালেকশন থেকে ডেলিভারি দেওয়া হয়।']
            ];
            $stmt = $pdo->prepare("INSERT INTO `ai_knowledge_rules` (`tenant_id`, `category`, `topic`, `keywords`, `content`, `source`) VALUES (?, ?, ?, ?, ?, 'preset')");
            foreach ($demoRules as $d) $stmt->execute([$tenantId, $d[0], $d[1], $d[2], $d[3]]);

            $demoQueries = [[$tenantId, 'চট্টগ্রামে আজকেই কি ইমার্জেন্সি ডেলিভারি দেওয়া সম্ভব?'], [$tenantId, 'পাইকারি বা হোলসেলে ৫০ পিস নিলে কত ডিসকাউন্ট দেবেন?']];
            $qStmt = $pdo->prepare("INSERT INTO `ai_unanswered_queries` (`tenant_id`, `query_text`) VALUES (?, ?)");
            foreach ($demoQueries as $q) $qStmt->execute($q);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); }
    }
}
