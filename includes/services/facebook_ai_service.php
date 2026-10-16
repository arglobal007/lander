<?php
/**
 * FacebookAiService - Autonomous Multi-Turn Conversational Sales & Order Intelligence Engine
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Dual-Engine: Google Gemini 1.5/2.0 + Deterministic Resilient NLP Fallback.
 * Features: Page Hero Product Isolation, VIP Employee Intelligence, Photo Handling.
 */

class FacebookAiService {
    private static function getApiKey(): ?string {
        if (!empty($_ENV['GEMINI_API_KEY'])) return $_ENV['GEMINI_API_KEY'];
        if (!empty(getenv('GEMINI_API_KEY'))) return getenv('GEMINI_API_KEY');
        return null;
    }

    public static function callGemini(string $prompt, string $systemInstruction = '', string $model = 'gemini-1.5-flash', float $temperature = 0.5): array {
        $apiKey = self::getApiKey();
        if (!$apiKey) return ['ok' => false, 'error' => 'GEMINI_API_KEY কনফিগার করা নেই।'];

        $model = trim($model) ?: 'gemini-1.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $payload = [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => $temperature, 'maxOutputTokens' => 1200]
        ];
        if (!empty($systemInstruction)) {
            $payload['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_TIMEOUT => 15
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$response) return ['ok' => false, 'error' => 'Gemini সংযোগ ব্যর্থ।'];
        $json = json_decode($response, true);
        if ($httpCode >= 400 || empty($json['candidates'][0]['content']['parts'][0]['text'])) {
            return ['ok' => false, 'error' => $json['error']['message'] ?? 'Gemini থেকে কোনো রেসপন্স পাওয়া যায়নি।'];
        }
        return ['ok' => true, 'text' => trim($json['candidates'][0]['content']['parts'][0]['text'])];
    }

