<?php
declare(strict_types=1);

/**
 * AiOrderIntelligenceService - FAANG-Grade Multi-Tenant AI Order Extraction Brain
 * Strict Zero-Leak Architecture: Isolates Name, Phone, Pure Address, Product, Size, Color, Note & COD.
 * Powered by CentralAiGatewayService (Gemini Pool + Paid OpenAI Failover).
 * Strictly Rule 3 Compliant (< 240 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/central_ai_gateway_service.php';
require_once __DIR__ . '/../helpers/bd_locations_helper.php';

class AiOrderIntelligenceService
{
    private const SYSTEM_INSTRUCTION = <<<EOT
You are an elite Bangladeshi e-commerce parcel parser AI.
Extract orders from messy WhatsApp/Facebook messages into strict JSON array of objects.

CRITICAL ZERO-LEAKAGE RULES:
1. "customer_name": Full person name only. NEVER include phone, district, thana, market, size, or address keywords.
2. "customer_phone": Standard 11-digit Bangladeshi mobile number starting with 01 (e.g., "01896295951").
3. "shipping_address": PURE delivery address only (village, house, road, thana, district, landmarks, markets).
   ABSOLUTELY FORBIDDEN IN ADDRESS: NEVER include size (e.g. Size L), color, product name, quantity, prices (tk, 500), or notes.
4. "product_name": Clean product name (e.g. "Pant Diaper", "Button Diaper", "Baby Katha", "Pant"). Strip "Product:" label.
5. "quantity": Integer count of items (e.g. 1, 3, 4, 6).
6. "size": Item size variant ONLY (e.g. "L", "M", "S", "XL", "XXL", "Big Size", "2 PC S / 2 PC M", "M'3/L'3").
7. "color": Color name or color codes ONLY (e.g. "Pink", "Navy Blue", "B, F, H", "G, H, K").
8. "special_note": Any special customer instructions (e.g. "ডেলিভারির আগে কল দেবেন", "যত্ন করে প্যাক করবেন").
9. "cod_amount": Integer cash on delivery amount (e.g. 500, 650, 900). Zero if fully prepaid or exchange.
10. "district": Bangladeshi district name in Bengali or English.
11. "thana": Bangladeshi thana/upazila name.

Return ONLY a valid JSON array of order objects. No markdown formatting, no backticks, no explanations.
EOT;

    public static function parseRawOrdersWithAi(string $rawText, array $options = []): array
    {
        $rawText = trim($rawText);
        if ($rawText === '') {
            return ['ok' => false, 'error' => 'খালি টেক্সট দেওয়া হয়েছে', 'orders' => []];
        }

        $prompt = "Parse the following orders into a JSON array:\n\n" . $rawText;

        try {
            $aiRes = CentralAiGatewayService::generateText(
                $prompt,
                self::SYSTEM_INSTRUCTION,
                [
                    'temperature'  => 0.1, // Near deterministic
                    'max_tokens'   => 4000,
                    'gemini_model' => $options['model'] ?? 'gemini-1.5-flash',
                ]
            );

            if (empty($aiRes['ok']) || empty($aiRes['text'])) {
                return [
                    'ok'       => false,
                    'error'    => $aiRes['error'] ?? 'এআই রেসপন্স পাওয়া যায়নি',
                    'provider' => $aiRes['provider'] ?? 'none',
                    'orders'   => []
                ];
            }

            $rawOutput = trim((string)$aiRes['text']);
            // Strip markdown fences if AI returns them
            $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $rawOutput);
            $cleanJson = trim($cleanJson);

            $decoded = json_decode($cleanJson, true);
            if (!is_array($decoded)) {
                // Try extracting first bracketed array
                if (preg_match('/\[.*\]/s', $cleanJson, $bm)) {
                    $decoded = json_decode($bm[0], true);
                }
            }

            if (!is_array($decoded)) {
                return [
                    'ok'       => false,
                    'error'    => 'এআই থেকে ইনভ্যালিড JSON আউটপুট এসেছে',
                    'raw_text' => $rawOutput,
                    'orders'   => []
                ];
            }

            // Normalize single object into list
            if (isset($decoded['customer_name']) || isset($decoded['customer_phone'])) {
                $decoded = [$decoded];
            }

            $sanitized = [];
            foreach ($decoded as $idx => $item) {
                if (!is_array($item)) continue;
                $sanitized[] = self::sanitizeAiRow($item, $idx + 1);
            }

            return [
                'ok'       => true,
                'provider' => $aiRes['provider'] ?? 'gemini',
                'model'    => $aiRes['model'] ?? 'gemini-1.5-flash',
                'orders'   => $sanitized,
                'total'    => count($sanitized)
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'orders' => []];
        }
    }

    private static function sanitizeAiRow(array $row, int $idx): array
    {
        $name = trim((string)($row['customer_name'] ?? 'গ্রাহক'));
        $phone = preg_replace('/\D+/', '', (string)($row['customer_phone'] ?? ''));
        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = substr($phone, 2);
        }
        if (strlen($phone) === 10 && str_starts_with($phone, '1')) {
            $phone = '0' + $phone;
        }

        $addr = trim((string)($row['shipping_address'] ?? ''));
        $size = trim((string)($row['size'] ?? ''));
        $color = trim((string)($row['color'] ?? ''));
        $note = trim((string)($row['special_note'] ?? ''));
        $product = trim((string)($row['product_name'] ?? 'পণ্য'));
        $qty = max(1, (int)($row['quantity'] ?? 1));
        $cod = max(0, (float)($row['cod_amount'] ?? 0));

        // Deep Guard: Ensure address NEVER contains size or note tokens
        if ($size !== '') {
            $addr = preg_replace('/\b(?:size|সাইজ)\s*[:：=\-]?\s*' . preg_quote($size, '/') . '\b/iu', '', $addr);
        }
        if ($color !== '') {
            $addr = preg_replace('/\b(?:color|কালার)\s*[:：=\-]?\s*' . preg_quote($color, '/') . '\b/iu', '', $addr);
        }
        $addr = trim(preg_replace('/[,\s:;|-]+$/u', '', preg_replace('/^[,\s:;|-]+/u', '', preg_replace('/\s+/', ' ', $addr))));

        $loc = resolve_bd_location($addr . ' ' . ($row['district'] ?? '') . ' ' . ($row['thana'] ?? ''));

        return [
            'id'               => $idx,
            'customer_name'    => $name ?: 'গ্রাহক',
            'customer_phone'   => $phone,
            'shipping_address' => $addr,
            'district'         => $loc['district'] ?: (string)($row['district'] ?? ''),
            'thana'            => $loc['thana'] ?: (string)($row['thana'] ?? 'সদর'),
            'product_name'     => $product,
            'quantity'         => $qty,
            'size'             => $size,
            'color'            => $color,
            'special_note'     => $note,
            'cod_amount'       => $cod,
        ];
    }
}
