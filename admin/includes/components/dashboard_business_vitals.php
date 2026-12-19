<?php
declare(strict_types=1);

/**
 * Component: Dashboard Missing Business Vitals Strip
 * Displays Meta Ad Spend, Cart Recovery, Social Inbox & Low-Stock alerts at a glance.
 * Strictly < 90 lines (Rule 3).
 */

$bv = $systemVitals['vitals'] ?? [
    'ad_today' => 0, 'ad_yesterday' => 0,
    'cart_count' => 0, 'cart_value' => 0,
    'open_chats' => 0, 'unread_msgs' => 0,
    'low_stock' => 0,
];
?>
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-3 sm:p-4">
    <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs font-bold">
                <i class="fa-solid fa-heart-pulse"></i>
            </span>
            <h3 class="text-xs sm:text-sm font-extrabold text-slate-800">বিজনেস ভাইটালস (এক পলকে পুরো সিস্টেম)</h3>
        </div>
        <a href="ceo_cockpit.php" class="text-[11px] font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1">
            <span>AI ককপিট</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
        <!-- 1. Meta Ad Spend -->
        <a href="marketing_roi.php" class="group p-3 rounded-xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200/80 hover:border-orange-200 transition flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-bold text-slate-500 block">আজকের Meta অ্যাড</span>
                <strong class="text-base sm:text-lg font-black text-slate-900 block mt-0.5">৳<?= number_format((float)$bv['ad_today'], 0) ?></strong>
                <span class="text-[10px] text-slate-500 font-semibold block mt-0.5">গতকাল: ৳<?= number_format((float)$bv['ad_yesterday'], 0) ?></span>
            </div>
            <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs shrink-0"><i class="fa-brands fa-meta"></i></span>
        </a>

        <!-- 2. Cart Recovery -->
        <a href="abandoned_carts.php" class="group p-3 rounded-xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200/80 hover:border-orange-200 transition flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-bold text-slate-500 block">কার্ট ড্রপ-অফ</span>
                <strong class="text-base sm:text-lg font-black text-orange-600 block mt-0.5"><?= number_format((int)$bv['cart_count']) ?> টি</strong>
                <span class="text-[10px] text-slate-500 font-semibold block mt-0.5"><?= ((int)($bv['cart_pending'] ?? 0) > 0) ? ('টাস্ক বাকি: ' . number_format((int)$bv['cart_pending']) . ' • ') : '' ?>রিকভারেবল: ৳<?= number_format((float)$bv['cart_value'], 0) ?></span>
            </div>
            <span class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-cart-arrow-down"></i></span>
        </a>

        <!-- 3. Social Inbox -->
        <a href="inbox.php" class="group p-3 rounded-xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200/80 hover:border-orange-200 transition flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-bold text-slate-500 block">সোশ্যাল ইনবক্স</span>
                <strong class="text-base sm:text-lg font-black text-emerald-700 block mt-0.5"><?= number_format((int)$bv['open_chats']) ?> ওপেন</strong>
                <span class="text-[10px] text-slate-500 font-semibold block mt-0.5">আনরিড মেসেজ: <?= number_format((int)$bv['unread_msgs']) ?> টি</span>
            </div>
            <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-inbox"></i></span>
        </a>

        <!-- 4. Warehouse Low Stock -->
        <a href="warehouse_radar.php?tier=critical" class="group p-3 rounded-xl <?= ((int)$bv['low_stock'] > 0) ? 'bg-rose-50/70 border-rose-200 hover:bg-rose-50' : 'bg-slate-50 border-slate-200/80 hover:bg-orange-50/70' ?> border transition flex items-start justify-between gap-2">
            <div class="min-w-0">
                <span class="text-[11px] font-bold text-slate-500 block">স্টক সতর্কতা</span>
                <strong class="text-base sm:text-lg font-black <?= ((int)$bv['low_stock'] > 0) ? 'text-rose-700' : 'text-emerald-700' ?> block mt-0.5"><?= number_format((int)$bv['low_stock']) ?> SKU</strong>
                <span class="text-[10px] text-slate-500 font-semibold block mt-0.5"><?= ((int)$bv['low_stock'] > 0) ? 'রি-অর্ডার প্রয়োজন' : 'স্টক স্বাভাবিক আছে' ?></span>
            </div>
            <span class="w-8 h-8 rounded-lg <?= ((int)$bv['low_stock'] > 0) ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600' ?> flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-boxes-stacked"></i></span>
        </a>
    </div>

    <?php if ((int)($bv['pickup_on_hold'] ?? 0) > 0): ?>
    <a href="courier_hub.php?tab=transit" class="mt-3 p-3 rounded-xl bg-rose-50 hover:bg-rose-100/80 border border-rose-200 transition flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-rose-600 text-white flex items-center justify-center text-xs shrink-0 animate-pulse"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <div class="min-w-0">
                <strong class="text-xs sm:text-sm font-black text-rose-800 block">পিকআপ সতর্কতা: <?= number_format((int)$bv['pickup_on_hold']) ?>টি পার্সেল Pickup On Hold!</strong>
                <span class="text-[11px] text-rose-700 font-semibold block">মোট COD ৳<?= number_format((float)($bv['pickup_on_hold_cod'] ?? 0), 0) ?> • রাইডার পিকআপ বা হাব স্ক্যান যাচাই করুন</span>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold shrink-0">দেখুন</span>
    </a>
    <?php endif; ?>
</div>