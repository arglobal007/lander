<?php
declare(strict_types=1);

/**
 * RTO Notification & Payment URL Generator Helper
 * Extracted from rto_prevention_service.php respecting Rule 3.
 *
 * @version 1.0.0
 */
class RtoNotificationHelper
{
    public static function generatePaymentUrl(string $token, int $tenantId = 1, ?PDO $pdo = null): string
    {
        $domain = 'khajurabazar.store';
        if ($tenantId > 1) {
            $pdo = $pdo ?? (function_exists('baby_katha_db') ? baby_katha_db() : null);
            if ($pdo) {
                try {
                    $st = $pdo->prepare("SELECT `custom_domain`, `subdomain` FROM `tenants` WHERE `id` = ? LIMIT 1");
                    $st->execute([$tenantId]);
                    $t = $st->fetch(PDO::FETCH_ASSOC);
                    if (!empty($t['custom_domain'])) $domain = trim((string)$t['custom_domain']);
                    elseif (!empty($t['subdomain'])) $domain = trim((string)$t['subdomain']) . '.khajurabazar.store';
                } catch (Throwable) {}
            }
        }
        return 'https://' . $domain . '/pay_advance.php?token=' . urlencode($token);
    }

    public static function generateWhatsAppMessage(array $order, string $token, ?PDO $pdo = null): string
    {
        $tid = (int)($order['tenant_id'] ?? 1);
        $shopName = 'খাজুরা বাজার (khajurabazar.store)';
        if ($tid > 1 && function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tid);
            if (!empty($gs['site_name'])) $shopName = (string)$gs['site_name'];
        }
        $name = trim((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        $inv = (string)($order['order_number'] ?? $order['id'] ?? '');
        $rawAmt = (float)($order['rto_advance_required'] ?? 0);
        $amtVal = $rawAmt > 0 ? $rawAmt : 100.0;
        $amt = number_format($amtVal);
        $url = self::generatePaymentUrl($token, $tid, $pdo);

        return "আসসালামু আলাইকুম {$name}! {$shopName} থেকে আপনার অর্ডারটি (#{$inv}) সফলভাবে গ্রহণ করা হয়েছে।\n\n"
             . "📦 আপনার পার্সেলটি অতি দ্রুত কুরিয়ারে বুকিং নিশ্চিত করতে অনুগ্রহ করে ডেলিভারি চার্জ মাত্র ৳{$amt} অগ্রিম প্রদান করুন। বাকি টাকা পণ্য হাতে পেয়ে ডেলিভারিম্যানকে পরিশোধ করবেন।\n\n"
             . "💳 বিকাশ/নগদে অনলাইনে পেমেন্ট করুন:\n{$url}\n\n"
             . "পেমেন্ট সম্পন্ন হলে ট্রানজেকশন আইডি এখানে জানিয়ে দিন। ধন্যবাদ!";
    }
}
