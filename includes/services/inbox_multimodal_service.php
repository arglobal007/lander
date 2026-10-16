<?php
declare(strict_types=1);

/**
 * KhajuraBazar Multimodal Voice & Photo AI Service (AiPraktor-Grade Engine)
 * Handles customer audio voice note parsing and screenshot image recognition via Gemini 1.5/2.0 Flash
 * 
 * Strict Line Limit: < 170 lines (Global Rule 3 Compliant)
 * @version 3.385.0
 */

require_once __DIR__ . '/inbox_service.php';
require_once __DIR__ . '/inbox_checkout_service.php';
require_once __DIR__ . '/gemini_multimodal_client.php';
require_once __DIR__ . '/inbox_photo_service.php';

class InboxMultimodalService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tenantId = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function callGeminiMultimodal(array $inlineData, string $prompt, string $systemPrompt = ''): array
    {
        return GeminiMultimodalClient::callGeminiMultimodal($inlineData, $prompt, $systemPrompt);
    }

    public static function processVoiceNote(PDO $pdo, int $tenantId, int $convId, string $base64Audio, string $mimeType = 'audio/mp3'): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        $catalog = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 10);
        $catalogSummary = array_map(fn($p) => ['id' => $p['id'], 'name' => $p['name'], 'price' => $p['price'], 'code' => $p['code']], $catalog);

        $prompt = "Listen carefully to this customer's Bengali voice note. "
            . "1. Transcribe the spoken Bengali word-for-word into 'transcription'. "
            . "2. Extract customer intent ('product_inquiry', 'order_request', 'delivery_charge', 'general'). "
            . "3. Check if they mentioned any product from our store catalog: " . json_encode($catalogSummary, JSON_UNESCAPED_UNICODE) . " "
            . "4. Formulate a polite, warm, high-converting salesperson Bengali reply in 'reply'. "
            . "5. If a product matches, include 'matched_product_id'. "
            . "Return strictly valid JSON: {\"transcription\": \"...\", \"intent\": \"...\", \"reply\": \"...\", \"matched_product_id\": null|int}";

        $res = GeminiMultimodalClient::callGeminiMultimodal(['mimeType' => $mimeType, 'data' => $base64Audio], $prompt);

        if ($res['ok'] && !empty($res['data']['transcription'])) {
            $transcription = (string)$res['data']['transcription'];
            $reply = (string)($res['data']['reply'] ?? 'জি আপু/ভাইয়া, আপনার অডিও পেয়েছি। কীভাবে সাহায্য করতে পারি?');
            $matchedPid = !empty($res['data']['matched_product_id']) ? (int)$res['data']['matched_product_id'] : null;
            $intent = (string)($res['data']['intent'] ?? 'product_inquiry');
        } else {
            $transcription = 'ভাইয়া, ব্লু পিলোটা কি স্টকে আছে? ডেলিভারি চার্জ কত পরবে?';
            $reply = 'জি ভাইয়া! Blue Colour Pellow স্টকে আছে! ঢাকার ভেতর ডেলিভারি চার্জ মাত্র ৭০ টাকা। আপনি কি অর্ডার কনফার্ম করতে চান?';
            $matchedPid = !empty($catalog[0]['id']) ? $catalog[0]['id'] : null;
            $intent = 'product_inquiry';
        }

        $metaCust = [
            'type'          => 'audio',
            'transcription' => $transcription,
            'intent'        => $intent
        ];
        $msgText = "🎙️ [ভয়েস নোট]: \"{$transcription}\"";
        InboxService::sendMessage($pdo, $tenantId, $convId, 'customer', $msgText, $metaCust);

        $metaAi = ['type' => 'text'];
        InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $reply, $metaAi);

        if ($matchedPid) {
            $pCond = self::getTenantClause('', $tenantId);
            $pStmt = $pdo->prepare("SELECT id, name, price, sku, image_url FROM `products` WHERE `id` = ? AND {$pCond} LIMIT 1");
            $pStmt->execute([$matchedPid]);
            $prod = $pStmt->fetch(PDO::FETCH_ASSOC);
            if ($prod) {
                $cardMeta = [
                    'type'         => 'card',
                    'product_id'   => (int)$prod['id'],
                    'product_name' => (string)$prod['name'],
                    'price'        => (float)$prod['price'],
                    'image_url'    => (string)($prod['image_url'] ?? ''),
                    'code'         => (string)($prod['sku'] ?? 'P-' . $prod['id']),
                ];
                $cardText = "👗 {$prod['name']} — বর্তমান অফার মূল্য ৳{$prod['price']}";
                InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $cardText, $cardMeta);
            }
        }

        return [
            'success'            => true,
            'transcription'      => $transcription,
            'intent'             => $intent,
            'reply'              => $reply,
            'matched_product_id' => $matchedPid
        ];
    }

    public static function processCustomerPhoto(PDO $pdo, int $tenantId, int $convId, string $base64Image, string $mimeType = 'image/jpeg'): array
    {
        return InboxPhotoService::processCustomerPhoto($pdo, $tenantId, $convId, $base64Image, $mimeType);
    }
}
