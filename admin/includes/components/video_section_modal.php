<?php
declare(strict_types=1);

/**
 * Universal Video Section Builder Modal Component
 * Allows pasting YouTube/Shorts/Vimeo/iframe code with real-time phone preview
 */
?>
<div id="video-section-modal" class="fixed inset-0 bg-slate-950/80 z-[100] hidden items-center justify-center p-3 sm:p-4 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white w-full max-w-xl rounded-3xl shadow-2xl overflow-hidden my-auto flex flex-col border border-slate-200">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-rose-600 to-indigo-700 text-white">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-play-circle text-xl text-rose-300"></i>
                <div>
                    <h3 class="text-base font-bold">ভিডিও সেকশন যোগ করুন</h3>
                    <p class="text-xs text-rose-100">ইউটিউব/ভিডিও কোড পেস্ট করে লাইভ প্রিভিউ দেখুন</p>
                </div>
            </div>
            <button type="button" id="video-modal-close-btn" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
            <!-- Video URL / Embed Input -->
            <div>
                <label for="video-raw-input" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    ভিডিও লিংক অথবা এমবেড কোড (YouTube / Shorts / Vimeo / Iframe) <span class="text-rose-500">*</span>
                </label>
                <textarea id="video-raw-input" rows="3" placeholder="যেমন: https://www.youtube.com/watch?v=... অথবা https://youtu.be/... অথবা <iframe>...</iframe>" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm font-mono text-slate-800 focus:bg-white focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition"></textarea>
                <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                    <i class="fa-solid fa-circle-info text-rose-500"></i>
                    <span>সাধারণ ইউটিউব, শর্টস, টিকটক বা যেকোনো আইফ্রেম কোড সরাসরি পেস্ট করতে পারেন।</span>
                </p>
            </div>

            <!-- Aspect Ratio / Format Options -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">ভিডিওর মাপ (Aspect Ratio)</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition border-rose-500 bg-rose-50/50" id="ratio-portrait-card">
                        <input type="radio" name="video_ratio" value="portrait" class="sr-only" checked>
                        <i class="fa-solid fa-mobile-screen text-rose-600 text-lg mb-1"></i>
                        <span class="text-xs font-bold text-slate-800">৯:১৬ ভার্টিক্যাল (মোবাইল)</span>
                        <span class="text-[10px] text-slate-500 text-center">শর্টস / টিকটক / রিলস স্টাইল</span>
                    </label>
                    <label class="relative flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition border-slate-200 hover:border-slate-300" id="ratio-landscape-card">
                        <input type="radio" name="video_ratio" value="landscape" class="sr-only">
                        <i class="fa-solid fa-display text-indigo-600 text-lg mb-1"></i>
                        <span class="text-xs font-bold text-slate-800">১৬:৯ ল্যান্ডস্কেপ (স্ট্যান্ডার্ড)</span>
                        <span class="text-[10px] text-slate-500 text-center">রেগুলার ইউটিউব ভিডিও</span>
                    </label>
                </div>
            </div>

            <!-- Customizations -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="video-section-title" class="block text-xs font-semibold text-slate-600 mb-1">সেকশন শিরোনাম (Title)</label>
                    <input type="text" id="video-section-title" placeholder="যেমন: পণ্যটির লাইভ ভিডিও দেখুন" value="আমাদের পণ্যের লাইভ ভিডিও দেখুন" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-200 outline-none">
                </div>
                <div>
                    <label for="video-section-badge" class="block text-xs font-semibold text-slate-600 mb-1">ব্যাজ টেক্সট (Badge)</label>
                    <input type="text" id="video-section-badge" placeholder="যেমন: LIVE DEMO" value="LIVE DEMO" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-200 outline-none">
                </div>
                <div>
                    <label for="video-section-cta" class="block text-xs font-semibold text-slate-600 mb-1">অর্ডার বাটন টেক্সট (CTA)</label>
                    <input type="text" id="video-section-cta" placeholder="ফাঁকা রাখলে বাটন দেখাবে না" value="অর্ডার করতে এখানে ক্লিক করুন" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-1 focus:ring-rose-200 outline-none">
                </div>
            </div>

            <!-- Live Video Preview Box -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                        <span class="inline-flex h-2 w-2 rounded-full bg-rose-500"></span> লাইভ প্রিভিউ (মোবাইল ফ্রেম)
                    </span>
                    <span id="preview-format-tag" class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">৯:১৬ মোড</span>
                </div>
                <div id="video-preview-wrapper" class="w-full bg-slate-900 rounded-2xl p-3 flex justify-center items-center overflow-hidden min-h-[200px] border border-slate-800">
                    <div id="video-empty-preview" class="text-center py-8 text-slate-400">
                        <i class="fa-solid fa-film text-3xl mb-2 text-slate-600"></i>
                        <p class="text-xs">উপরের বক্সে ভিডিওর লিংক পেস্ট করলেই এখানে তাৎক্ষণিক প্রিভিউ দেখতে পাবেন।</p>
                    </div>
                    <div id="video-active-preview" class="w-full hidden">
                        <div id="video-player-container" class="relative mx-auto rounded-xl overflow-hidden shadow-2xl bg-black max-w-[260px] aspect-[9/16]">
                            <iframe id="video-preview-iframe" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="flex items-center justify-end gap-3 px-6 py-4 bg-slate-50 border-t border-slate-200">
            <button type="button" id="video-modal-cancel-btn" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800 transition">বাতিল করুন</button>
            <button type="button" id="video-modal-insert-btn" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-rose-600/30 transition flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                <i class="fa-solid fa-plus-circle"></i> <span>সেকশনে যুক্ত করুন</span>
            </button>
        </div>
    </div>
</div>

<script src="/admin/assets/js/video_section_modal.js"></script>
