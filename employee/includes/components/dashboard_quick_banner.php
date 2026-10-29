<?php
declare(strict_types=1);

/**
 * Employee Dashboard Quick Order Entry Banner Component
 * Included by employee/dashboard.php
 */
?>
<div class="mb-5 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 rounded-2xl p-3.5 sm:p-4 text-white shadow-md flex flex-col sm:flex-row items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0 w-full sm:w-auto">
        <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-lg shadow-inner shrink-0">
            <i class="fas fa-cart-plus"></i>
        </div>
        <div class="min-w-0">
            <h2 class="text-sm sm:text-base font-black tracking-tight leading-tight">অর্ডার এন্ট্রি ও প্রসেসিং ডেস্ক</h2>
            <p class="text-[11px] sm:text-xs text-orange-100 mt-0.5 truncate">নতুন কাস্টমার অর্ডার এন্ট্রি অথবা বাল্ক পেস্ট করুন</p>
        </div>
    </div>
    <div class="flex items-center gap-2 w-full sm:w-auto justify-end shrink-0">
        <button type="button" onclick="if(typeof openOrderChoiceModal==='function'){openOrderChoiceModal();}else{openManualOrderModal(false);}" class="flex-1 sm:flex-none px-3.5 py-2 bg-white text-orange-700 hover:bg-orange-50 active:scale-95 rounded-xl font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
            <i class="fas fa-plus text-xs text-orange-600"></i> <span>নতুন অর্ডার এন্ট্রি</span>
        </button>
        <a href="bulk_orders.php?tab=bulk" class="flex-1 sm:flex-none px-3.5 py-2 bg-slate-900 hover:bg-slate-800 active:scale-95 text-white rounded-xl font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-1.5">
            <i class="fas fa-bolt text-amber-400"></i> <span>বাল্ক মেগা এন্ট্রি</span>
        </a>
    </div>
</div>
