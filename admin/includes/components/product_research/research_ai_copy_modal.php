<?php
declare(strict_types=1);

/**
 * 1-Click AI Bangla Viral Hooks, Facebook Primary Copy & WhatsApp Script Modal
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 95 lines)
 */
?>
<div id="aiCopyModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-xl w-full p-5 sm:p-6 shadow-xl border border-slate-200 space-y-4 max-h-[90vh] flex flex-col">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 shrink-0">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm sm:text-base text-slate-800">AI বাংলা ভাইরাল হুক ও অ্যাড কপি জেনারেটর</h3>
                    <p id="ai_copy_prod_title" class="text-[11px] text-indigo-600 font-semibold font-mono">Product Name</p>
                </div>
            </div>
            <button type="button" onclick="window.LanderResearch.closeAiCopyModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Scrollable Generated Content -->
        <div class="flex-1 overflow-y-auto space-y-4 text-xs pr-1">
            <!-- 1. Video Hooks -->
            <div class="p-3.5 bg-indigo-50/50 rounded-xl border border-indigo-100 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-indigo-900 flex items-center gap-1.5"><i class="fa-solid fa-video text-indigo-600"></i> প্রথম ৩ সেকেন্ডের ভিডিও হুক (Viral Hooks):</span>
                    <button type="button" onclick="window.LanderResearch.copyGeneratedSection('ai_hooks_content', this)" class="px-2 py-0.5 bg-white text-indigo-700 font-bold rounded border border-indigo-200 hover:bg-indigo-50 transition cursor-pointer">
                        <i class="fa-regular fa-copy"></i> কপি
                    </button>
                </div>
                <div id="ai_hooks_content" class="text-slate-700 space-y-1.5 font-medium leading-relaxed">
                    <!-- Populated via JS -->
                </div>
            </div>

            <!-- 2. Facebook Primary Text -->
            <div class="p-3.5 bg-blue-50/50 rounded-xl border border-blue-100 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-blue-900 flex items-center gap-1.5"><i class="fa-brands fa-facebook text-blue-600"></i> ফেসবুক অ্যাড প্রাইমারি কপি (Ad Copy):</span>
                    <button type="button" onclick="window.LanderResearch.copyGeneratedSection('ai_ad_copy_content', this)" class="px-2 py-0.5 bg-white text-blue-700 font-bold rounded border border-blue-200 hover:bg-blue-50 transition cursor-pointer">
                        <i class="fa-regular fa-copy"></i> কপি
                    </button>
                </div>
                <div id="ai_ad_copy_content" class="text-slate-700 whitespace-pre-line font-medium leading-relaxed bg-white p-3 rounded-lg border border-blue-100/70">
                    <!-- Populated via JS -->
                </div>
            </div>

            <!-- 3. WhatsApp Closing Script -->
            <div class="p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-100 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-emerald-900 flex items-center gap-1.5"><i class="fa-brands fa-whatsapp text-emerald-600"></i> হোয়াটসঅ্যাপ কনভার্শন স্ক্রিপ্ট (Sales Script):</span>
                    <button type="button" onclick="window.LanderResearch.copyGeneratedSection('ai_wa_script_content', this)" class="px-2 py-0.5 bg-white text-emerald-700 font-bold rounded border border-emerald-200 hover:bg-emerald-50 transition cursor-pointer">
                        <i class="fa-regular fa-copy"></i> কপি
                    </button>
                </div>
                <div id="ai_wa_script_content" class="text-slate-700 whitespace-pre-line font-medium leading-relaxed bg-white p-3 rounded-lg border border-emerald-100/70">
                    <!-- Populated via JS -->
                </div>
            </div>

            <!-- 4. Video Ad Storyboard (TikTok/Reels) -->
            <div class="p-3.5 bg-purple-50/50 rounded-xl border border-purple-100 space-y-2">
                <div class="flex justify-between items-center">
                    <span class="font-bold text-purple-900 flex items-center gap-1.5"><i class="fa-solid fa-clapperboard text-purple-600"></i> ৪-দৃশ্যের মোবাইল ভিডিও শুট স্ক্রিপ্ট (Reels/TikTok Storyboard):</span>
                    <button type="button" onclick="window.LanderResearch.copyGeneratedSection('ai_storyboard_content', this)" class="px-2 py-0.5 bg-white text-purple-700 font-bold rounded border border-purple-200 hover:bg-purple-50 transition cursor-pointer">
                        <i class="fa-regular fa-copy"></i> কপি
                    </button>
                </div>
                <div id="ai_storyboard_content" class="text-slate-700 whitespace-pre-line font-medium leading-relaxed bg-white p-3 rounded-lg border border-purple-100/70 font-mono text-[11px]">
                    <!-- Populated via JS -->
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="pt-2 border-t border-slate-100 flex justify-end shrink-0">
            <button type="button" onclick="window.LanderResearch.closeAiCopyModal()" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 cursor-pointer">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
