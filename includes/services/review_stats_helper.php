<?php
declare(strict_types=1);

/**
 * Review Statistics & WhatsApp Notification Helper
 * Strictly under 80 lines (FAANG Modular Rule 3).
 */

class ReviewStatsHelper
{
    public static function getStats(PDO $pdo, string $tcReview): array
    {
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total_reviews,
            AVG(rating) as avg_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as count_5,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as count_4,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as count_3,
            SUM(CASE WHEN rating <= 2 THEN 1 ELSE 0 END) as count_low,
            SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count
            FROM `product_reviews` WHERE `review_text` IS NOT NULL AND {$tcReview}");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $total = (int)($row['total_reviews'] ?? 0);
        $avg = $total > 0 ? round((float)($row['avg_rating'] ?? 5.0), 1) : 5.0;
        $promoters = (int)($row['count_5'] ?? 0) + (int)($row['count_4'] ?? 0);
        $detractors = (int)($row['count_low'] ?? 0);
        $nps = $total > 0 ? round((($promoters - $detractors) / $total) * 100) : 100;

        return [
            'total_reviews'   => $total,
            'avg_rating'      => $avg,
            'count_5'         => (int)($row['count_5'] ?? 0),
            'count_4'         => (int)($row['count_4'] ?? 0),
            'count_3'         => (int)($row['count_3'] ?? 0),
            'count_low'       => $detractors,
            'published_count' => (int)($row['published_count'] ?? 0),
            'pending_count'   => (int)($row['pending_count'] ?? 0),
            'nps_score'       => $nps
        ];
    }

    public static function generateWhatsAppInviteMessage(string $customerName, string $orderNumber, string $reviewUrl, int $tenantId = 1): string
    {
        $shopName = 'খজুরা বাজার (Khajurabazar.store)';
        if ($tenantId > 1 && function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tenantId);
            if (!empty($gs['site_name'])) $shopName = (string)$gs['site_name'];
        }

        return "আসসালামু আলাইকুম {$customerName}! 🌸\n\n"
             . "{$shopName} থেকে আপনার অর্ডার (#{$orderNumber}) সফলভাবে ডেলিভারি হয়েছে।\n"
             . "পণ্যটি আপনার কেমন লেগেছে? মাত্র ২০ সেকেন্ডে একটি রিভিউ দিয়ে পরবর্তী অর্ডারের জন্য জিতে নিন ১০০ টাকার গিফট ভাউচার! 🎁\n\n"
             . "👉 আপনার মতামত জানান: {$reviewUrl}\n\n"
             . "আপনার আস্থা ও ভালোবাসার জন্য ধন্যবাদ!";
    }
}
