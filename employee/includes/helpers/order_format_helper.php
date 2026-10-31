<?php
declare(strict_types=1);

/**
 * Order Format Helper for Employee Dashboard
 * Parses products, colors, sizes, customer notes, and formats 1-click copy text.
 * Strictly 200-300 lines (Rule 3) & 100% Invariant Safe.
 *
 * @version 3.384.0
 */

require_once __DIR__ . '/order_ui_badge_helper.php';

if (!function_exists('employee_parse_order_meta')) {
    function employee_parse_order_meta(string $rawAddress, string $notes = ''): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawAddress));
        $cleanAddressLines = [];
        $size = '';
        $color = '';
        $extractedNote = trim($notes);
        $deliveryLabel = '';
        $capturingNote = false;
        $noteLines = [];

        foreach ($lines as $line) {
            $lineTrim = trim($line);
            if ($lineTrim === '') continue;
            if (preg_match('/^(?:প্রয়োজনীয় সাইজ|সাইজ|Size)\s*[-:：ঃ=]?\s*(.+)$/iu', $lineTrim, $m)) {
                $size = trim($m[1]);
                while (str_ends_with($size, ')') && substr_count($size, ')') > substr_count($size, '(')) $size = rtrim(substr($size, 0, -1));
                $capturingNote = false;
            } elseif (preg_match('/^(?:প্রয়োজনীয় কালার|পছন্দের কালার|কালার|রং|পছন্দের রং|Color|Colour)\s*[-:：ঃ=]?\s*(.+)$/iu', $lineTrim, $m)) {
                $color = trim($m[1]);
                $capturingNote = false;
            } elseif (preg_match('/^(?:গ্রাহকের নোট|এক্সট্রা নোট|ডেলিভারি নোট|নোট|বিশেষ দ্রষ্টব্য|মন্তব্য|Note|Special Note|Customer Note|Instructions)\s*[-:：ঃ=]?\s*(.+)$/iu', $lineTrim, $m)) {
                $capturingNote = true;
                $noteLines[] = trim($m[1]);
            } elseif (preg_match('/^(?:ঢাকার মধ্যে ডেলিভারি|ঢাকার বাইরে ডেলিভারি|ডেলিভারি চার্জ|ডেলিভারি অপশন|ফ্রি ডেলিভারি)/iu', $lineTrim)) {
                $deliveryLabel = $lineTrim;
                $capturingNote = false;
            } elseif (preg_match('/^(?:নাম|গ্রাহকের নাম|গ্রাহক|কাস্টমার নাম|কাস্টমার|Name)\s*[-:：ঃ=]/iu', $lineTrim)) {
                $capturingNote = false;
            } elseif (preg_match('/^(?:মোবাইল|ফোন|নাম্বার|Mobile|Phone|Contact)\s*[-:：ঃ=]/iu', $lineTrim)) {
                $capturingNote = false;
            } elseif ($capturingNote) {
                $noteLines[] = $lineTrim;
            } else {
                $cleanLine = preg_replace('/^(?:ঠিকানা|এড্রেস|সম্পূর্ণ ঠিকানা|ডেলিভারি ঠিকানা|Address)\s*[-:：ঃ=]?\s*/iu', '', $lineTrim);
                if ($cleanLine !== '') $cleanAddressLines[] = $cleanLine;
            }
        }

        if (!empty($noteLines)) {
            $combinedLines = implode(' ', $noteLines);
            if ($extractedNote === '') {
                $extractedNote = $combinedLines;
            } elseif (!str_contains($extractedNote, $combinedLines)) {
                $extractedNote .= ' | ' . $combinedLines;
            }
        }

        if ($size === '' && $notes !== '') {
            if (preg_match('/(?:প্রয়োজনীয় সাইজ|সাইজ|Size)\s*[:：ঃ=-]?\s*([^\r\n,]+)/iu', $notes, $nm)) {
                $size = trim($nm[1]);
                while (str_ends_with($size, ')') && substr_count($size, ')') > substr_count($size, '(')) $size = rtrim(substr($size, 0, -1));
            }
        }

        if ($color === '' && $notes !== '') {
            if (preg_match('/(?:প্রয়োজনীয় কালার|পছন্দের কালার|কালার|রং|পছন্দের রং|Color|Colour)\s*[:：ঃ=-]?\s*([^\r\n,]+)/iu', $notes, $cm)) {
                $color = trim($cm[1]);
            }
        }

        if ($color === '' && $size !== '') {
            if (preg_match('/(?:পিংক|Pink|ব্লু|Blue|সাদা|White|কালো|Black|লাল|Red|সবুজ|Green|হলুদ|Yellow|মেরুন|Maroon|কমলা|Orange|বেগুনী|Purple|নেভি|Navy|বিস্কুট|Biscuit|চকলেট|Chocolate|গ্রে|Grey|Gray)/iu', $size)) {
                $color = $size;
            }
        }

        if (preg_match('/^https?:\/\//i', $size)) $size = '';
        if (preg_match('/^https?:\/\//i', $color)) $color = '';

        $cleanAddr = implode(', ', $cleanAddressLines) ?: $rawAddress;
        $cleanAddr = preg_replace('/^(?:ঠিকানা|এড্রেস|সম্পূর্ণ ঠিকানা|ডেলিভারি ঠিকানা|Address)\s*[-:：ঃ=]?\s*/iu', '', $cleanAddr);
        $cleanAddr = preg_replace('/\b(?:ফ্রি\s*ডেলিভারি|ঢাকার\s*মধ্যে(?:\s*ডেলিভারি)?|ঢাকার\s*বাইরে(?:\s*ডেলিভারি)?|ডেলিভারি\s*চার্জ|ডেলিভারি\s*অপশন|কুরিয়ার\s*চার্জ|সারা\s*বাংলাদেশ|ক্যাশ\s*অন\s*ডেলিভারি|ফ্রি\s*শিপিং)[^\r\n,;]*/iu', '', $cleanAddr);
        $cleanAddr = preg_replace('/\b(?:ডেলিভারি\s*চার্জ|চার্জ|ফি)\s*[:：ঃ=-]?\s*৳?\s*[০-৯0-9]+/iu', '', $cleanAddr);
        $cleanAddr = preg_replace('/\(.*?(?:ফ্রি|ডেলিভারি|বাংলাদেশ|চার্জ).*?\)/iu', '', $cleanAddr);
        $cleanAddr = preg_replace('/([a-zA-Z\x{0980}-\x{09FF}0-9])\.+([a-zA-Z\x{0980}-\x{09FF}0-9])/u', '$1, $2', $cleanAddr);
        $cleanAddr = preg_replace('/\s*,\s*,+/', ', ', $cleanAddr);
        $cleanAddr = trim(preg_replace('/\s+/', ' ', $cleanAddr), " ,.;:-\t\n\r");

        $dist = '';
        $thana = '';
        $helperPath = dirname(__DIR__, 3) . '/includes/helpers/bd_locations_helper.php';
        if (file_exists($helperPath)) {
            require_once $helperPath;
            if (function_exists('resolve_bd_location')) {
                $loc = resolve_bd_location($cleanAddr);
                $dist = (string)($loc['district'] ?? '');
                $thana = (string)($loc['thana'] ?? '');
            }
        }

        return [
            'clean_address'  => $cleanAddr,
            'size'           => $size,
            'color'          => $color,
            'note'           => $extractedNote,
            'delivery_label' => $deliveryLabel,
            'district'       => $dist,
            'thana'          => $thana,
        ];
    }
}