    public static function processAgentTurn(array $params): array {
        $customerMsg = trim($params['customer_message'] ?? '');
        $pageName = trim($params['page_name'] ?? 'আমাদের শপ');
        $persona = trim($params['persona'] ?? 'বিনয়ী, বিশ্বস্ত ও দ্রুত সেলস কনভার্সনে দক্ষ বাংলাদেশি ই-কমার্স এক্সপার্ট');
        $inside = (int)($params['delivery_inside'] ?? 70);
        $outside = (int)($params['delivery_outside'] ?? 130);
        $kb = trim($params['knowledge_base'] ?? '');
        $catalog = $params['catalog'] ?? [];
        $model = trim($params['model'] ?? 'gemini-1.5-flash');
        $history = $params['chat_history'] ?? [];
        $heroIds = $params['hero_product_ids'] ?? [];
        $trainingMode = $params['training_mode'] ?? 'hybrid';
        $autoLearned = trim($params['auto_learned_knowledge'] ?? '');
        $salesPlaybook = trim($params['sales_playbook'] ?? '');
        $hasAttachment = !empty($params['has_attachment']);

        // Strict Page Isolation: Filter catalog to only hero products if bound
        if (!empty($heroIds) && is_array($heroIds) && !empty($catalog)) {
            $heroInts = array_map('intval', $heroIds);
            $filtered = array_filter($catalog, fn($p) => in_array((int)$p['id'], $heroInts));
            if (!empty($filtered)) $catalog = array_values($filtered);
        }

        $catalogLines = [];
        foreach (array_slice($catalog, 0, 10) as $p) {
            $catalogLines[] = "- {$p['product_name']} (মূল্য: ৳{$p['price']})";
        }
        $catalogText = !empty($catalogLines) ? implode("\n", $catalogLines) : "প্রিমিয়াম পণ্য";

        $historyText = "";
        foreach (array_slice($history, -6) as $m) {
            $role = (($m['direction'] ?? '') === 'inbound') ? "Customer" : "Agent";
            $historyText .= "{$role}: " . trim($m['body'] ?? '') . "\n";
        }
        $historyText .= $hasAttachment ? "Customer: [কাস্টমার একটি ছবি পাঠিয়েছেন] {$customerMsg}\n" : "Customer: {$customerMsg}\n";

        $trainingText = "";
        if ($trainingMode !== 'auto_learning' && !empty($kb)) $trainingText .= "ম্যানুয়াল নির্দেশিকা:\n{$kb}\n\n";
        if (!empty($salesPlaybook)) $trainingText .= "ভিআইপি ক্লোজিং প্লেবুক:\n{$salesPlaybook}\n\n";
        if ($trainingMode !== 'manual' && !empty($autoLearned)) $trainingText .= "কর্মীদের বাস্তব চ্যাট থেকে অর্জিত জ্ঞান:\n{$autoLearned}\n\n";
        if (file_exists(__DIR__ . '/ai_knowledge_service.php')) {
            require_once __DIR__ . '/ai_knowledge_service.php';
            try {
                $kPdo = baby_katha_db();
                $kRules = AiKnowledgeService::getKnowledgeList($kPdo, 1);
                $kText = "";
                foreach (array_slice($kRules, 0, 5) as $r) {
                    $kText .= "- প্রশ্ন: {$r['question']} ➔ উত্তর: {$r['answer']}\n";
                }
                if ($kText !== '') $trainingText .= "দোকানের অফিশিয়াল পলিসি ও সেলফ-লার্নিং নলেজ:\n{$kText}\n\n";
            } catch (Throwable $e) {}
        }

        $system = "You are a 10x FAANG-Grade Top VIP Sales Consultant for Facebook page '{$pageName}'.\n"
                . "Persona & Tone: {$persona}.\n"
                . "Policies: 100% Cash on Delivery (COD) nationwide. Customer inspects item before paying. Delivery charge: Inside Dhaka ৳{$inside}, Outside Dhaka ৳{$outside}. Delivery: 2-3 days.\n"
                . "Page-Bound Products (Catalog):\n{$catalogText}\n\n"
                . (!empty($trainingText) ? "TRAINING KNOWLEDGE BASE:\n{$trainingText}\n" : "")
                . "CORE VIP RULES:\n"
                . "1. Speak natural, warm, respectful Bengali ('আপু'/'ভাইয়া'). Address objections with elite reassurance.\n"
                . "2. PHOTO AWARENESS: If customer sent a photo, acknowledge the photo enthusiastically.\n"
                . "3. ONLY discuss products from this page's catalog. Never invent prices.\n"
                . "4. Order complete ONLY with: Name, 11-digit Bangladeshi Phone (013-019), and Delivery Address.\n"
                . "5. Return strict JSON with 'reply' (string) and 'order' (object: is_complete, name, phone, address, city, product_name, quantity, notes).";

        $prompt = "Chat Transcript:\n{$historyText}\n\nGenerate Bengali sales reply and order object in pure JSON.";
        $res = self::callGemini($prompt, $system, $model);

        if ($res['ok']) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($res['text']));
            $parsed = json_decode($clean, true);
            if (is_array($parsed) && !empty($parsed['reply'])) {
                $order = $parsed['order'] ?? [];
                if (!empty($order['phone'])) {
                    $order['phone'] = preg_replace('/[^\d]/', '', $order['phone']);
                    if (str_starts_with($order['phone'], '880')) $order['phone'] = substr($order['phone'], 2);
                }
                if (!empty($order['product_name']) && !empty($catalog)) {
                    foreach ($catalog as $item) {
                        if (stripos($item['product_name'], $order['product_name']) !== false || stripos($order['product_name'], $item['product_name']) !== false) {
                            $order['product_id'] = (int)$item['id'];
                            $order['price'] = (float)$item['price'];
                            $order['product_name'] = $item['product_name'];
                            break;
                        }
                    }
                }
                $isComplete = !empty($order['is_complete']) && !empty($order['phone']) && strlen($order['phone']) === 11 && !empty($order['address']);
                $order['is_complete'] = $isComplete;
                return ['ok' => true, 'reply' => $parsed['reply'], 'order' => $order, 'engine' => 'gemini'];
            }
        }
        require_once __DIR__ . '/facebook_ai_fallback_engine.php';
        return FacebookAiFallbackEngine::turn($customerMsg, $history, $pageName, $inside, $outside, $catalog, $hasAttachment);
    }


    public static function generatePostCopy(string $productTitle, string $price, string $offerDetails, string $lang = 'bn'): array {
        $prompt = "Create a viral Facebook sales post in {$lang} for {$productTitle} at ৳{$price}. Highlights: {$offerDetails}. Include emojis, COD reassurance, call-to-action.";
        $res = self::callGemini($prompt, "FAANG e-commerce copywriter for Bangladesh.");
        if ($res['ok']) return ['ok' => true, 'copy' => $res['text']];
        $fb = "🔥 স্পেশাল অফার! {$productTitle} পাচ্ছেন মাত্র ৳{$price} টাকায়!\n\n✅ ১০০% প্রিমিয়াম কোয়ালিটি\n✅ সারা দেশে ক্যাশ অন হোম ডেলিভারি\n👉 অর্ডার করতে ইনবক্সে নাম, নম্বর ও ঠিকানা পাঠান।";
        return ['ok' => true, 'copy' => $fb, 'fallback' => true];
    }

    public static function extractOrderDraft(string $chatHistory): array {
        preg_match('/(?:01[3-9]\d{8})/', $chatHistory, $pm);
        return ['ok' => true, 'draft' => ['name' => '', 'phone' => $pm[0] ?? '', 'address' => '', 'city' => 'ঢাকা', 'note' => ''], 'fallback' => true];
    }

    public static function generateChatReply(string $customerMessage, string $pageName = 'আমাদের পেজ', ?string $persona = null): array {
        $res = self::processAgentTurn(['customer_message' => $customerMessage, 'page_name' => $pageName, 'persona' => $persona]);
        return ['ok' => true, 'reply' => $res['reply']];
    }

    public static function nightAutopilot(string $customerMessage, string $pageName = 'আমাদের শপ'): string {
        return "ধন্যবাদ মেসেজ দেওয়ার জন্য! এই মুহূর্তে আমাদের টিম অফলাইনে রয়েছে। আপনার নাম, ফোন নম্বর ও ডেলিভারি ঠিকানা লিখে রাখুন, সকাল হতে হতেই আমরা আপনার অর্ডারটি কনফার্ম করব। ইনশাআল্লাহ!";
    }
}
