<?php
declare(strict_types=1);

/**
 * Employee Live Courier Tracking Popup Modal
 * Strictly < 110 lines (FAANG Modular Rule).
 */
?>
<div id="courierTrackModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs hidden z-50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-hidden shadow-2xl border border-gray-100 dark:border-slate-800 flex flex-col">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 text-white px-5 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-lg shadow-xs">
                    <i class="fas fa-satellite-dish"></i>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold flex items-center gap-2">
                        <span>লাইভ কুরিয়ার ট্র্যাকিং</span>
                        <span id="trackModalProviderBadge" class="px-2 py-0.5 bg-white text-blue-800 text-[10px] font-black rounded-full uppercase">Steadfast</span>
                    </h2>
                    <p class="text-[11px] text-blue-100">রিয়েলটাইম পার্সেল স্ট্যাটাস ও অবস্থান</p>
                </div>
            </div>
            <button type="button" onclick="closeCourierTrackModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 overflow-y-auto space-y-4 flex-1 text-xs text-gray-700 dark:text-slate-300" id="trackModalBody">
            <div class="text-center py-8 text-gray-400 dark:text-slate-500">
                <i class="fas fa-spinner fa-spin text-2xl text-blue-600 mb-2 block"></i>
                কুরিয়ার সার্ভার থেকে লাইভ ট্র্যাকিং লোড হচ্ছে...
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="p-3 bg-gray-50 dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2">
                <button type="button" id="trackModalCopyLinkBtn" onclick="copyCurrentTrackingLink()" class="px-3 py-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 hover:bg-orange-50 dark:hover:bg-slate-750 text-gray-700 dark:text-slate-300 hover:text-orange-600 dark:hover:text-orange-400 rounded-lg text-xs font-bold transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-link text-orange-500"></i>
                    <span>পাবলিক লিংক কপি</span>
                </button>
                <button type="button" id="trackModalWhatsAppBtn" onclick="sendCurrentTrackingWhatsApp()" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition shadow-2xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fab fa-whatsapp"></i>
                    <span>হোয়াটসঅ্যাপে পাঠান</span>
                </button>
            </div>
            <button type="button" onclick="closeCourierTrackModal()" class="px-4 py-1.5 bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-bold transition cursor-pointer">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