if (!function_exists('employee_detect_variant')) {
    function employee_detect_variant(string $productName, string $detectedSize = '', string $detectedColor = ''): array
    {
        $color = trim($detectedColor);
        $size = trim($detectedSize);
        while (str_ends_with($size, ')') && substr_count($size, ')') > substr_count($size, '(')) $size = rtrim(substr($size, 0, -1));

        if ($color === '') {
            $patterns = [
                '/(?:NAVY\s*BLUE|নেভি\s*ব্লু)/i' => 'Navy Blue', '/(?:BISCUIT|বিস্কুট)/i' => 'Biscuit',
                '/(?:BLUE|নীল)/i' => 'Blue', '/(?:RED|লাল)/i' => 'Red', '/(?:GREEN|সবুজ)/i' => 'Green',
                '/(?:BLACK|কালো)/i' => 'Black', '/(?:WHITE|সাদা)/i' => 'White', '/(?:YELLOW|হলুদ)/i' => 'Yellow',
                '/(?:PINK|গোলাপি)/i' => 'Pink', '/(?:GREY|GRAY|গ্রে)/i' => 'Grey',
                '/(?:CHOCOLATE|চকলেট)/i' => 'Chocolate', '/(?:MAROON|মেরুন)/i' => 'Maroon',
                '/(?:ORANGE|কমলা)/i' => 'Orange', '/(?:PURPLE|বেগুনী)/i' => 'Purple',
            ];

            foreach ($patterns as $pattern => $label) {
                if (preg_match($pattern, $productName)) { $color = $label; break; }
            }
        }

        if ($size === '' && preg_match('/\b(XXL|XL|L|M|S|Free\s*Size|০-৬\s*মাস|৬-১২\s*মাস|১-২\s*বছর)\b/i', $productName, $sm)) {
            $size = strtoupper(trim($sm[1]));
        }

        $cleanName = preg_replace('/-\s*\d+\s*(?:TK|টাকা)?/i', '', $productName);
        $cleanName = trim((string)$cleanName, " -•,");

        return ['display_name' => $cleanName ?: $productName, 'color' => $color, 'size' => $size];
    }
}

