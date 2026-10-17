<?php
declare(strict_types=1);

/**
 * Smart UTM & Campaign Link Builder Component
 * Strictly < 240 lines (FAANG standard).
 */
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($activeTenantId) : [];
$baseUrl = !empty($tSettings['site_url']) ? rtrim((string)$tSettings['site_url'], '/') : (defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store');
?>
<input type="hidden" id="marketingCsrfToken" value="<?php echo htmlspecialchars($csrfToken); ?>">

<!-- Top Banner Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-link text-emerald-400"></i>
            <span>স্মার্ট UTM ক্যাম্পেইন লিঙ্ক বিল্ডার</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">বিজ্ঞাপনের জন্য নিখুঁত ট্র্যাকিং প্যারামিটার যুক্ত লিঙ্ক তৈরি করুন যেন গুগল ও মেটা পিক্সেল প্রতিটি সেলকে সঠিক ক্যাম্পেইনে শনাক্ত করতে পারে।</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Builder Form & Presets (7 cols) -->
    <div class="lg:col-span-7 bg-slate-900 border border-slate-800 p-6 rounded-2xl space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="font-bold text-sm text-white">⚡ ১-ট্যাপ প্ল্যাটফর্ম প্রিসেট</h3>
            <span class="text-[11px] text-slate-500">অটো ফিল-আপ</span>
        </div>

        <!-- 1-Tap Presets -->
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('fb_feed')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-blue-500/50 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-facebook text-blue-400"></i> FB Feed Ad
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('fb_story')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-blue-400 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-facebook text-blue-300"></i> FB Story
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('ig_reels')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-pink-500 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-instagram text-pink-400"></i> Insta Reels
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('tiktok')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-cyan-400 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-tiktok text-cyan-400"></i> TikTok Ad
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('google_search')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-emerald-400 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-google text-emerald-400"></i> Google CPC
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('whatsapp')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-emerald-500 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-brands fa-whatsapp text-emerald-400"></i> WhatsApp
            </button>
            <button type="button" onclick="MarketingPortal.applyPlatformPreset('sms')" class="px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-800 hover:border-orange-500 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-comment-sms text-orange-400"></i> SMS Blast
            </button>
        </div>

        <form id="utmBuilderForm" class="space-y-4 pt-2">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">গন্তব্য পেজ (Destination URL)</label>
                <select id="utmTargetUrl" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                    <option value="<?php echo htmlspecialchars($baseUrl); ?>">ওয়েবসাইট হোমপেজ (<?php echo htmlspecialchars($baseUrl); ?>)</option>
                    <option value="<?php echo htmlspecialchars($baseUrl . '/shop.php'); ?>">শপ পেজ (<?php echo htmlspecialchars($baseUrl . '/shop.php'); ?>)</option>
                    <?php foreach ($landingPages as $lp): 
                        $targetPageUrl = $baseUrl . '/' . (!empty($lp['slug']) ? $lp['slug'] : $lp['filename']);
                    ?>
                        <option value="<?php echo htmlspecialchars($targetPageUrl); ?>">
                            ল্যান্ডিং পেজ: <?php echo htmlspecialchars($lp['title'] ?? 'Lander'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইন নাম (utm_campaign)</label>
                    <input type="text" id="utmCampaign" value="summer_boost_2026" placeholder="summer_boost_2026"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ট্র্যাফিক উৎস (utm_source)</label>
                    <input type="text" id="utmSource" value="facebook" placeholder="facebook / tiktok / google"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">মিডিয়াম (utm_medium)</label>
                    <input type="text" id="utmMedium" value="cpc" placeholder="cpc / story_ad / broadcast"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">অ্যাড কন্টেন্ট / ভেরিয়েন্ট (utm_content)</label>
                    <input type="text" id="utmContent" placeholder="video_ad_blue / image_1"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                </div>
            </div>
        </form>
    </div>

    <!-- Live Preview & 1-Click Copy Box (5 cols) -->
    <div class="lg:col-span-5 bg-slate-900 border border-slate-800 p-6 rounded-2xl flex flex-col justify-between space-y-4">
        <div>
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <h3 class="font-bold text-sm text-white flex items-center gap-2">
                    <i class="fa-solid fa-copy text-emerald-400"></i>
                    <span>রেডি ট্র্যাকিং লিঙ্ক প্রিভিউ</span>
                </h3>
                <span class="text-[10px] text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">READY</span>
            </div>

            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-400 mb-1.5">বিজ্ঞাপনে বসানোর ফুল লিঙ্ক:</label>
                <textarea id="utmFullPreview" readonly rows="5"
                          class="w-full p-3 rounded-xl bg-slate-950 border border-slate-800 font-mono text-emerald-400 text-xs focus:outline-none select-all resize-none"></textarea>
            </div>
        </div>

        <div class="space-y-2 pt-2">
            <button type="button" onclick="MarketingPortal.copy(document.getElementById('utmFullPreview').value, 'UTM লিঙ্ক')" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/20 active:scale-[0.99] transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-copy"></i>
                <span>১-ক্লিকে লিঙ্ক কপি করুন (Copy Link)</span>
            </button>
            <button type="button" onclick="MarketingPortal.saveUtmLink()" class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-bookmark text-orange-400"></i>
                <span>ক্যাম্পেইন হিস্ট্রিতে সেভ করুন</span>
            </button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/utm_history_table.php'; ?>

