<?php
declare(strict_types=1);
?>
<!-- Order Details Modal -->
<div id="orderModal" class="fixed inset-0 bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden items-start justify-center p-2 sm:p-4 overscroll-contain" onclick="if (event.target === this) closeModal();" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100% !important; height: 100vh !important; height: 100dvh !important; max-height: 100dvh !important; z-index: 100005 !important; flex-direction: column !important; align-items: center !important; justify-content: flex-start !important; padding: 8px 10px calc(8px + env(safe-area-inset-bottom, 0px)) 10px !important; box-sizing: border-box !important; overflow: hidden !important; touch-action: pan-y; display: none;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl max-w-xl w-full shadow-2xl border border-slate-200/90 dark:border-slate-800 flex flex-col mx-auto" style="width: min(96vw, 560px) !important; max-width: 96vw !important; height: auto !important; max-height: calc(100dvh - 16px - env(safe-area-inset-bottom, 0px)) !important; max-height: calc(100vh - 16px) !important; margin: 0 auto !important; transform: none !important; left: auto !important; right: auto !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; box-sizing: border-box !important;">
        <div class="sticky top-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur px-5 py-4 border-b border-gray-100 dark:border-slate-800 flex justify-between items-center z-10 shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-box"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white" id="modalOrderNumber">অর্ডার বিস্তারিত</h2>
                    <p class="text-xs text-gray-400" id="modalOrderSource">...</p>
                </div>
            </div>
            <button type="button" onclick="closeModal()" class="w-8 h-8 rounded-full hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 flex items-center justify-center transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <div id="modalContent" class="p-5 space-y-4 overflow-y-auto flex-1" style="-webkit-overflow-scrolling: touch !important; touch-action: pan-y !important; min-height: 0 !important; flex: 1 1 auto !important; overflow-y: auto !important; overscroll-behavior-y: contain !important; max-height: calc(100dvh - 120px) !important;">
            <div class="text-center py-10">
                <i class="fas fa-spinner fa-spin text-3xl text-orange-500"></i>
                <p class="text-xs text-gray-400 mt-2 font-medium">অর্ডার ডেটা লোড হচ্ছে...</p>
            </div>
        </div>

        <div class="sticky bottom-0 bg-gray-50 dark:bg-slate-900 px-5 py-3 border-t border-gray-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2 shrink-0">
            <div class="flex gap-2">
                <button type="button" onclick="closeModal(); if (window.currentOrder) openEditOrderModal(window.currentOrder.id);" class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold flex items-center gap-1.5 shadow-sm transition" title="অর্ডার ও পণ্য এডিট করুন">
                    <i class="fas fa-edit"></i> <span data-i18n="edit_order">এডিট করুন</span>
                </button>
                <button type="button" id="modalCopyBtn" onclick="copyOrderInfo(this)" class="px-3.5 py-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fas fa-copy text-gray-500 dark:text-gray-400"></i> <span data-i18n="copy_info">কপি ইনফো</span>
                </button>
                <button type="button" onclick="printOrderSlip()" class="px-3.5 py-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fas fa-print text-gray-500 dark:text-gray-400"></i> <span data-i18n="print_slip">চালান প্রিন্ট</span>
                </button>
            </div>
            <button type="button" onclick="closeModal()" class="px-4 py-1.5 bg-gray-200 dark:bg-slate-800 hover:bg-gray-300 dark:hover:bg-slate-700 text-gray-800 dark:text-gray-200 rounded-lg text-xs font-semibold transition" data-i18n="close">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
