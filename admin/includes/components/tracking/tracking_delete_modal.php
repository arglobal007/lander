<?php
declare(strict_types=1);

/**
 * Modern Tracking Profile Delete Confirmation Modal
 * @version 1.0.0
 */
?>
<!-- Modern Delete Confirmation Modal -->
<div id="deleteModal" onclick="if(event.target===this) closeModal();" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
        <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center mx-auto text-xl shadow-xs">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
            <h3 class="text-base font-black text-slate-900">প্রোফাইল মুছে ফেলতে চান?</h3>
            <p class="text-xs text-slate-500 mt-1">আপনি কি নিশ্চিত যে <strong id="deleteProfileName" class="text-slate-800 font-bold"></strong> মুছে ফেলবেন? এটি পুনরুদ্ধার করা যাবে না।</p>
        </div>
        <div class="flex items-center justify-center gap-2 pt-2">
            <button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">বাতিল</button>
            <button type="button" onclick="confirmDelete()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition shadow-sm cursor-pointer">মুছে ফেলুন</button>
        </div>
    </div>
</div>
