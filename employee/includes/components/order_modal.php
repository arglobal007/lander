<?php
declare(strict_types=1);
?>
<!-- Order Details Modal -->
<div id="orderModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl max-w-xl w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-gray-100 flex flex-col">
        <div class="sticky top-0 bg-white/95 backdrop-blur px-5 py-4 border-b flex justify-between items-center z-10">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-sm">
                    <i class="fas fa-box"></i>
                </span>
                <div>
                    <h2 class="text-base font-bold text-gray-900" id="modalOrderNumber">অর্ডার বিস্তারিত</h2>
                    <p class="text-xs text-gray-400" id="modalOrderSource">...</p>
                </div>
            </div>
            <button onclick="closeModal()" class="w-8 h-8 rounded-full hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <div id="modalContent" class="p-5 space-y-4">
            <div class="text-center py-10">
                <i class="fas fa-spinner fa-spin text-3xl text-orange-500"></i>
                <p class="text-xs text-gray-400 mt-2 font-medium">অর্ডার ডেটা লোড হচ্ছে...</p>
            </div>
        </div>

        <div class="sticky bottom-0 bg-gray-50 px-5 py-3 border-t flex flex-wrap justify-between items-center gap-2">
            <div class="flex gap-2">
                <button onclick="closeModal(); if (window.currentOrder) openEditOrderModal(window.currentOrder.id);" class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold flex items-center gap-1.5 shadow-sm transition" title="অর্ডার ও পণ্য এডিট করুন">
                    <i class="fas fa-edit"></i> <span data-i18n="edit_order">এডিট করুন</span>
                </button>
                <button id="modalCopyBtn" onclick="copyOrderInfo(this)" class="px-3.5 py-1.5 bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fas fa-copy text-gray-500"></i> <span data-i18n="copy_info">কপি ইনফো</span>
                </button>
                <button onclick="printOrderSlip()" class="px-3.5 py-1.5 bg-white border border-gray-200 text-gray-700 hover:bg-gray-100 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
                    <i class="fas fa-print text-gray-500"></i> <span data-i18n="print_slip">চালান প্রিন্ট</span>
                </button>
            </div>
            <button onclick="closeModal()" class="px-4 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg text-xs font-semibold transition" data-i18n="close">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
