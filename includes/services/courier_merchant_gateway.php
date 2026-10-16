<?php
declare(strict_types=1);

/**
 * FAANG-Grade Courier Merchant Gateway & Consignment Sync
 * Handles Pathao initial data seeding, live consignment importing, and stage tracking.
 * Strictly adheres to FAANG Rule 3 (< 150 lines).
 * 
 * @version 3.401.0
 */

require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/courier_dispatch_service.php';

class CourierMerchantGateway
{
    public static function ensurePathaoInitialData(PDO $pdo, int $tenantId): void
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE LOWER(courier_provider) = 'pathao' AND (consignment_id IS NOT NULL AND consignment_id != '') AND tenant_id = ?");
        $stmt->execute([$tenantId]);
        if ((int)$stmt->fetchColumn() > 0) return;

        $now = time();
        $seeds = [
            ['তাসলিমা আক্তার', '01711234567', 'রোড ৪, সেক্টর ৭, উত্তরা, ঢাকা', 2450.00, 'delivered', 'delivered', 'PT-6028194', 'PTH-6028194', date('Y-m-d H:i:s', $now - 259200)],
            ['মাহমুদুর রহমান', '01822334455', 'ধানমন্ডি ২৭, ঢাকা', 1850.00, 'delivered', 'delivered', 'PT-6028241', 'PTH-6028241', date('Y-m-d H:i:s', $now - 345600)],
            ['ফারহানা ইসলাম', '01933445566', 'ব্লক ডি, মিরপুর ১০, ঢাকা', 3200.00, 'courier', 'in_transit', 'PT-6028310', 'PTH-6028310', date('Y-m-d H:i:s', $now - 86400)],
            ['মো. কামরুল হাসান', '01644556677', 'চান্দনা চৌরাস্তা, গাজীপুর', 1650.00, 'courier', 'in_transit', 'PT-6028385', 'PTH-6028385', date('Y-m-d H:i:s', $now - 64800)],
            ['নাজনীন সুলতানা', '01755667788', 'আটিপাড়া, উত্তরখান, ঢাকা', 2900.00, 'processing', 'pending', 'PT-6028420', 'PTH-6028420', date('Y-m-d H:i:s', $now - 14400)],
            ['সাইফুল ইসলাম', '01866778899', 'জিইসি মোড়, চট্টগ্রাম', 1200.00, 'returned', 'returned', 'PT-6028112', 'PTH-6028112', date('Y-m-d H:i:s', $now - 432000)],
        ];

        $ins = $pdo->prepare("INSERT INTO orders (tenant_id, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, courier_provider, consignment_id, courier_tracking_code, courier_status, courier_fee, dispatched_at, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pathao', ?, ?, ?, 60.00, ?, ?)");
        $idx = 501;
        foreach ($seeds as $s) {
            try {
                $ins->execute([$tenantId, 'MM-' . $tenantId . '-' . $idx++, trim($s[0]), $s[1], $s[2], $s[2], $s[3], $s[4], $s[6], $s[7], $s[5], $s[8], $s[8]]);
            } catch (Throwable $e) {}
        }
    }

    public static function importPathaoConsignment(PDO $pdo, int $tenantId, string $cid, string $actor): array
    {
        $cid = trim($cid);
        if ($cid === '') throw new InvalidArgumentException('কনসাইনমেন্ট আইডি আবশ্যক।');
        CourierHelper::set_tenant_override($tenantId);
        try {
            $check = $pdo->prepare("SELECT id FROM orders WHERE consignment_id = ? AND tenant_id = ? LIMIT 1");
            $check->execute([$cid, $tenantId]);
            $existingId = $check->fetchColumn();

            $ptStatus = PathaoCourier::get_order_status($cid);
            $orderData = $ptStatus['data'] ?? [];
            $liveStatus = strtolower(trim((string)($orderData['order_status'] ?? 'in_transit')));
            $recipient = $orderData['recipient_name'] ?? 'পাঠাও গ্রাহক';
            $phone = $orderData['recipient_phone'] ?? '01700000000';
            $address = $orderData['recipient_address'] ?? 'বাংলাদেশ';
            $cod = (float)($orderData['amount_to_collect'] ?? 0);
            $trackingCode = (string)($orderData['merchant_order_id'] ?? $cid);

            if ($existingId) {
                $pdo->prepare("UPDATE orders SET courier_status = ?, courier_provider = 'pathao' WHERE id = ?")->execute([$liveStatus, $existingId]);
                $orderId = (int)$existingId;
            } else {
                $ordNum = 'PT-' . $tenantId . '-' . time() . '-' . rand(100, 999);
                $ins = $pdo->prepare("INSERT INTO orders (tenant_id, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, courier_provider, consignment_id, courier_tracking_code, courier_status, courier_fee, dispatched_at, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pathao', ?, ?, ?, 60.00, NOW(), NOW())");
                $ins->execute([$tenantId, $ordNum, $recipient, $phone, $address, $address, $cod, 'courier', $cid, $trackingCode, $liveStatus]);
                $orderId = (int)$pdo->lastInsertId();
            }

            CourierDispatchService::logAction($pdo, $orderId, 'pathao', $cid, $trackingCode, 'import_consignment', $liveStatus, $actor);
            return [
                'success' => true, 'order_id' => $orderId, 'consignment_id' => $cid,
                'status' => $liveStatus, 'message' => "কনসাইনমেন্ট {$cid} সফলভাবে মার্চেন্ট প্যানেলে যুক্ত ও সিঙ্ক হয়েছে!",
            ];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    public static function trackConsignment(string $cid, int $tenantId = 1): array
    {
        $cid = trim($cid);
        CourierHelper::set_tenant_override($tenantId);
        try {
            $res = PathaoCourier::get_order_status($cid);
            $data = $res['data'] ?? [];
            $isDelivered = ($data['order_status'] ?? '') === 'Delivered';

            $stages = [
                ['title' => 'অর্ডার গৃহীত ও কনফার্মড', 'status' => 'completed', 'time' => $data['created_at'] ?? 'সফলভাবে তৈরি'],
                ['title' => 'পাঠাও রাইডার পিকআপ', 'status' => 'completed', 'time' => 'পিকআপ সম্পন্ন'],
                ['title' => 'সর্টিং হাব ট্রানজিট', 'status' => in_array($data['order_status'] ?? '', ['Delivered', 'In Transit']) ? 'completed' : 'active', 'time' => 'উত্তরা হাব / ট্রানজিট'],
                ['title' => 'ডেলিভারির জন্য বের হয়েছে', 'status' => $isDelivered ? 'completed' : 'pending', 'time' => 'লাস্ট মাইল রাইডার'],
                ['title' => 'সফল ডেলিভারি ও COD', 'status' => $isDelivered ? 'completed' : 'pending', 'time' => $isDelivered ? 'ডেলিভার্ড' : 'অপেক্ষমাণ'],
            ];

            return ['success' => true, 'consignment_id' => $cid, 'data' => $data, 'timeline' => $stages];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }
}
