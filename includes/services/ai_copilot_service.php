<?php
declare(strict_types=1);

/**
 * AiCopilotService - Inbox AI Co-Pilot & Smart Reply Generator Engine
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Dual-Engine: Gemini + Heuristic Contextual Intelligence.
 * Generates 3 strategic Bengali response options & 1-click conversation summary.
 */

require_once __DIR__ . '/../../system/bootstrap.php';
require_once __DIR__ . '/facebook_ai_service.php';
require_once __DIR__ . '/ai_knowledge_service.php';

class AiCopilotService {
    public static function generateSmartReplies(PDO $pdo, int $tenantId, array $messages, array $catalog = []): array {
        if (empty($messages)) {
            return self::defaultFallbackReplies();
        }

        // Extract last customer message and conversation context
        $customerMsg = '';
        $historyLines = [];
        foreach (array_slice($messages, -6) as $m) {
            $sender = ($m['sender_type'] ?? '') === 'customer' ? 'Customer' : 'Agent';
            $body = trim((string)($m['message_text'] ?? ''));
            if ($body !== '') {
                $historyLines[] = "{$sender}: {$body}";
                if ($sender === 'Customer') {
                    $customerMsg = $body;
                }
            }
        }

        $historyText = implode("\n", $historyLines);
        $knowledge = AiKnowledgeService::getRelevantKnowledgeSnippet($pdo, $tenantId, $historyText);

        $prompt = "You are a top Bangladeshi e-commerce sales co-pilot. Analyze this customer conversation:\n\n"
                . "Conversation:\n{$historyText}\n\n"
                . (!empty($knowledge) ? "Shop Knowledge & Rules:\n{$knowledge}\n\n" : "")
                . "Generate 3 strategic Bengali response options in JSON format:\n"
                . "1. closing: Direct order finalization asking for name, phone, address.\n"
                . "2. incentive: Enticing offer, discount, or reassurance on fast delivery.\n"
                . "3. info: Courteous factual response answering customer query politely.\n"
                . "Return JSON: {\"closing\": \"...\", \"incentive\": \"...\", \"info\": \"...\"}";

        $system = "You are an elite Sales Co-pilot for Bangladeshi Messenger/WhatsApp inbox. Return pure JSON with 3 warm Bengali options.";
        $aiRes = FacebookAiService::callGemini($prompt, $system);

        if ($aiRes['ok'] && !empty($aiRes['text'])) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($aiRes['text']));
            $parsed = json_decode($clean, true);
            if (is_array($parsed) && !empty($parsed['closing'])) {
                return [
                    'ok' => true,
                    'engine' => 'gemini',
                    'replies' => [
                        [
                            'type' => 'closing',
                            'badge' => '🎯 ক্লোজিং ও অর্ডার',
                            'color' => 'emerald',
                            'text' => trim($parsed['closing'])
                        ],
                        [
                            'type' => 'incentive',
                            'badge' => '🎁 স্পেশাল অফার',
                            'color' => 'amber',
                            'text' => trim($parsed['incentive'] ?? $parsed['closing'])
                        ],
                        [
                            'type' => 'info',
                            'badge' => '💬 বিনয়ী তথ্য',
                            'color' => 'sky',
                            'text' => trim($parsed['info'] ?? $parsed['closing'])
                        ]
                    ]
                ];
            }
        }

        return self::deterministicReplies($customerMsg, $knowledge);
    }

    public static function summarizeConversation(PDO $pdo, int $tenantId, array $messages): array {
        if (empty($messages)) {
            return ['ok' => false, 'error' => 'কোনো মেসেজ পাওয়া যায়নি।'];
        }

        $historyLines = [];
        $fullText = "";
        foreach ($messages as $m) {
            $role = ($m['sender_type'] ?? '') === 'customer' ? 'গ্রাহক' : 'স্টাফ';
            $body = trim((string)($m['message_text'] ?? ''));
            if ($body !== '') {
                $historyLines[] = "{$role}: {$body}";
                $fullText .= " " . $body;
            }
        }

        $transcript = implode("\n", array_slice($historyLines, -15));

        $prompt = "Analyze this Bangladeshi e-commerce chat transcript and provide a brief executive summary in Bengali:\n\n"
                . "{$transcript}\n\n"
                . "Output JSON with keys:\n"
                . "- customer_intent: (e.g. দাম জানতে চেয়েছেন / অর্ডার করতে চান / সাইজ জানতে চান)\n"
                . "- product_interest: (e.g. নেভি পাঞ্জাবি L সাইজ)\n"
                . "- order_readiness: (e.g. উচ্চ - ফোন নম্বর দিয়েছেন / মাঝারি - দাম নিয়ে দ্বিধা / নিম্ন)\n"
                . "- key_takeaway: (১ লাইনের মূল সিদ্ধান্ত)\n"
                . "- next_action: (পরবর্তী করণীয় পদক্ষেপ)";

        $system = "You are an Executive E-Commerce CRM Analyst. Return strictly valid JSON in Bengali.";
        $aiRes = FacebookAiService::callGemini($prompt, $system);

        if ($aiRes['ok'] && !empty($aiRes['text'])) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($aiRes['text']));
            $parsed = json_decode($clean, true);
            if (is_array($parsed) && !empty($parsed['customer_intent'])) {
                return [
                    'ok' => true,
                    'engine' => 'gemini',
                    'summary' => $parsed
                ];
            }
        }

        // Deterministic Fallback Summary
        preg_match('/(?:01[3-9]\d{8})/', $fullText, $pm);
        $hasPhone = !empty($pm[0]);
        $hasPriceQ = (bool)preg_match('/(দাম|price|koto|কত|টাকা)/iu', $fullText);
        $hasSizeQ = (bool)preg_match('/(size|সাইজ|m|l|xl|xxl)/iu', $fullText);

        $intent = $hasPhone ? "অর্ডার সম্পন্ন করতে আগ্রহী" : ($hasPriceQ ? "দাম ও অফার যাচাই" : ($hasSizeQ ? "সাইজ ও স্টক সংক্রান্ত জিজ্ঞাসা" : "সাধারণ পণ্য তথ্য"));
        $readiness = $hasPhone ? "উচ্চ (ফোন নম্বর বিদ্যমান: {$pm[0]})" : ($hasPriceQ ? "মাঝারি (ইনবক্সে দাম জানানো প্রয়োজন)" : "নতুন জিজ্ঞাসা");

        return [
            'ok' => true,
            'engine' => 'heuristic',
            'summary' => [
                'customer_intent' => $intent,
                'product_interest' => 'ইনবক্স ক্যাটালগ আইটেম',
                'order_readiness' => $readiness,
                'key_takeaway' => $hasPhone ? 'গ্রাহক আগ্রহী, দ্রুত ফোন দিয়ে ঠিকানা নিশ্চিত করুন।' : 'গ্রাহককে পণ্যের মান ও ক্যাশ অন ডেলিভারি চেক সুবিধা বুঝিয়ে বলুন।',
                'next_action' => $hasPhone ? 'কল করে অর্ডার কনফার্ম করুন' : 'স্মার্ট রিপ্লাই পাঠিয়ে সেলস ক্লোজ করুন'
            ]
        ];
    }

    private static function deterministicReplies(string $msg, string $knowledge): array {
        $hasDelivery = (bool)preg_match('/(delivery|চার্জ|ভাড়া|ডেলিভারি)/iu', $msg);
        $hasPrice = (bool)preg_match('/(দাম|price|কত|koto)/iu', $msg);

        if ($hasDelivery) {
            $closing = "ঢাকার ভেতরে ডেলিভারি চার্জ মাত্র ৭০ টাকা এবং ঢাকার বাইরে ১৩০ টাকা। ক্যাশ অন ডেলিভারিতে চেক করে নিতে পারবেন। আপনার ঠিকানা ও ফোন নম্বর দিলে আজই পাঠিয়ে দেব!";
            $incentive = "আপু/ভাইয়া, একসাথে ২টি অর্ডার করলে কিন্তু ডেলিভারি চার্জে বিশেষ ছাড় পেয়ে যাবেন! আপনার কোন কালারটি পছন্দ হয়েছে?";
            $info = "জি, আমাদের সারাদেশে হোম ডেলিভারি সুবিধা রয়েছে। ডেলিভারি ম্যানের সামনে পণ্য খুলে দেখে নেওয়ার শতভাগ সুযোগ আছে।";
        } elseif ($hasPrice) {
            $closing = "পণ্যটির অফার মূল্য মাত্র ৳২,২৫০! স্টক দ্রুত শেষ হয়ে যাচ্ছে, আপনার অর্ডার কনফার্ম করতে নাম, মোবাইল নম্বর এবং সম্পূর্ণ ঠিকানাটি দিন।";
            $incentive = "আজকের স্পেশাল কম্বো অফারে নিলে আপনি ফ্রি হোম ডেলিভারি অথবা বিশেষ গিফট ভাউচার পাবেন! কোন সাইজটি লাগবে জানাবেন?";
            $info = "জি, এই প্রিমিয়াম কোয়ালিটির পণ্যটি ১০০% অরিজিনাল ফ্যাব্রিকে তৈরি। আপনি হাতে পেয়ে মান দেখে তারপর পেমেন্ট করতে পারবেন।";
        } else {
            $closing = "জি আপু/ভাইয়া, এটি স্টকে আছে! আপনার সাইজ ও ঠিকানা জানালে আমরা আজই বুকিং নিশ্চিত করে দেব।";
            $incentive = "আমাদের লিমিটেড টাইম অফার চলছে! এখনই অর্ডার কনফার্ম করলে দ্রুততম সময়ে হোম ডেলিভারি নিশ্চিত করব।";
            $info = "আপনার যেকোনো তথ্যের জন্য আমরা আছি। পণ্যটির সাইজ বা স্পেসিফিকেশন সম্পর্কে আর কিছু জানতে চান কি?";
        }

        return [
            'ok' => true,
            'engine' => 'heuristic',
            'replies' => [
                ['type' => 'closing', 'badge' => '🎯 ক্লোজিং ও অর্ডার', 'color' => 'emerald', 'text' => $closing],
                ['type' => 'incentive', 'badge' => '🎁 স্পেশাল অফার', 'color' => 'amber', 'text' => $incentive],
                ['type' => 'info', 'badge' => '💬 বিনয়ী তথ্য', 'color' => 'sky', 'text' => $info]
            ]
        ];
    }

    private static function defaultFallbackReplies(): array {
        return [
            'ok' => true,
            'engine' => 'default',
            'replies' => [
                ['type' => 'closing', 'badge' => '🎯 অর্ডার কনফার্ম', 'color' => 'emerald', 'text' => 'জি ধন্যবাদ! অর্ডারটি কনফার্ম করতে অনুগ্রহ করে আপনার নাম, মোবাইল নম্বর ও ঠিকানা দিন।'],
                ['type' => 'incentive', 'badge' => '🎁 স্পেশাল অফার', 'color' => 'amber', 'text' => 'আমাদের রানিং অফারে ক্যাশ অন ডেলিভারিতে চেক করে নেওয়ার সুবিধা পাচ্ছেন!'],
                ['type' => 'info', 'badge' => '💬 বিস্তারিত তথ্য', 'color' => 'sky', 'text' => 'জি আমরা আছি। আপনার পছন্দের প্রোডাক্ট ও সাইজটি সিলেক্ট করতে সাহায্য করছি।']
            ]
        ];
    }
}
