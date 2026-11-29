<?php
declare(strict_types=1);

/**
 * Bulk Dispatch & Sticker Print Hub Modal
 * Instant 1-click A4 12-up sticker printing & warehouse manifest export.
 * Strictly Rule 3 Compliant (< 100 lines).
 */
?>
<!-- Instant Dispatch & Sticker Print Hub Modal -->
<div id="bulkDispatchSuccessModal" class="hidden fixed inset-0 z-[100005] bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overscroll-contain">
    <div class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col transform transition-all">
        <!-- Header Banner -->
        <div class="px-6 py-5 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center text-white text-xl shadow-inner shrink-0">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-black tracking-wide">অভিনন্দন! বাল্ক অর্ডার সম্পন্ন!</h3>
                    <p class="text-xs text-emerald-100 font-medium">ব্যাচ ট্র্যাকিং: <span id="successBatchCode" class="font-mono font-bold tracking-wider">BAT-0000</span></p>
                </div>
            </div>
            <button type="button" onclick="closeBulkSuccessModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Body Summary Cards -->
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50">
                    <span class="text-xs text-emerald-700 dark:text-emerald-400 font-bold block">সফল অর্ডার</span>
                    <span id="successCreatedCount" class="text-2xl font-black text-emerald-700 dark:text-emerald-300">0টি</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50">
                    <span class="text-xs text-amber-700 dark:text-amber-400 font-bold block">মোট মূল্য (COD)</span>
                    <span id="successTotalAmount" class="text-2xl font-black text-amber-700 dark:text-amber-300">৳0</span>
                </div>
            </div>

            <!-- Live Courier Dispatch Feedback Banner -->
            <div id="successCourierBannerBox"></div>

            <p class="text-xs text-slate-500 dark:text-slate-400 text-center font-medium">
                অর্ডারগুলো ডাটাবেজে ও কুরিয়ার কিউতে সফলভাবে সংরক্ষিত হয়েছে। এখনই ওয়্যারহাউজের জন্য পার্সেল স্টিকার প্রিন্ট দিন।
            </p>

            <!-- Actions Grid: 24-Up (Default Primary) & 16-Up Instant Print -->
            <div class="space-y-2 pt-2">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <a id="successPrint24Btn" href="#" target="_blank" class="py-3 px-3 rounded-2xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-700 hover:to-teal-800 text-white font-black text-xs flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/30 transition active:scale-97">
                        <i class="fa-solid fa-print"></i>
                        <span>🖨️ ২৪-পিস স্টিকার (ডিফল্ট)</span>
                    </a>
                    <a id="successPrint16Btn" href="#" target="_blank" class="py-3 px-3 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 font-bold text-xs flex items-center justify-center gap-2 border border-slate-300 dark:border-slate-700 transition active:scale-97">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>১৬-পিস স্টিকার (৪×৪)</span>
                    </a>
                </div>

                <!-- One-Click WhatsApp Packaging Copy & CSV Export -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button type="button" onclick="BulkOrdersSubmitter.copySuccessOrdersWhatsApp()" class="py-2.5 px-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 hover:bg-emerald-100 text-emerald-800 dark:text-emerald-200 font-bold text-xs flex items-center justify-center gap-2 transition active:scale-97 cursor-pointer">
                        <i class="fa-brands fa-whatsapp text-emerald-600 text-sm"></i>
                        <span>📋 কোডসহ WhatsApp কপি</span>
                    </button>
                    <button type="button" onclick="BulkOrdersSubmitter.exportSuccessOrdersCsv()" class="py-2.5 px-3 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-300 dark:border-blue-700 hover:bg-blue-100 text-blue-800 dark:text-blue-200 font-bold text-xs flex items-center justify-center gap-2 transition active:scale-97 cursor-pointer">
                        <i class="fa-solid fa-file-csv text-blue-600 text-sm"></i>
                        <span>📊 প্যাকার CSV ডাউনলোড</span>
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <a id="successPrintStickerBtn" href="#" target="_blank" class="py-2 px-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 font-bold text-[11px] flex items-center justify-center gap-1.5 transition active:scale-97">
                        <i class="fa-solid fa-barcode text-slate-500"></i>
                        <span>১২-পিস</span>
                    </a>
                    <a id="successPrintManifestBtn" href="#" target="_blank" class="py-2 px-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 font-bold text-[11px] flex items-center justify-center gap-1.5 transition active:scale-97">
                        <i class="fa-solid fa-file-invoice text-indigo-500"></i>
                        <span>ডিসপ্যাচ শিট</span>
                    </a>
                    <a id="successViewOrdersBtn" href="orders.php" class="py-2 px-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 font-bold text-[11px] flex items-center justify-center gap-1.5 transition active:scale-97">
                        <i class="fa-solid fa-list-check text-blue-500"></i>
                        <span>অর্ডার লিস্ট</span>
                    </a>
                </div>

                <button type="button" onclick="closeBulkSuccessModal(); if (typeof clearMegaPaste === 'function') clearMegaPaste();" class="w-full py-2 text-xs font-bold text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 text-center transition">
                    + পরবর্তী ব্যাচ পেস্ট করুন (Paste Another Batch)
                </button>
            </div>
        </div>
    </div>
</div>
