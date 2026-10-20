<?php
declare(strict_types=1);

/**
 * Direct 1-Click Meta Post Boost Modal Component
 * Strictly < 210 lines (FAANG standard).
 */
?>
<div id="directBoostModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-xl p-6 shadow-2xl relative max-h-[95vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl gradient-brand flex items-center justify-center text-white text-base font-bold shadow-md shadow-orange-500/20">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div>
                    <h3 class="font-black text-base text-white">মেটা ডিরেক্ট বুস্ট ক্যাম্পেইন রান করুন</h3>
                    <p class="text-[11px] text-slate-400">ফেসবুক বিজনেস ম্যানেজারে না ঢুকেই সরাসরি বুস্ট চালু করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeDirectBoostModal()" class="text-slate-400 hover:text-white p-1 text-base">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="directBoostForm" onsubmit="submitDirectBoost(event)" class="mt-4 space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

            <!-- 1. Select Ad Account -->
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">অ্যাড অ্যাকাউন্ট নির্বাচন করুন</label>
                <select id="boostAdAccountSelect" name="adAccountId" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                    <?php foreach ($adAccounts as $acc): ?>
                        <option value="<?php echo htmlspecialchars($acc['id']); ?>">
                            <?php echo htmlspecialchars($acc['name']); ?> (<?php echo htmlspecialchars($acc['id']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 2. Select Facebook Page -->
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">ফেসবুক পেজ (পোস্ট নেওয়ার জন্য)</label>
                <select id="boostPageSelect" name="pageId" onchange="loadPagePostsForBoost(this.value)" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                    <option value="">-- পেজ নির্বাচন করুন --</option>
                    <?php foreach ($fbPages as $p): ?>
                        <option value="<?php echo htmlspecialchars($p['page_id']); ?>">
                            <?php echo htmlspecialchars($p['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 3. Post Selector or Manual Post ID -->
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">বুস্ট করার পোস্ট / রিল</label>
                <select id="boostPostSelect" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none mb-1.5 hidden" onchange="document.getElementById('boostPostIdInput').value = this.value">
                    <option value="">পোস্ট সিলেক্ট করুন...</option>
                </select>
                <input type="text" id="boostPostIdInput" name="postId" required placeholder="পোস্ট আইডি অথবা লিঙ্ক (যেমন: 1221029483840294)"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-mono font-semibold focus:border-orange-500 focus:outline-none">
            </div>

            <!-- 4. Campaign Name & Objective -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইনের নাম</label>
                    <input type="text" name="campaignName" required value="Boost - <?php echo date('d M Y'); ?>"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ক্যাম্পেইন অবজেক্টিভ</label>
                    <select name="objective" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                        <option value="MESSAGES">মেসেজ ও হোয়াটসঅ্যাপ (Messages)</option>
                        <option value="OUTCOME_SALES">সেলস ও কনভার্সন (Website Purchase)</option>
                    </select>
                </div>
            </div>

            <!-- 5. Daily Budget & Target Demographics -->
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">দৈনিক বাজেট</label>
                    <input type="number" step="0.5" name="budgetAmount" required value="5" placeholder="5 USD বা 600 BDT"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">বয়স সীমা</label>
                    <div class="flex items-center gap-1">
                        <input type="number" name="ageMin" value="18" class="w-1/2 px-2 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold text-center">
                        <span class="text-slate-500 text-xs">-</span>
                        <input type="number" name="ageMax" value="45" class="w-1/2 px-2 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold text-center">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">জেন্ডার</label>
                    <select name="gender" class="w-full px-2 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                        <option value="all">উভয় (All)</option>
                        <option value="female">নারী (Female)</option>
                        <option value="male">পুরুষ (Male)</option>
                    </select>
                </div>
            </div>

            <!-- Location info -->
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-[11px] text-slate-400 flex items-center justify-between">
                <span><i class="fa-solid fa-location-dot text-orange-400"></i> টার্গেটিং লোকেশন: <b>বাংলাদেশ (BD)</b></span>
                <span class="text-emerald-400 font-bold">Advantage+ Audience</span>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="closeDirectBoostModal()" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 hover:text-white text-xs font-semibold transition">
                    বাতিল
                </button>
                <button type="submit" id="boostSubmitBtn" class="px-6 py-2.5 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 active:scale-[0.99] transition flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>লাইভ বুস্ট চালু করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
