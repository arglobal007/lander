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
            'pending' => [
                'label'  => $isBn ? 'Pending (নিউ)' : 'Pending',
                'badge'  => 'bg-amber-100 text-amber-800 border border-amber-300',
                'manual' => true,
            ],
            'processing' => [
                'label'  => $isBn ? 'Processing (কনফার্ম)' : 'Processing',
                'badge'  => 'bg-indigo-100 text-indigo-800 border border-indigo-300',
                'manual' => true,
            ],
            'on_hold' => [
                'label'  => $isBn ? 'On Hold (অন হোল্ড)' : 'On Hold',
                'badge'  => 'bg-orange-100 text-orange-800 border border-orange-300',
                'manual' => true,
            ],
            'canceled' => [
                'label'  => $isBn ? 'Cancel (বাতিল)' : 'Cancelled',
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
