<?php
declare(strict_types=1);

/**
 * Marketing Portal Dashboard View Component
 * Strictly < 240 lines (FAANG standard).
 */
?>
<!-- Top Header & Date Presets -->
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-slate-900 border border-slate-800 p-5 rounded-2xl">
    <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-400 text-xs font-bold uppercase mb-1">
            <i class="fa-solid fa-fire"></i> ক্যাম্পেইন পারফর্মেন্স মেট্রিক্স
        </div>
        <h2 class="text-xl md:text-2xl font-black text-white">মার্কেটিং ও বুস্টিং কমান্ড সেন্টার</h2>
        <p class="text-xs text-slate-400 mt-0.5">রিয়েল-টাইম অ্যাড খরচ, ফেসবুক/গুগল সেলস ROAS, প্রতি অর্ডারের CPA এবং কনভার্সন রেট।</p>
    </div>

    <!-- Date Range Buttons -->
    <?php
        $dhakaToday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        $dhakaYest = (new DateTimeImmutable('yesterday', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        $dhaka7d = (new DateTimeImmutable('-7 days', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d');
        $activePreset = '30days';
        if ($from === $dhakaToday && $to === $dhakaToday) $activePreset = 'today';
        elseif ($from === $dhakaYest && $to === $dhakaYest) $activePreset = 'yesterday';
        elseif ($from === $dhaka7d && $to === $dhakaToday) $activePreset = '7days';
        $pAct = 'px-3 py-1.5 rounded-lg text-orange-400 bg-orange-500/10 border border-orange-500/20 transition';
        $pInact = 'px-3 py-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition';
    ?>
    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-xl bg-slate-950 p-1 border border-slate-800 text-xs font-semibold">
            <button type="button" onclick="MarketingPortal.setDateRange('today')" class="<?= $activePreset === 'today' ? $pAct : $pInact ?>">আজ</button>
            <button type="button" onclick="MarketingPortal.setDateRange('yesterday')" class="<?= $activePreset === 'yesterday' ? $pAct : $pInact ?>">গতকাল</button>
            <button type="button" onclick="MarketingPortal.setDateRange('7days')" class="<?= $activePreset === '7days' ? $pAct : $pInact ?>">৭ দিন</button>
            <button type="button" onclick="MarketingPortal.setDateRange('30days')" class="<?= $activePreset === '30days' ? $pAct : $pInact ?>">৩০ দিন</button>
        </div>
        <button type="button" onclick="MarketingPortal.openSpendModal()" class="px-4 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5">
            <i class="fa-solid fa-plus-circle"></i>
            <span>নতুন বুস্ট খরচ এন্ট্রি</span>
        </button>
    </div>
</div>

<?php require_once __DIR__ . '/dashboard_kpi_metrics.php'; ?>


<!-- Quick Action & Sector Launchpad -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="utm.php" class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800 hover:border-emerald-500/50 transition group flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl group-hover:scale-105 transition">
            <i class="fa-solid fa-link"></i>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm group-hover:text-emerald-400 transition">স্মার্ট UTM লিঙ্ক জেনারেটর</h4>
            <p class="text-xs text-slate-400 mt-1">ফেসবুক অ্যাড বা টিকটকের জন্য ১-ক্লিকে ট্র্যাকেবল লিঙ্ক ও QR তৈরি করুন।</p>
        </div>
    </a>

    <a href="abandoned.php" class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800 hover:border-amber-500/50 transition group flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-xl group-hover:scale-105 transition">
            <i class="fa-solid fa-cart-arrow-down"></i>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm group-hover:text-amber-400 transition">অসম্পূর্ণ চেকআউট রিকভারি</h4>
            <p class="text-xs text-slate-400 mt-1">ড্রপ-অফ হওয়া কাস্টমারদের হোয়াটসঅ্যাপে সরাসরি ডিসকাউন্ট দিয়ে ফিরিয়ে আনুন।</p>
        </div>
    </a>

    <a href="broadcast.php" class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/60 border border-slate-800 hover:border-teal-500/50 transition group flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-400 flex items-center justify-center text-xl group-hover:scale-105 transition">
            <i class="fa-solid fa-comments"></i>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm group-hover:text-teal-400 transition">হোয়াটসঅ্যাপ প্রমোশন ডেক</h4>
            <p class="text-xs text-slate-400 mt-1">নতুন কালেকশন লঞ্চ বা ফ্ল্যাশ সেলের আকর্ষণীয় অফার মেসেজ ড্রাফট করুন।</p>
        </div>
    </a>
</div>

<!-- Platforms Breakdown & Recent Spends Table -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Ad Spend Breakdown by Platform -->
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
        <h3 class="font-bold text-sm text-white flex items-center justify-between">
            <span>📊 প্ল্যাটফর্ম অনুযায়ী খরচ</span>
            <span class="text-xs text-slate-500"><?php echo count($platforms); ?> প্ল্যাটফর্ম</span>
        </h3>
        <div class="space-y-3">
            <?php if (empty($platforms)): ?>
                <div class="text-xs text-slate-500 py-6 text-center">এখনো কোনো খরচ এন্ট্রি করা হয়নি।</div>
            <?php else: ?>
                <?php foreach ($platforms as $pl): 
                    $pct = $kpi['total_spend'] > 0 ? round(($pl['spend'] / $kpi['total_spend']) * 100, 1) : 0;
                ?>
                    <div class="space-y-1 text-xs">
                        <div class="flex items-center justify-between text-slate-300">
                            <span class="font-semibold uppercase tracking-wider text-[11px]"><?php echo htmlspecialchars($pl['platform']); ?></span>
                            <span class="font-bold text-white">৳<?php echo number_format((float)$pl['spend'], 2); ?> (<?php echo $pct; ?>%)</span>
                        </div>
                        <div class="w-full bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-800">
                            <div class="bg-orange-500 h-2 rounded-full" style="width: <?php echo min(100, $pct); ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Ad Spend Entries Ledger -->
    <div class="lg:col-span-2 bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm text-white">📜 সাম্প্রতিক বুস্ট ও বিজ্ঞাপন খরচ</h3>
            <a href="boost.php" class="text-xs text-orange-400 hover:underline">সবগুলো দেখুন &rarr;</a>
        </div>
        <!-- Mobile & Tablet Cards (< lg) -->
        <div class="block lg:hidden space-y-2.5">
            <?php if (empty($recentSpends)): ?>
                <div class="p-6 text-center text-xs text-slate-500 bg-slate-950/60 rounded-xl border border-slate-800">কোনো বুস্ট রেকর্ড নেই। নতুন এন্ট্রি দিন।</div>
            <?php else: foreach ($recentSpends as $sp): $ctr = $sp['impressions'] > 0 ? round(($sp['clicks'] / $sp['impressions']) * 100, 2) : 0; ?>
                <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-white truncate"><?= htmlspecialchars($sp['campaign_name']) ?></span>
                        <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold uppercase text-orange-400 shrink-0"><?= htmlspecialchars($sp['platform']) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-400 font-mono"><?= htmlspecialchars($sp['spend_date']) ?></span>
                        <span class="font-black text-orange-400">৳<?= number_format((float)$sp['amount'], 2) ?></span>
                        <span class="text-slate-300"><?= $sp['clicks'] ?> (<?= $ctr ?>%)</span>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                    <tr>
                        <th class="p-2.5">তারিখ</th>
                        <th class="p-2.5">ক্যাম্পেইন নাম</th>
                        <th class="p-2.5">প্ল্যাটফর্ম</th>
                        <th class="p-2.5 text-right">খরচ (BDT)</th>
                        <th class="p-2.5 text-right">ক্লিক / CTR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php if (empty($recentSpends)): ?>
                        <tr><td colspan="5" class="p-6 text-center text-slate-500">কোনো বুস্ট রেকর্ড নেই। নতুন এন্ট্রি দিন।</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentSpends as $sp): 
                            $ctr = $sp['impressions'] > 0 ? round(($sp['clicks'] / $sp['impressions']) * 100, 2) : 0;
                        ?>
                            <tr class="hover:bg-slate-800/40">
                                <td class="p-2.5 text-slate-400 font-mono"><?php echo htmlspecialchars($sp['spend_date']); ?></td>
                                <td class="p-2.5 font-bold text-white"><?php echo htmlspecialchars($sp['campaign_name']); ?></td>
                                <td class="p-2.5">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold uppercase text-orange-400">
                                        <?php echo htmlspecialchars($sp['platform']); ?>
                                    </span>
                                </td>
                                <td class="p-2.5 text-right font-black text-orange-400">৳<?php echo number_format((float)$sp['amount'], 2); ?></td>
                                <td class="p-2.5 text-right text-slate-300"><?php echo $sp['clicks']; ?> (<?php echo $ctr; ?>%)</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Component: Ad Spend Quick Entry -->
<?php require_once __DIR__ . '/spend_modal.php'; ?>
