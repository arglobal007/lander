<?php
declare(strict_types=1);

/**
 * TikTok Campaigns & Smart Boost Hub View Component
 * Strictly < 200 lines (FAANG Modular Safe Buffer).
 */
$camp = $campaigns[0] ?? [];
$acc = $adAccounts[0] ?? [];
$isLive = ($camp['status'] ?? 'ACTIVE') === 'ACTIVE';
$totalSpent = (float)($spendSummary['total_spent_usd'] ?? 0);
$todaySpent = (float)($spendSummary['today_spent_usd'] ?? 0);
$threshold = 25.0;
$unbilled = fmod($totalSpent, $threshold);
$pct = min(100, (int)round(($unbilled / $threshold) * 100));
$remaining = max(0, $threshold - $unbilled);
?>
<input type="hidden" id="tiktok-csrf-token" value="<?php echo htmlspecialchars($csrfToken ?? ''); ?>">

<!-- Top Header Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-pink-500/10 border border-pink-500/20 text-pink-400 text-xs font-bold uppercase mb-1">
            <i class="fa-brands fa-tiktok"></i> TIKTOK SMART COMMAND ENGINE v1.0
        </div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <span>টিকটক অ্যাডস ও স্মার্ট বুস্ট হাব</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">বাইরে কোথাও যেতে হবে না—এখান থেকেই সরাসরি ডলার ব্যালেন্স দেখুন, আইডি কানেক্ট করুন এবং ১-ক্লিকে বুস্ট রান ও ম্যানেজ করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="TikTokManager.openAccountSettingsModal()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-gear text-amber-400"></i>
            <span>আইডি ও সেটিংস</span>
        </button>
        <button type="button" onclick="TikTokManager.openBoostModal()" class="px-4 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-rocket"></i>
            <span>১-ক্লিকে বুস্ট রান করুন</span>
        </button>
    </div>
</div>

