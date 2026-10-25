<?php
declare(strict_types=1);

/**
 * courier_tracking_modal.php - Live Courier Tracking & Status Timeline Modal
 * Sub-view for admin/includes/components/orders_modals.php (FAANG Modular Rule 3)
 */
?>

<!-- Courier Tracking & Status Sync Modal -->
<div id="courierTrackingModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeCourierTrackingModal()"></div>
        <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-200">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-slate-900 to-indigo-950 px-6 py-4 flex items-center justify-between text-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-amber-300">
                        <i class="fa-solid fa-lock text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span>কুরিয়ার লাইভ ট্র্যাকিং</span>
                            <span id="ctmOrderNumber" class="text-xs bg-indigo-500/40 text-indigo-200 font-mono px-2 py-0.5 rounded-full border border-indigo-400/30">#AR-0</span>
                        </h3>
                        <p class="text-xs text-slate-300">অটোমেটেড কুরিয়ার স্ট্যাটাস ও ট্র্যাকিং হিস্ট্রি</p>
                    </div>
                </div>
                <button type="button" onclick="closeCourierTrackingModal()" class="rounded-lg p-1.5 text-slate-400 hover:text-white hover:bg-white/10 transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-5" id="ctmBody">
                <!-- Courier Info Card -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span id="ctmCourierIcon" class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-700 font-bold shadow-2xs">
                                <i class="fa-solid fa-truck-fast"></i>
                            </span>
                            <div>
                                <p id="ctmCourierName" class="font-bold text-slate-900 text-sm">Steadfast Courier</p>
                                <p class="text-xs text-slate-400 font-mono" id="ctmDispatchedAt">Dispatched: —</p>
                            </div>
                        </div>
                        <span id="ctmStatusBadge" class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800 border border-sky-300">
                            In-Transit
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200/60 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Consignment ID</span>
                            <div class="flex items-center gap-1 font-mono font-semibold text-slate-800 mt-0.5">
                                <span id="ctmConsignmentId">—</span>
                                <button type="button" onclick="copyCtmText('ctmConsignmentId', this)" class="text-slate-400 hover:text-indigo-600 transition" title="কপি করুন">
                                    <i class="far fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">Tracking Code</span>
                            <div class="flex items-center gap-1 font-mono font-semibold text-slate-800 mt-0.5">
                                <span id="ctmTrackingCode">—</span>
                                <button type="button" onclick="copyCtmText('ctmTrackingCode', this)" class="text-slate-400 hover:text-indigo-600 transition" title="কপি করুন">
                                    <i class="far fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Instant Live Sync Button -->
                <div>
                    <button type="button" id="ctmSyncBtn" onclick="syncCurrentCourierStatus()" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 text-sm cursor-pointer">
                        <i class="fa-solid fa-arrows-rotate"></i>
                        <span>কুরিয়ার থেকে লাইভ স্ট্যাটাস আপডেট আনুন</span>
                    </button>
                    <p class="text-[11px] text-center text-slate-400 mt-1.5">
                        <i class="fa-solid fa-shield-halved text-emerald-500 mr-1"></i>
                        কুরিয়ার এপিআই থেকে সরাসরি রিয়েল-টাইম স্ট্যাটাস ফেচ করবে
                    </p>
                </div>

                <!-- Instant Cancel Pickup Request Button (Pre-Transit) -->
                <div id="ctmCancelPickupContainer" class="hidden">
                    <button type="button" id="ctmCancelPickupBtn" onclick="cancelCurrentCourierPickup()" class="w-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 font-bold py-2.5 px-4 rounded-xl shadow-xs transition flex items-center justify-center gap-2 text-sm cursor-pointer">
                        <i class="fa-solid fa-ban text-rose-600"></i>
                        <span>পিকআপ রিকোয়েস্ট বাতিল করুন (Cancel Pickup)</span>
                    </button>
                    <p class="text-[11px] text-center text-rose-500 mt-1">
                        <i class="fa-solid fa-circle-exclamation mr-1"></i>
                        রাইডার পিকআপ করার পূর্বেই পার্সেল প্রত্যাহার করে প্রসেসিং তালিকায় ফেরত নেওয়া যাবে
                    </p>
                </div>

                <!-- Timeline / History Section -->
                <div>
                    <h4 class="text-xs font-bold text-slate-600 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="fa-solid fa-clock-rotate-left text-slate-400"></i> ট্র্যাকিং টাইমলাইন হিস্ট্রি
                    </h4>
                    <div id="ctmTimelineList" class="space-y-3 max-h-52 overflow-y-auto pr-1">
                        <!-- Populated by JS -->
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-3 border-t border-slate-100 flex justify-between items-center text-xs text-slate-400">
                <span>🔒 সুরক্ষিত: কুরিয়ারের সাথে স্ট্যাটাস সিঙ্কড</span>
                <button type="button" onclick="closeCourierTrackingModal()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-100 transition shadow-2xs">
                    বন্ধ করুন
                </button>
            </div>
        </div>
    </div>
</div>
