<?php
declare(strict_types=1);

/**
 * Influencer & Affiliate Partners View Component
 * Strictly < 240 lines (FAANG standard).
 */

$totalAffRev = 0.0;
$totalAffSales = 0;
foreach ($affiliates as $af) {
    $totalAffRev += (float)$af['total_revenue'];
    $totalAffSales += (int)$af['total_sales_count'];
}
?>
<!-- Top Header Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-handshake text-pink-400"></i>
            <span>ইনফ্লুয়েন্সার ও পার্টনার্স অ্যাট্রিবিউশন</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">ইনফ্লুয়েন্সার ও মিডিয়া পার্টনারদের কুপন কোড দিয়ে যুক্ত করুন এবং তাদের মাধ্যমে কত সেলস ও রেভিনিউ হয়েছে তা ট্র্যাক করুন।</p>
    </div>
</div>

<!-- Metrics Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">মোট সক্রিয় পার্টনার</div>
        <div class="text-2xl font-black text-white mt-1"><?php echo count($affiliates); ?> জন</div>
        <div class="text-[10px] text-slate-500 mt-0.5">রেজিস্টার্ড ইনফ্লুয়েন্সার</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">পার্টনারদের মাধ্যমে অর্ডার</div>
        <div class="text-2xl font-black text-pink-400 mt-1"><?php echo number_format($totalAffSales); ?> টি</div>
        <div class="text-[10px] text-slate-500 mt-0.5">কুপন কোড অ্যাট্রিবিউটেড</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 p-4 rounded-2xl">
        <div class="text-[11px] font-bold text-slate-400">অর্জিত মোট রেভিনিউ</div>
        <div class="text-2xl font-black text-emerald-400 mt-1">৳<?php echo number_format($totalAffRev, 2); ?></div>
        <div class="text-[10px] text-slate-500 mt-0.5">ইনফ্লুয়েন্সার জেনারেটেড সেলস</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Partner Registration Form (4 cols) -->
    <div class="lg:col-span-4 bg-slate-900 border border-slate-800 p-6 rounded-2xl space-y-4">
        <div class="flex items-center gap-2 pb-3 border-b border-slate-800">
            <div class="w-8 h-8 rounded-xl bg-pink-500/10 text-pink-400 flex items-center justify-center font-bold text-sm">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h3 class="font-bold text-sm text-white">নতুন পার্টনার যুক্ত করুন</h3>
        </div>

        <form id="affiliateForm" onsubmit="saveAffiliatePartner(event)" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">ইনফ্লুয়েন্সারের নাম</label>
                <input type="text" name="name" required placeholder="উদাহরণ: তানভীর আহমেদ"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-pink-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">ফোন নম্বর</label>
                <input type="text" name="phone" required placeholder="017XXXXXXXX"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold focus:border-pink-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">কুপন / রেফারেল কোড</label>
                <input type="text" name="coupon_code" required placeholder="TANVIR10"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white placeholder-slate-600 text-xs font-semibold uppercase focus:border-pink-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">কমিশন পারসেন্টেজ (%)</label>
                <input type="number" step="0.5" name="commission_pct" value="5.0" required
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-pink-500 focus:outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white text-xs font-bold shadow-lg shadow-pink-600/20 transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-check"></i>
                <span>পার্টনার সেভ করুন</span>
            </button>
        </form>
    </div>

    <!-- Partners Table (8 cols) -->
    <div class="lg:col-span-8 bg-slate-900 border border-slate-800 p-6 rounded-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="font-bold text-sm text-white">📜 পার্টনার্স ও অ্যাট্রিবিউশন লেজার</h3>
            <span class="text-xs text-slate-500"><?php echo count($affiliates); ?> জন</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                    <tr>
                        <th class="p-3">পার্টনার</th>
                        <th class="p-3">কুপন কোড</th>
                        <th class="p-3 text-right">কমিশন %</th>
                        <th class="p-3 text-right">মোট সেলস</th>
                        <th class="p-3 text-right">রেভিনিউ (BDT)</th>
                        <th class="p-3 text-center">যোগাযোগ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium">
                    <?php if (empty($affiliates)): ?>
                        <tr><td colspan="6" class="p-8 text-center text-slate-500">এখনো কোনো ইনফ্লুয়েন্সার যুক্ত করা হয়নি। বামের ফর্ম থেকে যুক্ত করুন।</td></tr>
                    <?php else: ?>
                        <?php foreach ($affiliates as $af): 
                            $rawPhone = preg_replace('/[^0-9]/', '', (string)$af['phone']);
                            $waPhone = (strlen($rawPhone) === 11 && str_starts_with($rawPhone, '01')) ? '88' . $rawPhone : $rawPhone;
                            $waMsg = rawurlencode("প্রিয় {$af['name']}, খজুরা বাজার থেকে আপনার প্রমো কোড {$af['coupon_code']} এর মাধ্যমে সাম্প্রতিক সেলস আপডেট!");
                        ?>
                            <tr class="hover:bg-slate-800/40">
                                <td class="p-3">
                                    <div class="font-bold text-white"><?php echo htmlspecialchars($af['name']); ?></div>
                                    <div class="text-[11px] text-slate-400 font-mono"><?php echo htmlspecialchars($af['phone']); ?></div>
                                </td>
                                <td class="p-3">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[10px] font-bold text-pink-400 border border-slate-700">
                                        <?php echo htmlspecialchars($af['coupon_code']); ?>
                                    </span>
                                </td>
                                <td class="p-3 text-right text-slate-300"><?php echo $af['commission_pct']; ?>%</td>
                                <td class="p-3 text-right font-bold text-white"><?php echo $af['total_sales_count']; ?> টি</td>
                                <td class="p-3 text-right font-black text-emerald-400">৳<?php echo number_format((float)$af['total_revenue'], 2); ?></td>
                                <td class="p-3 text-center">
                                    <a href="https://wa.me/<?php echo $waPhone; ?>?text=<?php echo $waMsg; ?>" target="_blank"
                                       class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500 hover:text-white transition" title="হোয়াটসঅ্যাপে আপডেট দিন">
                                        <i class="fa-brands fa-whatsapp"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function saveAffiliatePartner(e) {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const obj = Object.fromEntries(fd.entries());
    obj.action = 'save_affiliate';

    try {
        const res = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(obj)
        });
        const data = await res.json();
        if (data.success) {
            MarketingPortal.toast('পার্টনার সফলভাবে সেভ হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 700);
        } else {
            MarketingPortal.toast(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে', 'error');
        }
    } catch (err) {
        MarketingPortal.toast('সার্ভার ত্রুটি', 'error');
    }
}
</script>
