<?php
declare(strict_types=1);

/**
 * Boost & Ad Spend Ledger Component
 * Strictly < 240 lines (FAANG standard).
 */

$totalSpend = 0.0;
$totalImp = 0;
$totalClicks = 0;
foreach ($spends as $s) {
    $totalSpend += (float)$s['amount'];
    $totalImp += (int)$s['impressions'];
    $totalClicks += (int)$s['clicks'];
}
$avgCtr = $totalImp > 0 ? round(($totalClicks / $totalImp) * 100, 2) : 0;
$avgCpc = $totalClicks > 0 ? round($totalSpend / $totalClicks, 2) : 0;
?>

<!-- Header Strip -->
<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-slate-900 border border-slate-800 p-5 rounded-2xl">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-bullhorn text-orange-500"></i>
            <span>বিজ্ঞাপন ও বুস্টিং খরচ লেজার</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">প্রতিদিনের ফেসবুক বুস্ট, টিকটক ও গুগল অ্যাড স্পেন্ড ট্র্যাক করুন এবং CPC/CTR পরিমাপ করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="MarketingPortal.openSpendModal()" class="px-4 py-2 rounded-xl gradient-brand text-white text-xs font-bold shadow-lg shadow-orange-500/20 hover:brightness-110 transition flex items-center gap-1.5">
            <i class="fa-solid fa-plus-circle"></i>
            <span>বুস্ট এন্ট্রি যুক্ত করুন</span>
        </button>
    </div>
</div>

<!-- 4 Metrics Cards -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট বিজ্ঞাপন খরচ</div>
        <div class="text-2xl font-black text-white mt-1">৳<?php echo number_format($totalSpend, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5"><?php echo count($spends); ?> টি এন্ট্রি</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট ইমপ্রেশন</div>
        <div class="text-2xl font-black text-blue-400 mt-1"><?php echo number_format($totalImp); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">দর্শকদের স্ক্রিনে প্রদর্শন</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট লিঙ্ক ক্লিক</div>
        <div class="text-2xl font-black text-emerald-400 mt-1"><?php echo number_format($totalClicks); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">গড় CTR: <?php echo $avgCtr; ?>%</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">গড় CPC (প্রতি ক্লিক খরচ)</div>
        <div class="text-2xl font-black text-amber-400 mt-1">৳<?php echo number_format($avgCpc, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">Cost Per Click</div>
    </div>
</div>

<!-- Ledger Table -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm text-white">📜 বুস্টিং ও অ্যাড স্পেন্ড হিস্ট্রি</h3>
        <span class="text-xs text-slate-400 font-mono"><?php echo htmlspecialchars($from); ?> হতে <?php echo htmlspecialchars($to); ?></span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                <tr>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3">ক্যাম্পেইন নাম</th>
                    <th class="p-3">প্ল্যাটফর্ম</th>
                    <th class="p-3">অবজেক্টিভ</th>
                    <th class="p-3 text-right">খরচ (BDT)</th>
                    <th class="p-3 text-right">ইমপ্রেশন</th>
                    <th class="p-3 text-right">ক্লিক</th>
                    <th class="p-3 text-right">CPC</th>
                    <th class="p-3">এন্ট্রি দাতা</th>
                    <th class="p-3 text-center">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php if (empty($spends)): ?>
                    <tr><td colspan="10" class="p-8 text-center text-slate-500">কোনো খরচ রেকর্ড পাওয়া যায়নি। উপরে 'বুস্ট এন্ট্রি যুক্ত করুন' বাটনে ক্লিক করুন।</td></tr>
                <?php else: ?>
                    <?php foreach ($spends as $sp): 
                        $cpc = $sp['clicks'] > 0 ? round((float)$sp['amount'] / (int)$sp['clicks'], 2) : 0;
                        $ctr = $sp['impressions'] > 0 ? round(((int)$sp['clicks'] / (int)$sp['impressions']) * 100, 2) : 0;
                    ?>
                        <tr class="hover:bg-slate-800/40">
                            <td class="p-3 text-slate-300 font-mono"><?php echo htmlspecialchars($sp['spend_date']); ?></td>
                            <td class="p-3 font-bold text-white">
                                <div><?php echo htmlspecialchars($sp['campaign_name']); ?></div>
                                <?php if (!empty($sp['notes'])): ?>
                                    <div class="text-[10px] text-slate-400 font-normal"><?php echo htmlspecialchars($sp['notes']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold uppercase text-orange-400 border border-slate-700">
                                    <?php echo htmlspecialchars($sp['platform']); ?>
                                </span>
                            </td>
                            <td class="p-3 text-slate-300 capitalize"><?php echo htmlspecialchars($sp['objective']); ?></td>
                            <td class="p-3 text-right font-black text-orange-400">৳<?php echo number_format((float)$sp['amount'], 2); ?></td>
                            <td class="p-3 text-right text-slate-300"><?php echo number_format((int)$sp['impressions']); ?></td>
                            <td class="p-3 text-right text-slate-300"><?php echo number_format((int)$sp['clicks']); ?> (<?php echo $ctr; ?>%)</td>
                            <td class="p-3 text-right font-bold text-amber-400">৳<?php echo $cpc; ?></td>
                            <td class="p-3 text-slate-400 text-[11px]"><?php echo htmlspecialchars($sp['created_by']); ?></td>
                            <td class="p-3 text-center">
                                <button type="button" onclick="deleteSpendRecord(<?php echo (int)$sp['id']; ?>)" class="text-slate-500 hover:text-rose-400 p-1.5 transition" title="মুছে ফেলুন">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function deleteSpendRecord(id) {
    if (!confirm('আপনি কি নিশ্চিত যে এই খরচ এন্ট্রিটি মুছে ফেলতে চান?')) return;
    try {
        const res = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_spend', id: id, csrf_token: '<?php echo $csrfToken; ?>' })
        });
        const data = await res.json();
        if (data.success) {
            MarketingPortal.toast('খরচ মুছে ফেলা হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            MarketingPortal.toast(data.message || 'মুছতে ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        MarketingPortal.toast('সার্ভার ত্রুটি', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/spend_modal.php'; ?>
