<?php
declare(strict_types=1);

/**
 * Abandoned Cart WhatsApp & SMS Recovery Pitch Builder
 * Generates personalized, high-converting recovery pitches with 1-click tokenized checkout links.
 * FAANG Modular Rule 3 Compliant (< 35 lines).
 *
 * @version 2.0.0
 */

class AbandonedCartPitchBuilder
{
    public static function buildRecoveryPitch(array $cart): string
    {
        $tid = AbandonedCartService::resolveTenantId((int)($cart['tenant_id'] ?? 1));
        $shopName = 'খজুরা বাজার';
        $domain = 'https://khajurabazar.store';

        if (function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tid);
            if (!empty($gs['site_name'])) $shopName = (string)$gs['site_name'];
            if (!empty($gs['site_url'])) $domain = rtrim((string)$gs['site_url'], '/');
        }
        if ($tid > 1 && $domain === 'https://khajurabazar.store') {
            try {
                $st = baby_katha_db()->prepare("SELECT custom_domain, subdomain FROM `tenants` WHERE id = ? LIMIT 1");
                $st->execute([$tid]);
                if ($tRow = $st->fetch(PDO::FETCH_ASSOC)) {
                    $domain = !empty($tRow['custom_domain']) ? ('https://' . $tRow['custom_domain']) : (!empty($tRow['subdomain']) && $tRow['subdomain'] !== 'main' ? ('https://' . $tRow['subdomain'] . '.khajurabazar.store') : $domain);
                }
            } catch (Throwable $e) {}
        }
        $name = trim((string)($cart['customer_name'] ?? 'গ্রাহক'));
        $product = trim((string)($cart['product_name'] ?? 'আপনার পছন্দের পণ্য'));
        $total = number_format((float)($cart['cart_total'] ?? 0), 2);
        $token = $cart['recovery_token'] ?? '';
        $recUrl = "{$domain}/?recover=" . urlencode((string)$token);

        return "আসসালামু আলাইকুম {$name}! 🛍️\n\n{$shopName} এ আপনার কার্টে '{$product}' (৳{$total}) অর্ডারটি অসম্পূর্ণ রয়েছে।\n\n🎁 আজই অর্ডার কনফার্ম করলে পাচ্ছেন ক্যাশ অন ডেলিভারিতে স্পেশাল ডিসকাউন্ট ও ফ্রি গিফট!\n\n১-ক্লিকে অর্ডার সম্পন্ন করতে ক্লিক করুন:\n{$recUrl}\n\nঅথবা সরাসরি এই নম্বরে রিপ্লাই দিয়ে অর্ডার কনফার্ম করতে পারেন। ধন্যবাদ!";
    }
}
