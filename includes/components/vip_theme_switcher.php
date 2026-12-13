<?php
declare(strict_types=1);

/**
 * VIP Theme Switcher Popover Component
 * 1-Tap theme personalization for Admin & Employee panels.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 */
?>
<div class="relative shrink-0" x-data="{ themePopoverOpen: false }">
    <button type="button" 
            @click="themePopoverOpen = !themePopoverOpen" 
            class="flex items-center justify-center p-1.5 sm:p-2 rounded-xl text-white/90 hover:text-white hover:bg-white/10 transition active:scale-95 focus:outline-none" 
            title="ভিআইপি থিম কাস্টমাইজেশন">
        <i class="fa-solid fa-palette text-xs sm:text-base"></i>
    </button>

    <!-- Theme Popover Dropdown -->
    <div x-show="themePopoverOpen" 
         @click.away="themePopoverOpen = false" 
         x-cloak 
         x-transition:enter="transition ease-out duration-150" 
         x-transition:enter-start="opacity-0 translate-y-1 scale-95" 
         x-transition:enter-end="opacity-100 translate-y-0 scale-100" 
         class="absolute right-0 mt-2 w-64 rounded-2xl bg-white shadow-2xl border border-slate-200/90 py-2.5 z-50 text-slate-800 text-xs divide-y divide-slate-100 select-none">
        
        <div class="px-3.5 py-1.5 flex items-center justify-between">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">🎨 ভিআইপি থিম প্যালেট</span>
            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800">VIP Pro</span>
        </div>

        <div class="py-1.5 space-y-0.5 px-1.5">
            <!-- Theme 1: Royal Flame -->
            <button type="button" 
                    data-vip-theme-option="royal" 
                    onclick="window.setVipTheme('royal');" 
                    @click="themePopoverOpen = false" 
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl hover:bg-orange-50/80 transition text-left cursor-pointer group">
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-gradient-to-tr from-amber-500 to-orange-600 ring-2 ring-orange-200 shrink-0"></span>
                    <div>
                        <div class="font-extrabold text-slate-900 group-hover:text-orange-600 transition">রয়্যাল ফ্লেম</div>
                        <div class="text-[10px] text-slate-400">অরেঞ্জ ও গোল্ডেন অ্যাম্বার</div>
                    </div>
                </div>
                <i class="fa-solid fa-check text-orange-600 text-xs vip-theme-check" style="display:none"></i>
            </button>

            <!-- Theme 2: Sapphire Executive -->
            <button type="button" 
                    data-vip-theme-option="sapphire" 
                    onclick="window.setVipTheme('sapphire');" 
                    @click="themePopoverOpen = false" 
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl hover:bg-blue-50/80 transition text-left cursor-pointer group">
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 ring-2 ring-blue-200 shrink-0"></span>
                    <div>
                        <div class="font-extrabold text-slate-900 group-hover:text-blue-600 transition">স্যাফায়ার এক্সিকিউটিভ</div>
                        <div class="text-[10px] text-slate-400">কর্পোরেট রয়্যাল ব্লু</div>
                    </div>
                </div>
                <i class="fa-solid fa-check text-blue-600 text-xs vip-theme-check" style="display:none"></i>
            </button>

            <!-- Theme 3: Emerald Commerce -->
            <button type="button" 
                    data-vip-theme-option="emerald" 
                    onclick="window.setVipTheme('emerald');" 
                    @click="themePopoverOpen = false" 
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl hover:bg-emerald-50/80 transition text-left cursor-pointer group">
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-gradient-to-tr from-emerald-600 to-teal-500 ring-2 ring-emerald-200 shrink-0"></span>
                    <div>
                        <div class="font-extrabold text-slate-900 group-hover:text-emerald-600 transition">এমারেল্ড লাক্সারি</div>
                        <div class="text-[10px] text-slate-400">মিন্ট ও হাই-টেক গ্রিন</div>
                    </div>
                </div>
                <i class="fa-solid fa-check text-emerald-600 text-xs vip-theme-check" style="display:none"></i>
            </button>

            <!-- Theme 4: Midnight Obsidian -->
            <button type="button" 
                    data-vip-theme-option="midnight" 
                    onclick="window.setVipTheme('midnight');" 
                    @click="themePopoverOpen = false" 
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl hover:bg-indigo-50/80 transition text-left cursor-pointer group">
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-full bg-gradient-to-tr from-slate-900 to-indigo-950 ring-2 ring-slate-400 shrink-0"></span>
                    <div>
                        <div class="font-extrabold text-slate-900 group-hover:text-indigo-600 transition">মিডনাইট অবসিডিয়ান</div>
                        <div class="text-[10px] text-slate-400">ডিপ লাক্সারি ডার্ক গ্লাস</div>
                    </div>
                </div>
                <i class="fa-solid fa-check text-indigo-600 text-xs vip-theme-check" style="display:none"></i>
            </button>
        </div>
    </div>
</div>
<script>
// Auto-highlight active theme on popover render
document.addEventListener('DOMContentLoaded', function() {
    if (typeof window.getVipTheme === 'function') {
        const cur = window.getVipTheme();
        const activeOpt = document.querySelector(`[data-vip-theme-option="${cur}"]`);
        if (activeOpt) {
            const chk = activeOpt.querySelector('.vip-theme-check');
            if (chk) { chk.classList.remove('hidden'); chk.style.display = 'inline-block'; }
        }
    }
});
</script>
