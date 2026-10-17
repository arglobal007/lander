<?php
declare(strict_types=1);

/**
 * Meta Ad Accounts & Direct Boost Hub View Component
 * Strictly < 240 lines (FAANG standard).
 */
$activeCount = 0;
$totalSpentUsd = 0.0;
$totalBalanceUsd = 0.0;
foreach ($adAccounts as $a) {
    if ($a['status'] === 1) $activeCount++;
    $totalSpentUsd += (float)$a['amount_spent'];
    $totalBalanceUsd += (float)$a['balance'];
}
?>
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken ?? ''); ?>">
<script>
    window.META_VAULT_CARDS = <?php echo json_encode($allCards ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>

<!-- Top Header Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-500/10 border border-blue-500/20 text-blue-400 text-xs font-bold uppercase mb-1">
            <i class="fa-brands fa-facebook"></i> META MARKETING API v21.0
        </div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <span>মেটা অ্যাড অ্যাকাউন্টস ও বুস্ট ক্যাম্পেইন হাব</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">ফেসবুকে না ঢুকেই আপনার বিজনেস ম্যানেজারের সব অ্যাড অ্যাকাউন্ট দেখুন, ক্যাম্পেইন পজ/প্লে করুন এবং সরাসরি পোস্ট বুস্ট করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="MetaTokenManager.openModal()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold transition flex items-center gap-1.5">
            <i class="fa-solid fa-key text-amber-400"></i>
            <span>মেটা টোকেন গার্ড</span>
        </button>
        <button type="button" onclick="openDirectBoostModal()" class="px-4 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5">
            <i class="fa-solid fa-rocket"></i>
            <span>১-ক্লিকে বুস্ট ক্যাম্পেইন রান করুন</span>
        </button>
    </div>
</div>

<?php if ($adAccountsError): ?>
    <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-base"></i>
            <span>মেটা কানেকশন এরর: <?php echo htmlspecialchars($adAccountsError); ?></span>
        </div>
        <button type="button" onclick="MetaTokenManager.openModal()" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs whitespace-nowrap shadow-sm transition flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-key"></i> টোকেন আপডেট ও টেস্ট করুন
        </button>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/ad_accounts_stats.php'; ?>


<!-- Live Ad Accounts Grid -->
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm text-white flex items-center gap-2">
            <i class="fa-solid fa-rectangle-ad text-blue-400"></i>
            <span>সকল মেটা অ্যাড অ্যাকাউন্টস (<?php echo count($adAccounts); ?>)</span>
        </h3>
        <span class="text-xs text-emerald-400 font-bold bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20">
            <i class="fa-solid fa-circle-check"></i> Graph API v21.0 Connected
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($adAccounts as $acc): 
            $statusName = $acc['status'] === 1 ? 'সক্রিয় (Active)' : ($acc['status'] === 2 ? 'ডিজেবল্ড (Disabled)' : 'আনসেটেল্ড (Pending)');
            $statusBadge = $acc['status'] === 1 ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30' : ($acc['status'] === 2 ? 'bg-rose-500/10 text-rose-400 border-rose-500/30' : 'bg-amber-500/10 text-amber-400 border-amber-500/30');
            $actId = (string)$acc['id'];
            $threshold = (float)($allThresholds[$actId] ?? 25.0);
            $balance = (float)$acc['balance'];
            $pct = min(100, (int)round(($balance / max(1.0, $threshold)) * 100));
            $remaining = max(0, $threshold - $balance);
            $meterColor = $pct >= 85 ? 'bg-rose-500' : ($pct >= 50 ? 'bg-amber-500' : 'bg-emerald-500');
            $meterTextColor = $pct >= 85 ? 'text-rose-400' : ($pct >= 50 ? 'text-amber-400' : 'text-emerald-400');
            $cards = $allCards[$actId] ?? [];
            $directBillingUrl = MetaBillingService::getBillingDirectUrl($actId);
        ?>
            <div class="bg-slate-900 border border-slate-800 hover:border-slate-700 p-5 rounded-2xl space-y-3.5 transition flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h4 class="font-bold text-white text-sm"><?php echo htmlspecialchars($acc['name']); ?></h4>
                            <div class="text-[11px] font-mono text-slate-500 mt-0.5"><?php echo htmlspecialchars($acc['id']); ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $statusBadge; ?>">
                            <?php echo $statusName; ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-800 text-xs">
                        <div>
                            <span class="text-slate-500 text-[10px] block">মোট স্পেন্ড</span>
                            <span class="font-bold text-slate-200"><?php echo $acc['currency'] . ' ' . number_format((float)$acc['amount_spent'], 2); ?></span>
                        </div>
                        <div>
                            <span class="text-slate-500 text-[10px] block">আনবিল্ড ব্যালেন্স</span>
                            <span class="font-bold text-orange-400"><?php echo $acc['currency'] . ' ' . number_format($balance, 2); ?></span>
                        </div>
                    </div>

                    <!-- Threshold Progress Meter -->
                    <div class="p-2.5 rounded-xl bg-slate-950 border border-slate-800/80 space-y-1.5">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-400 font-semibold flex items-center gap-1">
                                <i class="fa-solid fa-gauge-high text-orange-400 text-[10px]"></i>
                                <span>থ্রেশহোল্ড লিমিট</span>
                            </span>
                            <span class="font-mono font-bold <?php echo $meterTextColor; ?>">
                                $<?php echo number_format($balance, 2); ?> / $<?php echo number_format($threshold, 2); ?> (<?php echo $pct; ?>%)
                            </span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
                            <div class="h-full rounded-full <?php echo $meterColor; ?> transition-all duration-500" style="width: <?php echo $pct; ?>%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-slate-500">
                            <span>বাকি $<?php echo number_format($remaining, 2); ?> খরচ হলে চার্জ</span>
                            <?php if (!empty($cards)): ?>
                                <span class="text-emerald-400 font-bold flex items-center gap-1" title="<?php echo htmlspecialchars($cards[0]['cardholder_name'] ?? ''); ?>">
                                    <i class="fa-solid fa-credit-card"></i>
                                    <span>•••• <?php echo htmlspecialchars($cards[0]['last4']); ?></span>
                                </span>
                            <?php else: ?>
                                <span class="text-slate-500 flex items-center gap-1">
                                    <i class="fa-regular fa-credit-card"></i>
                                    <span>নো কার্ড</span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-800/80 flex items-center gap-2">
                    <button type="button" onclick="loadAccountCampaigns('<?php echo htmlspecialchars($acc['id']); ?>', '<?php echo htmlspecialchars(addslashes($acc['name'])); ?>')" 
                            class="flex-1 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-list-check text-blue-400"></i>
                        <span>ক্যাম্পেইনস</span>
                    </button>
                    <button type="button" onclick="openBillingModal('<?php echo htmlspecialchars($acc['id']); ?>', '<?php echo htmlspecialchars(addslashes($acc['name'])); ?>', <?php echo $balance; ?>, <?php echo $threshold; ?>, '<?php echo htmlspecialchars(addslashes($directBillingUrl)); ?>')"
                            class="px-2.5 py-2 rounded-xl bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 text-xs font-bold transition flex items-center gap-1 border border-blue-500/20" title="বিলিং থ্রেশহোল্ড ও কার্ড সেটিংস">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>বিলিং</span>
                    </button>
                    <button type="button" onclick="openDirectBoostModal('<?php echo htmlspecialchars($acc['id']); ?>')"
                            class="px-3 py-2 rounded-xl bg-orange-600/20 hover:bg-orange-600 text-orange-400 hover:text-white text-xs font-bold transition flex items-center gap-1" title="এই অ্যাকাউন্টে বুস্ট করুন">
                        <i class="fa-solid fa-bolt"></i>
                        <span>বুস্ট</span>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/campaigns_drawer_modal.php'; ?>


<?php require_once __DIR__ . '/boost_modal.php'; ?>
<?php require_once __DIR__ . '/billing_modal.php'; ?>