if (!function_exists('employee_clean_customer_name')) {
    function employee_clean_customer_name(string $raw): string
    {
        $clean = preg_replace('/^(?:নাম|গ্রাহকের নাম|গ্রাহক|কাস্টমার নাম|কাস্টমার|Name|Customer)\s*[-:：ঃ=]?\s*/iu', '', trim($raw));
        $clean = preg_replace('/\s+/', ' ', (string)$clean);
        return trim($clean, " -•,:\t\n\r");
    }
}

if (!function_exists('employee_clean_phone')) {
    function employee_clean_phone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '88') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0' . $digits;
        }
        return $digits ?: $raw;
    }
}

if (!function_exists('employee_build_copy_text')) {
    function employee_build_copy_text(array $order, array $itemsTextList, array $meta): string
    {
        $customerName = employee_clean_customer_name((string)($order['customer_name'] ?? ''));
        $phone = employee_clean_phone((string)($order['customer_phone'] ?? ''));
        
        $address = trim((string)($meta['clean_address'] ?: ($order['shipping_address'] ?? '')));
        $address = preg_replace('/\b(?:নাম|গ্রাহক|Name|Customer)\s*[-:：ঃ=]\s*[^,\r\n]+(?:,\s*)?/iu', '', $address);
        $address = preg_replace('/\b(?:মোবাইল|ফোন|নাম্বার|Phone|Mobile)\s*[-:：ঃ=]\s*[^,\r\n]+(?:,\s*)?/iu', '', $address);
        $address = preg_replace('/^(?:ঠিকানা|এড্রেস|সম্পূর্ণ ঠিকানা|ডেলিভারি ঠিকানা|Address)\s*[-:：ঃ=]?\s*/iu', '', $address);
        $address = preg_replace('/,\s*(?:ঠিকানা|এড্রেস|Address)\s*[-:：ঃ=]?\s*/iu', ', ', $address);
        $address = preg_replace('/\s*\((?:ডেলিভারি চার্জ|ডেলিভারি অপশন|ঢাকার মধ্যে|ঢাকার বাইরে|ফ্রি ডেলিভারি)[^)]*\)/iu', '', $address);
        $address = preg_replace('/\s*(?:ডেলিভারি চার্জ|ডেলিভারি অপশন|ঢাকার মধ্যে|ঢাকার বাইরে|ফ্রি ডেলিভারি)[^\r\n,]*/iu', '', $address);
        $address = preg_replace('/\s*,\s*,+/', ',', $address);
        $address = trim($address, " ,\t\n\r");
        
        $city = trim((string)($order['city'] ?? ''));
        if ($city !== '' && !str_contains($address, $city)) $address .= ', ' . $city;

        $cleanedItems = [];
        foreach ($itemsTextList as $item) {
            $itemStr = trim((string)$item);
            if ($itemStr === '') continue;
            $itemStr = preg_replace('/(?:-\s*)?https?:\/\/[^\s\]\)\>]+/iu', '', $itemStr);
            $itemStr = preg_replace('/^[•\s\-\*🎁🛍️📦]+\s*/u', '', $itemStr);
            $itemStr = preg_replace('/\s+(?:-\s*)?\d{2,6}\s*(?:TK|টাকা)\s*(?=[(\[])/iu', ' ', $itemStr);
            $itemStr = preg_replace('/\s+(?:-\s*)?\d{2,6}\s*(?:TK|টাকা)\s*$/iu', '', $itemStr);
            $itemStr = preg_replace('/\s*-\s*\d{2,6}\s*(?:TK|টাকা)?\s*$/iu', '', $itemStr);
            $itemStr = preg_replace('/\s+/', ' ', $itemStr);
            $itemStr = trim($itemStr, " -•,");
            if ($itemStr !== '') $cleanedItems[] = $itemStr;
        }

        $sizeVal = trim((string)($meta['size'] ?? ''));
        if (preg_match('/^https?:\/\//i', $sizeVal)) $sizeVal = '';
        if ($sizeVal !== '') {
            $hasSizeInItems = false;
            foreach ($cleanedItems as $ci) {
                if (stripos($ci, 'সাইজ') !== false || stripos($ci, 'size') !== false) {
                    $hasSizeInItems = true; break;
                }
            }
            if (!$hasSizeInItems) {
                if (!empty($cleanedItems)) $cleanedItems[0] .= " [সাইজ: {$sizeVal}]";
                else $cleanedItems[] = "পণ্য [সাইজ: {$sizeVal}]";
            }
        }

        $colorVal = trim((string)($meta['color'] ?? ''));
        if (preg_match('/^https?:\/\//i', $colorVal)) $colorVal = '';
        if ($colorVal !== '') {
            $hasColorInItems = false;
            foreach ($cleanedItems as $ci) {
                if (stripos($ci, 'কালার') !== false || stripos($ci, 'color') !== false || stripos($ci, 'রং') !== false) {
                    $hasColorInItems = true; break;
                }
            }
            if (!$hasColorInItems) {
                if (!empty($cleanedItems)) $cleanedItems[0] .= " [কালার: {$colorVal}]";
                else $cleanedItems[] = "পণ্য [কালার: {$colorVal}]";
            }
        }

        $productsBlock = !empty($cleanedItems) ? implode("\n", $cleanedItems) : 'পণ্য';
        if ($sizeVal !== '' && stripos($productsBlock, $sizeVal) === false) {
            $productsBlock .= " [সাইজ: {$sizeVal}]";
        }
        if ($colorVal !== '' && stripos($productsBlock, $colorVal) === false) {
            $productsBlock .= " [কালার: {$colorVal}]";
        }
        $amount = number_format((float)($order['total_amount'] ?? 0), 0);
        $codLine = "COD: ৳{$amount}";

        $parts = [$customerName, $phone, $address, $productsBlock, $codLine];
        if (!empty($meta['note'])) {
            $noteText = trim((string)$meta['note']);
            $noteText = preg_replace('/(?:কর্মী|পেজ|স্টোর|Employee|Store|Landing Page)\s*:\s*[^|]+(?:\|\s*)?/iu', '', $noteText);
            $noteText = trim($noteText, " |-\t\n\r");
            if ($noteText !== '') {
                $parts[] = "নোট: {$noteText}";
            }
        }
        return implode("\n", array_filter($parts, static fn($v) => trim((string)$v) !== ''));
    }
}
