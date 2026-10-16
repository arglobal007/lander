<?php
declare(strict_types=1);

/**
 * Voice Order WhatsApp Reply & Pitch Generator
 * Extracted from includes/services/voice_order_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class VoiceOrderReplyHelper
{
    public static function buildWhatsAppReply(array $vo): string
    {
        $tid = (int)($vo['tenant_id'] ?? 1);
        $shopName = 'খজুরা বাজার (Khajurabazar.store)';

        if ($tid > 1) {
            if (function_exists('baby_katha_general_settings')) {
                $gs = baby_katha_general_settings($tid);
                if (!empty($gs['site_name']) && $gs['site_name'] !== 'Lander') {
                    $shopName = (string)$gs['site_name'];
                }
            }
            try {
                $pdo = baby_katha_db();
                $st = $pdo->prepare("SELECT custom_domain FROM `tenants` WHERE id = ? LIMIT 1");
                $st->execute([$tid]);
                $cDomain = $st->fetchColumn();
                if ($cDomain) $shopName = $shopName . ' (' . $cDomain . ')';
            } catch (Throwable $e) {}
        }

        $name = trim((string)($vo['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        $transcript = trim((string)($vo['transcript_text'] ?? ''));

        return "আসসালামু আলাইকুম {$name}! 🎙️\n\n"
             . "{$shopName}-এ আপনার পাঠানো ভয়েস অর্ডার রিকোয়েস্টটি আমরা পেয়েছি।\n\n"
             . ($transcript ? "📝 আপনার কথা: \"{$transcript}\"\n\n" : '')
             . "অর্ডারটি কনফার্ম করতে এবং সঠিক ডেলিভারি ঠিকানা যাচাই করার জন্য আমরা আপনাকে সহায়তা করতে প্রস্তুত। আপনি কি কোনো নির্দিষ্ট পণ্য ও পরিমাণ যোগ করতে চান?\n\n"
             . "ধন্যবাদ!";
    }
}
