<?php
declare(strict_types=1);

/**
 * Enterprise Order Search Sanitizer & Phone Normalizer
 * FAANG Modular Architecture (< 120 lines)
 * 
 * Cleans user search input:
 * - Strips leading '#', 'Order:', 'Invoice:', 'অর্ডার #', 'বিল #'
 * - Normalizes Bengali/fullwidth numbers (০-৯) to ASCII (0-9)
 * - Normalizes Bangladeshi phone numbers (+880 1325-178712 -> 01325178712)
 * - Extracts numeric order IDs (AR-1006596 -> 1006596)
 *
 * @package Khajurabazar
 * @version 1.0.0
 */
final class OrderSearchSanitizer
{
    /**
     * @return array{
     *   raw: string,
     *   clean: string,
     *   phone: string,
     *   id: int,
     *   digits: string,
     *   has_specific_target: bool
     * }
     */
    public static function parse(string $rawInput): array
    {
        $raw = trim($rawInput);
        if ($raw === '') {
            return [
                'raw' => '',
                'clean' => '',
                'phone' => '',
                'id' => 0,
                'digits' => '',
                'has_specific_target' => false,
            ];
        }

        // 1. Convert Bengali numbers to standard ASCII
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $enDigits = ['0','1','2','3','4','5','6','7','8','9'];
        $normalized = str_replace($bnDigits, $enDigits, $raw);

        // 2. Strip leading prefixes like '#', 'Order:', 'Invoice:', 'অর্ডার #', 'ID:'
        $cleaned = preg_replace('/^(?:[#\s]+|(?:order|invoice|id|bill)[\s:#]+|(?:অর্ডার|ইনভয়েস|বিল|আইডি)[\s:#]+)/iu', '', $normalized);
        $cleaned = trim((string)$cleaned);
        $cleaned = ltrim($cleaned, "# \t\n\r\0\x0B");

        // 3. Extract pure digits
        $digits = preg_replace('/\D+/', '', $normalized);

        // 4. Normalized BD Phone (e.g. +880 1325-178712 -> 01325178712)
        $phone = '';
        if (strlen($digits) >= 10) {
            if (str_starts_with($digits, '8801') && strlen($digits) >= 13) {
                $phone = substr($digits, 2, 11);
            } elseif (str_starts_with($digits, '01') && strlen($digits) >= 11) {
                $phone = substr($digits, 0, 11);
            } elseif (str_starts_with($digits, '1') && strlen($digits) === 10) {
                $phone = '0' . $digits;
            } elseif (strlen($digits) >= 11 && preg_match('/01\d{9}/', $digits, $pm)) {
                $phone = $pm[0];
            }
        }

        // 5. Numeric Order ID
        $orderId = 0;
        if (is_numeric($cleaned)) {
            $orderId = (int)$cleaned;
        } elseif (preg_match('/^AR[-_]?(\d+)$/i', $cleaned, $om)) {
            $orderId = (int)$om[1];
        } elseif ($digits !== '' && strlen($digits) <= 8 && !str_starts_with($digits, '01')) {
            $orderId = (int)$digits;
        }

        $cleanStr = $cleaned !== '' ? $cleaned : $raw;
        $hasSpecific = ($orderId > 0 || $phone !== '' || (strlen($cleanStr) >= 4 && !preg_match('/^\s*$/', $cleanStr)));

        return [
            'raw' => $raw,
            'clean' => $cleanStr,
            'phone' => $phone,
            'id' => $orderId,
            'digits' => $digits,
            'has_specific_target' => $hasSpecific,
        ];
    }
}
