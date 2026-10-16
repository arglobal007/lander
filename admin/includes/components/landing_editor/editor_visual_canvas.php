<?php
declare(strict_types=1);

/**
 * Component: Landing Editor Visual Canvas & Phone Frame
 * Extracted from editor_form_view.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<div id="visual-canvas-wrapper" class="hidden space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-100 p-3 rounded-xl border border-slate-200">
        <div>
            <h2 class="text-base font-bold text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-indigo-600"></i>
                <span>Visual Phone Frame Builder</span>
            </h2>
            <p class="text-xs text-gray-600">যেকোনো লেখায় ক্লিক করে এডিট করুন • ছবিতে ক্লিক করে ছবি বদলান • ভিডিওতে ক্লিক করে ভিডিও বদলান</p>
        </div>
        <!-- Device Viewport Toggle (Phone Frame vs Desktop) -->
        <div class="inline-flex p-1 bg-white rounded-xl border border-slate-200 shadow-sm text-xs font-semibold">
            <button type="button" id="canvas-device-mobile-btn" class="px-3 py-1.5 rounded-lg transition bg-indigo-600 text-white shadow-sm flex items-center gap-1.5" title="Switch to Mobile Phone Frame (390px)">
                <i class="fa-solid fa-mobile-screen-button"></i>
                <span>Phone Frame (390px)</span>
            </button>
            <button type="button" id="canvas-device-desktop-btn" class="px-3 py-1.5 rounded-lg transition text-slate-600 hover:text-slate-900 flex items-center gap-1.5" title="Switch to Full Desktop View">
                <i class="fa-solid fa-desktop"></i>
                <span>Desktop (Full)</span>
            </button>
        </div>
    </div>

    <!-- Canvas Container (Phone Frame styling by default for mobile focus) -->
    <div id="visual-canvas-outer" class="transition-all duration-300 max-w-[440px] mx-auto p-4 sm:p-5 bg-slate-900/5 rounded-[45px] border-[6px] border-slate-800 shadow-2xl relative">
        <!-- Phone Top Speaker & Camera Notch Simulation -->
        <div id="canvas-notch" class="w-24 h-4 bg-slate-800 rounded-full mx-auto mb-3 flex items-center justify-end pr-2">
            <span class="h-1.5 w-1.5 rounded-full bg-slate-700"></span>
        </div>

        <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-3 space-y-4 min-h-[300px]">
            <div id="visual-empty-state" class="text-sm text-gray-500 text-center py-8 border border-dashed border-gray-300 rounded-lg">
                No sections yet. নিচের বাটনে ক্লিক করে ভিডিও, ছবি বা রেডিমেড সেকশন যুক্ত করুন।
            </div>
            <div id="visual-canvas" class="space-y-4"></div>
            
            <!-- Action Buttons -->
            <div class="flex flex-col gap-2 pt-2 border-t border-slate-100">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button type="button" id="add-video-section-btn" class="w-full inline-flex items-center justify-center px-3 py-2.5 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 rounded-xl shadow-md transition">
                        <i class="fa-solid fa-circle-play mr-1.5"></i> + ভিডিও যোগ করুন
                    </button>
                    <button type="button" id="add-image-section-btn" class="w-full inline-flex items-center justify-center px-3 py-2.5 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 rounded-xl shadow-md transition">
                        <i class="fa-solid fa-image mr-1.5"></i> + ছবি/ব্যানার যোগ করুন
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="add-section-btn" class="inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-xl shadow hover:bg-emerald-700">
                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> + রেডিমেড সেকশন
                    </button>
                    <button type="button" id="add-new-section-btn" class="inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-indigo-700 bg-indigo-100 rounded-xl shadow hover:bg-indigo-200">
                        + খালি সেকশন (Code)
                    </button>
                </div>
                <div class="pt-1">
                    <a href="media.php" target="_blank" class="w-full inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-xl transition shadow-sm" title="সম্পূর্ণ মিডিয়া লাইব্রেরি নতুন ট্যাবে খুলুন">
                        <i class="fa-solid fa-photo-film text-indigo-600 mr-1.5"></i> সম্পূর্ণ মিডিয়া লাইব্রেরি (Media Library)
                    </a>
                </div>
            </div>
        </div>

        <!-- Phone Bottom Home Indicator -->
        <div id="canvas-home-bar" class="w-28 h-1 bg-slate-600/70 rounded-full mx-auto mt-3"></div>
    </div>
</div>
