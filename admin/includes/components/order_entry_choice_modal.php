<?php
declare(strict_types=1);

/**
 * Order Entry Mode Choice Modal Component (Admin Edition)
 * FAANG-grade dual entry selector: Single Quick Order vs Mega Bulk Paste Wizard.
 * Strictly < 120 lines (Rule 3).
 */
?>
<!-- Order Entry Mode Selection Modal -->
<div id="orderEntryChoiceModal" 
     class="fixed inset-0 z-[75] flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs hidden transition-opacity duration-200" 
     style="z-index: 75;" 
     role="dialog" 
     aria-modal="true" 
     aria-labelledby="orderEntryChoiceTitle" 
     onclick="if(event.target === this) closeOrderChoiceModal()">
    
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden transform transition-all duration-200 scale-95 opacity-0 flex flex-col" 
         id="orderEntryChoiceCard">
        
        <!-- Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white flex items-center justify-between shrink-0 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0 shadow-xs">
                    <i class="fa-solid fa-cart-plus text-lg text-white"></i>
                </div>
                <div>
                    <h3 id="orderEntryChoiceTitle" class="font-black text-base tracking-wide text-white">
                        অর্ডার এন্ট্রি মোড নির্বাচন
                    </h3>
                    <p class="text-[11px] text-orange-100 font-medium">কীভাবে অর্ডার তৈরি করতে চান নির্বাচন করুন</p>
                </div>
            </div>
            <button type="button" 
                    onclick="closeOrderChoiceModal()" 
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 active:scale-95 text-white flex items-center justify-center transition cursor-pointer" 
                    title="বন্ধ করুন">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Body: 2 Prominent Interactive Option Cards -->
        <div class="p-4 sm:p-5 grid grid-cols-1 gap-3.5 bg-slate-50/70">
            <!-- Option 1: Single Order Entry -->
            <button type="button" 
                    onclick="handleChoiceSingleOrder()" 
                    class="group text-left p-4 rounded-2xl bg-white border-2 border-slate-200/90 hover:border-orange-500 hover:shadow-md transition-all duration-200 cursor-pointer active:scale-[0.98] flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-100 to-amber-100 text-orange-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-110 transition-transform shadow-xs">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h4 class="text-sm font-black text-slate-900 group-hover:text-orange-600 transition-colors">
                            একক কুইক অর্ডার (Single Entry)
                        </h4>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-orange-100 text-orange-700 shrink-0">১টি অর্ডার</span>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        একটি মাত্র কাস্টমারের মেসেজ এআই পেস্ট বা ম্যানুয়াল তথ্য দিয়ে অবিলম্বে অর্ডার বুক করুন।
                    </p>
                </div>
                <div class="self-center text-slate-300 group-hover:text-orange-500 transition-colors text-base pl-1">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </button>

            <!-- Option 2: Mega Bulk Paste Entry -->
            <a href="bulk_orders.php?tab=bulk" 
               onclick="closeOrderChoiceModal()" 
               class="group text-left p-4 rounded-2xl bg-gradient-to-br from-amber-50 via-orange-50 to-amber-100/60 border-2 border-amber-300/80 hover:border-amber-500 hover:shadow-md transition-all duration-200 cursor-pointer active:scale-[0.98] flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center text-xl shrink-0 group-hover:scale-110 transition-transform shadow-sm">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h4 class="text-sm font-black text-slate-900 group-hover:text-amber-700 transition-colors flex items-center gap-1.5">
                            মেগা বাল্ক পেস্ট (Mega Bulk)
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        </h4>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs shrink-0">১০০-১০০০+ পার্সেল</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        একটানা শত শত মেসেজ একসাথে পেস্ট করুন। স্বয়ংক্রিয় সেপারেটর ও জেলা-থানা ডিটেকশন সহ ১-ক্লিকে প্রসেস।
                    </p>
                </div>
                <div class="self-center text-amber-500 group-hover:text-amber-700 transition-colors text-base pl-1">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
            </a>
        </div>

        <!-- Footer / Keyboard Shortcut Hint -->
        <div class="px-5 py-3 bg-white border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span class="flex items-center gap-1.5 text-[11px]">
                <i class="fa-regular fa-keyboard text-slate-400"></i>
                <span>কীবোর্ড <kbd class="px-1.5 py-0.5 bg-slate-100 rounded border border-slate-200 font-mono text-[10px]">ESC</kbd> চাপুন</span>
            </span>
            <button type="button" 
                    onclick="closeOrderChoiceModal()" 
                    class="text-xs font-bold text-slate-600 hover:text-slate-900 px-3 py-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                বাতিল
            </button>
        </div>
    </div>
</div>

<script>
window.openOrderChoiceModal = function openOrderChoiceModal() {
    const modal = document.getElementById('orderEntryChoiceModal');
    const card = document.getElementById('orderEntryChoiceCard');
    if (!modal || !card) return;
    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        card.classList.remove('scale-95', 'opacity-0');
        card.classList.add('scale-100', 'opacity-100');
    });
};

window.closeOrderChoiceModal = function closeOrderChoiceModal() {
    const modal = document.getElementById('orderEntryChoiceModal');
    const card = document.getElementById('orderEntryChoiceCard');
    if (!modal || !card) return;
    card.classList.remove('scale-100', 'opacity-100');
    card.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 150);
};

window.handleChoiceSingleOrder = function handleChoiceSingleOrder() {
    const modal = document.getElementById('orderEntryChoiceModal');
    if (modal) modal.classList.add('hidden');
    if (typeof window.openManualOrderModal === 'function') {
        window.openManualOrderModal();
    }
};

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('orderEntryChoiceModal');
        if (modal && !modal.classList.contains('hidden')) {
            closeOrderChoiceModal();
        }
    }
});
</script>
