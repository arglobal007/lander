<?php
declare(strict_types=1);

/**
 * Employee Courier & Post-Push Security Guard Helper
 * Centralizes courier push detection, read-only stage badges, and attempt pills.
 * Strictly < 120 lines (FAANG Modular Rule).
 */

if (!function_exists('employee_is_courier_pushed')) {
    function employee_is_courier_pushed(array $order): bool
    {
        $cid = trim((string)($order['consignment_id'] ?? ''));
        $track = trim((string)($order['courier_tracking_code'] ?? ''));
        if ($cid !== '' || $track !== '') {
            return true;
        }

        $st = strtolower(trim((string)($order['status'] ?? '')));
        $pushedStatuses = ['courier', 'shipped', 'in_transit', 'out_for_delivery', 'delivered', 'returned'];
        return in_array($st, $pushedStatuses, true);
    }
}

if (!function_exists('employee_courier_stage_badge')) {
    function employee_courier_stage_badge(array $order): string
    {
        $st = strtolower(trim((string)($order['courier_status'] ?? $order['status'] ?? 'in_transit')));
        $attempt = (int)($order['delivery_attempt'] ?? 0);

        if ($st === 'delivered') {
            return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs">
                        <i class="fas fa-check-circle text-emerald-600"></i> <span data-i18n="delivered">ডেলিভার্ড</span>
                    </span>';
        }

        if (in_array($st, ['returned', 'canceled', 'cancelled'], true)) {
            return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-100 text-rose-800 border border-rose-300 shadow-2xs">
                        <i class="fas fa-box-archive text-rose-600"></i> <span data-i18n="returned">রিটার্ন</span>
                    </span>';
        }

        $urgentBadge = '';
        if ($attempt >= 2 || in_array($st, ['hold', 'on_hold', 'delivery_failed', 'customer_unreachable', 'rescheduled'], true)) {
            $urgentBadge = '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-red-600 text-white animate-pulse shadow-xs ml-1" title="রিটার্ন ঝুঁকি এড়াতে দ্রুত কাস্টমারকে কল দিন">
                                <i class="fas fa-phone-volume text-[9px]"></i> <span>Urgent Followup</span>
                            </span>';
        }

        if (in_array($st, ['hold', 'on_hold', 'delivery_failed'], true)) {
            return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-amber-100 text-amber-900 border border-amber-400 shadow-2xs">
                        <i class="fas fa-hand text-amber-600"></i> <span>হোল্ড / ফেইল্ড</span>
                    </span>' . $urgentBadge;
        }

        if ($st === 'out_for_delivery' || !empty($order['assigned_for_delivery_at']) || $attempt >= 1) {
            if ($attempt <= 1) {
                return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-blue-100 text-blue-800 border border-blue-300 shadow-2xs">
                            <i class="fas fa-bullseye text-blue-600"></i> <span data-i18n="attempt_1">১ম ডেলিভারি চেষ্টা</span>
                        </span>';
            }
            if ($attempt === 2) {
                return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs">
                            <i class="fas fa-triangle-exclamation text-amber-600"></i> <span data-i18n="attempt_2">২য় ডেলিভারি চেষ্টা</span>
                        </span>' . $urgentBadge;
            }
            return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-100 text-rose-900 border border-rose-400 shadow-2xs animate-pulse">
                        <i class="fas fa-bell text-rose-600"></i> <span data-i18n="attempt_3">৩য়+ ডেলিভারি চেষ্টা</span>
                    </span>' . $urgentBadge;
        }

        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-cyan-100 text-cyan-900 border border-cyan-300 shadow-2xs">
                    <i class="fas fa-truck-fast text-cyan-700"></i> <span data-i18n="in_transit">ইন-ট্রানজিট</span>
                </span>';
    }
}

if (!function_exists('employee_courier_attempt_pill')) {
    function employee_courier_attempt_pill(int $attempt): string
    {
        if ($attempt <= 0) {
            return '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-800 border border-cyan-200" data-i18n="in_transit"><i class="fas fa-truck-fast mr-1 text-[9px]"></i>ইন-ট্রানজিট</span>';
        }
        if ($attempt === 1) {
            return '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200" data-i18n="attempt_1"><i class="fas fa-bullseye mr-1 text-[9px]"></i>১ম ডেলিভারি চেষ্টা</span>';
        }
        if ($attempt === 2) {
            return '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300" data-i18n="attempt_2"><i class="fas fa-triangle-exclamation mr-1 text-[9px]"></i>২য় ডেলিভারি চেষ্টা</span>';
        }
        return '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-900 border border-rose-400 animate-pulse" data-i18n="attempt_3"><i class="fas fa-bell mr-1 text-[9px]"></i>৩য়+ ডেলিভারি চেষ্টা</span>';
    }
}

