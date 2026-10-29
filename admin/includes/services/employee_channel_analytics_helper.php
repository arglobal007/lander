<?php
declare(strict_types=1);

/**
 * Enterprise Employee Channel Analytics Helper
 * Computes comparative performance between Website (Landing Pages) and Facebook Pages.
 * Strictly FAANG Rule 3 Compliant (< 100 lines).
 * 
 * @version 1.0.0
 */
final class EmployeeChannelAnalyticsHelper
{
    public static function isFbOrder(array $o): bool
    {
        $fbId = trim((string)($o['fb_page_id'] ?? ''));
        $fbName = trim((string)($o['fb_page_name'] ?? ''));
        $src = trim((string)($o['source_filename'] ?? ''));
        return ($fbId !== '' && $fbId !== '0') || $fbName !== '' || str_starts_with($src, 'FB:');
    }

    public static function computeChannelBreakdown(array &$orders): array
    {
        $web = ['orders' => 0, 'revenue' => 0.0, 'delivered' => 0, 'cancelled' => 0];
        $fb  = ['orders' => 0, 'revenue' => 0.0, 'delivered' => 0, 'cancelled' => 0];

        foreach ($orders as &$o) {
            $isFb = self::isFbOrder($o);
            $o['channel_type'] = $isFb ? 'fb' : 'web';
            $o['channel_name'] = $isFb ? ($o['fb_page_name'] ?: 'ফেসবুক পেজ') : ($o['landing_title'] ?: 'ওয়েবসাইট');

            $amount = (float)($o['total_amount'] ?? 0.0);
            $st = strtolower(trim((string)($o['status'] ?? '')));
            $isDeliv = in_array($st, ['delivered', 'complete', 'completed'], true);
            $isCancel = in_array($st, ['cancelled', 'canceled', 'returned', 'return'], true);

            if ($isFb) {
                $fb['orders']++;
                $fb['revenue'] += $amount;
                if ($isDeliv) $fb['delivered']++;
                if ($isCancel) $fb['cancelled']++;
            } else {
                $web['orders']++;
                $web['revenue'] += $amount;
                if ($isDeliv) $web['delivered']++;
                if ($isCancel) $web['cancelled']++;
            }
        }
        unset($o);

        $web['delivery_rate'] = $web['orders'] > 0 ? round(($web['delivered'] / $web['orders']) * 100, 1) : 0.0;
        $web['cancel_rate'] = $web['orders'] > 0 ? round(($web['cancelled'] / $web['orders']) * 100, 1) : 0.0;

        $fb['delivery_rate'] = $fb['orders'] > 0 ? round(($fb['delivered'] / $fb['orders']) * 100, 1) : 0.0;
        $fb['cancel_rate'] = $fb['orders'] > 0 ? round(($fb['cancelled'] / $fb['orders']) * 100, 1) : 0.0;

        $verdict = self::buildVerdict($web, $fb);

        return [
            'web' => $web,
            'fb'  => $fb,
            'verdict' => $verdict,
        ];
    }

    private static function buildVerdict(array $web, array $fb): array
    {
        if ($web['orders'] === 0 && $fb['orders'] === 0) {
            return ['status' => 'neutral', 'badge' => 'নতুন কর্মী', 'message' => 'এখনো কোনো চ্যানেলে পর্যাপ্ত অর্ডার আসেনি।'];
        }
        if ($web['orders'] > 0 && $fb['orders'] === 0) {
            return ['status' => 'web_only', 'badge' => '🌐 ওয়েবসাইট নির্ভর', 'message' => 'কর্মী শুধুমাত্র ওয়েবসাইট / ল্যান্ডিং পেজে কাজ করছেন।'];
        }
        if ($fb['orders'] > 0 && $web['orders'] === 0) {
            return ['status' => 'fb_only', 'badge' => '📱 পেজ নির্ভর', 'message' => 'কর্মী শুধুমাত্র ফেসবুক পেজে কাজ করছেন।'];
        }

        $revDiff = $fb['revenue'] - $web['revenue'];
        $delivDiff = $fb['delivery_rate'] - $web['delivery_rate'];

        if ($fb['revenue'] > $web['revenue']) {
            $leadText = "ফেসবুক পেজ থেকে ৳" . number_format($revDiff, 0) . " বেশি ইনকাম এনেছেন";
            $sub = ($delivDiff >= 0) ? "এবং পেজে ডেলিভারি রেটও {$delivDiff}% বেশি!" : "তবে ওয়েবসাইটে ডেলিভারি রেট " . abs($delivDiff) . "% বেশি।";
            return ['status' => 'fb_lead', 'badge' => '📱 ফেসবুক পেজে বেশি লাভজনক', 'message' => "{$leadText} ({$sub})"];
        } else {
            $leadText = "ওয়েবসাইট থেকে ৳" . number_format(abs($revDiff), 0) . " বেশি ইনকাম এনেছেন";
            $sub = ($delivDiff < 0) ? "এবং ওয়েবসাইটে ডেলিভারি রেটও " . abs($delivDiff) . "% বেশি!" : "তবে পেজে ডেলিভারি রেট {$delivDiff}% ভালো।";
            return ['status' => 'web_lead', 'badge' => '🌐 ওয়েবসাইটে বেশি লাভজনক', 'message' => "{$leadText} ({$sub})"];
        }
    }
}
