<?php
declare(strict_types=1);

/**
 * Public Order & Parcel Tracking Service
 * Securely retrieves customer orders and calculates shipment progress timelines.
 * Multi-Tenant Isolated with Cross-Tenant Direct Order Lookup Fallback.
 * 
 * Strict Line Limit: < 270 lines (FAANG Modular Rule 3: 200-300 lines limit).
 * @version 2.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/order_search_sanitizer.php';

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

    public static function track(PDO $pdo, string $query, ?int $tenantId = null): array
    {
        $raw = trim($query);
        if ($raw === '') {
            return ['ok' => false, 'error' => 'অনুগ্রহ করে মোবাইল নম্বর বা অর্ডার কোড লিখুন।', 'orders' => []];
        }

        $norm = OrderSearchSanitizer::parse($raw);
        $t = self::resolveTenantId($tenantId);
        $tc = self::getTenantClause('', $t);
        $cleanPhone = $norm['phone'];
        $isPhone = (strlen($cleanPhone) >= 11 && preg_match('/^01[3-9]\d{8}$/', $cleanPhone));

        try {
            $orders = [];
            if ($isPhone) {
                $sql = "SELECT id, tenant_id, order_number, access_token, customer_name, customer_phone, total_amount, 
                               status, COALESCE(courier_provider, '') AS courier_provider, 
                               COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                        FROM orders 
                        WHERE (customer_phone = :phone OR customer_phone LIKE :phone_wc)
                          AND deleted_at IS NULL AND {$tc}
                        ORDER BY id DESC LIMIT 5";
                $stmt = $pdo->prepare($sql);
                $stmt->execute(['phone' => $cleanPhone, 'phone_wc' => '%' . substr($cleanPhone, -10)]);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($orders)) {
                    // Cross-tenant fallback for phone
                    $sqlCross = "SELECT id, tenant_id, order_number, access_token, customer_name, customer_phone, total_amount, 
                                       status, COALESCE(courier_provider, '') AS courier_provider, 
                                       COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                                FROM orders 
                                WHERE (customer_phone = :phone OR customer_phone LIKE :phone_wc)
                                  AND deleted_at IS NULL
                                ORDER BY id DESC LIMIT 5";
                    $stmtCross = $pdo->prepare($sqlCross);
                    $stmtCross->execute(['phone' => $cleanPhone, 'phone_wc' => '%' . substr($cleanPhone, -10)]);
                    $orders = $stmtCross->fetchAll(PDO::FETCH_ASSOC);
                }
            } else {
                $cleanCode = strtoupper($norm['clean']);
                $codeId = $norm['id'];

                $sql = "SELECT id, tenant_id, order_number, access_token, customer_name, customer_phone, total_amount, 
                               status, COALESCE(courier_provider, '') AS courier_provider, 
                               COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                        FROM orders 
                        WHERE (order_number = :ord OR order_number LIKE :ord_wc OR id = :ord_id OR access_token = :ord_tok)
                          AND deleted_at IS NULL AND {$tc}
                        ORDER BY id DESC LIMIT 1";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'ord' => $cleanCode, 
                    'ord_wc' => '%' . $cleanCode . '%', 
                    'ord_id' => $codeId,
                    'ord_tok' => $norm['raw']
                ]);
                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($orders)) {
                    // Cross-tenant fallback for direct order link/ID
                    $sqlCross = "SELECT id, tenant_id, order_number, access_token, customer_name, customer_phone, total_amount, 
                                       status, COALESCE(courier_provider, '') AS courier_provider, 
                                       COALESCE(consignment_id, '') AS consignment_id, order_date, shipping_address
                                FROM orders 
                                WHERE (order_number = :ord OR order_number LIKE :ord_wc OR id = :ord_id OR access_token = :ord_tok)
                                  AND deleted_at IS NULL
                                ORDER BY id DESC LIMIT 1";
                    $stmtCross = $pdo->prepare($sqlCross);
                    $stmtCross->execute([
                        'ord' => $cleanCode, 
                        'ord_wc' => '%' . $cleanCode . '%', 
                        'ord_id' => $codeId,
                        'ord_tok' => $norm['raw']
                    ]);
                    $orders = $stmtCross->fetchAll(PDO::FETCH_ASSOC);
                }
            }

            if (empty($orders)) {
                return [
                    'ok' => false, 
                    'error' => $isPhone 
                        ? 'এই মোবাইল নম্বরে কোনো অর্ডার খুঁজে পাওয়া যায়নি। নম্বরটি সঠিক কিনা যাচাই করুন।' 
                        : 'এই অর্ডার নম্বরের কোনো তথ্য পাওয়া যায়নি। অনুগ্রহ করে সঠিক নম্বর দিন অথবা সরাসরি অর্ডার লিংকটি ওপেন করুন।',
                    'orders' => []
                ];
            }

            $results = [];
            foreach ($orders as $o) {
                $oid = (int)$o['id'];
                $ordNum = (string)($o['order_number'] ?: ('AR-' . $oid));
                $st = (string)($o['status'] ?? 'pending');
                $cprov = (string)($o['courier_provider'] ?? '');
                $cid = (string)($o['consignment_id'] ?? '');

                $directUrl = (isset($_SERVER['HTTP_HOST']) ? (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : 'https://khajurabazar.store') . '/track.php?order=' . urlencode($ordNum);

                $results[] = [
                    'id'               => $oid,
                    'tenant_id'        => (int)($o['tenant_id'] ?? 1),
                    'order_number'     => $ordNum,
                    'access_token'     => (string)($o['access_token'] ?? ''),
                    'customer_name'    => (string)($o['customer_name'] ?: 'সম্মানিত ক্রেতা'),
                    'customer_phone'   => self::mask_phone((string)($o['customer_phone'] ?? '')),
                    'shipping_address' => (string)($o['shipping_address'] ?? ''),
                    'total_amount'     => (float)($o['total_amount'] ?? 0),
                    'status'           => $st,
                    'status_bangla'    => self::status_to_bangla($st),
                    'status_guide'     => self::status_explanation($st, $cprov, $cid),
                    'courier_provider' => $cprov,
                    'consignment_id'   => $cid,
                    'tracking_url'     => self::courier_tracking_url($cprov, $cid),
                    'direct_track_url' => $directUrl,
                    'order_date'       => (string)($o['order_date'] ?? ''),
                    'items'            => self::fetch_order_items($pdo, $oid),
                    'timeline'         => self::build_timeline($st, $cprov, $cid),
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
            $stmt = $pdo->prepare("SELECT oi.quantity, oi.price_per_unit, COALESCE(NULLIF(oi.product_name, ''), NULLIF(p.name, ''), 'পণ্য') AS name 
                                   FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
            $stmt->execute([$orderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function status_explanation(string $status, string $courier, string $consignment): array
    {
        $st = strtolower(trim($status));
        if (in_array($st, ['pending', 'new'])) {
            return [
                'badge' => 'bg-amber-100 text-amber-900 border-amber-300',
                'icon' => 'fa-solid fa-clock-rotate-left',
                'title' => 'নতুন অর্ডার গ্রহণ করা হয়েছে (Pending)',
                'desc' => 'আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে। খুব দ্রুত আমাদের কাস্টমার প্রতিনিধি আপনার সাথে যোগাযোগ করে অর্ডারটি কনফার্ম করবে।',
            ];
        } elseif (in_array($st, ['processing', 'confirmed'])) {
            return [
                'badge' => 'bg-blue-100 text-blue-900 border-blue-300',
                'icon' => 'fa-solid fa-box-open',
                'title' => 'অর্ডার কনফার্ম হয়েছে — ওয়্যারহাউসে প্যাকিং চলছে',
                'desc' => 'আপনার অর্ডারটি কনফার্ম করা হয়েছে। ওয়্যারহাউসে পণ্যের মান যাচাই ও নিরাপদ প্যাকেজিং সম্পন্ন করে কুরিয়ারে বুকিং করা হচ্ছে।',
            ];
        } elseif (in_array($st, ['courier', 'shipped'])) {
            return [
                'badge' => 'bg-indigo-100 text-indigo-900 border-indigo-300',
                'icon' => 'fa-solid fa-truck-fast',
                'title' => 'কুরিয়ারে হস্তান্তর করা হয়েছে',
                'desc' => "পার্সেলটি কুরিয়ারে হস্তান্তর করা হয়েছে" . ($courier ? " ({$courier})" : "") . "। কুরিয়ার হাব থেকে আপনার শহরের স্থানীয় ডেলিভারি হাবে পার্সেলটি পাঠানো হচ্ছে।",
            ];
        } elseif (in_array($st, ['in_transit', 'assigned_for_delivery', 'out_for_delivery'])) {
            return [
                'badge' => 'bg-purple-100 text-purple-900 border-purple-300',
                'icon' => 'fa-solid fa-person-biking',
                'title' => 'ডেলিভারির জন্য বের হয়েছে (ইন ট্রানজিট)',
                'desc' => 'পার্সেলটি এখন ডেলিভারির পথে! কুরিয়ার রাইডার আপনার ঠিকানায় আসছে। ফোনটি সচল রাখুন এবং পার্সেল চেক করে ক্যাশ পরিশোধ করুন।',
            ];
        } elseif (in_array($st, ['delivered', 'delivery'])) {
            return [
                'badge' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
                'icon' => 'fa-solid fa-circle-check',
                'title' => 'ডেলিভারি সম্পন্ন (Delivered)',
                'desc' => 'অভিনন্দন! পার্সেলটি সফলভাবে আপনার হাতে পৌঁছে দেওয়া হয়েছে। আমাদের সাথে কেনাকাটার জন্য আন্তরিক ধন্যবাদ!',
            ];
        } elseif (in_array($st, ['on_hold', 'hold'])) {
            return [
                'badge' => 'bg-amber-100 text-amber-900 border-amber-300',
                'icon' => 'fa-solid fa-circle-pause',
                'title' => 'অর্ডার সাময়িক স্থগিত (On Hold)',
                'desc' => 'ঠিকানা বা তথ্যে কোনো অস্পষ্টতার কারণে অর্ডারটি সাময়িক হোল্ডে আছে। বিস্তারিত জানতে আমাদের সাপোর্টে যোগাযোগ করুন।',
            ];
        } elseif (in_array($st, ['cancelled', 'canceled'])) {
            return [
                'badge' => 'bg-rose-100 text-rose-900 border-rose-300',
                'icon' => 'fa-solid fa-circle-xmark',
                'title' => 'অর্ডার বাতিল করা হয়েছে (Cancelled)',
                'desc' => 'অর্ডারটি কোনো কারণে বাতিল করা হয়েছে। বিস্তারিত জানতে বা নতুন অর্ডার করতে আমাদের সাথে যোগাযোগ করুন।',
            ];
        }
        return [
            'badge' => 'bg-slate-100 text-slate-900 border-slate-300',
            'icon' => 'fa-solid fa-info-circle',
            'title' => ucfirst($status),
            'desc' => 'আপনার অর্ডারের বর্তমান অবস্থা পর্যবেক্ষণ করা হচ্ছে।',
        ];
    }

    public static function build_timeline(string $status, string $courier, string $consignment): array
    {
        $st = strtolower(trim($status));
        $stage = match (true) {
            in_array($st, ['cancelled', 'returned']) => -1,
            in_array($st, ['delivered']) => 5,
            in_array($st, ['in_transit', 'assigned_for_delivery', 'out_for_delivery']) => 4,
            in_array($st, ['shipped', 'courier', 'in_courier']) || ($consignment !== '' && in_array($st, ['confirmed', 'processing'])) => 3,
            in_array($st, ['processing', 'confirmed']) => 2,
            default => 1,
        };

        $isEn = function_exists('lander_current_lang') && lander_current_lang() === 'en';
        $steps = $isEn ? [
            ['label' => 'Order Placed', 'desc' => 'Order registered successfully', 'done' => ($stage >= 1)],
            ['label' => 'Packing Done', 'desc' => 'Quality verified & packed', 'done' => ($stage >= 2)],
            ['label' => 'Handed to Courier', 'desc' => $consignment ? "Booked with {$courier}" : 'Handed to courier', 'done' => ($stage >= 3)],
            ['label' => 'Out for Delivery', 'desc' => 'Rider is heading to your address', 'done' => ($stage >= 4)],
            ['label' => 'Delivered', 'desc' => 'Handed over to customer', 'done' => ($stage >= 5)],
        ] : [
            ['label' => 'অর্ডার গৃহীত', 'desc' => 'সিস্টেমে অর্ডার রেজিস্টার হয়েছে', 'done' => ($stage >= 1)],
            ['label' => 'প্যাকিং সম্পন্ন', 'desc' => 'মান যাচাই ও নিরাপদ প্যাকিং শেষ', 'done' => ($stage >= 2)],
            ['label' => 'কুরিয়ারে হস্তান্তর', 'desc' => $consignment ? "কুরিয়ারে বুকিং ({$courier})" : 'কুরিয়ার রাইডারের নিকট হস্তান্তর', 'done' => ($stage >= 3)],
            ['label' => 'ডেলিভারির পথে', 'desc' => 'রাইডার ঠিকানার উদ্দেশ্যে রওনা হয়েছে', 'done' => ($stage >= 4)],
            ['label' => 'ডেলিভারি সম্পন্ন', 'desc' => 'ক্যাশ অন ডেলিভারিতে পার্সেল রিসিভ', 'done' => ($stage >= 5)],
        ];

        return ['current_stage' => $stage, 'is_cancelled' => ($stage === -1), 'steps' => $steps];
    }

    public static function status_to_bangla(string $status): string
    {
        $map = [
            'pending' => 'অপেক্ষমান (Pending)', 'confirmed' => 'নিশ্চিত করা হয়েছে (Confirmed)',
            'processing' => 'প্যাকিং চলছে (Processing)', 'shipped' => 'কুরিয়ারে আছে (Shipped)',
            'courier' => 'কুরিয়ারে আছে (Shipped)', 'delivered' => 'ডেলিভারি সম্পন্ন (Delivered)',
            'cancelled' => 'বাতিল করা হয়েছে (Cancelled)', 'returned' => 'রিটার্ন এসেছে (Returned)',
            'on_hold' => 'স্থগিত রয়েছে (On Hold)', 'hold' => 'স্থগিত রয়েছে (On Hold)',
            'in_transit' => 'ডেলিভারির পথে (In Transit)', 'out_for_delivery' => 'ডেলিভারির পথে (Out for Delivery)',
        ];
        return $map[strtolower(trim($status))] ?? ucfirst($status);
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
        $p = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($p, '880') && strlen($p) === 13) $p = substr($p, 2);
        return (strlen($p) === 11) ? (substr($p, 0, 3) . '****' . substr($p, -4)) : $phone;
    }
}
