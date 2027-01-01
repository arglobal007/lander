<?php
declare(strict_types=1);

/**
 * FacebookAiFallbackEngine - Deterministic Bengali NLP Fallback Engine
 * Modular Sub-Service for FacebookAiService (< 120 lines, Global Rule 3).
 */

class FacebookAiFallbackEngine
{
    public static function turn(
        string $msg,
        array $history,
        string $pageName,
        int $inside,
        int $outside,
        array $catalog,
        bool $hasAttachment = false
    ): array {
        $fullText = $msg;
        foreach ($history as $h) {
            if (($h['direction'] ?? '') === 'inbound') {
                $fullText .= " " . ($h['body'] ?? '');
            }
        }

        preg_match('/(?:01[3-9]\d{8})/', $fullText, $pm);
        $phone = $pm[0] ?? '';

        $hasAddress = (bool)preg_match('/(ঢাকা|চট্টগ্রাম|রাজশাহী|খুলনা|বরিশাল|সিলেট|রংপুর|ময়মনসিংহ|মিরপুর|উত্তরা|ধানমন্ডি|বাসা|রোড|থানা|জেলা|গ্রাম|পোস্ট|পোঃ|সড়ক)/u', $fullText);
        $address = '';
        if ($hasAddress) {
            $lines = preg_split('/[\r\n,]+/', $msg);
            foreach ($lines as $line) {
                if (preg_match('/(ঢাকা|চট্টগ্রাম|মিরপুর|উত্তরা|বাসা|রোড|থানা|গ্রাম|জেলা)/u', $line)) {
                    $address .= trim($line) . ' ';
                }
            }
            if (empty($address)) {
                $address = trim($msg);
            }
        }

        $matchedProd = null;
        foreach ($catalog as $prod) {
            if (stripos($fullText, $prod['product_name']) !== false) {
                $matchedProd = $prod;
                break;
            }
        }
        if (!$matchedProd && !empty($catalog)) {
            $matchedProd = $catalog[0];
        }

        $isComplete = (!empty($phone) && strlen($phone) === 11 && !empty($address) && mb_strlen($address) >= 6);
        $city = (stripos($address, 'ঢাকা') !== false) ? 'ঢাকা' : 'ঢাকার বাইরে';
        $shipping = ($city === 'ঢাকা') ? $inside : $outside;

        if ($isComplete) {
            $pName = $matchedProd['product_name'] ?? 'প্রোডাক্ট';
            $pPrice = (float)($matchedProd['price'] ?? 0);
            $total = $pPrice + $shipping;
            $photoPrefix = $hasAttachment ? "ধন্যবাদ আপনার পাঠানো ছবির জন্য! " : "";
            $reply = "{$photoPrefix}আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।\n"
                   . "📦 প্রোডাক্ট: {$pName}\n"
                   . "💵 মোট বিল: ৳" . number_format($total) . " (ক্যাশ অন ডেলিভারি, ডেলিভারি চার্জ সহ)\n"
                   . "🚚 আগামী ২-৩ দিনের মধ্যে ডেলিভারি বয় আপনার নম্বরে ({$phone}) কল করে পণ্য পৌঁছে দেবে।";
            return [
                'ok' => true,
                'reply' => $reply,
                'order' => [
                    'is_complete' => true,
                    'name' => 'গ্রাহক',
                    'phone' => $phone,
                    'address' => trim($address),
                    'city' => $city,
                    'product_id' => (int)($matchedProd['id'] ?? 0),
                    'product_name' => $pName,
                    'price' => $pPrice,
                    'quantity' => 1,
                    'notes' => 'ভিআইপি অটোপাইলট অর্ডার'
                ],
                'engine' => 'fallback'
            ];
        }

        if (preg_match('/(নিব\s*না|নেব\s*না|লাগবে\s*না|নিতে\s*চাই\s*না|বাতিল|cancel|পরে\s*নিব|পরে\s*নেব)/iu', $msg)) {
            $reply = "ঠিক আছে, কোনো সমস্যা নেই। জোর করে নিতে হবে না। পরে দরকার হলে মেসেজ দিলেই হবে, ধন্যবাদ।";
        } elseif (preg_match('/(দাম|প্রাইস|price|কত\s*টাকা|কত\s*করে|pp|p\.p)/iu', $msg) && !empty($catalog)) {
            $lines = [];
            foreach (array_slice($catalog, 0, 4) as $prod) {
                $lines[] = "• {$prod['product_name']} — ৳" . number_format((float)$prod['price']);
            }
            $reply = "দামটা জানাচ্ছি:\n" . implode("\n", $lines)
                   . "\nসারা দেশে ক্যাশ অন ডেলিভারি, পণ্য হাতে পেয়ে টাকা দেবেন। নিতে চাইলে নাম, মোবাইল নম্বর আর ঠিকানা পাঠান।";
        } elseif (!empty($phone) && empty($address)) {
            $reply = "ধন্যবাদ ফোন নম্বরটির জন্য! আপনার অর্ডারটি নিশ্চিত করতে অনুগ্রহ করে আপনার পূর্ণাঙ্গ ডেলিভারি ঠিকানাটি (বাসা/রোড/থানা/জেলা) লিখে পাঠান।";
        } elseif (empty($phone) && !empty($address)) {
            $reply = "ধন্যবাদ ঠিকানার জন্য! অর্ডারটি চূড়ান্ত করতে আপনার সচল ১১ ডিজিটের মোবাইল নম্বরটি দিন।";
        } elseif ($hasAttachment) {
            $reply = "ধন্যবাদ ছবিটি শেয়ার করার জন্য! ছবিটিতে আপনার পছন্দের পণ্যটি দেখতে পেয়েছি। এটি অর্ডার করতে আপনার নাম, মোবাইল নম্বর ও ডেলিভারি ঠিকানা দিন। সারা দেশে ক্যাশ অন ডেলিভারি রয়েছে!";
        } else {
            $reply = "আসসালামু আলাইকুম! {$pageName}-এ আপনাকে স্বাগতম। আপনি কোন পণ্যটি নিতে চাচ্ছেন? অর্ডার করতে আপনার নাম, মোবাইল নম্বর এবং ঠিকানা দিন। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি রয়েছে!";
        }

        return [
            'ok' => true,
            'reply' => $reply,
            'order' => ['is_complete' => false, 'phone' => $phone, 'address' => $address],
            'engine' => 'fallback'
        ];
    }
}
