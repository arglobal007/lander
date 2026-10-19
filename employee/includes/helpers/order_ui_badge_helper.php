<?php
declare(strict_types=1);

/**
 * Order UI Badge & Status Accent Helper for Employee Dashboard
 * Extracted from employee/includes/helpers/order_format_helper.php respecting FAANG Rule 3.
 *
 * @version 1.0.0
 */

if (!function_exists('employee_trust_badge_html')) {
    function employee_trust_badge_html(array $order): string
    {
        $badge = strtolower((string)($order['trust_badge'] ?? 'unknown'));
        $rate = trim((string)($order['courier_rate'] ?? ''));
        $tot = (int)($order['courier_total'] ?? 0);
        $del = (int)($order['courier_delivered'] ?? 0);
        $can = (int)($order['courier_cancelled'] ?? 0);
        $guide = htmlspecialchars((string)($order['trust_guide'] ?? ''));

        $styles = [
            'vip'     => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-300', 'icon' => 'fa-crown', 'lbl' => 'VIP'],
            'trusted' => ['bg' => 'bg-blue-50 text-blue-800 border-blue-300', 'icon' => 'fa-shield-halved', 'lbl' => 'Trusted'],
            'warning' => ['bg' => 'bg-amber-50 text-amber-800 border-amber-300', 'icon' => 'fa-triangle-exclamation', 'lbl' => 'Warning'],
            'danger'  => ['bg' => 'bg-rose-50 text-rose-800 border-rose-300', 'icon' => 'fa-skull-crossbones', 'lbl' => 'Risk'],
            'new'     => ['bg' => 'bg-slate-100 text-slate-700 border-slate-300', 'icon' => 'fa-user-plus', 'lbl' => 'New Customer'],
        ];

        $isNew = ($badge === 'new' || $badge === 'unknown' || $badge === '' || $rate === '0%' || $rate === 'New' || ($tot === 0 && $del === 0 && $can === 0));

        if ($isNew && $badge !== 'trusted' && $badge !== 'vip') {
            $cfg = $styles['new'];
            $title = 'নতুন গ্রাহক (প্রথম অর্ডার) | কল দিয়ে অর্ডার কনফার্ম করুন';
            $text = 'New Customer';
        } else {
            $cfg = $styles[$badge] ?? $styles['trusted'];
            $title = ($tot > 0) ? "সারা বাংলাদেশে মোট পার্সেল: {$tot} টি (সফল: {$del}, ক্যানসেল: {$can})" : "কুরিয়ার রেকর্ড ক্লিন (কোনো ব্যাড রেকর্ড নেই)";
            if ($guide !== '') $title .= " | {$guide}";
            $text = ($tot > 0) ? $cfg['lbl'] . " • {$rate} ({$del}/{$tot})" : $cfg['lbl'] . (($rate !== '' && $rate !== 'New' && $rate !== '0%') ? " ({$rate})" : '');
        }

        return sprintf('<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border cursor-help shadow-sm %s" title="%s" data-trust-badge><i class="fa-solid %s text-[10px]"></i> %s</span>', $cfg['bg'], htmlspecialchars($title), $cfg['icon'], htmlspecialchars($text));
    }
}

if (!function_exists('employee_status_badge')) {
    function employee_status_badge(string $st): string
    {
        $st = strtolower($st);
        $map = [
            'pending' => 'bg-amber-50 text-amber-800 border-amber-300', 'new' => 'bg-amber-50 text-amber-800 border-amber-300',
            'processing' => 'bg-indigo-50 text-indigo-800 border-indigo-300', 'confirmed' => 'bg-indigo-50 text-indigo-800 border-indigo-300',
            'on_hold' => 'bg-orange-50 text-orange-800 border-orange-300', 'hold' => 'bg-orange-50 text-orange-800 border-orange-300',
            'courier' => 'bg-sky-50 text-sky-800 border-sky-300', 'delivered' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
            'canceled' => 'bg-rose-50 text-rose-800 border-rose-300', 'returned' => 'bg-purple-50 text-purple-800 border-purple-300',
        ];
        return $map[$st] ?? 'bg-gray-50 text-gray-700 border-gray-300';
    }
}

if (!function_exists('employee_status_accent_border')) {
    function employee_status_accent_border(string $st): string
    {
        $st = strtolower($st);
        $map = [
            'pending' => 'border-l-amber-500', 'new' => 'border-l-amber-500',
            'processing' => 'border-l-indigo-500', 'confirmed' => 'border-l-indigo-500',
            'on_hold' => 'border-l-orange-500', 'hold' => 'border-l-orange-500',
            'courier' => 'border-l-sky-500', 'delivered' => 'border-l-emerald-500',
            'canceled' => 'border-l-rose-500', 'returned' => 'border-l-purple-500',
        ];
        return $map[$st] ?? 'border-l-gray-300';
    }
}

if (!function_exists('employee_normalize_status')) {
    function employee_normalize_status(string $st): string
    {
        $st = strtolower(trim($st));
        return match ($st) {
            'new', 'pending' => 'new',
            'confirmed', 'processing' => 'processing',
            'hold', 'on_hold' => 'on_hold',
            'cancelled', 'canceled' => 'canceled',
            'return', 'returned' => 'returned',
            'delivery', 'delivered' => 'delivered',
            default => $st,
        };
    }
}

if (!function_exists('employee_format_order_date')) {
    function employee_format_order_date(?string $date): string
    {
        if (empty($date) || $date === '0000-00-00 00:00:00') return '-';
        try {
            $dt = new DateTime($date, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
            return $dt->format('d M Y, h:i A');
        } catch (Exception $e) { return (string)$date; }
    }
}
