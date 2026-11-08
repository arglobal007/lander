<?php
declare(strict_types=1);

/**
 * Order Segmenter Service
 * Splits multi-order raw text pastes into individual single-order record blocks.
 * Modular Sub-Service for OrderParserService (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/order_nlp_tokenizer_service.php';

class OrderSegmenterService
{
    public static function isTailLine(string $line): bool
    {
        $t = trim($line);
        if ($t === '') return true;
        $en = preg_replace('/[,\s]+/', '', OrderNLPTokenizerService::toEnDigits($t)) ?? '';
        if (preg_match('/^(?:৳|tk|taka)?\d{2,7}(?:\/-|৳|tk|taka|ট(?![া-ৌ]))?$/iu', $en)) return true;
        if (preg_match('/(?:৳|\btk\b|টাকা|ট(?![া-ৌ])|\bcod\b|ক্যাশ\s*অন|ডেলিভারি\s*চার্জ|বিল|মূল্য|দাম|মুল্য|price|amount|cost)/iu', $t)) return true;
        if (preg_match('/^(?:\d{1,4}\s*(?:pis|pc|pcs|টি|টা|পিস|জোড়া|খানা|সেট|কেজি|kg)|mot\s*\d+|মোট\s*\d+)/iu', $t)) return true;
        if (preg_match('/(?:^|\s)(?:qty|quantity|পরিমাণ|সংখ্যা|কালার|color|সাইজ|size)\b/iu', $t)) return true;
        if (preg_match('/(?:^[smlx]+\s*size|^size\s*[smlx]+|\b[smlx]\s*size\b)/iu', $t)) return true;
        return false;
    }

    public static function splitPasteRecords(string $rawText): array
    {
        $norm = str_replace(["\r\n", "\r"], "\n", trim($rawText));
        if ($norm === '') return [];

        $chunks = preg_split('/^[ \t]*(?:(?:-{3,}|={3,}|\*{3,}|_{3,})|(?:\.[ \t]*){3,}|(?:·[ \t]*){3,})[ \t]*$/m', $norm) ?: [$norm];
        $records = [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') continue;

            $rawLines = array_values(array_filter(array_map('trim', explode("\n", $chunk)), static fn($l) => $l !== ''));
            if (empty($rawLines)) continue;

            $phoneIndices = [];
            foreach ($rawLines as $idx => $line) {
                if (count(OrderNLPTokenizerService::extractPhones($line)) > 0) $phoneIndices[] = $idx;
            }

            if (count($phoneIndices) <= 1) {
                if (empty($phoneIndices)) {
                    foreach (preg_split('/\n\s*\n+/', $chunk) ?: [$chunk] as $b) {
                        if (trim($b) !== '') $records[] = trim($b);
                    }
                } else {
                    $records[] = implode("\n", $rawLines);
                }
                continue;
            }

            // Multiple phone lines: trace back starts
            $starts = [0];
            for ($k = 1, $n = count($phoneIndices); $k < $n; $k++) {
                $pIdx = $phoneIndices[$k];
                $prevPIdx = $phoneIndices[$k - 1];
                if ($pIdx === $prevPIdx + 1) continue;
                $start = $pIdx;
                $limit = max($prevPIdx + 1, $pIdx - 4);

                for ($i = $pIdx - 1; $i >= $limit; $i--) {
                    $l = $rawLines[$i];
                    if (count(OrderNLPTokenizerService::extractPhones($l)) > 0 || self::isTailLine($l)) break;
                    $start = $i;
                    if (preg_match('/^(?:নাম|name|customer|গ্রাহক|কাস্টমার)\s*[:：=\s-]/iu', $l)) break;
                }
                if ($start > end($starts)) $starts[] = $start;
            }

            for ($s = 0, $sn = count($starts); $s < $sn; $s++) {
                $from = $starts[$s];
                $to = $starts[$s + 1] ?? count($rawLines);
                $slice = array_slice($rawLines, $from, $to - $from);
                $block = trim(implode("\n", $slice));
                if ($block !== '') $records[] = $block;
            }
        }

        return $records;
    }
}
