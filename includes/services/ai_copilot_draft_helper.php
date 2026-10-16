<?php
declare(strict_types=1);

/**
 * AI CoPilot Draft & Suggestion Helper
 * Modular component extracted from includes/services/ai_knowledge_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class AiCopilotDraftHelper
{
    public static function generateCoPilotSuggestions(PDO $pdo, int $tenantId, array $messages, string $customerName = ''): array
    {
        $recent = array_slice($messages, -5);
        $lastInbound = '';
        foreach (array_reverse($recent) as $m) {
            if (($m['sender_type'] ?? '') === 'customer' || ($m['direction'] ?? '') === 'inbound') {
                $lastInbound = trim((string)($m['message_text'] ?? $m['body'] ?? ''));
                if ($lastInbound !== '') break;
            }
        }

        $snippet = ($lastInbound !== '') ? AiKnowledgeService::getRelevantKnowledgeSnippet($pdo, $tenantId, $lastInbound) : '';
        $cust = $customerName ?: 'সম্মানিত গ্রাহক';
        $suggestions = [];
        if ($snippet !== '') {
            $suggestions[] = ['title' => 'পলিসি তথ্য', 'text' => "জি {$cust}! " . strip_tags($snippet), 'type' => 'knowledge'];
        }
        $suggestions[] = ['title' => 'ডেলিভারি চার্জ', 'text' => "জি {$cust}, ঢাকার ভেতরে চার্জ ৭০ টাকা, বাইরে ১৩০ টাকা। পণ্য হাতে পেয়ে দেখে মূল্য পরিশোধ করবেন।", 'type' => 'shipping'];
        $suggestions[] = ['title' => 'অর্ডার কনফার্ম', 'text' => "পণ্যটি কনফার্ম করতে আপনার নাম, মোবাইল নম্বর এবং সম্পূর্ণ ঠিকানা লিখে পাঠান।", 'type' => 'closing'];
        $summary = ($lastInbound !== '') ? 'গ্রাহকের সাম্প্রতিক জিজ্ঞাসা: "' . mb_substr($lastInbound, 0, 45) . (mb_strlen($lastInbound) > 45 ? '...' : '') . '"' : 'গ্রাহক অনুসন্ধানে আছেন।';
        return ['summary' => $summary, 'suggestions' => array_slice($suggestions, 0, 3), 'matched_snippet' => $snippet];
    }

    public static function generateCoPilotDraft(PDO $pdo, int $tenantId, int $convoId): array
    {
        $messages = ($convoId > 0 && class_exists('InboxService')) ? InboxService::getMessages($pdo, $tenantId, $convoId) : [];
        return self::generateCoPilotSuggestions($pdo, $tenantId, $messages);
    }

    public static function testQuestion(PDO $pdo, int $tenantId, string $question): array
    {
        $snippet = AiKnowledgeService::getRelevantKnowledgeSnippet($pdo, $tenantId, $question);
        $prompt = "Customer: {$question}
" . ($snippet !== '' ? "Shop Rules:
{$snippet}
" : "") . "Provide a warm, polite Bengali e-commerce reply answering accurately:";
        if (class_exists('FacebookAiService') && method_exists('FacebookAiService', 'callGemini')) {
            $res = FacebookAiService::callGemini($prompt, "You are a professional Bengali e-commerce sales consultant.");
            if ($res['ok']) return ['ok' => true, 'knowledge_snippet' => $snippet, 'reply' => $res['text']];
        }
        $fallback = $snippet !== '' 
            ? "জি ভাইয়া/আপু! আমাদের অফিশিয়াল পলিসি অনুযায়ী: " . strip_tags($snippet) . " বিস্তারিত জানতে জানাতে পারেন।"
            : "জি ভাইয়া/আপু, আপনার প্রশ্নটি পেয়েছি। বিস্তারিত জানতে আমাদের ইনবক্সে জানান, আমরা দ্রুত সাহায্য করছি।";
        return ['ok' => true, 'knowledge_snippet' => $snippet, 'reply' => $fallback];
    }

    public static function teachAnswer(PDO $pdo, int $tenantId, int $qId, string $answer, string $cat = 'general'): array
    {
        $qStmt = $pdo->prepare("SELECT `query_text` FROM `ai_unanswered_queries` WHERE `id` = ? LIMIT 1");
        $qStmt->execute([$qId]);
        $qText = (string)($qStmt->fetchColumn() ?: "অজানা প্রশ্ন #{$qId}");
        return ['success' => true, 'rule_id' => AiKnowledgeService::teachAi($pdo, $tenantId, $qId, ['category' => $cat, 'topic' => mb_substr($qText, 0, 50), 'content' => $answer, 'keywords' => $qText])];
    }
}
