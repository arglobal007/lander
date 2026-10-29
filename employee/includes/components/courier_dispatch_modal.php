<?php
declare(strict_types=1);

/**
 * Employee Quick Courier Dispatch Modal Component
 * Strictly < 80 lines (FAANG Modular Rule).
 */
?>
<div id="courierDispatchModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs hidden z-50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-gray-100 dark:border-slate-800 flex flex-col">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-purple-600 via-indigo-600 to-purple-700 text-white px-5 py-4 flex justify-between items-center">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-lg shadow-xs">
                    <i class="fas fa-paper-plane"></i>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold flex items-center gap-1.5">
                        <span>কুরিয়ারে পার্সেল বুকিং</span>
                    </h2>
                    <p class="text-[11px] text-purple-100" id="dispatchModalSubtitle">অর্ডার বুকিং কনফার্ম করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeCourierDispatchModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Form Body -->
        <form id="courierDispatchForm" onsubmit="submitCourierDispatch(event)" class="p-5 space-y-4 text-xs">
            <input type="hidden" id="dispatchOrderId" value="">

            <!-- Provider Selection -->
            <div>
                <label class="block font-bold text-gray-700 dark:text-slate-300 mb-1">কুরিয়ার সার্ভিস বাছাই করুন:</label>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-2.5 border-2 border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 rounded-xl cursor-pointer">
                        <input type="radio" name="dispatchProvider" value="steadfast" checked class="text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <p class="font-black text-gray-800 dark:text-slate-100">Steadfast</p>
                            <p class="text-[10px] text-gray-500 dark:text-slate-400">স্ট্যান্ডার্ড হোম ডেলিভারি</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 border border-gray-200 dark:border-slate-700 dark:bg-slate-800 hover:border-red-400 rounded-xl cursor-pointer">
                        <input type="radio" name="dispatchProvider" value="pathao" class="text-red-600 focus:ring-red-500">
                        <div>
                            <p class="font-black text-gray-800 dark:text-slate-100">Pathao Aladdin</p>
                            <p class="text-[10px] text-gray-500 dark:text-slate-400">অন-ডিমান্ড এক্সপ্রেস</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Delivery Note -->
            <div>
                <label for="dispatchNoteInput" class="block font-bold text-gray-700 dark:text-slate-300 mb-1">ডেলিভারি নোট / স্পেশাল ইনস্ট্রাকশন (ঐচ্ছিক):</label>
                <input type="text" id="dispatchNoteInput" name="dispatch_note" autocomplete="off" placeholder="যেমন: সন্ধ্যায় ডেলিভারি করবেন, কাস্টমার খুলে দেখে নিবেন" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-1 focus:ring-purple-500">
            </div>

            <!-- Footer Actions -->
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeCourierDispatchModal()" class="px-4 py-2 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-slate-300 rounded-xl font-bold transition cursor-pointer">
                    বাতিল
                </button>
                <button type="submit" id="dispatchSubmitBtn" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-check"></i>
                    <span>বুকিং কনফার্ম করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
