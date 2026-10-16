<?php
declare(strict_types=1);

/**
 * TikTok Campaigns Modals Component (1-Click Boost & Account Connector)
 * Modular presentation layer (Rule 3 compliant).
 */
?>
<!-- 1-Click Boost Modal -->
<div id="tiktokBoostModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-lg p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-pink-500/20 text-pink-400 flex items-center justify-center">
                    <i class="fa-brands fa-tiktok"></i>
                </span>
                <h3 class="text-base font-bold text-white">১-ক্লিক টিকটক বুস্ট লঞ্চার</h3>
            </div>
            <button type="button" onclick="TikTokManager.closeBoostModal()" class="text-slate-400 hover:text-white text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="tiktokBoostForm" onsubmit="TikTokManager.submitBoost(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইনের নাম</label>
                <input type="text" id="tt-campaign-name" value="<?php echo htmlspecialchars($camp['name'] ?? 'TikTok Head Guard Pillow 690 Conversions'); ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">টিকটক ভিডিও লিঙ্ক বা আইডি</label>
                <input type="text" id="tt-video-url" placeholder="https://www.tiktok.com/@.../video/... অথবা ভিডিও কোড" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white placeholder-slate-600 focus:outline-none focus:border-orange-500">
                <p class="text-[10px] text-slate-500 mt-1">তোর টিকটক ভিডিওর লিঙ্ক পেস্ট করলেই যথেষ্ট।</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">দৈনিক বাজেট (USD $)</label>
                    <input type="number" step="1" min="1" id="tt-daily-budget" value="<?php echo (int)($camp['daily_budget_usd'] ?? 10); ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs font-mono font-bold text-emerald-400 focus:outline-none focus:border-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">টার্গেট অডিয়েন্স</label>
                    <select id="tt-target-audience" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
                        <option value="BD - Parents 18-44">বাংলাদেশ (প্যারেন্টস ১৮-৪৪)</option>
                        <option value="Dhaka Only - 22-40">শুধু ঢাকা বিভাগ (২২-৪০)</option>
                        <option value="All BD - 18-50">সারা বাংলাদেশ (১৮-৫০)</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="TikTokManager.closeBoostModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition cursor-pointer">বাতিল</button>
                <button type="submit" id="btn-submit-boost" class="px-5 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-paper-plane"></i> <span>এখনই বুস্ট সক্রিয় করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Account Settings Modal -->
<div id="tiktokAccountModal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-md p-6 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-gear text-amber-400"></i> <span>টিকটক আইডি ও অ্যাকাউন্ট কানেক্টর</span>
            </h3>
            <button type="button" onclick="TikTokManager.closeAccountSettingsModal()" class="text-slate-400 hover:text-white text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="tiktokAccountForm" onsubmit="TikTokManager.submitAccountSettings(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">অ্যাকাউন্টের নাম</label>
                <input type="text" id="cfg-adv-name" value="<?php echo htmlspecialchars($acc['name'] ?? 'Khajurabazar TikTok Official'); ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white focus:outline-none focus:border-orange-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">TikTok Advertiser ID</label>
                <input type="text" id="cfg-adv-id" value="<?php echo htmlspecialchars($acc['id'] ?? 'adv_tiktok_01'); ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white font-mono focus:outline-none focus:border-orange-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">TikTok Pixel ID</label>
                <input type="text" id="cfg-pixel-id" value="<?php echo htmlspecialchars($acc['pixel_id'] ?? 'TIKTOK_PIXEL_PLACEHOLDER'); ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white font-mono focus:outline-none focus:border-orange-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">কার্ডের শেষ ৪ সংখ্যা (ঐচ্ছিক)</label>
                <input type="text" maxlength="4" id="cfg-card-last4" value="<?php echo htmlspecialchars($acc['card_last4'] ?? '8842'); ?>" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-xs text-white font-mono focus:outline-none focus:border-orange-500">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="TikTokManager.closeAccountSettingsModal()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition cursor-pointer">বাতিল</button>
                <button type="submit" id="btn-save-account" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-floppy-disk"></i> <span>সেটিংস সেভ করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
