<?php
declare(strict_types=1);

/**
 * Sector 2: FAANG Grade Courier Dispatch & Shipping Sticker Modal
 * Displays real-time Consignment IDs from Steadfast / Pathao immediately after push.
 * Provides 1-click 16-Up & 24-Up A4 Sticker Print, 1-click Copy Packing Data, and CSV Export.
 * Fully responsive for mobile and desktop frames.
 * Complies with FAANG Modular Rule 3 (< 150 lines).
 */
?>
<div id="courierDispatchSuccessModal" class="fixed inset-0 z-[9999] bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-2 sm:p-4 md:p-6 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-300 w-full max-w-6xl max-h-[95vh] flex flex-col overflow-hidden animate__animated animate__fadeInUp animate__faster">
        
        <!-- Luxury Header -->
        <div class="px-4 py-3.5 sm:px-6 sm:py-4 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-700/80 shadow-md">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-orange-500/20 border border-orange-500/40 text-orange-400 flex items-center justify-center text-lg shrink-0 shadow-inner">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-black tracking-tight leading-tight flex items-center gap-2">
                        <span>কুরিয়ার বুকিং সফল ও লাইভ পার্সেল ট্র্যাকিং</span>
                        <span id="cdm_provider_badge" class="px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-orange-500 text-white shadow-xs">STEADFAST</span>
                    </h3>
                    <p class="text-[11px] text-slate-300 font-medium">প্রতিটি পার্সেলের কুরিয়ার আইডি (CID) তৈরি হয়েছে। এখান থেকে সরাসরি প্রিন্ট বা কপি করুন।</p>
                </div>
            </div>
            <button type="button" onclick="window.CourierInstantManifestModal?.close()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer" title="বন্ধ করুন">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Action Toolbar & Quick Counters -->
        <div class="p-3 sm:px-6 sm:py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <!-- Counters -->
            <div class="flex items-center gap-2 sm:gap-3 text-xs font-bold text-slate-700">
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
                <!-- 24-Up Sticker Print (Default Primary) -->
                <a id="cdm_print_24_btn" href="#" target="_blank" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-emerald-600/30 active:scale-95 cursor-pointer" title="প্রতি A4 পেজে ২৪টি সাশ্রয়ী স্টিকার প্রিন্ট করুন (ডিফল্ট)">
                    <i class="fa-solid fa-print"></i>
                    <span>🖨️ ২৪-পিস স্টিকার (ডিফল্ট)</span>
                </a>

                <!-- 16-Up Sticker Print (Alternative) -->
                <a id="cdm_print_16_btn" href="#" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition flex items-center gap-1.5 border border-slate-300 shadow-2xs active:scale-95 cursor-pointer" title="প্রতি A4 পেজে ১৬টি স্টিকার প্রিন্ট করুন">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>১৬-পিস A4 স্টিকার</span>
                </a>

                <!-- Copy Packing Data -->
                <button type="button" onclick="window.CourierInstantManifestModal?.copyManifestText()" class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95" title="পার্সেলের গায়ে মার্কার দিয়ে লেখার জন্য কপি করুন">
                    <i class="fa-solid fa-copy"></i>
                    <span class="hidden sm:inline">কপি প্যাকিং ডাটা</span>
                </button>

                <!-- CSV Download -->
                <button type="button" onclick="window.CourierInstantManifestModal?.downloadCsv()" class="px-3 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs cursor-pointer active:scale-95" title="ওয়্যারহাউস এক্সেল/CSV ডাউনলোড">
                    <i class="fa-solid fa-file-excel"></i>
                    <span class="hidden sm:inline">এক্সেল CSV</span>
                </button>
            </div>
        </div>

        <!-- Scrollable Sticker Cards Grid (Responsive 1-Col Mobile, 2-Col Desktop) -->
        <div class="p-3 sm:p-5 overflow-y-auto flex-1 bg-slate-100/70">
            <div id="cdm_parcels_list" class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                <!-- Dynamic Shipping Sticker Cards rendered by CourierInstantManifestModal.js -->
            </div>
        </div>

        <!-- Footer -->
        <div class="px-4 py-2.5 sm:px-6 bg-white border-t border-slate-200 flex items-center justify-between shrink-0 text-xs text-slate-500">
            <span class="font-medium flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span class="hidden sm:inline">কুরিয়ার সিস্টেমে পার্সেল এন্ট্রি সম্পন্ন হয়েছে। স্টিকার প্রিন্ট করুন অথবা পার্সেলের গায়ে কোড লিখে দিন।</span>
                <span class="sm:hidden">পার্সেল এন্ট্রি কনফার্মড!</span>
            </span>
            <button type="button" onclick="window.CourierInstantManifestModal?.close()" class="px-4 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-300 transition cursor-pointer">
                বন্ধ করুন
            </button>
        </div>

    </div>
</div>