<!-- 4 Core Dollar & Status Metrics -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট খরচ (Amount Spent)</div>
        <div class="text-2xl font-black text-orange-400 mt-1">$<?php echo number_format($totalSpent, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">টিকটক লাইভ মোট খরচ</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">আজকের খরচ (Today's Spend)</div>
        <div class="text-2xl font-black text-emerald-400 mt-1">$<?php echo number_format($todaySpent, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">আজকের বুস্টিং খরচ</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">দৈনিক বাজেট (Daily Budget)</div>
        <div class="text-2xl font-black text-white mt-1">$<?php echo number_format((float)($camp['daily_budget_usd'] ?? 10), 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">Lowest Cost Bidding</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">ক্যাম্পেইন স্ট্যাটাস</div>
        <div class="text-xl font-black mt-1 flex items-center gap-1.5">
            <?php if ($isLive): ?>
                <span class="text-emerald-400 flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span> ACTIVE</span>
            <?php else: ?>
                <span class="text-slate-500 flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-500"></span> PAUSED</span>
            <?php endif; ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5">Website Conversions</div>
    </div>
</div>

<!-- TikTok Ad Account & Billing Threshold Card -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <div class="lg:col-span-5 bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-3.5">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="text-[10px] font-bold text-pink-400 uppercase tracking-wider flex items-center gap-1">
                    <i class="fa-brands fa-tiktok"></i> কানেক্টেড অ্যাড অ্যাকাউন্ট
                </div>
                <h4 class="font-bold text-white text-base mt-0.5"><?php echo htmlspecialchars($acc['name'] ?? 'Khajurabazar TikTok Official'); ?></h4>
                <div class="text-[11px] font-mono text-slate-500 mt-0.5">ID: <?php echo htmlspecialchars($acc['id'] ?? 'adv_tiktok_01'); ?></div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $isLive ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : 'bg-slate-800 text-slate-400 border-slate-700'; ?>">
                <?php echo $isLive ? 'সক্রিয় (Active)' : 'পজ করা (Paused)'; ?>
            </span>
        </div>

        <!-- Billing Meter -->
        <div class="p-3 rounded-xl bg-slate-950 border border-slate-800/80 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="text-slate-400 font-semibold flex items-center gap-1">
                    <i class="fa-solid fa-gauge-high text-orange-400"></i>
                    <span>বিলিং থ্রেশহোল্ড ডলার</span>
                </span>
                <span class="font-mono font-bold text-orange-400">
                    $<?php echo number_format($unbilled, 2); ?> / $<?php echo number_format($threshold, 2); ?>
                </span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-500" style="width: <?php echo $pct; ?>%"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500">
                <span>বাকি $<?php echo number_format($remaining, 2); ?> খরচ হলে চার্জ হবে</span>
                <span class="text-emerald-400 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-credit-card"></i>
                    <span>•••• <?php echo htmlspecialchars($acc['card_last4'] ?? '8842'); ?></span>
                </span>
            </div>
        </div>

        <div class="pt-2 border-t border-slate-800 flex items-center gap-2">
            <button type="button" onclick="TikTokManager.openAccountSettingsModal()" class="flex-1 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-pen-to-square text-cyan-400"></i>
                <span>আইডি পরিবর্তন করুন</span>
            </button>
            <button type="button" onclick="TikTokManager.openBoostModal()" class="flex-1 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-bolt"></i>
                <span>নতুন বুস্ট রান</span>
            </button>
        </div>
    </div>

    <!-- Active Campaign Control Card -->
    <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
            <div>
                <h3 class="font-bold text-sm text-white flex items-center gap-2">
                    <i class="fa-solid fa-chart-line text-emerald-400"></i>
                    <span><?php echo htmlspecialchars($camp['name'] ?? 'TikTok Campaign'); ?></span>
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    টার্গেট: <b class="text-white">সরিষার বালিশ (৳<?php echo htmlspecialchars((string)($camp['price_bdt'] ?? '690')); ?>)</b> · ইভেন্ট: <b class="text-emerald-400">Complete Payment</b>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="TikTokManager.toggleCampaign('<?php echo $isLive ? 'PAUSED' : 'ACTIVE'; ?>')" id="btn-toggle-campaign" class="px-3.5 py-1.5 rounded-xl <?php echo $isLive ? 'bg-amber-500/10 border border-amber-500/30 text-amber-400 hover:bg-amber-500/20' : 'bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 hover:bg-emerald-500/20'; ?> font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid <?php echo $isLive ? 'fa-pause' : 'fa-play'; ?>"></i>
                    <span><?php echo $isLive ? 'পজ করুন' : 'প্লে করুন'; ?></span>
                </button>
            </div>
        </div>

        <!-- Quick Info Blocks -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/80 space-y-1">
                <div class="text-slate-400 text-[10px] font-bold uppercase">ল্যান্ডিং পেজ লিংক</div>
                <div class="font-mono text-cyan-400 truncate">
                    <a href="<?php echo htmlspecialchars($camp['landing_url'] ?? ''); ?>" target="_blank" class="hover:underline">
                        <?php echo htmlspecialchars($camp['landing_url'] ?? ''); ?>
                    </a>
                </div>
                <div class="text-[10px] text-emerald-400">✓ ৩-ক্লিক ক্যাশ অন ডেলিভারি লাইভ</div>
            </div>

            <div class="bg-slate-950 p-3 rounded-xl border border-slate-800/80 space-y-1">
                <div class="text-slate-400 text-[10px] font-bold uppercase">বিজ্ঞাপন স্ক্রিপ্ট (৩-সেকেন্ড হুক)</div>
                <button type="button" onclick="TikTokManager.copyAdScript()" class="w-full text-left font-bold text-orange-400 hover:text-orange-300 flex items-center justify-between">
                    <span class="truncate">"বাচ্চার মাথার আকৃতি চ্যাপ্টা..."</span>
                    <i class="fa-solid fa-copy ml-1"></i>
                </button>
                <div class="text-[10px] text-slate-500">এক ক্লিকে স্ক্রিপ্ট কপি করে নিন</div>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-300 text-xs flex items-center justify-between">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-cyan-400"></i>
                <span>টিকটক পিক্সেল <b>CompletePayment</b> স্বয়ংক্রিয়ভাবে থ্যাঙ্ক ইউ পেজে যুক্ত রয়েছে।</span>
            </span>
            <a href="../landing/hurayra-tiktok-pellow-690.php" target="_blank" class="text-cyan-400 hover:underline font-bold text-[11px] whitespace-nowrap">
                পেজ টেস্ট করুন →
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/tiktok_campaigns_modals.php'; ?>
