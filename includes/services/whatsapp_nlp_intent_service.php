<?php
declare(strict_types=1);

/**
 * WhatsAppNlpIntentService - Multi-Tenant WhatsApp NLP Intent & Dialect Classifier
 * Parses incoming Bengali regional dialects, romanized phrases, and interactive buttons
 * with confidence scoring and agent handover detection.
 *
 * Strict Line Limit: 100-140 lines (Global Rule 3).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class WhatsAppNlpIntentService
{
    /**
     * Classify customer input into deterministic intent with confidence score.
     */
    public static function classify(string $rawText, string $replyId = ''): array
    {
        $normId = strtolower(trim($replyId));
        $normText = mb_strtolower(trim($rawText));

        // 1. Direct Interactive Button ID Matching (100% confidence)
        if ($normId !== '') {
            if (in_array($normId, ['btn_confirm', 'btn_cart_order'], true)) {
                return ['intent' => 'confirm', 'confidence' => 1.0, 'matched_phrase' => $normId, 'is_button' => true];
            }
            if (in_array($normId, ['btn_cancel', 'btn_cart_cancel'], true)) {
                return ['intent' => 'cancel', 'confidence' => 1.0, 'matched_phrase' => $normId, 'is_button' => true];
            }
            if ($normId === 'btn_address_change') {
                return ['intent' => 'address_change', 'confidence' => 1.0, 'matched_phrase' => $normId, 'is_button' => true];
            }
            if (in_array($normId, ['btn_support', 'btn_agent_handover'], true)) {
                return ['intent' => 'support', 'confidence' => 1.0, 'matched_phrase' => $normId, 'is_button' => true];
            }
        }

        // 2. Human Agent Handover Intent (Explicit request for human staff)
        $supportKeywords = [
            'কথা বলতে চাই', 'মানুষের সাথে কথা বলব', 'কথা বলা যাবে', 'কথা বলা', 'কথা বলতে', 'কথা বলব',
            'কাস্টমার কেয়ার', 'কল দেন', 'ফোন দেন', 'এজেন্ট', 'প্রতিনিধি', 'মানুষ চাই', 'হেল্প', 'সহায়তা', 'সাহায্য',
            'help', 'support', 'agent', 'human', 'call me', 'phone den', 'customer care'
        ];
        foreach ($supportKeywords as $kw) {
            if (str_contains($normText, $kw) || $normText === $kw) {
                return ['intent' => 'support', 'confidence' => 0.95, 'matched_phrase' => $kw, 'is_button' => false];
            }
        }

        // 3. Cancellation Intent (Evaluated before confirmation to prevent negative phrases like 'পরে নিব' or 'নিব না' being misclassified)
        $cancelExact = '/^(3|৩|no|na|না|বাতিল|cancel|অর্ডার বাতিল|লাগবে না|প্রয়োজন নাই)$/iu';
        if (preg_match($cancelExact, $normText)) {
            return ['intent' => 'cancel', 'confidence' => 0.95, 'matched_phrase' => $normText, 'is_button' => false];
        }
        $cancelKeywords = [
            'বাতিল', 'লাগবে না', 'cancel', 'এখন দেন না', 'পরে নিব', 'পরে নেব', 'এখন নিব না', 'এখন নেব না',
            'বাতিল করেন', 'অর্ডার নিয়েন না', 'প্রয়োজন নাই', 'টাকা নাই', 'ভুল হয়েছে', 'ভুল অর্ডার', 'দরকার নাই',
            'আর নিব না', 'আর নেব না', 'lagbe na', 'pore nebo', 'pore nibo'
        ];
        foreach ($cancelKeywords as $kw) {
            if (str_contains($normText, $kw)) {
                return ['intent' => 'cancel', 'confidence' => 0.88, 'matched_phrase' => $kw, 'is_button' => false];
            }
        }

        // 4. Address Change Intent
        $addrExact = '/^(2|২|ঠিকানা|ঠিকানা পরিবর্তন|ঠিকানা বদল|address|change address)$/iu';
        if (preg_match($addrExact, $normText)) {
            return ['intent' => 'address_change', 'confidence' => 0.95, 'matched_phrase' => $normText, 'is_button' => false];
        }
        $addrKeywords = [
            'ঠিকানা পরিবর্তন', 'ঠিকানা বদল', 'নতুন ঠিকানা', 'ঠিকানা চেঞ্জ', 'ঠিকানা বদলান', 'ঠিকানা পাল্টাব',
            'অন্য ঠিকানায় দেন', 'লোকেশন চেঞ্জ', 'address change', 'notun thikana'
        ];
        foreach ($addrKeywords as $kw) {
            if (str_contains($normText, $kw)) {
                return ['intent' => 'address_change', 'confidence' => 0.88, 'matched_phrase' => $kw, 'is_button' => false];
            }
        }

        // 5. Confirmation Intent (Standard & Regional Bengali Dialects)
        $confirmExact = '/^(1|১|yes|yeah|ha|haa|হাঁ|হ্যাঁ|কনফার্ম|confirm|ঠিক আছে|ok|done|ok\s+done|all\s+ok|thik ache|thik ase|আইচ্ছা|পাঠান|দ্যান|নিব|নেব)$/iu';
        if (preg_match($confirmExact, $normText)) {
            return ['intent' => 'confirm', 'confidence' => 0.95, 'matched_phrase' => $normText, 'is_button' => false];
        }
        $confirmKeywords = [
            'কনফার্ম', 'confirm', 'ঠিক আছে', 'পাঠাই দেন', 'পাঠায়া দেন', 'ক্যাশ অন ডেলিভারি দেন',
            'অর্ডার নিব', 'আমি নিব', 'দিয়ে দেন', 'কনফার্ম করে দেন', 'মালটা পাঠান', 'পার্সেল পাঠান', 'আইচ্ছা', 'thik ase', 'pathay den',
            'ok done', 'all ok', 'সব ঠিক আছে'
        ];
        foreach ($confirmKeywords as $kw) {
            if (str_contains($normText, $kw)) {
                return ['intent' => 'confirm', 'confidence' => 0.88, 'matched_phrase' => $kw, 'is_button' => false];
            }
        }

        // 6. Product Inquiry & Shipping Question Intent
        if (preg_match('/(কবে.*(পাব|আসবে|পৌঁছাবে|ডেলিভারি)|(দাম|প্রাইস|price|খরচ).*(কত|কি)|(ডেলিভারি|কুরিয়ার|চার্জ).*(কত|ফ্রি)|কালার|সাইজ|রং|ডিটেইলস|details)/iu', $normText)) {
            return ['intent' => 'inquiry', 'confidence' => 0.88, 'matched_phrase' => 'inquiry_pattern', 'is_button' => false];
        }
        $inquiryKeywords = ['দাম কত', 'প্রাইস কত', 'price কত', 'কবে পাব', 'কবে আসবে', 'ডেলিভারি চার্জ কত', 'সাইজ কি', 'কালার কি', 'রং কি'];
        foreach ($inquiryKeywords as $kw) {
            if (str_contains($normText, $kw)) {
                return ['intent' => 'inquiry', 'confidence' => 0.85, 'matched_phrase' => $kw, 'is_button' => false];
            }
        }

        return ['intent' => 'unknown', 'confidence' => 0.0, 'matched_phrase' => '', 'is_button' => false];
    }
}
