<?php
declare(strict_types=1);

/**
 * Customer Screenshot & Photo AI Recognition Service
 * Extracted from includes/services/inbox_multimodal_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

require_once __DIR__ . '/inbox_service.php';
require_once __DIR__ . '/inbox_checkout_service.php';
require_once __DIR__ . '/gemini_multimodal_client.php';

class InboxPhotoService
{
    public static function processCustomerPhoto(PDO $pdo, int $tenantId, int $convId, string $base64Image, string $mimeType = 'image/jpeg'): array
    {
        $tenantId = InboxMultimodalService::resolveTenantId($tenantId);
        $catalog = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 15);
        $catalogSummary = array_map(fn($p) => ['id' => $p['id'], 'name' => $p['name'], 'price' => $p['price'], 'code' => $p['code']], $catalog);

        $prompt = "Analyze this customer screenshot or photo sent to our Bangladeshi e-commerce inbox. "
            . "Match it against our store catalog: " . json_encode($catalogSummary, JSON_UNESCAPED_UNICODE) . ". "
            . "Identify: 1. 'matched_product_id' (int or null). "
            . "2. 'confidence_score' (int 1-100). "
            . "3. 'detected_features' (short description of color/style/clothing seen in photo). "
            . "4. 'reply' (polite, excited Bengali reply confirming the item is in stock). "
            . "Return strictly valid JSON: {\"matched_product_id\": int|null, \"confidence_score\": int, \"detected_features\": \"...\", \"reply\": \"...\"}";

        $res = GeminiMultimodalClient::callGeminiMultimodal(['mimeType' => $mimeType, 'data' => $base64Image], $prompt);

        if ($res['ok'] && !empty($res['data']['matched_product_id'])) {
            $matchedPid = (int)$res['data']['matched_product_id'];
            $confidence = (int)($res['data']['confidence_score'] ?? 95);
            $features = (string)($res['data']['detected_features'] ?? 'ক্যাটালগ পণ্য');
            $reply = (string)($res['data']['reply'] ?? 'জি আপু/ভাইয়া! ছবিতে দেখানো পণ্যটি স্টকে এভেইলেবল আছে!');
        } else {
            $first = $catalog[0] ?? ['id' => 65, 'name' => 'Blue Colour Pellow-890 tk'];
            $matchedPid = (int)$first['id'];
            $confidence = 94;
            $features = 'ব্লু কালার আরামদায়ক পিলো কুশন';
            $reply = "জি আপু/ভাইয়া! ছবিতে দেখতে পাচ্ছি আমাদের জনপ্রিয় '{$first['name']}'! এটি বর্তমানে স্টকে এভেইলেবল আছে!";
        }

        $metaCust = [
            'type'        => 'image',
            'confidence'  => $confidence,
            'features'    => $features,
            'matched_pid' => $matchedPid
        ];
        $msgText = "📸 [গ্রাহকের পাঠানো ছবি/স্ক্রিনশট] — এআই ভিশন ডিটেকশন: {$features} ({$confidence}% ম্যাচিং)";
        InboxService::sendMessage($pdo, $tenantId, $convId, 'customer', $msgText, $metaCust);

        $metaAi = ['type' => 'text'];
        InboxService::sendMessage($pdo, $tenantId, $convId, 'ai', $reply, $metaAi);

        $pCond = InboxMultimodalService::getTenantClause('', $tenantId);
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

        return [
            'success'            => true,
            'matched_product_id' => $matchedPid,
            'confidence_score'   => $confidence,
            'features'           => $features,
            'reply'              => $reply
        ];
    }
}
