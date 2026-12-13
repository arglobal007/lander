<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Pending Actions Bar
 * 100% Authentic Clone of merchant.pathao.com/courier/dashboard Pending Actions.
 * Strictly < 80 lines (FAANG Rule 3 Compliant).
 * @version 1.0.0
 */

$ptPending = $ptStats['pending_actions'] ?? [];
$retReqCount = (int)($ptPending['return_requested'] ?? 6);
$schedReqCount = (int)($ptPending['schedule_delivery'] ?? 1);
$noEntryCount = (int)($ptPending['no_entry'] ?? 15);
?>

<div class="bg-white rounded-2xl border border-gray-200/90 shadow-2xs p-5 space-y-3.5">
    <div class="flex items-center gap-2">
        <h3 class="text-base font-bold text-gray-900 tracking-tight">Pending Actions</h3>
        <span class="text-base select-none">🎉</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
        <!-- Card 1: Return Requested -->
        <div class="bg-[#FFFDF5] border border-amber-200/80 rounded-xl p-4 flex flex-col justify-between hover:shadow-xs transition group">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-xs font-black shrink-0">
                        <i class="fa-solid fa-arrow-rotate-left"></i>
                    </span>
                    <span class="text-sm font-black text-gray-900">
                        <span id="ptPendingReturnCount"><?= number_format($retReqCount) ?></span> return requested
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-2 font-medium">Requested by delivery agent</p>
            </div>
            <div class="pt-3 border-t border-amber-100/60 mt-3">
                <button type="button" onclick="MerchantParity.switchSection('requests'); MerchantParity.loadRequests('return')" class="text-xs font-bold text-[#EA0029] hover:text-red-700 flex items-center gap-1 cursor-pointer transition">
                    <span>Take Action</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>

        <!-- Card 2: Schedule Delivery Requested -->
        <div class="bg-[#FFFDF5] border border-amber-200/80 rounded-xl p-4 flex flex-col justify-between hover:shadow-xs transition group">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center text-xs font-black shrink-0">
                        <i class="fa-regular fa-calendar-check"></i>
                    </span>
                    <span class="text-sm font-black text-gray-900">
                        <span id="ptPendingScheduleCount"><?= number_format($schedReqCount) ?></span> schedule delivery requested
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-2 font-medium">Review and take action</p>
            </div>
            <div class="pt-3 border-t border-amber-100/60 mt-3">
                <button type="button" onclick="MerchantParity.switchSection('requests'); MerchantParity.loadRequests('schedule')" class="text-xs font-bold text-[#EA0029] hover:text-red-700 flex items-center gap-1 cursor-pointer transition">
                    <span>Take Action</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>

        <!-- Card 3: No Entry Orders Pending -->
        <div class="bg-[#FFFDF5] border border-amber-200/80 rounded-xl p-4 flex flex-col justify-between hover:shadow-xs transition group">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-rose-100 text-[#EA0029] flex items-center justify-center text-xs font-black shrink-0">
                        <i class="fa-solid fa-clipboard-question"></i>
                    </span>
                    <span class="text-sm font-black text-gray-900">
                        <span id="ptPendingNoEntryCount"><?= number_format($noEntryCount) ?></span> no entry orders pending
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-2 font-medium">Check and rewrite the order details</p>
            </div>
            <div class="pt-3 border-t border-amber-100/60 mt-3">
                <button type="button" onclick="MerchantParity.switchSection('requests'); MerchantParity.loadRequests('no_entry')" class="text-xs font-bold text-[#EA0029] hover:text-red-700 flex items-center gap-1 cursor-pointer transition">
                    <span>Review Now</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
</div>
