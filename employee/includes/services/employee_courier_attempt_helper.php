<?php
declare(strict_types=1);

/**
 * Employee Courier Attempt & Note Actions Helper
 * Handles attempt stage updates, rider info updates, notes, and batched product loading.
 * Strictly under 100 lines (FAANG Modular Rule 3).
 */

class EmployeeCourierAttemptHelper
{
    public static function updateAttempt(PDO $pdo, bool $canAccess, int $orderId, int $attempt): array
    {
        if (!$canAccess) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস — এই অর্ডারটি আপনার আওতাধীন নয়।'];
        $att = max(0, min(5, $attempt));
        if ($att > 0) {
            $pdo->prepare("UPDATE orders SET delivery_attempt = ?, last_attempt_at = NOW(), assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()) WHERE id = ?")
                ->execute([$att, $orderId]);
        } else {
            $pdo->prepare("UPDATE orders SET delivery_attempt = 0, last_attempt_at = NOW() WHERE id = ?")
                ->execute([$orderId]);
        }
        $msg = $att === 0 ? "অর্ডারটি ইন-ট্রানজিট (নো কল)-এ সেট করা হয়েছে।" : "অর্ডারটির ডেলিভারি স্টেজ {$att}-এ সেট করা হয়েছে।";
        return ['success' => true, 'message' => $msg, 'attempt' => $att];
    }

    public static function saveRiderInfo(PDO $pdo, bool $canAccess, int $orderId, string $phone, string $name = ''): array
    {
        if (!$canAccess) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস — এই অর্ডারটি আপনার আওতাধীন নয়।'];
        $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
        if ($cleanPhone !== '') {
            $pdo->prepare("UPDATE orders SET rider_phone = ?, rider_name = ?, 
                delivery_attempt = CASE 
                    WHEN delivery_attempt IS NULL OR delivery_attempt = 0 OR assigned_for_delivery_at IS NULL THEN 1 
                    WHEN DATE(NOW()) > DATE(COALESCE(last_attempt_at, assigned_for_delivery_at)) THEN LEAST(3, delivery_attempt + 1)
                    ELSE delivery_attempt 
                END, 
                assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()),
                last_attempt_at = NOW() 
                WHERE id = ?")
                ->execute([$cleanPhone, trim($name), $orderId]);
        } else {
            $pdo->prepare("UPDATE orders SET rider_phone = '', rider_name = ? WHERE id = ?")
                ->execute([trim($name), $orderId]);
        }
        return ['success' => true, 'message' => 'রাইডারের যোগাযোগের তথ্য সফলভাবে সংরক্ষণ করা হয়েছে।'];
    }

    public static function resolveAssignmentAttempt(int $currentAttempt, ?string $lastAttemptAt, ?string $assignedAt): int
    {
        if ($currentAttempt <= 0 || empty($assignedAt)) {
            return 1;
        }

        $refDateStr = $lastAttemptAt ?: $assignedAt;
        try {
            $tz = new DateTimeZone('Asia/Dhaka');
            $refDt = new DateTime($refDateStr, $tz);
            $nowDt = new DateTime('now', $tz);

            if ($nowDt->format('Y-m-d') > $refDt->format('Y-m-d')) {
                return min(3, $currentAttempt + 1);
            }
        } catch (Throwable $e) {}

        return max(1, $currentAttempt);
    }

    public static function saveNote(PDO $pdo, bool $canAccess, int $orderId, string $note): array
    {
        if (!$canAccess) return ['success' => false, 'message' => 'অর্ডারটি আপনার আওতাভুক্ত নয়।'];
        $pdo->prepare("UPDATE orders SET notes = :notes WHERE id = :id")->execute(['notes' => trim($note), 'id' => $orderId]);
        return ['success' => true, 'message' => 'নোট সফলভাবে সংরক্ষণ করা হয়েছে।'];
    }

    public static function loadOrderProducts(PDO $pdo, array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = [];
        $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT oi.order_id, oi.quantity, COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product') as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) $map[$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
        } catch (Throwable $e) {}
        return $map;
    }
}
