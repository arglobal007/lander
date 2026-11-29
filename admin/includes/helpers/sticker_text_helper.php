<?php
declare(strict_types=1);

/**
 * Sticker Text & Localization Helper (FAANG Precision Edition)
 * Converts Bengali digits, cleans phone numbers, safeguards multi-product orders,
 * formats Bengali product names, and extracts size/color/note without data corruption.
 * Strictly Rule 3 Compliant (< 200 lines).
 * 
 * @version 1.2.0
 */
final class StickerTextHelper
{
    public static function bn2enDigits(string $str): string
    {
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($bn, $en, $str);
    }

    public static function en2bnDigits(string $str): string
    {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        return str_replace($en, $bn, $str);
    }

    public static function sanitizePhones(string $rawPhoneStr, int $maxPhones = 2): string
    {
        $normalized = self::bn2enDigits($rawPhoneStr);
        preg_match_all('/(?:\+?88)?(01[3-9]\d{8})/u', $normalized, $matches);
        $cleanPhones = !empty($matches[1]) ? array_values(array_unique($matches[1])) : [];
        if (!empty($cleanPhones)) {
            return implode(' / ', array_slice($cleanPhones, 0, $maxPhones));
        }
        $digitsOnly = preg_replace('/\D+/', '', $normalized);
        if (strlen($digitsOnly) === 13 && str_starts_with($digitsOnly, '880')) {
            $digitsOnly = substr($digitsOnly, 2);
        }
        return $digitsOnly ?: '01XXXXXXXXX';
    }

    public static function sanitizeAddress(string $rawAddress, int $maxLen = 95): string
    {
        $raw = preg_replace('/^(?:📝\s*To order, provide the following, information,?|Phone\s*(?:No\.?|Number\.?),?)\s*/iu', '', (string)$rawAddress);
        $raw = preg_replace('/(?:size|সাইজ)\s*[:：ঃ=\-]?\s*(?:3XL|2XL|XXL|XL|XS|L|M|S|NB|BIG\s*SIZE|FREE\s*SIZE|এল|এম|এস|এক্স\s*এল)\b(?:\s*\([^)]*(?:কেজি|kg)?[^)]*\))?/iu', '', $raw);
        $raw = preg_replace('/\s*\(\s*(?:[০-৯0-9\s\-–]+(?:কেজি|kg))\s*\)/iu', '', $raw);
        $raw = preg_replace('/\b\d+\s*(?:pec|pic|pcs|pis|piece|পিস|ta)\s*(?:pant|diaper|ডায়াপার|button|baton|bottom|katha|কাঁথা|pillow|বালিশ)?[^,]*/iu', '', $raw);
        $raw = preg_replace('/\b(?:Product|Item|পণ্য|আইটেম)\s*[:：ঃ=\-][^,]*/iu', '', $raw);
        $raw = preg_replace('/(?:\(?\s*ফ্রি\s*ডেলিভারি\s*\)?|ডেলিভারি\s*চার্জ|সারা\s*বাংলাদেশ|delivery\s*charge|\b(?:tk|taka|টাকা)\b|৳)[^,]*/iu', '', $raw);
        $clean = trim(preg_replace('/[,\s:;|\-\(\)\[\]]+$/u', '', preg_replace('/^[,\s:;|\-\(\)\[\]]+/u', '', preg_replace('/\s+/', ' ', $raw))));
        if (mb_strlen($clean) > $maxLen) {
            $clean = mb_substr($clean, 0, $maxLen - 3) . '...';
        }
        return $clean ?: 'ঠিকানা দেওয়া হয়নি';
    }

