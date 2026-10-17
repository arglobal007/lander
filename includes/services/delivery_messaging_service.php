<?php
declare(strict_types=1);

/**
 * Enterprise Delivery Day & Logistics Messaging Service
 * Generates high-converting, polite Bengali WhatsApp & SMS templates
 * for Out-for-Delivery, Failed Attempt Recovery, Rider Coordination & Feedback.
 * Multi-Tenant Isolated with dynamic store brand resolution.
 * 
 * Strictly adheres to FAANG Modularity (< 200 lines).
 * @version 2.0.0 (SemVer 2.0.0)
 */
class DeliveryMessagingService
{
    public const SHOP_NAME = 'khajurabazar.store';

    /**
     * Dynamically resolve active store brand name per tenant.
     */
    public static function resolveBrandName(?int $tenantId = null, string $fallback = ''): string
    {
        if ($fallback !== '') return $fallback;
        $tid = $tenantId !== null && $tenantId > 0 ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        if (function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tid);
            if (!empty($gs['site_name'])) return (string)$gs['site_name'];
        }
        return self::SHOP_NAME;
    }

    /**
     * Normalize Bangladesh phone number to 8801XXXXXXXXX format for WhatsApp.
     */
    public static function formatWaPhone(?string $phone): string
    {
        $clean = preg_replace('/\D+/', '', (string)$phone);
        if ($clean === '') return '';
        if (str_starts_with($clean, '880')) return $clean;
        if (str_starts_with($clean, '01')) return '88' . $clean;
        return (strlen($clean) === 10 && str_starts_with($clean, '1')) ? ('880' . $clean) : $clean;
    }

    /**
     * 1. Morning Out-for-Delivery (OFD) Alert & Cash Preparedness Message.
     */
    public static function getOutForDeliveryMessage(
        string $customerName,
        string $orderNumber,
        float $codAmount,
        string $trackUrl,
        string $shopName = '',
        ?int $tenantId = null
    ): string {
        $name = trim($customerName) !== '' ? trim($customerName) : 'সম্মানিত গ্রাহক';
        $ord = trim($orderNumber);
        $cod = number_format($codAmount, 0);
        $brand = self::resolveBrandName($tenantId, $shopName);

        return "আসসালামু আলাইকুম {$name},\n"
            . "{$brand} থেকে আপনার অর্ডার #{$ord} আজ ডেলিভারি হতে পারে। 🚚\n\n"
            . "কুরিয়ার রাইডার আপনাকে কল করলে অনুগ্রহ করে ফোনটি রিসিভ করুন এবং ক্যাশ অন ডেলিভারি ৳{$cod} টাকা প্রস্তুত রাখুন।\n\n"
            . "পার্সেল লাইভ ট্র্যাক করুন:\n{$trackUrl}\n\n"
            . "যেকোনো সহায়তায় আমাদের জানান। ধন্যবাদ!";
    }

    /**
     * 2. Failed Delivery Attempt (1st/2nd) Recovery Alert.
     */
    public static function getFailedAttemptMessage(
        string $customerName,
        string $orderNumber,
        int $attemptNumber,
        string $trackUrl,
        string $shopName = '',
        ?int $tenantId = null
    ): string {
        $name = trim($customerName) !== '' ? trim($customerName) : 'সম্মানিত গ্রাহক';
        $ord = trim($orderNumber);
        $stageText = $attemptNumber >= 2 ? "{$attemptNumber}য় বার" : "আজ";
        $brand = self::resolveBrandName($tenantId, $shopName);

        return "আসসালামু আলাইকুম {$name},\n"
            . "{$brand} থেকে আপনার পার্সেল (#{$ord}) {$stageText} ডেলিভারির জন্য চেষ্টা করা হয়েছিল, কিন্তু কুরিয়ার রাইডার আপনার সাথে যোগাযোগ করতে পারেনি। ⚠️\n\n"
            . "আগামীকাল পুনরায় ডেলিভারি দেওয়া হবে। আপনার সুবিধাজনক সময় বা কোনো নির্দেশনা থাকলে অনুগ্রহ করে আমাদের জানান।\n\n"
            . "লাইভ ট্র্যাকিং:\n{$trackUrl}\n\n"
            . "ধন্যবাদ!";
    }

    /**
     * 3. Rider Coordination Message (Direct Employee-to-Rider Note).
     */
    public static function getRiderCoordinationMessage(
        string $riderName,
        string $orderNumber,
        string $customerName,
        string $customerPhone,
        string $address,
        float $codAmount,
        string $shopName = '',
        ?int $tenantId = null
    ): string {
        $rName = trim($riderName) !== '' ? trim($riderName) : 'রাইডার ভাই';
        $ord = trim($orderNumber);
        $cName = trim($customerName) !== '' ? trim($customerName) : 'কাস্টমার';
        $cPhone = trim($customerPhone);
        $addr = trim($address);
        $cod = number_format($codAmount, 0);
        $brand = self::resolveBrandName($tenantId, $shopName);

        return "আসসালামু আলাইকুম {$rName},\n"
            . "পার্সেল #{$ord} ({$brand}) নিয়ে জরুরি আপডেট:\n\n"
            . "👤 কাস্টমার: {$cName}\n"
            . "📞 ফোন: {$cPhone}\n"
            . "📍 ঠিকানা: {$addr}\n"
            . "💰 COD: ৳{$cod}\n\n"
            . "কাস্টমারের সাথে কথা হয়েছে, উনি কল রিসিভ করতে প্রস্তুত আছেন। দয়া করে আজই ডেলিভারি সম্পন্ন করার অনুরোধ রইলো। ধন্যবাদ!";
    }

    /**
     * 4. Successful Delivery & Feedback Request.
     */
    public static function getDeliveredFeedbackMessage(
        string $customerName,
        string $orderNumber,
        string $productSummary,
        string $shopName = '',
        ?int $tenantId = null
    ): string {
        $name = trim($customerName) !== '' ? trim($customerName) : 'সম্মানিত গ্রাহক';
        $ord = trim($orderNumber);
        $prod = trim($productSummary) !== '' ? trim($productSummary) : 'পণ্য';
        $brand = self::resolveBrandName($tenantId, $shopName);

        return "আসসালামু আলাইকুম {$name},\n"
            . "{$brand} থেকে আপনার অর্ডার #{$ord} ({$prod}) সফলভাবে ডেলিভারি হয়েছে। 🎉\n\n"
            . "আমাদের পণ্য ও সেবায় আপনি সন্তুষ্ট তো? কোনো মতামত বা সমস্যা থাকলে নিঃসঙ্কোচে জানান। আমাদের সাথে থাকার জন্য আন্তরিক ধন্যবাদ!";
    }

    /**
     * Generate Clickable WhatsApp URL with pre-filled encoded text.
     */
    public static function buildWhatsAppUrl(string $phone, string $message): string
    {
        $waPhone = self::formatWaPhone($phone);
        if ($waPhone === '') return '#';
        return 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($message);
    }
}
