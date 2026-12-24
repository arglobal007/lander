<?php
declare(strict_types=1);

/**
 * Top Hero: Search, Spy Radar Launcher & Niche Quick-Pills
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 65 lines)
 * Clean Theme Harmony (Matches Admin Panel White & Orange Brand Palette)
 */
?>
<div class="bg-white rounded-2xl p-4 sm:p-6 text-slate-800 shadow-xs border border-slate-200 pb-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 text-orange-700 text-xs font-bold mb-2 border border-orange-200/80">
                <i class="fa-solid fa-radar text-orange-600"></i>
                <span><?= lander_t('radar_badge', 'Live Ad Intelligence & Winning Hunter', 'রিয়েল-টাইম অ্যাড স্পাই ও উইনিং হান্টার') ?></span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight"><?= lander_t('research_title', 'Winning Product Research Radar', 'উইনিং প্রোডাক্ট রিসার্চ রাডার') ?></h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1"><?= lander_t('research_sub', 'Analyze competitor ads in Bangladesh, calculate RTO delivery risk, and find high-margin winning products.', 'ফেসবুকে প্রতিযোগী বিজ্ঞাপন ট্র্যাক করুন, কুরিয়ার রিটার্ন ক্ষতি হিসাব করুন এবং হাই-মার্জিন উইনার খুঁজুন।') ?></p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="window.LanderResearch.openSaveModal()" class="px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-2 cursor-pointer whitespace-nowrap shrink-0">
                <i class="fa-solid fa-bookmark text-amber-200"></i>
                <span><?= lander_t('btn_save_winner', 'Save Researched Product', 'উইনার সেভ করুন') ?></span>
            </button>
        </div>
    </div>

    <!-- Search Input Bar & Spy Launcher -->
    <div class="mt-5 flex flex-wrap items-stretch gap-2.5">
        <div class="relative flex-1 min-w-[260px]" role="search">
            <label for="researchKeywordInput" class="sr-only"><?= htmlspecialchars(lander_t('search_ph', 'Enter product name (e.g. Diaper, Baby Sleeping Bag, Kitchen Gadget)...', 'প্রোডাক্টের নাম লিখুন (যেমন: ডায়াপার, বেবি স্লিপিং ব্যাগ, কিচেন গেজেট)...')) ?></label>
            <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
            <input type="text" id="researchKeywordInput" name="research_keyword" autocomplete="off" aria-label="<?= htmlspecialchars(lander_t('search_ph', 'Enter product name (e.g. Diaper, Baby Sleeping Bag, Kitchen Gadget)...', 'প্রোডাক্টের নাম লিখুন (যেমন: ডায়াপার, বেবি স্লিপিং ব্যাগ, কিচেন গেজেট)...')) ?>" placeholder="<?= htmlspecialchars(lander_t('search_ph', 'Enter product name (e.g. Diaper, Baby Sleeping Bag, Kitchen Gadget)...', 'প্রোডাক্টের নাম লিখুন (যেমন: ডায়াপার, বেবি স্লিপিং ব্যাগ, কিচেন গেজেট)...')) ?>" class="w-full pl-11 pr-4 py-3 bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500 transition shadow-2xs">
        </div>
        <button type="button" onclick="window.LanderResearchDossier.openDossier()" class="px-4 sm:px-5 py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-file-invoice-dollar text-amber-300"></i><span><?= lander_t('btn_dossier', 'Full Dossier & Sourcing', 'পূর্ণাঙ্গ রিপোর্ট ও সোর্সিং') ?></span>
        </button>
        <button type="button" onclick="window.LanderResearch.openMetaAdLibrary()" class="px-4 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-brands fa-facebook"></i><span><?= lander_t('btn_meta_spy', 'Meta Ad Library BD (Live)', 'মেটা অ্যাড স্পাই (BD)') ?></span>
        </button>
        <button type="button" onclick="window.LanderResearch.openTikTokSearch()" class="px-3.5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-brands fa-tiktok text-rose-500"></i><span>TikTok</span>
        </button>
        <button type="button" onclick="window.LanderResearch.openGoogleTrends()" class="px-3.5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-200 transition flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-brands fa-google text-blue-500"></i><span>Trends</span>
        </button>
    </div>

    <!-- Curated BD Niche Quick-Pills -->
    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
        <span class="text-slate-500 text-[11px] font-semibold flex items-center gap-1"><i class="fa-solid fa-fire text-amber-500"></i><?= lander_t('hot_niches', 'Hot BD Niches:', 'জনপ্রিয় ক্যাটাগরি:') ?></span>
        <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_diaper', 'Baby Diaper', 'ডায়াপার') ?>', 'Baby Care')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 transition cursor-pointer font-medium">👶 <?= lander_t('niche_baby', 'Baby Diaper', 'বেবি ডায়াপার') ?></button>
        <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_kitchen', 'Kitchen Gadget', 'কিচেন গ্যাজেট') ?>', 'Kitchen')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 transition cursor-pointer font-medium">🍳 <?= lander_t('niche_kitchen', 'Smart Kitchen', 'স্মার্ট কিচেন') ?></button>
        <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_beauty', 'Skincare', 'অর্গানিক স্কিনকেয়ার') ?>', 'Beauty')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 transition cursor-pointer font-medium">💄 <?= lander_t('niche_beauty', 'Beauty & Care', 'স্কিনকেয়ার ও বিউটি') ?></button>
        <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_fashion', 'Fashion Clothing', 'সিজনাল পোশাক') ?>', 'Fashion')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 transition cursor-pointer font-medium">👗 <?= lander_t('niche_fashion', 'Trendy Fashion', 'ট্রেন্ডি ফ্যাশন') ?></button>
        <button type="button" onclick="window.LanderResearch.setNicheKeyword('<?= lander_t('kw_gadget', 'Bike Accessories', 'বাইক এক্সেসরিজ') ?>', 'Gadget')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-orange-700 border border-slate-200 hover:border-orange-200 transition cursor-pointer font-medium">🏍️ <?= lander_t('niche_gadget', 'Bike Gadget', 'বাইক গ্যাজেট') ?></button>
    </div>
</div>
