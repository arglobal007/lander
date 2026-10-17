<?php
/**
 * FacebookAiLearnService - Self-Learning Engine from Real Employee Chats
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Analyzes employee closing dialogues, photo responses, and objections to train AI Agent.
 */

require_once __DIR__ . '/facebook_service.php';
require_once __DIR__ . '/facebook_ai_service.php';

class FacebookAiLearnService {
    public static function learnFromEmployeeChats(int $pageId, int $tenantId): array {
        $db = baby_katha_db();
        $page = FacebookService::getPage($pageId, $tenantId);
        if (!$page) {
            return ['ok' => false, 'error' => 'পেজ পাওয়া যায়নি।'];
        }

        // Fetch recent employee messages paired with preceding customer messages
        $stmt = $db->prepare("SELECT m.id, m.conversation_id, m.sender_type, m.direction, m.body, m.attachments, m.created_at
            FROM fb_messages m
            WHERE m.page_id = ? AND m.tenant_id = ? AND m.body IS NOT NULL AND m.body != ''
            ORDER BY m.id DESC LIMIT 120");
        $stmt->execute([$pageId, $tenantId]);
        $messages = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));

        // Group into conversational exchange pairs
        $dialogues = [];
        $lastCustomerMsg = '';
        $lastCustomerPhoto = false;

        foreach ($messages as $msg) {
            if ($msg['direction'] === 'inbound') {
                $lastCustomerMsg = trim($msg['body'] ?? '');
                $lastCustomerPhoto = !empty($msg['attachments']);
            } elseif ($msg['direction'] === 'outbound' && $msg['sender_type'] === 'agent' && !empty($lastCustomerMsg)) {
                $dialogues[] = [
                    'customer' => $lastCustomerMsg,
                    'customer_photo' => $lastCustomerPhoto,
                    'agent' => trim($msg['body']),
                    'time' => $msg['created_at']
                ];
                $lastCustomerMsg = '';
                $lastCustomerPhoto = false;
            }
        }

        $dialogueCount = count($dialogues);
        $transcriptText = "";
        foreach (array_slice($dialogues, -25) as $idx => $d) {
            $photoTag = !empty($d['customer_photo']) ? " [কাস্টমার একটি ছবি পাঠিয়েছেন]" : "";
            $transcriptText .= "প্রশ্ন " . ($idx + 1) . ": কাস্টমার{$photoTag}: \"{$d['customer']}\"\n"
                            . "উত্তর: কর্মী: \"{$d['agent']}\"\n\n";
        }

        $pageName = $page['name'];
        $distilledKnowledge = "";
        $engineUsed = "heuristic";

        if ($dialogueCount >= 2 && !empty($transcriptText)) {
            $prompt = "You are a FAANG-grade E-Commerce Sales Trainer. Analyze these {$dialogueCount} real Facebook Messenger chat exchanges between customers and top-performing Bangladeshi human sales employees for the page '{$pageName}':\n\n"
                    . $transcriptText . "\n\n"
                    . "Extract and synthesize a high-converting Bengali VIP Sales Playbook & Knowledge Base (around 150-250 words) with these 4 sections:\n"
                    . "১. সাধারণ প্রশ্নের সেরা উত্তর: কর্মীরা পণ্যের সাইজ, গুণাগুণ ও দাম কীভাবে সুন্দর করে উপস্থাপন করেন।\n"
                    . "২. আপত্তি মোকাবিলার কৌশল: দাম বেশি মনে করা বা ডেলিভারি নিয়ে দ্বিধাগ্রস্ত কাস্টমারদের কর্মীরা কীভাবে আশ্বস্ত করে সেল ক্লোজ করেন।\n"
                    . "৩. ছবি ও মিডিয়া হ্যান্ডলিং: কাস্টমার ছবি বা প্রবলেম শেয়ার করলে কর্মীরা কী টোনে উত্তর দেন।\n"
                    . "৪. সফল সেলস ক্লোজিং বাক্য: যে কথাগুলো বলে কর্মীরা নাম, ফোন ও ঠিকানা নিয়ে অর্ডার নিশ্চিত করেন।";

            $system = "You are an Elite Direct-Response Sales Coach for Bangladeshi e-commerce. Always respond in natural, persuasive, warm Bengali.";
            $aiRes = FacebookAiService::callGemini($prompt, $system);

            if ($aiRes['ok'] && !empty($aiRes['text'])) {
                $distilledKnowledge = trim($aiRes['text']);
                $engineUsed = "gemini";
            }
        }

