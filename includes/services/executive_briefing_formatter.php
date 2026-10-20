<?php
declare(strict_types=1);

/**
 * AI Morning Executive Briefing Formatter
 * Formats multi-channel daily business briefings for WhatsApp & Dashboards.
 * 
 * FAANG Modular Architecture - Rule 3 Compliant (< 180 lines).
 * 
 * @package Khajurabazar
 * @version 3.465.0
 */

final class ExecutiveBriefingFormatter
{
    public static function formatWhatsAppBriefing(array $data): string
    {
        $shop = $data['shop_name'] ?? 'আমাদের শপ';
        $y = $data['yesterday'] ?? [];
        $t = $data['today'] ?? [];
        $c = $data['courier'] ?? [];
        $r = $data['risk_summary'] ?? [];
        $staff = $data['top_staff'] ?? [];
        $insights = $data['ai_insights'] ?? [];

        $lines = [];
        $lines[] = "🌅 *দৈনিক এক্সিকিউটিভ বিজনেস ব্রিফিং*";
        $lines[] = "🏪 *দোকান:* {$shop}";
        $lines[] = "📅 *তারিখ:* " . ($data['generated_at'] ?? date('d M Y'));
        $lines[] = "━━━━━━━━━━━━━━━━━━━━";

        // Yesterday Performance
        $yTotal = (int)($y['total_orders'] ?? 0);
        $yConf = (int)($y['confirmed_orders'] ?? 0);
        $yRev = number_format((float)($y['revenue'] ?? 0));
        $yRate = number_format((float)($y['conversion_rate'] ?? 0), 1);
        $yCan = (int)($y['cancelled_orders'] ?? 0);

        $lines[] = "📊 *গতকালকের পারফরম্যান্স:*";
        $lines[] = "• মোট অর্ডার: *{$yTotal} টি*";
        $lines[] = "• কনফার্মড: *{$yConf} টি* ({$yRate}%)";
        $lines[] = "• মোট সেলস ভলিউম: *৳{$yRev}*";
        if ($yCan > 0) {
            $lines[] = "• বাতিল অর্ডার: {$yCan} টি";
        }
        $lines[] = "";

        // Today Live Pulse
        $tTotal = (int)($t['total_orders'] ?? 0);
        $tRev = number_format((float)($t['revenue'] ?? 0));
        $lines[] = "⚡ *আজকের লাইভ আপডেট (এখন পর্যন্ত):*";
        $lines[] = "• আজকের অর্ডার: *{$tTotal} টি*";
        $lines[] = "• বর্তমান সেলস: *৳{$tRev}*";
        $lines[] = "";

        // Logistics & Delivery Health
        $inTransit = (int)($c['in_transit'] ?? 0);
        $delRate = number_format((float)($c['delivery_rate'] ?? 0), 1);
        $lines[] = "🚚 *কুরিয়ার ও ডেলিভারি পালস:*";
        $lines[] = "• রানিং ট্রানজিট: *{$inTransit} টি পার্সেল*";
        $lines[] = "• ডেলিভারি সাকসেস রেট: *{$delRate}%*";

        $riskCount = (int)($r['total_risk'] ?? 0);
        if ($riskCount > 0) {
            $loss = number_format((float)($r['estimated_fee_loss'] ?? 0));
            $lines[] = "• 🚨 *রিটার্ন ঝুঁকি:* *{$riskCount} টি পার্সেল* (সম্ভাব্য ক্ষতি: ৳{$loss})";
        } else {
            $lines[] = "• 🛡️ রিটার্ন ঝুঁকি: *০ টি* (সব ক্লিয়ার)";
        }
        $lines[] = "";

        // Top Staff
        if (!empty($staff)) {
            $lines[] = "👥 *টপ সেলস চ্যাম্পিয়ন (বিগত ৪৮ ঘণ্টা):*";
            foreach ($staff as $idx => $s) {
                $pos = $idx + 1;
                $sName = $s['employee_name'] ?? 'কর্মী';
                $sCount = (int)($s['confirmed_count'] ?? 0);
                $lines[] = "{$pos}. {$sName} — {$sCount} টি কনফার্মড";
            }
            $lines[] = "";
        }

        // AI Insights & Recommendations
        if (!empty($insights)) {
            $lines[] = "💡 *AI পরামর্শ ও অ্যাকশন:*";
            foreach ($insights as $insight) {
                $lines[] = "• " . trim($insight);
            }
            $lines[] = "";
        }

        $lines[] = "━━━━━━━━━━━━━━━━━━━━";
        $lines[] = "🤖 _স্বয়ংক্রিয়ভাবে তৈরি করেছেন আপনার AI বিজনেস এজেন্ট_";

        return implode("\n", $lines);
    }

    public static function getWhatsAppDeepLink(string $phone, string $message): string
    {
        $clean = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($clean, '01')) {
            $clean = '88' . $clean;
        }
        return "https://wa.me/{$clean}?text=" . rawurlencode($message);
    }
}