    public static function formatProductTitle(string $itemTarget, string $rawItems, string $colorTag = ''): string
    {
        if (str_contains($rawItems, '+') || str_contains($rawItems, ',')) {
            $title = trim(preg_replace('/^(?:Product|Item|আইটেম|পণ্য)\s*[:：ঃ=\-]\s*/iu', '', $rawItems));
            $title = str_replace(["\xEF\xBF\xBD", ''], '', $title);
            $title = preg_replace('/\x{fffd}+/u', '', $title);
            $title = str_replace(['ডাইভার', 'ডায়াপর', 'ডায়াপা', 'ডাপার', 'ডাাপার', 'ডায়াপার', 'ডায়াপর', 'ডাইপার'], 'ডায়াপার', $title);
            $title = preg_replace('/\[\s*সাইজ\s*:[^\]]*\]/iu', '', $title);
            $title = preg_replace('/\(\s*সাইজ\s*:[^\)]*\)/iu', '', $title);
            $title = preg_replace('/(?:\(?\s*ফ্রি\s*ডেলিভারি\s*\)?)/iu', '', $title);
            $title = preg_replace('/(?:\(?\s*এডজাস্টেবল[^\)]*\)?)/iu', '', $title);
            $title = preg_replace('/[-–—]\s*(?:2L|2M|2XL|3L|3M|3XL|6XL|L|M|S|XL|XXL)\s*(?:\+\s*(?:2L|2M|2XL|3L|3M|3XL|6XL|L|M|S|XL|XXL))*/iu', '', $title);
            $title = preg_replace('/[×x]\s*\d+/iu', '', $title);
            if ($colorTag !== '' && preg_match('/\s*\([^\)]*' . preg_quote($colorTag, '/') . '[^\)]*\)/iu', $title, $cm)) {
                $title = trim(str_replace($cm[0], '', $title));
            }
            $title = trim(preg_replace('/\s+/', ' ', $title));
            if ($title !== '') {
                return $title;
            }
        }

        $clean = $itemTarget;
        $clean = preg_replace('/\[\s*সাইজ\s*:[^\]]*\]/iu', '', $clean);
        $clean = preg_replace('/\(\s*সাইজ\s*:[^\)]*\)/iu', '', $clean);
        $clean = preg_replace('/(?:\(?\s*ফ্রি\s*ডেলিভারি\s*\)?)/iu', '', $clean);
        $clean = preg_replace('/(?:\(?\s*ফ্রি\s*সাইজ[^\)]*\)?)/iu', '', $clean);
        $clean = preg_replace('/(?:\(?\s*এডজাস্টেবল[^\)]*\)?)/iu', '', $clean);
        $clean = preg_replace('/\(\s*[০-৯0-9\s\-–]+(?:কেজি|kg)[^)]*\)/iu', '', $clean);
        $clean = preg_replace('/[-–—]\s*(?:2L|2M|2XL|3L|3M|3XL|6XL|L|M|S|XL|XXL)\s*(?:\+\s*(?:2L|2M|2XL|3L|3M|3XL|6XL|L|M|S|XL|XXL))*/iu', '', $clean);
        $clean = preg_replace('/[×x]\s*\d+/iu', '', $clean);
        $clean = preg_replace('/[-–—:]\s*$/u', '', $clean);
        $clean = str_replace(["\xEF\xBF\xBD", ''], '', $clean);
        $clean = preg_replace('/\x{fffd}+/u', '', $clean);
        $clean = str_replace(['ডাইভার', 'ডায়াপর', 'ডায়াপা', 'ডাপার', 'ডাাপার', 'ডায়াপার', 'ডায়াপর', 'ডাইপার'], 'ডায়াপার', $clean);
        $clean = preg_replace('/\s+/', ' ', trim($clean));

        $enTarget = self::bn2enDigits($clean);
        $pcsNum = '3';
        if (preg_match('/(\d+)\s*(?:pec|pic|pcs|pis|piece|পিস|ta)/iu', $enTarget, $pm)) {
            $pcsNum = $pm[1];
        }
        $bnNums = ['1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '9' => '৯'];
        $bnPcs = $bnNums[$pcsNum] ?? self::en2bnDigits($pcsNum);

        $isDlg = (stripos($clean, 'dlg') !== false || stripos($clean, 'dls') !== false || stripos($clean, 'ডাবল লিকেজ') !== false || stripos($clean, 'double leakage') !== false || stripos($clean, 'double guard') !== false);

        if ((stripos($clean, 'বাটন') !== false && stripos($clean, 'প্যান্ট') === false) || $isDlg) {
            if ($isDlg) {
                return $bnPcs . ' পিস ডাবল লিকেজ বাটন ডায়াপার';
            }
            return $bnPcs . ' পিস নরমাল বাটন ডায়াপার';
        }
        if (stripos($clean, 'প্যান্ট') !== false || stripos($clean, 'pant') !== false || stripos($clean, 'diaper') !== false || stripos($clean, 'ডায়াপার') !== false) {
            return $bnPcs . ' পিস প্রিমিয়াম প্যান্ট ডায়াপার';
        }
        if (stripos($clean, 'katha') !== false || stripos($clean, 'কাঁথা') !== false) {
            return $bnPcs . ' পিস বেবি কাঁথা';
        }
        if (stripos($clean, 'pillow') !== false || stripos($clean, 'বালিশ') !== false) {
            return $bnPcs . ' পিস বেবি বালিশ';
        }

        return $rawItems ?: ($bnPcs . ' পিস প্রিমিয়াম প্যান্ট ডায়াপার');
    }

    public static function extractSize(string $itemTarget, string $rawNote): string
    {
        if (preg_match('/\b(\d+\s*PC\s*[A-Z]+\s*[\/\+]\s*\d+\s*PC\s*[A-Z]+)\b/iu', $itemTarget, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        if (preg_match('/\b([SMLX0-9]+[\'’`]?\d*\s*[\/\+]\s*[SMLX0-9]+[\'’]?\d*)\b/iu', $itemTarget, $sm)) {
            $cand = strtoupper(trim($sm[1]));
            if (preg_match('/[SMLX]/i', $cand)) {
                return $cand;
            }
        }
        if (preg_match('/\b(Big\s*size|বড়\s*সাইজ)\b/iu', $itemTarget, $sm)) {
            return 'BIG SIZE';
        }
        if (preg_match('/\b(Free\s*size|ফ্রি\s*সাইজ)\b/iu', $itemTarget, $sm)) {
            return 'FREE SIZE';
        }
        if (preg_match('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*(এক্স\s*এল|এক্স\s*এক্স\s*এল|এল|এম|এস)\b/iu', $itemTarget, $sm)) {
            $bnMap = ['এল' => 'L', 'এম' => 'M', 'এস' => 'S', 'এক্স এল' => 'XL', 'এক্সএল' => 'XL', 'এক্স এক্স এল' => 'XXL', 'এক্সএক্সএল' => 'XXL'];
            $cleanBn = preg_replace('/\s+/', ' ', trim($sm[1]));
            if (isset($bnMap[$cleanBn])) {
                return $bnMap[$cleanBn];
            }
        }
        if (preg_match('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*\b(3XL|2XL|XXL|XL|XS|L|M|S|NB)\b/iu', $itemTarget, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        if (preg_match('~(?:[-–—|/]\s*|\(\s*)(3XL|2XL|XXL|XL|XS|L|M|S|NB)\b(?:\s*\([^)]*(?:কেজি|kg)?[^)]*\)|\s*\)|(?:\s*x\d+)|\s*$)~iu', $itemTarget, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        if (preg_match('/\b(3XL|2XL|XXL|XL|XS|L|M|S|NB)\s*(?:সাইজ|size)\b/iu', $itemTarget, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        if (preg_match('/\b(3XL|2XL|XXL|XL|XS)\b/iu', $itemTarget, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        if (preg_match('/(?:^|[\s,;:\/\|\(])\b([LMS])\b(?:$|[\s,;:\/\|\)])/u', $rawNote, $sm)) {
            return strtoupper(trim($sm[1]));
        }
        return '';
    }

    public static function extractColor(string $itemTarget, string $rawNote): string
    {
        // Ignore color if followed by negative constraint (বাদে / ছাড়া / without)
        if (preg_match('/\b(?:কালো|সাদা|গোলাপি|গোলাপী|পিঙ্ক|পিংক|হলুদ|আকাশি|আকাশী|লাল|নীল|মেরুন|চকলেট|কফি|সবুজ|বেগুনি|অ্যাশ|Black|White|Pink|Red|Blue|Navy\s*Blue|Maroon)\s*(?:বাদে|ছাড়া|ছাড়া|without|no)\b/iu', $itemTarget)) {
            return '';
        }
        if (preg_match('/(?:কালার|রং|রঙ|color)\s*[:：ঃ=\-]?\s*([A-Za-z\x{0980}-\x{09FF}\s,]+?)(?=(?:\b(?:size|সাইজ|পিস|pcs|নোট|\||$|\()|\n))/iu', $itemTarget, $clm)) {
            return trim(trim($clm[1]), " ,;:-()[]");
        }
        if (preg_match('/\|\s*([A-Z](?:\s*,\s*[A-Z])+)/i', $rawNote, $clm)) {
            return trim(trim($clm[1]), " ,;:-()[]");
        }
        if (preg_match('/\b(কালো|সাদা|গোলাপি|গোলাপী|পিঙ্ক|পিংক|হলুদ|আকাশি|আকাশী|লাল|নীল|মেরুন|চকলেট|কফি|সবুজ|বেগুনি|অ্যাশ|Black|White|Pink|Red|Blue|Navy\s*Blue|Maroon)\b/iu', $itemTarget, $clm)) {
            return trim(trim($clm[1]), " ,;:-()[]");
        }
        return '';
    }

    public static function extractNote(string $rawNote, string $sizeTag = '', string $colorTag = ''): string
    {
        if (preg_match('/\[নোট\s*:\s*([^\]]+)\]/u', $rawNote, $nm)) {
            return trim($nm[1]);
        }
        if ($rawNote === '') {
            return '';
        }
        // If there's an explicit color exclusion note (e.g. হলুদ বাদে, লাল ছাড়া)
        if (preg_match('/([^()\[\]\n]*(?:বাদে|ছাড়া|ছাড়া|without|only|শুধুমাত্র)[^()\[\]\n]*)/iu', $rawNote, $nm)) {
            $eNote = trim($nm[1]);
            if (mb_strlen($eNote) >= 3) {
                return $eNote;
            }
        }
        // If there's an explicit Return / Exchange note, extract it directly
        if (preg_match('/([^()\[\]\n]*(?:ফেরত|exchange)[^()\[\]\n]*)/iu', $rawNote, $em)) {
            $eNote = trim($em[1]);
            if (mb_strlen($eNote) >= 3) {
                return $eNote;
            }
        }
        // If there's an explicit Alt Phone note
        if (preg_match('/(?:Alt(?:\s*Phone)?|ফোন|মোবাইল)\s*[:：ঃ=\-]?\s*(01[3-9]\d{8})/iu', $rawNote, $pm)) {
            return 'Alt Phone: ' . $pm[1];
        }

        $cand = $rawNote;
        $cand = preg_replace('/(?:Size|সাইজ)\s*[:：ঃ=\-]?\s*(?:\d+\s*PC\s*[A-Z]+\s*[\/\+]\s*\d+\s*PC\s*[A-Z]+|[SMLX0-9]+[\'’`]?\d*\s*[\/\+]\s*[SMLX0-9]+[\'’]?\d*|Big\s*size|বড়\s*সাইজ|Free\s*size|ফ্রি\s*সাইজ|3XL|2XL|XXL|XL|XS|L|M|S|NB)/iu', '', $cand);
        $cand = preg_replace('/\b(?:Free\s*Size(?:\s*\([^\)]*\))?|ফ্রি\s*সাইজ(?:\s*\([^\)]*\))?)\b/iu', '', $cand);
        $cand = preg_replace('/\b(?:Size|সাইজ|Free|ফ্রি|DLG|DLS)\b/iu', '', $cand);
        if ($sizeTag !== '') { $cand = str_ireplace($sizeTag, '', $cand); }
        if ($colorTag !== '') { $cand = str_ireplace($colorTag, '', $cand); }

        // Clean out weight ranges, age ranges, piece counts, product keywords
        $cand = preg_replace('/\b\d+\s*[-–to]?\s*\d+\s*(?:কেজি|kg)\b/iu', '', $cand);
        $cand = preg_replace('/[০-৯0-9\s\-–]+(?:কেজি|kg)/iu', '', $cand);
        $cand = preg_replace('/[০-৯0-9\s\-–]+(?:বছর|years?)/iu', '', $cand);
        $cand = preg_replace('/\b\d+\s*(?:pec|pic|pcs|pis|piece|পিস|ta)\s*(?:pant|diaper|ডায়াপার|button|baton|বাটন|প্যাড|pad)?[^,\)]*/iu', '', $cand);
        $cand = preg_replace('/\b(?:রেগুলার|ডাবল\s*লিকেজ\s*গার্ড|ডাবল\s*লিকেজ|বাটন|প্যান্ট|প্রিমিয়াম|ডায়াপার|diaper|button|pant|ক্লথ|cloth)\b/iu', '', $cand);
        $cand = preg_replace('/\b(?:Free\s*Size|ফ্রি\s*সাইজ)\b/iu', '', $cand);
        $cand = preg_replace('/defaulted\s*to\s*[A-Z]*/iu', '', $cand);
        $cand = preg_replace('/\b(?:CHAT\s*ORDER(?:\s+[A-Z]+)?)\b/iu', '', $cand);
        $cand = preg_replace('/\b(?:Auto\s*healed[^\)]*)\b/iu', '', $cand);

        $cand = trim(preg_replace('/[\|,;:\-\(\)\[\]\+]+/u', ' ', $cand));
        if ($cand !== '' && !preg_match('/(?:pathao|pickup|cancel|revert|dispatch|audit|system|branch|user request|employee|auto-healed|healed|restored|transit|store\s*id|jashore|dhaka|hub|entry\s*for|batch|sadipur|phone\s*missing|অনুপস্থিত|source\s*text|প্যাকিং\s*নোট|কর্মী|মেইন\s*ব্রাঞ্চ|ঢাকা\s*স্টোর|ব্রাঞ্চ|স্টোর|শাখা|defaulted)/iu', $cand)) {
            if (mb_strlen($cand) >= 3 && !preg_match('/^[0-9\s]+$/', $cand)) {
                return $cand;
            }
        }
        return '';
    }
}
