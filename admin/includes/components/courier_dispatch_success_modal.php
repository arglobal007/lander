<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Instant Dispatch & Packing Radar Modal
 * Displays real-time Consignment IDs from Steadfast / Pathao immediately after push.
 * Provides 1-click Print Stickers, 1-click Copy Packing Data, and 1-click CSV Export.
 * Complies with FAANG Modular Rule 3 (< 150 lines).
 */
?>
<div id="courierDispatchSuccessModal" class="fixed inset-0 z-[9999] bg-slate-950/70 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-5 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden animate__animated animate__fadeInUp animate__faster">
        
        <!-- Header -->
        <div class="p-4 sm:p-5 bg-gradient-to-r from-orange-600 via-amber-600 to-orange-700 text-white flex items-center justify-between shrink-0 shadow-md">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-xl shrink-0 shadow-inner">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-black tracking-tight leading-tight flex items-center gap-2">
                        <span>কুরিয়ার বুকিং সফল হয়েছে!</span>
                        <span id="cdm_provider_badge" class="px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-white text-orange-700 shadow-xs">STEADFAST</span>
                    </h3>
                    <p class="text-xs text-orange-100 font-medium">পার্সেল আইডিগুলো সরাসরি কুরিয়ার সার্ভার থেকে জেনারেট হয়েছে।</p>
                </div>
            </div>
            <button type="button" onclick="window.CourierInstantManifestModal?.close()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition cursor-pointer" title="বন্ধ করুন">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Action Toolbar & Quick Counters -->
        <div class="p-3 sm:p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2 sm:gap-4 text-xs font-bold text-slate-700">
                <div class="flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-400">মোট পার্সেল:</span>
                    <span id="cdm_total_count" class="font-black text-slate-900 font-mono text-sm">0</span>
                </div>
                <div class="flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-400">মোট COD:</span>
                    <span class="font-black text-emerald-700 font-mono text-sm">৳<span id="cdm_total_amount">0</span></span>
                </div>
            </div>

            <!-- Instant Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.CourierInstantManifestModal?.copyManifestText()" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95" title="পার্সেলের গায়ে হাতে লেখার জন্য সম্পূর্ণ ডাটা কপি করুন">
                    <i class="fa-solid fa-copy"></i>
                    <span>কপি প্যাকিং ডাটা</span>
                </button>
                <button type="button" onclick="window.CourierInstantManifestModal?.downloadCsv()" class="px-3 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95" title="প্যাকার এক্সেল/CSV ফাইল ডাউনলোড">
                    <i class="fa-solid fa-file-excel"></i>
                    <span class="hidden sm:inline">এক্সেল CSV</span>
                </button>
                <a id="cdm_print_stickers_btn" href="#" target="_blank" class="px-4 py-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-orange-500/20 active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-print"></i>
                    <span>প্রিন্ট স্টিকার (A4)</span>
                </a>
            </div>
        </div>

        <!-- Scrollable Order List with High-Visibility Consignment IDs -->
        <div class="p-3 sm:p-5 overflow-y-auto flex-1 divide-y divide-slate-100 space-y-2" id="cdm_parcels_list">
            <!-- Dynamic Parcel Cards rendered by CourierInstantManifestModal.js -->
        </div>

        <!-- Footer -->
        <div class="p-3 bg-slate-100 border-t border-slate-200 flex items-center justify-between shrink-0 text-xs text-slate-500">
            <span class="font-medium"><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i>কুরিয়ারে পার্সেল বুকিং কনফার্ম করা হয়েছে।</span>
            <button type="button" onclick="window.CourierInstantManifestModal?.close()" class="px-4 py-1.5 rounded-xl bg-white hover:bg-slate-200 text-slate-700 font-bold border border-slate-300 transition cursor-pointer">
                বন্ধ করুন
            </button>
        </div>

    </div>
</div>
