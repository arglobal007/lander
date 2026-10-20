<?php
declare(strict_types=1);

/**
 * Ad Spend & Boost Modal Entry Component
 * Strictly < 150 lines.
 */
?>
<div id="spendModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-lg p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-orange-500/10 text-orange-400 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <h3 class="font-extrabold text-base text-white">নতুন অ্যাড ও বুস্ট খরচ এন্ট্রি</h3>
            </div>
            <button type="button" onclick="MarketingPortal.closeSpendModal()" class="text-slate-400 hover:text-white p-1 text-base">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form onsubmit="MarketingPortal.submitSpendForm(event)" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">খরচের তারিখ</label>
                    <input type="date" name="spend_date" required value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">প্ল্যাটফর্ম</label>
                    <select name="platform" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                        <option value="facebook">Facebook Ads / Page Boost</option>
                        <option value="tiktok">TikTok Spark / Feed Ads</option>
                        <option value="google">Google Ads (Search/PMax)</option>
                        <option value="youtube">YouTube In-Feed / Shorts</option>
                        <option value="sms">SMS Blast Campaign</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইন বা পোস্টের নাম</label>
                <input type="text" name="campaign_name" required placeholder="উদাহরণ: Baby Katha Combo - Purchase CAPI"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-orange-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইনের লক্ষ্য (Objective)</label>
                    <select name="objective" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                        <option value="messages">Messages / WhatsApp Leads</option>
                        <option value="sales">Sales / Purchases (Website)</option>
                        <option value="traffic">Traffic / Clicks</option>
                        <option value="engagement">Page Engagement / Boost</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">মোট খরচ (BDT ৳)</label>
                    <input type="number" step="0.01" name="amount" required placeholder="1250.00"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ইমপ্রেশন (ঐচ্ছিক)</label>
                    <input type="number" name="impressions" placeholder="15000"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ক্লিক সংখ্যা (ঐচ্ছিক)</label>
                    <input type="number" name="clicks" placeholder="420"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">নোট বা অ্যাড আইডি</label>
                <input type="text" name="notes" placeholder="Ad Set ID: 120202... বা অডিয়েন্স বিবরণ"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-orange-500 focus:outline-none">
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="MarketingPortal.closeSpendModal()" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-semibold transition">
                    বাতিল
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-check"></i>
                    <span>সংরক্ষণ করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
