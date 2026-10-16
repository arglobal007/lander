<?php
declare(strict_types=1);

/**
 * Enterprise Omni-Inbox Snooze / Later Modal Partial
 */
?>
<!-- Modal: Snooze / Later -->
<div id="modalSnooze" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h4 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-clock text-amber-500"></i> চ্যাট কখন ফিরে আসবে? (Snooze)
            </h4>
            <button type="button" onclick="document.getElementById('modalSnooze').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p class="text-xs text-slate-500">নির্দিষ্ট সময় পার হলে চ্যাট আবার ইনবক্সের সবার উপরে ভেসে উঠবে।</p>
        <div class="space-y-1.5 text-xs">
            <button type="button" onclick="InboxDesk.applySnooze(30, '30 মিনিট পরে')" class="w-full p-2.5 text-left rounded-xl bg-slate-50 hover:bg-amber-50 hover:text-amber-900 font-bold flex items-center justify-between">
                <span>৩০ মিনিট পরে</span> <span class="text-slate-400 font-normal">৩:৩০ PM</span>
            </button>
            <button type="button" onclick="InboxDesk.applySnooze(60, '১ ঘণ্টা পরে')" class="w-full p-2.5 text-left rounded-xl bg-slate-50 hover:bg-amber-50 hover:text-amber-900 font-bold flex items-center justify-between">
                <span>১ ঘণ্টা পরে</span> <span class="text-slate-400 font-normal">৪:০০ PM</span>
            </button>
            <button type="button" onclick="InboxDesk.applySnooze(180, '৩ ঘণ্টা পরে')" class="w-full p-2.5 text-left rounded-xl bg-slate-50 hover:bg-amber-50 hover:text-amber-900 font-bold flex items-center justify-between">
                <span>৩ ঘণ্টা পরে</span> <span class="text-slate-400 font-normal">৬:০০ PM</span>
            </button>
            <button type="button" onclick="InboxDesk.applySnooze(1440, 'আগামীকাল সকাল ৯টা')" class="w-full p-2.5 text-left rounded-xl bg-slate-50 hover:bg-amber-50 hover:text-amber-900 font-bold flex items-center justify-between">
                <span>আগামীকাল সকাল ৯টা</span> <span class="text-slate-400 font-normal">Tomorrow</span>
            </button>
        </div>
    </div>
</div>
