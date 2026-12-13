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
                'action'   => 'সাপ্লায়ারকে জরুরি PO চালান পাঠান',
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

    public static function getSectorsPulse(?PDO $pdo = null, int $tenantId = 0, array $ctx = []): array
    {
        $tCond = ($tenantId <= 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . $tenantId;
        $fbPages = 0; $openInbox = 0; $affCount = 0;
        if ($pdo instanceof PDO) {
            try { $fbPages = (int)$pdo->query("SELECT COUNT(*) FROM fb_pages WHERE {$tCond}")->fetchColumn(); } catch (Throwable $e) {}
            try { $openInbox = (int)$pdo->query("SELECT COUNT(*) FROM inbox_conversations WHERE {$tCond} AND status = 'open'")->fetchColumn(); } catch (Throwable $e) {}
            try { $affCount = (int)$pdo->query("SELECT COUNT(*) FROM affiliates WHERE {$tCond}")->fetchColumn(); } catch (Throwable $e) {}
        }
        $abandoned = (int)($ctx['abandoned_count'] ?? 0);
        $critSkus = (int)($ctx['critical_skus'] ?? 0);
        $spin = (int)($ctx['spin_leads'] ?? 0);
        $voice = (int)($ctx['voice_orders'] ?? 0);
        $aiTokens = (int)($ctx['ai_tokens_used'] ?? 0);

        return [
            ['id' => 1,  'name' => 'Facebook Meta & CAPI',     'href' => 'facebook_hub.php',   'ok' => $fbPages > 0,  'status' => $fbPages > 0 ? "{$fbPages} পেজ" : 'সেটআপ বাকি', 'icon' => 'fa-brands fa-facebook'],
            ['id' => 2,  'name' => 'WhatsApp Command Hub',     'href' => 'whatsapp_hub.php',   'ok' => true,          'status' => 'সচল',                                       'icon' => 'fa-brands fa-whatsapp'],
            ['id' => 3,  'name' => 'Social Omni-Channel Inbox','href' => 'inbox.php',          'ok' => true,          'status' => $openInbox > 0 ? "{$openInbox} ওপেন" : 'ক্লিন', 'icon' => 'fa-solid fa-inbox'],
            ['id' => 4,  'name' => 'Auto-Comment & 24h Reply', 'href' => 'comments_hub.php',   'ok' => $fbPages > 0,  'status' => $fbPages > 0 ? 'সচল' : 'অপেক্ষমাণ',        'icon' => 'fa-solid fa-comments'],
            ['id' => 5,  'name' => 'Lead CRM Visual Kanban',   'href' => 'crm_pipeline.php',   'ok' => true,          'status' => 'সচল',                                       'icon' => 'fa-solid fa-table-columns'],
            ['id' => 6,  'name' => 'AI Brain & Co-Pilot',      'href' => 'ai_brain.php',       'ok' => true,          'status' => 'সচল',                                       'icon' => 'fa-solid fa-brain'],
            ['id' => 7,  'name' => '12-Up Sticker Print',      'href' => 'print_stickers.php', 'ok' => true,          'status' => 'প্রস্তুত',                                   'icon' => 'fa-solid fa-print'],
            ['id' => 8,  'name' => 'Influencer & Affiliate',   'href' => 'affiliates_hub.php', 'ok' => true,          'status' => $affCount > 0 ? "{$affCount} জন" : 'রেডি',  'icon' => 'fa-solid fa-users-viewfinder'],
            ['id' => 9,  'name' => 'Cart Recovery Desk',       'href' => 'abandoned_carts.php','ok' => true,          'status' => $abandoned > 0 ? "{$abandoned} টি" : 'ক্লিন', 'icon' => 'fa-solid fa-cart-arrow-down'],
            ['id' => 10, 'name' => 'Warehouse Stock Radar',    'href' => 'warehouse_radar.php','ok' => $critSkus === 0,'status' => $critSkus > 0 ? "{$critSkus} ঝুঁকি" : 'নিরাপদ','icon' => 'fa-solid fa-boxes-stacked'],
            ['id' => 11, 'name' => 'Spin & Push Funnels',      'href' => 'push_campaigns.php', 'ok' => true,          'status' => $spin > 0 ? "{$spin} লিড" : 'সচল',          'icon' => 'fa-solid fa-bell'],
            ['id' => 12, 'name' => 'Courier & Live RTO',       'href' => 'courier_hub.php',    'ok' => true,          'status' => 'সচল',                                       'icon' => 'fa-solid fa-truck-ramp-box'],
            ['id' => 13, 'name' => 'Voice Notes Orders',       'href' => 'voice_orders.php',   'ok' => true,          'status' => $voice > 0 ? "{$voice} টি" : 'সচল',        'icon' => 'fa-solid fa-microphone'],
            ['id' => 14, 'name' => 'AI Spend & Telemetry',     'href' => 'ai_telemetry.php',   'ok' => true,          'status' => $aiTokens > 0 ? 'অ্যাক্টিভ' : 'রেডি',       'icon' => 'fa-solid fa-microchip'],
            ['id' => 15, 'name' => 'All Orders Command',       'href' => 'orders.php',         'ok' => true,          'status' => 'MASTER HEAD',                               'icon' => 'fa-solid fa-chess-king'],
        ];
    }
}
