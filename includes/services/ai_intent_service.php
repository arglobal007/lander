<?php
declare(strict_types=1);

/**
 * AiIntentService - Semantic Intent Matching & Confidence Scoring Engine (Sector 2)
 * Strict Line Limit: < 190 lines (Global Rule 3).
 * Bengali UTF-8 Diacritics (\p{L}\p{M}), Token Density Weighting, Confidence Score (0-100%) & 3-Tier Routing.
 */

class AiIntentService {
    public const THRESHOLD_AUTO_REPLY = 80;
    public const THRESHOLD_COPILOT_DRAFT = 50;

    /**
     * Compute confidence score and routing decision against trained knowledge rules
     */
    public static function calculateConfidence(PDO $pdo, int $tenantId, string $queryText): array {
        require_once __DIR__ . '/ai_knowledge_service.php';
        AiKnowledgeService::ensureSchema($pdo);

        $cleanQuery = trim($queryText);
        if ($cleanQuery === '') {
            return [
                'confidence' => 0,
                'routing_action' => 'unanswered_queue',
                'best_rule' => null,
                'matched_keywords' => [],
                'snippet' => '',
                'reason' => 'খালি প্রশ্ন'
            ];
        }

        $rules = AiKnowledgeService::getRules($pdo, $tenantId, 'all');
        if (empty($rules)) {
            return [
                'confidence' => 0,
                'routing_action' => 'unanswered_queue',
                'best_rule' => null,
                'matched_keywords' => [],
                'snippet' => '',
                'reason' => 'কোনো নলেজ রুল নেই'
            ];
        }

        $queryTokens = self::tokenize($cleanQuery);
        $bestScore = 0;
        $bestRule = null;
        $bestMatchedKeywords = [];

        foreach ($rules as $rule) {
            $score = 0;
            $matchedKw = [];

            // 1. Exact & Partial Keyword Extraction (Comma-separated)
            $rawKws = array_filter(array_map('trim', explode(',', (string)($rule['keywords'] ?? ''))));
            $kwHits = 0;
            foreach ($rawKws as $kw) {
                if (mb_strlen($kw) >= 2 && mb_stripos($cleanQuery, $kw) !== false) {
                    $kwHits++;
                    $matchedKw[] = $kw;
                }
            }
            // Each matched keyword adds +35% (up to 70%)
            $score += min(70, $kwHits * 35);

            // 2. Topic Semantic Match (+20% per matched topic token)
            $topicTokens = self::tokenize((string)($rule['topic'] ?? ''));
            $topicHits = 0;
            foreach ($topicTokens as $tt) {
                if (mb_strlen($tt) >= 3 && mb_stripos($cleanQuery, $tt) !== false) {
                    $topicHits++;
                    if (!in_array($tt, $matchedKw, true)) {
                        $matchedKw[] = $tt;
                    }
                }
            }
            $score += min(30, $topicHits * 15);

            // 3. Exact Substring Boost (+20% if topic appears in query)
            if (mb_strlen((string)$rule['topic']) >= 4 && mb_stripos($cleanQuery, (string)$rule['topic']) !== false) {
                $score += 20;
            }

            // 4. Usage Frequency Quality Bonus (Popular validated rules get up to +10%)
            $usageCount = (int)($rule['usage_count'] ?? 0);
            if ($usageCount > 1) {
                $score += 5;
            }
            if ($usageCount > 5) {
                $score += 5;
            }

            $score = min(100, $score);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestRule = $rule;
                $bestMatchedKeywords = array_values(array_unique($matchedKw));
            }
        }

        // Determine 3-Tier Routing Decision
        $routingAction = 'unanswered_queue';
        $reason = 'কম কনফিডেন্স (<৫০%) — প্রশ্নটি অজানা কোয়েরি কিউতে পাঠানো হচ্ছে';

        if ($bestScore >= self::THRESHOLD_AUTO_REPLY) {
            $routingAction = 'auto_reply';
            $reason = 'উচ্চ কনফিডেন্স (≥৮০%) — স্বয়ংক্রিয় এআই উত্তর সক্রিয়';
        } elseif ($bestScore >= self::THRESHOLD_COPILOT_DRAFT) {
            $routingAction = 'copilot_draft';
            $reason = 'মাঝারি কনফিডেন্স (৫০-৭৯%) — মডারেটর কো-পাইলট ড্রাফট প্রস্তুত';
        }

        $snippet = $bestRule ? "- [{$bestRule['topic']}]: {$bestRule['content']}" : '';

        return [
            'confidence' => $bestScore,
            'routing_action' => $routingAction,
            'best_rule' => $bestRule,
            'matched_keywords' => $bestMatchedKeywords,
            'snippet' => $snippet,
            'reason' => $reason
        ];
    }

    /**
     * Complete evaluation with generated response & auto learning queue logging
     */
    public static function evaluateAndRespond(PDO $pdo, int $tenantId, string $queryText, string $customerName = ''): array {
        $analysis = self::calculateConfidence($pdo, $tenantId, $queryText);
        $cust = $customerName ?: 'সম্মানিত গ্রাহক';
        $reply = '';

        if ($analysis['routing_action'] === 'auto_reply' && $analysis['best_rule']) {
            $rule = $analysis['best_rule'];
            $reply = "জি {$cust}! " . $rule['content'];
            // Increment usage count
            $pdo->prepare("UPDATE `ai_knowledge_rules` SET `usage_count` = `usage_count` + 1 WHERE id = ?")
                ->execute([(int)$rule['id']]);
        } elseif ($analysis['routing_action'] === 'copilot_draft' && $analysis['best_rule']) {
            $rule = $analysis['best_rule'];
            $reply = "জি {$cust}, আমাদের পলিসি অনুযায়ী: " . $rule['content'] . " আপনি কি এখনই অর্ডারটি কনফার্ম করতে চান?";
        } else {
            // Low confidence: Log to self-learning queue without hallucinating
            require_once __DIR__ . '/ai_knowledge_service.php';
            AiKnowledgeService::logUnansweredQuery($pdo, $tenantId, null, $queryText);
            $reply = "জি {$cust}! আপনার প্রশ্নটি আমাদের টিম নোট করেছে। আমাদের একজন প্রতিনিধি দ্রুত আপনাকে বিস্তারিত জানাচ্ছেন।";
        }

        return [
            'ok' => true,
            'query' => $queryText,
            'confidence' => $analysis['confidence'],
            'routing_action' => $analysis['routing_action'],
            'best_rule' => $analysis['best_rule'],
            'matched_keywords' => $analysis['matched_keywords'],
            'knowledge_snippet' => $analysis['snippet'],
            'reason' => $analysis['reason'],
            'reply' => $reply
        ];
    }

    /**
     * Clean and split Bengali text into tokens preserving Unicode marks (\p{M})
     */
    public static function tokenize(string $text): array {
        $clean = preg_replace('/[^\p{L}\p{M}\p{N}\s]/u', ' ', $text);
        $words = preg_split('/\s+/u', (string)$clean, -1, PREG_SPLIT_NO_EMPTY);
        $filtered = [];
        foreach ($words as $w) {
            $w = trim($w);
            if (mb_strlen($w) >= 2) {
                $filtered[] = $w;
            }
        }
        return array_values(array_unique($filtered));
    }
}
