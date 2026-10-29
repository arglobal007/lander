<?php
declare(strict_types=1);

/**
 * Component: Profile Editor Sticky Actions & JSON Preview Sidebar
 * Modular component extracted from profile_editor_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- Right Side: Sticky Save Actions & Live JSON Inspector (4 cols) -->
<div class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
    <!-- Save Action Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-4">
        <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
            <i class="fa-solid fa-bolt text-amber-500"></i> অ্যাকশন ও প্রকাশনা
        </h3>
        <div class="space-y-2.5">
            <button type="button" onclick="window.saveConfiguration()" id="btnSaveBottom" class="w-full py-3 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 rounded-xl text-sm font-bold text-white transition shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>কনফিগারেশন সংরক্ষণ করুন</span>
            </button>
            <a href="tracking_profiles.php" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> প্রোফাইল তালিকায় ফিরুন
            </a>
        </div>
        <div class="p-3 bg-amber-50/70 border border-amber-200/60 rounded-xl text-[11px] text-amber-800 leading-relaxed flex items-start gap-2">
            <i class="fa-solid fa-shield-halved text-amber-600 mt-0.5 text-xs"></i>
            <span>ক্রেডেনশিয়ালস নিরাপদে স্টোর হবে এবং ল্যান্ডিং পেজে স্বয়ংক্রিয়ভাবে ইনজেক্ট হবে।</span>
        </div>
    </div>

    <!-- Live JSON Inspector Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-code text-indigo-600"></i> লাইভ JSON স্ট্রাকচার
            </h3>
            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                Live Preview
            </span>
        </div>
        <label for="json_preview" class="sr-only">লাইভ JSON স্ট্রাকচার প্রিভিউ</label>
        <textarea id="json_preview" name="json_preview" aria-label="লাইভ JSON স্ট্রাকচার প্রিভিউ" readonly rows="8" class="w-full p-3 bg-slate-900 border border-slate-800 text-emerald-400 font-mono text-[11px] rounded-xl focus:outline-none resize-none leading-relaxed select-all"></textarea>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.copyJsonPreview()" class="flex-1 py-2 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-regular fa-copy"></i> কপি JSON
            </button>
            <button type="button" onclick="window.downloadJsonPreview()" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition flex items-center justify-center gap-1 cursor-pointer" title="ডাউনলোড .json">
                <i class="fa-solid fa-download"></i>
            </button>
        </div>
    </div>
</div>
