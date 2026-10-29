<?php
declare(strict_types=1);

/**
 * Order Assign & Reassign Modal Component
 * Allows 1-click single or multi-employee allocation for Direct Store & assigned orders.
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 150 lines).
 * 
 * @package Khajurabazar
 * @version 3.453.0
 */
?>
<div id="orderAssignModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 transition-opacity duration-200" aria-modal="true" role="dialog">
    <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-indigo-50/70 via-white to-slate-50">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm shadow-xs shrink-0">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-800" id="assignModalTitle">কর্মী অ্যাসাইন ও বণ্টন</h3>
                    <p class="text-[11px] text-slate-500" id="assignModalSubtitle">অর্ডারটি এক বা একাধিক কর্মীকে অ্যাসাইন করুন</p>
                </div>
            </div>
            <button type="button" onclick="window.OrdersHub.AssignmentManager?.closeModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 overflow-y-auto space-y-4 text-xs">
            <!-- Order Context Card -->
            <div id="assignOrderInfoBox" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-slate-800 text-xs" id="assignOrderNumber">AR-000000</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-700" id="assignCurrentStatus">Direct Store</span>
                </div>
                <p class="text-slate-600 text-[11px] truncate" id="assignCustomerSummary">গ্রাহকের নাম • মোবাইল নম্বর</p>
            </div>

            <!-- Search Staff Input -->
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <label for="assignStaffSearch" class="sr-only">কর্মী খুঁজুন</label>
                <input 
                    type="text" 
                    id="assignStaffSearch" 
                    name="assign_staff_search"
                    aria-label="কর্মী খুঁজুন"
                    autocomplete="off"
                    placeholder="কর্মী খুঁজুন (নাম টাইপ করুন)..." 
                    class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition"
                    oninput="window.OrdersHub.AssignmentManager?.filterStaffList(this.value)"
                >
            </div>

            <!-- Direct Store (Unassign All) Option -->
            <label for="radioDirectStore" class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50/80 transition cursor-pointer select-none">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs font-bold shrink-0">
                        <i class="fa-solid fa-store text-slate-500 text-[11px]"></i>
                    </div>
                    <div>
                        <div class="font-bold text-slate-800 text-xs">Direct Store (আন-অ্যাসাইনড)</div>
                        <div class="text-[10px] text-slate-400">কোনো নির্দিষ্ট কর্মী বরাদ্দ থাকবে না</div>
                    </div>
                </div>
                <input type="radio" name="assignMode" id="radioDirectStore" aria-label="Direct Store (আন-অ্যাসাইনড)" value="unassign" class="text-indigo-600 focus:ring-indigo-500 cursor-pointer" onchange="window.OrdersHub.AssignmentManager?.handleUnassignSelect(this.checked)">
            </label>

            <!-- Employee Multi-Select List -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 px-1">
                    <span>কর্মী নির্বাচন করুন (একাধিক সম্ভব):</span>
                    <button type="button" onclick="window.OrdersHub.AssignmentManager?.clearAllSelections()" class="text-indigo-600 hover:text-indigo-800 text-[10px] font-semibold hover:underline cursor-pointer">সব ক্লিয়ার</button>
                </div>
                <div id="assignEmployeeListContainer" class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                    <!-- Dynamic Staff Items Generated by JS -->
                    <div class="p-4 text-center text-slate-400 text-xs">কর্মী লোড হচ্ছে...</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500 font-medium" id="assignSelectedCountText">০ জন কর্মী নির্বাচিত</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.OrdersHub.AssignmentManager?.closeModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-bold text-xs transition cursor-pointer">
                    বাতিল
                </button>
                <button type="button" id="assignSubmitBtn" onclick="window.OrdersHub.AssignmentManager?.saveAssignment()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-extrabold text-xs shadow-xs hover:shadow transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check text-xs"></i>
                    <span>সংরক্ষণ করুন</span>
                </button>
            </div>
        </div>
    </div>
</div>
