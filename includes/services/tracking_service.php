<?php
declare(strict_types=1);

/**
 * Public Order & Parcel Tracking Service
 * Securely retrieves customer orders and calculates shipment progress timelines.
 * Multi-Tenant Isolated & Master Tenant Fallback Protected.
 * 
 * Strict Line Limit: < 220 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

class TrackingService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) 
            ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" 
            : "{$col} = " . (int)$tenantId;
    }

    public static function normalize_phone(?string $phone): string
    {
        $raw = (string)$phone;
        $clean = str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], ['0','1','2','3','4','5','6','7','8','9'], $raw);
        $clean = preg_replace('/\D+/', '', $clean);
        return (str_starts_with($clean, '880') && strlen($clean) === 13) ? substr($clean, 2) : $clean;
    }

    public static function track(PDO $pdo, string $query, ?int $tenantId = null): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') return ['ok' => false, 'error' => 'অনুগ্রহ করে মোবাইল নম্বর বা অর্ডার কোড লিখুন।', 'orders' => []];

        $t = self::resolveTenantId($tenantId);
        $tc = self::getTenantClause('', $t);
        $cleanPhone = self::normalize_phone($trimmed);
        $isPhone = (strlen($cleanPhone) >= 11 && preg_match('/^01[3-9]\d{8}$/', $cleanPhone));

        try {
            if ($isPhone) {
                $sql = "SELECT id, order_number, access_token, customer_name, customer_phone, total_amount, 
                               status, COALESCE(courier_provider, '') AS courier_provider, 
                               COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                        FROM orders 
                        WHERE (customer_phone = :phone OR customer_phone LIKE :phone_wc)
                          AND deleted_at IS NULL AND {$tc}
                        ORDER BY id DESC LIMIT 5";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['phone' => $cleanPhone, 'phone_wc' => '%' . substr($cleanPhone, -10)]);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $sql = "SELECT id, order_number, access_token, customer_name, customer_phone, total_amount, 
                               status, COALESCE(courier_provider, '') AS courier_provider, 
                               COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                        FROM orders 
                        WHERE (order_number = :ord OR order_number LIKE :ord_wc OR id = :ord_id)
                          AND deleted_at IS NULL AND {$tc}
                        ORDER BY id DESC LIMIT 1";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['ord' => strtoupper($trimmed), 'ord_wc' => '%' . strtoupper($trimmed) . '%', 'ord_id' => is_numeric($trimmed) ? (int)$trimmed : 0]);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            if (empty($orders)) {
                return [
                    'ok' => false, 
                    'error' => $isPhone ? 'এই মোবাইল নম্বরে কোনো অর্ডার খুঁজে পাওয়া যায়নি।' : 'এই অর্ডার নম্বরের কোনো তথ্য পাওয়া যায়নি। অনুগ্রহ করে সঠিক নম্বর দিন।',
                    'orders' => []
                ];
            }

            $results = [];
            foreach ($orders as $o) {
                $oid = (int)$o['id'];
                $results[] = [
                    'id'               => $oid,
                    'order_number'     => $o['order_number'] ?: ('#ORD-' . $oid),
                    'access_token'     => (string)($o['access_token'] ?? ''),
                    'customer_name'    => $o['customer_name'] ?: 'সম্মানিত ক্রেতা',
                    'customer_phone'   => self::mask_phone((string)($o['customer_phone'] ?? '')),
                    'total_amount'     => (float)($o['total_amount'] ?? 0),
                    'status'           => (string)($o['status'] ?? 'Pending'),
                    'status_bangla'    => self::status_to_bangla((string)($o['status'] ?? 'Pending')),
                    'courier_provider' => (string)($o['courier_provider'] ?? ''),
                    'consignment_id'   => (string)($o['consignment_id'] ?? ''),
                    'tracking_url'     => self::courier_tracking_url((string)($o['courier_provider'] ?? ''), (string)($o['consignment_id'] ?? '')),
                    'order_date'       => (string)($o['order_date'] ?? ''),
                    'items'            => self::fetch_order_items($pdo, $oid),
                    'timeline'         => self::build_timeline((string)($o['status'] ?? 'Pending'), (string)($o['courier_provider'] ?? ''), (string)($o['consignment_id'] ?? '')),
                ];
            }

            return ['ok' => true, 'orders' => $results];
        } catch (Throwable $e) {
            error_log('[TrackingService] Error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'ডাটাবেজে সাময়িক সমস্যা। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।', 'orders' => []];
        }
    }

    public static function fetch_order_items(PDO $pdo, int $orderId): array
    {
        try {
            $stmt = $pdo->prepare("SELECT oi.quantity, oi.price_per_unit, COALESCE(p.name, 'পণ্য') AS name 
                                   FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$orderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function build_timeline(string $status, string $courier, string $consignment): array
    {
        $st = strtolower(trim($status));
        $stage = match (true) {
            in_array($st, ['cancelled', 'returned']) => -1,
            in_array($st, ['delivered']) => 5,
            in_array($st, ['in_transit', 'assigned_for_delivery', 'out_for_delivery']) => 4,
            in_array($st, ['shipped', 'courier', 'in_courier']) || ($consignment !== '' && $st === 'confirmed') => 3,
            in_array($st, ['processing']) => 2,
            default => 1,
        };

        $isEn = function_exists('lander_current_lang') && lander_current_lang() === 'en';
        $steps = $isEn ? [
            ['label' => 'Order Placed', 'desc' => 'Your order has been placed successfully', 'done' => ($stage >= 1)],
            ['label' => 'Packaging Done', 'desc' => 'Quality check & packaging completed at warehouse', 'done' => ($stage >= 2)],
            ['label' => 'Handed to Courier', 'desc' => $consignment ? "Parcel booked with courier ({$courier})" : 'Handed over to courier rider', 'done' => ($stage >= 3)],
            ['label' => 'Out for Delivery', 'desc' => 'Parcel is at your local delivery hub', 'done' => ($stage >= 4)],
            ['label' => 'Delivered', 'desc' => 'Parcel delivered via Cash on Delivery', 'done' => ($stage >= 5)],
        ] : [
            ['label' => 'অর্ডার গৃহীত', 'desc' => 'আপনার অর্ডার সফলভাবে প্লেস হয়েছে', 'done' => ($stage >= 1)],
            ['label' => 'প্যাকেজিং সম্পন্ন', 'desc' => 'ওয়্যারহাউসে পণ্য মান যাচাই ও প্যাকিং শেষ', 'done' => ($stage >= 2)],
            ['label' => 'কুরিয়ারে হস্তান্তর', 'desc' => $consignment ? "পার্সেল কুরিয়ারে বুকিং হয়েছে ({$courier})" : 'কুরিয়ার রাইডারের কাছে পার্সেল হস্তান্তর', 'done' => ($stage >= 3)],
            ['label' => 'ডেলিভারির পথে', 'desc' => 'আপনার গন্তব্য শহরের কুরিয়ার হাবে রয়েছে', 'done' => ($stage >= 4)],
            ['label' => 'ডেলিভারি সম্পন্ন', 'desc' => 'ক্যাশ অন ডেলিভারিতে পার্সেল রিসিভ হয়েছে', 'done' => ($stage >= 5)],
        ];

        return ['current_stage' => $stage, 'is_cancelled' => ($stage === -1), 'steps' => $steps];
    }

    public static function status_to_bangla(string $status): string
    {
        $map = [
            'pending' => 'অপেক্ষমান (Pending)', 'confirmed' => 'নিশ্চিত করা হয়েছে (Confirmed)',
            'processing' => 'প্যাকেজিং চলছে (Processing)', 'shipped' => 'কুরিয়ারে আছে (Shipped)',
            'courier' => 'কুরিয়ারে আছে (Shipped)', 'delivered' => 'ডেলিভারি সম্পন্ন (Delivered)',
            'cancelled' => 'বাতিল করা হয়েছে (Cancelled)', 'returned' => 'রিটার্ন এসেছে (Returned)',
            'on hold' => 'স্থগিত রয়েছে (On Hold)',
        ];
        return $map[strtolower(trim($status))] ?? $status;
    }

    public static function courier_tracking_url(string $provider, string $consignment): string
    {
        $p = strtolower(trim($provider));
        $c = trim($consignment);
        if ($c === '') return '';
        if (str_contains($p, 'steadfast')) return "https://steadfast.com.bd/t/" . urlencode($c);
        if (str_contains($p, 'pathao')) return "https://pathao.com/courier/tracking/?consignment_id=" . urlencode($c);
        return '';
    }

    public static function mask_phone(string $phone): string
    {
        $p = self::normalize_phone($phone);
        return (strlen($p) === 11) ? (substr($p, 0, 3) . '****' . substr($p, -4)) : $phone;
    }
}
