<?php
declare(strict_types=1);

/**
 * Order Status Options & Token Utilities Helper
 * Extracted from admin/includes/services/orders/order_filter_helper.php respecting FAANG Rule 3.
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

date_default_timezone_set('Asia/Dhaka');

if (!function_exists('lander_orders_status_options')) {
    function lander_orders_status_options(): array
    {
        $isBn = function_exists('lander_current_lang') && lander_current_lang() === 'bn';
        return [
            'all' => [
                'label'  => $isBn ? 'সব স্ট্যাটাস' : 'All Statuses',
                'badge'  => 'bg-slate-100 text-slate-600 border border-slate-200',
                'manual' => false,
            ],
            'new' => [
                'label'  => $isBn ? 'নিউ অর্ডার (New Order)' : 'New Order',
                'badge'  => 'bg-amber-100 text-amber-800 border border-amber-300',
                'manual' => true,
            ],
            'processing' => [
                'label'  => $isBn ? 'কনফার্ম (Processing)' : 'Confirmed (Processing)',
                'badge'  => 'bg-indigo-100 text-indigo-800 border border-indigo-300',
                'manual' => true,
            ],
            'pushed_today' => [
                'label'  => $isBn ? 'আজকের পুশ (Pushed Today)' : 'Pushed Today',
                'badge'  => 'bg-purple-100 text-purple-800 border border-purple-300',
                'manual' => false,
            ],
            'on_hold' => [
                'label'  => $isBn ? 'অন হোল্ড (On Hold)' : 'On Hold',
                'badge'  => 'bg-orange-100 text-orange-800 border border-orange-300',
                'manual' => true,
            ],
            'canceled' => [
                'label'  => $isBn ? 'বাতিল (Cancelled)' : 'Cancelled (বাতিল)',
                'badge'  => 'bg-rose-100 text-rose-800 border border-rose-300',
                'manual' => true,
            ],
            'courier' => [
                'label'  => $isBn ? 'In-Transit (কুরিয়ারে)' : 'In-Transit',
                'badge'  => 'bg-sky-100 text-sky-800 border border-sky-300',
                'manual' => false,
            ],
            'assigned_for_delivery' => [
                'label'  => $isBn ? 'Out for Delivery (ডেলিভারিম্যান)' : 'Out for Delivery',
                'badge'  => 'bg-yellow-100 text-yellow-800 border border-yellow-400',
                'manual' => false,
            ],
            'delivered' => [
                'label'  => $isBn ? 'Delivered (সফল ডেলিভারি)' : 'Delivered',
                'badge'  => 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                'manual' => false,
            ],
            'returned' => [
                'label'  => $isBn ? 'Returned (রিটার্ন)' : 'Returned',
                'badge'  => 'bg-purple-100 text-purple-800 border border-purple-300',
                'manual' => false,
            ],
            'return_received' => [
                'label'  => $isBn ? 'Return Received (রিটার্ন রিসিভ)' : 'Return Received',
                'badge'  => 'bg-slate-200 text-slate-800 border border-slate-300',
                'manual' => false,
            ],
            'stale' => [
                'label'  => $isBn ? 'পুরাতন লিড (>৭ দিন)' : 'Stale Leads (>7d)',
                'badge'  => 'bg-stone-100 text-stone-700 border border-stone-300',
                'manual' => false,
            ],
            'return_risk' => [
                'label'  => $isBn ? 'রিটার্ন ঝুঁকি (Return Risk)' : 'Return Risk',
                'badge'  => 'bg-rose-100 text-rose-900 border border-rose-300',
                'manual' => false,
            ],
            'archived' => [
                'label'  => $isBn ? 'আর্কাইভ (Archived)' : 'Archived',
                'badge'  => 'bg-slate-200 text-slate-700 border border-slate-300',
                'manual' => true,
            ],
        ];
    }
}

if (!function_exists('lander_orders_courier_lifecycle_meta')) {
    function lander_orders_courier_lifecycle_meta(?string $courierStatus, string $orderStatus = 'courier', ?string $provider = 'courier'): array
    {
        $isBn = function_exists('lander_current_lang') && lander_current_lang() === 'bn';
        $cs = strtolower(trim((string)$courierStatus));
        $prov = strtolower(trim((string)$provider));
        $brand = $prov === 'pathao' ? 'Pathao' : ($prov === 'steadfast' ? 'Steadfast' : 'Courier');
        $icon = $prov === 'pathao' ? 'fa-motorcycle' : 'fa-truck-fast';

        if (in_array($cs, ['pending', 'in_review', 'pickup_requested', 'order_placed', 'created', 'assigned_for_pickup', ''], true)) {
            return [
                'stage'             => 'pickup_requested',
                'label'             => $isBn ? 'Pickup Requested (পিকআপ রিকোয়েস্ট)' : 'Pickup Requested',
                'badge'             => 'bg-amber-100 text-amber-900 border border-amber-300',
                'icon'              => 'fa-box-archive',
                'brand'             => $brand,
                'is_pickup_pending' => true,
                'can_cancel_pickup' => true,
                'title'             => "🔒 {$brand} - পিকআপ রিকোয়েস্টে আছে (রাইডার এখনও পার্সেল নেয়নি, বাতিল করা সম্ভব)",
            ];
        }

        if (in_array($cs, ['in_transit', 'picked', 'picked_up', 'transit', 'at_sorting_hub', 'received_at_sorting_hub', 'shipped'], true)) {
            return [
                'stage'             => 'in_transit',
                'label'             => $isBn ? 'In-Transit (ইন-ট্রানজিটে)' : 'In-Transit',
                'badge'             => 'bg-sky-100 text-sky-800 border border-sky-300',
                'icon'              => $icon,
                'brand'             => $brand,
                'is_pickup_pending' => false,
                'can_cancel_pickup' => false,
                'title'             => "🔒 {$brand} - পার্সেল কুরিয়ারে চলমান (ইন-ট্রানজিট)",
            ];
        }

        if (in_array($cs, ['assigned_for_delivery', 'out_for_delivery', 'delivering'], true) || $orderStatus === 'assigned_for_delivery') {
            return [
                'stage'             => 'out_for_delivery',
                'label'             => $isBn ? 'Out for Delivery (ডেলিভারিম্যান)' : 'Out for Delivery',
                'badge'             => 'bg-yellow-100 text-yellow-800 border border-yellow-400',
                'icon'              => 'fa-person-biking',
                'brand'             => $brand,
                'is_pickup_pending' => false,
                'can_cancel_pickup' => false,
                'title'             => "🔒 {$brand} - ডেলিভারিম্যান পার্সেল নিয়ে বের হয়েছে",
            ];
        }

        if (in_array($cs, ['delivered', 'partial_delivered'], true) || $orderStatus === 'delivered') {
            return [
                'stage'             => 'delivered',
                'label'             => $isBn ? 'Delivered (সফল ডেলিভারি)' : 'Delivered',
                'badge'             => 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                'icon'              => 'fa-circle-check',
                'brand'             => $brand,
                'is_pickup_pending' => false,
                'can_cancel_pickup' => false,
                'title'             => "🔒 {$brand} - সফলভাবে ডেলিভারি সম্পন্ন",
            ];
        }

        if (in_array($cs, ['cancelled', 'returned', 'return', 'return_in_transit', 'return_received', 'pickup_cancelled'], true) || in_array($orderStatus, ['returned', 'return_received'], true)) {
            $isCancel = str_contains($cs, 'cancel');
            return [
                'stage'             => 'returned',
                'label'             => $isCancel ? ($isBn ? 'Pickup Cancelled (বাতিল)' : 'Pickup Cancelled') : ($isBn ? 'Returned (রিটার্ন)' : 'Returned'),
                'badge'             => 'bg-rose-100 text-rose-800 border border-rose-300',
                'icon'              => 'fa-arrow-rotate-left',
                'brand'             => $brand,
                'is_pickup_pending' => false,
                'can_cancel_pickup' => false,
                'title'             => "🔒 {$brand} - " . ($isCancel ? 'পিকআপ বাতিল করা হয়েছে' : 'পার্সেল রিটার্ন হয়েছে'),
            ];
        }

        return [
            'stage'             => 'courier',
            'label'             => $isBn ? 'In-Transit (কুরিয়ারে)' : 'In-Transit',
            'badge'             => 'bg-sky-100 text-sky-800 border border-sky-300',
            'icon'              => $icon,
            'brand'             => $brand,
            'is_pickup_pending' => false,
            'can_cancel_pickup' => false,
            'title'             => "🔒 {$brand} - কুরিয়ারে অন্তর্ভুক্ত",
        ];
    }
}

if (!function_exists('lander_orders_per_page_options')) {
    function lander_orders_per_page_options(): array
    {
        return [20, 40, 80];
    }
}

if (!function_exists('lander_orders_currency_format')) {
    function lander_orders_currency_format(float $amount): string
    {
        $currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT';
        $symbol = $currencyCode;
        if ($currencyCode === 'BDT') {
            $symbol = '৳';
        } elseif ($currencyCode === 'USD') {
            $symbol = '$';
        } elseif ($currencyCode === 'EUR') {
            $symbol = '€';
        }
        return sprintf('%s %s', $symbol, number_format($amount, 2, '.', ','));
    }
}

if (!function_exists('lander_orders_format_date')) {
    function lander_orders_format_date($date): string
    {
        if (empty($date) || $date == '0000-00-00 00:00:00') return '-';
        try {
            $dt = new DateTime($date, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
            return $dt->format('d M Y, h:i A'); 
        } catch (Exception $e) {
            return (string)$date;
        }
    }
}

if (!function_exists('lander_orders_csrf_token')) {
    function lander_orders_csrf_token(): string
    {
        if (empty($_SESSION['admin_orders_csrf'])) {
            $_SESSION['admin_orders_csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['admin_orders_csrf'];
    }
}

if (!function_exists('lander_orders_validate_csrf')) {
    function lander_orders_validate_csrf(string $token): bool
    {
        $sessionToken = $_SESSION['admin_orders_csrf'] ?? '';
        if ($sessionToken === '' || !is_string($sessionToken)) {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }
}
