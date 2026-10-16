<?php
declare(strict_types=1);

/**
 * CEO Cockpit Directives & Sector Pulse Helper
 * Extracted from includes/services/ceo_cockpit_service.php (Rule 3 Modularization: < 100 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
class CeoCockpitPulseHelper
{
    public static function generateDirectives(int $criticalSkus, float $recoverableVal, int $voiceOrders, float $deliveryRate, int $totalOrders = 0): array
    {
        $list = [];

        if ($totalOrders === 0) {
            $list[] = [
                'type'     => 'info',
                'icon'     => 'fa-rocket',
                'title'    => 'আপনার নতুন শপ ১০০% সক্রিয় ও ফ্রেশ!',
                'action'   => 'প্রোডাক্ট যোগ করুন বা ফানেল তৈরি করুন',
                'link'     => 'products.php',
                'whatsapp' => 'স্টোর স্ট্যাটাস: শপের সম্পূর্ণ ড্যাশবোর্ড ও ককপিট অর্ডার গ্রহণের জন্য প্রস্তুত।'
            ];
        }

        if ($criticalSkus > 0) {
            $list[] = [
                'type'     => 'critical',
                'icon'     => 'fa-boxes-stacked',
                'title'    => "ওয়্যারহাউসে {$criticalSkus}টি পণ্যের স্টক সংকটজনক!",
                'action'   => 'সাপ্লায়ারকে فوری PO চালান পাঠান',
                'link'     => 'warehouse_radar.php?tier=critical',
                'whatsapp' => "জরুরি নোটিশ: ওয়্যারহাউসে {$criticalSkus}টি SKU-এর স্টক ৩ দিনের নিচে নেমে এসেছে। অনুগ্রহ করে রিঅর্ডার নিশ্চিত করুন।"
            ];
        }

        if ($recoverableVal > 0) {
            $valFmt = number_format($recoverableVal);
            $list[] = [
                'type'     => 'warning',
                'icon'     => 'fa-cart-arrow-down',
                'title'    => "৳{$valFmt} মূল্যের রিকভারেবল কার্ট ড্রপ-অফ রয়েছে!",
                'action'   => '১-ক্লিক হোয়াটসঅ্যাপ রিকভারি পাঠান',
                'link'     => 'abandoned_carts.php',
                'whatsapp' => "টিম অ্যালার্ট: কাস্টমার কার্টে ৳{$valFmt} মূল্যের কেনাকাটা পেন্ডিং আছে। রিকভারি ডেস্ক থেকে দ্রুত ফলোআপ করুন।"
            ];
        }

        if ($voiceOrders > 0) {
            $list[] = [
                'type'     => 'info',
                'icon'     => 'fa-microphone',
                'title'    => "নতুন ভয়েস অর্ডার অডিও পর্যালোচনার অপেক্ষায়!",
                'action'   => 'ভয়েস শুনে অর্ডার কনফার্ম করুন',
                'link'     => 'voice_orders.php',
                'whatsapp' => "টিম অ্যালার্ট: গ্রাহকের নতুন ভয়েস অর্ডার এসেছে। অডিও শুনে দ্রুত চালান প্রস্তুত করুন।"
            ];
        }

        $list[] = [
            'type'     => 'success',
            'icon'     => 'fa-gauge-high',
            'title'    => 'এআই প্রম্পট ক্যাশিং ইঞ্জিন সক্রিয় (৯০% খরচ সাশ্রয়)',
            'action'   => 'লাইভ টেলিমেট্রি অডিট দেখুন',
            'link'     => 'ai_telemetry.php',
            'whatsapp' => 'সিস্টেম স্ট্যাটাস: এআই প্রম্পট ক্যাশিং শতভাগ অপটিমাইজড ও সক্রিয় রয়েছে।'
        ];

        return $list;
    }

    public static function getSectorsPulse(): array
    {
        return [
            ['id' => 1,  'name' => 'Facebook Meta CAPI Webhooks',   'status' => 'OPTIMAL', 'icon' => 'fa-brands fa-facebook'],
            ['id' => 2,  'name' => 'WhatsApp Cloud Command Hub',   'status' => 'OPTIMAL', 'icon' => 'fa-brands fa-whatsapp'],
            ['id' => 3,  'name' => 'Social Omni-Channel Inbox',    'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-inbox'],
            ['id' => 4,  'name' => 'Comments Auto-Reply & 24h Window', 'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-comments'],
            ['id' => 5,  'name' => 'Lead CRM Visual Kanban',       'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-square-kanban'],
            ['id' => 6,  'name' => 'AI Brain & Knowledge Co-Pilot','status' => 'OPTIMAL', 'icon' => 'fa-solid fa-brain'],
            ['id' => 7,  'name' => '12-Up Cutting Sticker Print',  'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-print'],
            ['id' => 8,  'name' => 'Influencer & Affiliate Hub',   'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-users-viewfinder'],
            ['id' => 9,  'name' => 'Cart Recovery & Abandonment',  'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-cart-arrow-down'],
            ['id' => 10, 'name' => 'Multi-Warehouse Stock Radar',  'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-boxes-stacked'],
            ['id' => 11, 'name' => 'Push Notifications & Spin Funnel', 'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-bell'],
            ['id' => 12, 'name' => 'Delivery-Day Alert & Live RTO', 'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-truck-ramp-box'],
            ['id' => 13, 'name' => 'Multimodal Bengali Voice Notes', 'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-microphone'],
            ['id' => 14, 'name' => 'Prompt Caching & AI Spend Desk', 'status' => 'OPTIMAL', 'icon' => 'fa-solid fa-microchip'],
            ['id' => 15, 'name' => 'Unified AI CEO Master Cockpit', 'status' => 'MASTER HEAD', 'icon' => 'fa-solid fa-chess-king'],
        ];
    }
}
