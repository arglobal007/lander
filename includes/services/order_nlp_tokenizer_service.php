<?php
declare(strict_types=1);

/**
 * Order NLP Tokenizer Service
 * FAANG-Grade Natural Language Processing Engine for Bangladeshi E-Commerce Orders.
 * Disambiguates Customer Names from Addresses, extracts 11-digit mobile numbers,
 * parses BD Currency amounts, and enforces negative-keyword address filters.
 * Strictly < 250 lines (Rule 3).
 */

require_once __DIR__ . '/../helpers/bd_locations_helper.php';

if (!class_exists('OrderNLPTokenizerService')) {
    final class OrderNLPTokenizerService
    {
        private const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        private const EN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        /**
         * Convert all Bengali numerals to standard English digits.
         */
        public static function toEnDigits(string $text): string
        {
            return str_replace(self::BN_DIGITS, self::EN_DIGITS, $text);
        }

        /**
         * Extract and normalize all Bangladeshi mobile numbers (11 digits starting with 013-019).
         */
        public static function extractPhones(string $text): array
        {
            $en = self::toEnDigits($text);
            $found = [];
            if (preg_match_all('/(?:\+?880?|880?)?0?1[3-9](?:[\s-]?\d){8}/u', $en, $matches)) {
                foreach ($matches[0] as $raw) {
                    $digits = (string)preg_replace('/\D+/', '', $raw);
                    if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
                        $digits = substr($digits, 2);
                    } elseif (strlen($digits) === 10 && str_starts_with($digits, '1')) {
                        $digits = '0' . $digits;
                    }
                    if (preg_match('/^01[3-9]\d{8}$/', $digits) && !in_array($digits, $found, true)) {
                        $found[] = $digits;
                    }
                }
            }
            return $found;
        }

        /**
         * Detect if a line contains any location keywords, districts, thanas, or address anchors.
         */
        public static function containsAddressClues(string $line): bool
        {
            $lower = mb_strtolower($line, 'UTF-8');
            // Explicit address prefixes or structural keywords
            if (preg_match('/(?:ঠিকানা|address|addr|এড্রেস|গ্রাম|gram|village|মহল্লা|এলাকা|area|বাজার|bazar|মার্কেট|market|রোড|road|rd|বাসা|বাড়ি|house|holding|হোল্ডিং|ফ্ল্যাট|flat|ফ্লোর|floor|সেক্টর|sector|ব্লক|block|লেন|lane|থানা|upazila|উপজেলা|জেলা|district|পোস্ট|ডাকঘর|ইউনিয়ন|city|নগর|পাড়া|school|স্কুল|college|কলেজ|station|স্টেশন|mosque|মসজিদ|madrasa|মাদ্রাসা)/iu', $lower)) {
                return true;
            }

            // Check against 64 districts & known thanas from helper
            static $geoWords = null;
            if ($geoWords === null) {
                $geoWords = [];
                $map = bd_districts_map();
                foreach ($map as $dist => $kws) {
                    $geoWords[mb_strtolower($dist, 'UTF-8')] = true;
                    foreach ($kws as $kw) {
                        $geoWords[mb_strtolower((string)$kw, 'UTF-8')] = true;
                    }
                }
            }

            $tokens = preg_split('/[\s,;:•\-\/\(\)]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($tokens as $token) {
                if (isset($geoWords[$token]) && mb_strlen($token, 'UTF-8') >= 3) {
                    return true;
                }
            }

            return false;
        }

        /**
         * Evaluate if a given line is an ideal candidate for customer name.
         */
        public static function isNameCandidate(string $line): bool
        {
            $t = trim($line);
            if ($t === '' || mb_strlen($t, 'UTF-8') > 60) {
                return false;
            }

            // Must not contain any phone numbers or digits
            $en = self::toEnDigits($t);
            if (preg_match('/0?1[3-9]\d{8}/', $en) || preg_match('/\d/', $en)) {
                return false;
            }

            // Must not contain address, pricing, or product clues
            if (self::containsAddressClues($t)) {
                return false;
            }

            if (preg_match('/(?:টাকা|tk|৳|cod|দাম|মূল্য|পিস|কেজি|kg|size|সাইজ|কালার|color|পণ্য|product)/iu', $t)) {
                return false;
            }

            // Explicit name label match: "নাম মোঃ করিম", "Name: Shakil", "গ্রাহক রফিক"
            if (preg_match('/^(?:নাম|name|mname|customer|গ্রাহক|কাস্টমার|ক্রেতা|প্রাপক)\s*[:：ঃ=\s-]\s*(.+)$/iu', $t, $m)) {
                $candidate = trim($m[1]);
                return mb_strlen($candidate, 'UTF-8') >= 2 && !self::containsAddressClues($candidate);
            }

            // Unlabeled candidate word count (1 to 5 words max)
            $words = preg_split('/\s+/u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $wordCount = count($words);
            if ($wordCount === 1) {
                return preg_match('/^[A-Za-z\x{0980}-\x{09FF}]{3,25}$/u', $t) === 1;
            }
            return ($wordCount >= 2 && $wordCount <= 5);
        }

        /**
         * Sanitize and strip name labels.
         */
        public static function sanitizeName(string $raw): string
        {
            $clean = preg_replace('/^(?:নাম|name|mname|customer|customer\s*name|গ্রাহক|কাস্টমার|ক্রেতা|প্রাপক)\s*[:：ঃ=\s-]+/iu', '', trim($raw)) ?? $raw;
            $clean = preg_replace('/^(?:(?:free\s*size|xxxl|xxl|xl|xs|[sml]|৩এল|৬এক্সএল|এম|এল|এস|ডাবল\s*এক্সেল)(?:\s*[-:–—\/()]+\s*|\s+))+(?=[\x{0980}-\x{09FF}A-Za-z])/iu', '', $clean) ?? $clean;
            $clean = preg_replace('/(?:[-:–—\/() ]+(?:free\s*size|xxxl|xxl|xl|xs|[sml]|৩এল|৬এক্সএল|এম|এল|এস|ডাবল\s*এক্সেল)[()]*)+$/iu', '', $clean) ?? $clean;
            $clean = preg_replace('/^(?:মোঃ|মো\.|md\.?|mohammad|mohammed|mst\.?|মোছাঃ)\s+/iu', 'মোঃ ', $clean) ?? $clean;
            return trim((string)preg_replace('/^[\s*•–—#\-ঃ]+|[\s*•–—#\-ঃ]+$/u', '', $clean));
        }

        /**
         * Extract price or COD amount from unstructured text.
         */
        public static function extractAmount(string $text, string $primaryPhone = ''): ?float
        {
            $t = self::toEnDigits($text);
            if ($primaryPhone !== '') {
                $t = str_replace($primaryPhone, ' ', $t);
            }
            $t = (string)preg_replace('/(?:\+?880?|880?)?0?1[3-9]\d{8}/', ' ', $t);

            $patterns = [
                '/(\d[\d,]{1,7})\s*(?:tk|taka|bdt|৳|টাকা|টাকার)/iu',
                '/(?:cod|collection|মূল্য|দাম|মুল্য|amount|total|মোট|বিল|কালেকশন|নগদ|price)\s*[:：ঃ=-]?\s*(?:৳|tk\.?|bdt\.?)?\s*[,.\s-]*(\d[\d,]{1,7})/iu',
                '/(?:৳|tk\.?|bdt\.?)\s*[,.\s-]*(\d[\d,]{1,7})/iu',
                '/(\d[\d,]{1,7})\s*\/-/u',
            ];

            foreach ($patterns as $re) {
                if (preg_match($re, $t, $m)) {
                    $val = (float)str_replace(',', '', $m[1]);
                    if ($val >= 50 && $val <= 500000) {
                        return $val;
                    }
                }
            }

            foreach (explode("\n", $t) as $line) {
                if (preg_match('/^\s*(\d{3,6})\s*$/', trim($line), $m)) {
                    $val = (float)$m[1];
                    if ($val >= 100 && $val <= 500000) {
                        return $val;
                    }
                }
            }

            return null;
        }

        /**
         * Clean address line by removing label prefixes.
         */
        public static function cleanAddressLine(string $line): string
        {
            $clean = trim((string)preg_replace('/^[\s*•–—#\-]+/u', '', $line));
            $clean = (string)preg_replace('/^(?:ঠিকানা|address|addr|এড্রেস|ডেলিভারি\s*ঠিকানা)\s*[:：ঃ=\s-]+/iu', '', $clean);
            return trim((string)preg_replace('/^[\s,;:•|*\-]+|[\s,;:•|*\-]+$/u', '', $clean));
        }
    }
}