        if (empty($distilledKnowledge)) {
            $distilledKnowledge = self::generateHeuristicPlaybook($pageName, $dialogues);
            $engineUsed = "heuristic";
        }

        // Persist distilled knowledge to database
        $up = $db->prepare("UPDATE fb_ai_settings 
            SET auto_learned_knowledge = ?, last_learned_at = NOW() 
            WHERE page_id = ? AND tenant_id = ?");
        $up->execute([$distilledKnowledge, $pageId, $tenantId]);

        return [
            'ok' => true,
            'knowledge' => $distilledKnowledge,
            'engine' => $engineUsed,
            'dialogues_analyzed' => $dialogueCount,
            'message' => "কর্মীদের সফল চ্যাট হিস্ট্রি বিশ্লেষণ করে এআই সফলভাবে VIP সেলস টেকনিক শিখে নিয়েছে!"
        ];
    }

    private static function generateHeuristicPlaybook(string $pageName, array $dialogues): string {
        $sampleReplies = [];
        foreach (array_slice($dialogues, -5) as $d) {
            if (!empty($d['agent'])) {
                $sampleReplies[] = "• কাস্টমারের প্রশ্নের উত্তরে সফল কর্মীর কথা: \"" . mb_substr($d['agent'], 0, 100) . "...\"";
            }
        }
        $samplesText = !empty($sampleReplies) ? implode("\n", $sampleReplies) : "• কাস্টমারকে শ্রদ্ধার সাথে 'আপু' বা 'ভাইয়া' সম্বোধন করে মিষ্টি টোনে কথা বলা।";

        return "🏆 {$pageName}-এর VIP সেলস প্লেবুক ও স্বয়ংক্রিয় লার্নিং সামারি:\n\n"
             . "১. গ্রাহক সন্তুষ্টি ও পরিচয়:\n"
             . "সর্বদা হাসিমুখে ও আন্তরিকতার সাথে গ্রাহককে স্বাগতম জানান। ক্যাশ অন ডেলিভারিতে চেক করে নেওয়ার সুবিধা দিয়ে আশ্বস্ত করুন।\n\n"
             . "২. কর্মীদের ব্যবহৃত সেরা উত্তরসমূহ:\n"
             . $samplesText . "\n\n"
             . "৩. আপত্তি দূরীকরণ ও ক্লোজিং:\n"
             . "কাস্টমার দাম বেশি বললে পণ্যের দীর্ঘস্থায়ী প্রিমিয়াম কোয়ালিটি ও মাল্টি-প্যাক সেভিংস অফার তুলে ধরুন। অর্ডার নিশ্চিত করতে সরাসরি ফোন নম্বর ও ডেলিভারি ঠিকানা চান।";
    }

    public static function getLearnedKnowledge(int $pageId, int $tenantId): array {
        $db = baby_katha_db();
        $st = $db->prepare("SELECT training_mode, hero_product_ids, auto_learned_knowledge, last_learned_at, sales_playbook, knowledge_base 
            FROM fb_ai_settings WHERE page_id = ? AND tenant_id = ? LIMIT 1");
        $st->execute([$pageId, $tenantId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['training_mode' => 'hybrid', 'auto_learned_knowledge' => '', 'last_learned_at' => null];

        $heroIds = !empty($row['hero_product_ids']) ? json_decode($row['hero_product_ids'], true) : [];
        if (!is_array($heroIds)) $heroIds = [];

        return [
            'training_mode' => $row['training_mode'] ?? 'hybrid',
            'hero_product_ids' => $heroIds,
            'auto_learned_knowledge' => $row['auto_learned_knowledge'] ?? '',
            'last_learned_at' => $row['last_learned_at'] ?? null,
            'sales_playbook' => $row['sales_playbook'] ?? '',
            'knowledge_base' => $row['knowledge_base'] ?? ''
        ];
    }
}
