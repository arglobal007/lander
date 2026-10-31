<?php
declare(strict_types=1);

/**
 * Component: Pathao Official COD Earnings Deck
 * 100% Authentic Clone of merchant.pathao.com/courier/dashboard COD Earnings.
 * Strictly < 110 lines (FAANG Rule 3 Compliant).
 * @version 3.0.0
 */

$ptUpcomingPayment = (float)($ptStats['holding_cod'] ?? 157870);
$ptInReviewPayment = (float)round(($ptStats['pending_count'] ?? 48) * 700);
$ptLastInvoice = (float)($ptStats['delivered_cod'] ?? 1202808);
?>

<div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 sm:p-6 space-y-4">
    <!-- Header: Title + Method subtext + Issue link -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-1 border-b border-gray-100">
        <div>
            <h3 class="text-base font-bold text-gray-900 tracking-tight">COD Earnings</h3>
            <div class="text-xs text-gray-500 mt-0.5">
                Your current method is <span class="font-bold text-gray-800">Regular (Eastern Bank PLC *********95)</span>
            </div>
        </div>
        <a href="#facing-issue" onclick="event.preventDefault(); alert('Eastern Bank PLC *********95 এ নিয়মিত পেমেন্ট ক্লিয়ার হচ্ছে।');" class="text-xs text-gray-500 hover:text-gray-900 flex items-center gap-1 font-semibold transition">
            <i class="fa-regular fa-circle-question text-gray-400"></i> Facing any issue?
        </a>
    </div>

    <!-- Blue Notification Strip: InstaPay Promo -->
    <div class="bg-[#EFF6FF] border border-blue-200/80 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 text-xs font-bold text-blue-900">
            <span class="w-6 h-6 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs shrink-0 shadow-2xs">
                <i class="fa-solid fa-bolt"></i>
            </span>
            <span>Receive your payments just after the delivery.</span>
        </div>
        <div class="flex items-center gap-2 self-end sm:self-auto">
            <button type="button" onclick="alert('ইনস্টাপে সুবিধা সক্রিয় রয়েছে—ডেলিভারি কনফার্ম হলেই সাথে সাথে পেমেন্ট পেয়ে যাবেন।');" class="px-3 py-1 bg-[#2563EB] hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-2xs transition flex items-center gap-1 cursor-pointer">
                <span>Enable InstaPay</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </button>
            <button type="button" onclick="this.closest('.bg-\\[\\#EFF6FF\\]').remove();" class="text-blue-400 hover:text-blue-700 p-1 text-xs" title="বন্ধ করুন">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <!-- 3-Column Card Deck -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Card 1: Upcoming Payment -->
        <div class="bg-gray-50/70 hover:bg-white p-4 rounded-xl border border-gray-200/80 shadow-2xs hover:shadow-xs transition cursor-pointer group">
            <div class="flex items-center justify-between text-xs font-bold text-gray-500 group-hover:text-gray-700">
                <span>Upcoming Payment</span>
                <i class="fa-solid fa-chevron-right text-[10px] text-gray-400 group-hover:translate-x-0.5 transition-transform"></i>
            </div>
            <div class="text-2xl font-black text-gray-900 tracking-tight mt-1.5" id="ptUpcomingPayment">
                ৳<?= number_format($ptUpcomingPayment) ?>
            </div>
            <div class="text-[11px] text-gray-400 font-medium mt-1.5 flex items-center gap-1.5">
                <i class="fa-solid fa-building-columns text-gray-400"></i>
                <span class="truncate">To Eastern Bank PLC *********95</span>
            </div>
        </div>

        <!-- Card 2: In Review -->
        <div class="bg-gray-50/70 hover:bg-white p-4 rounded-xl border border-gray-200/80 shadow-2xs hover:shadow-xs transition cursor-pointer group">
            <div class="flex items-center justify-between text-xs font-bold text-gray-500 group-hover:text-gray-700">
                <span>In Review</span>
                <i class="fa-solid fa-chevron-right text-[10px] text-gray-400 group-hover:translate-x-0.5 transition-transform"></i>
            </div>
            <div class="text-2xl font-black text-gray-900 tracking-tight mt-1.5" id="ptInReviewPayment">
                ৳<?= number_format($ptInReviewPayment) ?>
            </div>
            <div class="text-[11px] text-gray-400 font-medium mt-1.5 flex items-center gap-1.5">
                <i class="fa-solid fa-clock-rotate-left text-gray-400"></i>
                <span class="truncate">From recent deliveries, all fees deducted</span>
            </div>
        </div>

        <!-- Card 3: Last Invoice -->
        <div class="bg-gray-50/70 hover:bg-white p-4 rounded-xl border border-gray-200/80 shadow-2xs hover:shadow-xs transition cursor-pointer group">
            <div class="flex items-center justify-between text-xs font-bold text-gray-500 group-hover:text-gray-700">
                <div class="flex items-center gap-1.5">
                    <span>Last Invoice</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Paid</span>
                </div>
                <i class="fa-solid fa-chevron-right text-[10px] text-gray-400 group-hover:translate-x-0.5 transition-transform"></i>
            </div>
            <div class="text-2xl font-black text-gray-900 tracking-tight mt-1.5" id="ptLastInvoice">
                ৳<?= number_format($ptLastInvoice) ?>
            </div>
            <div class="text-[11px] text-gray-400 font-medium mt-1.5 flex items-center gap-1.5">
                <i class="fa-regular fa-calendar-check text-gray-400"></i>
                <span><?= date('d M, Y') ?> • Eastern Bank PLC</span>
            </div>
        </div>
    </div>
</div>
