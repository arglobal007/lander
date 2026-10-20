<?php
declare(strict_types=1);

/**
 * Abandoned Checkout Recovery View Component
 * Strictly < 240 lines (FAANG standard).
 */

$potentialRevenue = 0.0;
foreach ($abandonedOrders as $ord) {
    $potentialRevenue += (float)$ord['total_amount'];
}
?>
<!-- Top Header Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-cart-arrow-down text-amber-400"></i>
            <span>অসম্পূর্ণ চেকআউট ও ড্রপ-অফ রিকভারি ডেস্ক</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">যেসব কাস্টমার চেকআউট পেজে এসে ড্রপ করেছে বা অর্ডার বাতিল করেছে, তাদের হোয়াটসঅ্যাপে সরাসরি স্পেশাল অফার দিয়ে কনভার্ট করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="px-3 py-1 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 text-xs font-bold">
            <?php echo count($abandonedOrders); ?> জন রিকভারি ক্যান্ডিডেট
        </span>
    </div>
</div>

<!-- Metrics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-2xl font-bold">
            <i class="fa-solid fa-users-viewfinder"></i>
        </div>
        <div>
            <div class="text-xs font-bold text-slate-400">ড্রপ-অফ বা পেন্ডিং কাস্টমার</div>
            <div class="text-2xl font-black text-white mt-0.5"><?php echo count($abandonedOrders); ?> জন</div>
            <div class="text-[11px] text-slate-500">হোয়াটসঅ্যাপের মাধ্যমে পুনরায় সেল পাওয়ার সুযোগ</div>
        </div>
    </div>

    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-2xl font-bold">
            <i class="fa-solid fa-money-bill-trend-up"></i>
        </div>
        <div>
            <div class="text-xs font-bold text-slate-400">সম্ভাব্য পুনরুদ্ধারযোগ্য সেলস</div>
            <div class="text-2xl font-black text-emerald-400 mt-0.5">৳<?php echo number_format($potentialRevenue, 2); ?></div>
            <div class="text-[11px] text-slate-500">লস্ট রেভিনিউ রিকভারি ভ্যালু</div>
        </div>
    </div>
</div>

<!-- Candidates Table -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm text-white flex items-center gap-2">
            <i class="fa-brands fa-whatsapp text-emerald-400"></i>
            <span>১-ট্যাপ হোয়াটসঅ্যাপ রিমার্কেটিং লিস্ট</span>
        </h3>
        <span class="text-xs text-slate-500">সাম্প্রতিক ৫০ জন কাস্টমার</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                <tr>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3">কাস্টমার নাম ও ফোন</th>
                    <th class="p-3">ঠিকানা / এলাকা</th>
                    <th class="p-3 text-right">কার্ট ভ্যালু</th>
                    <th class="p-3">স্ট্যাটাস</th>
                    <th class="p-3 text-center">১-ক্লিক রিমার্কেটিং</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60 font-medium">
                <?php if (empty($abandonedOrders)): ?>
                    <tr><td colspan="6" class="p-8 text-center text-slate-500">বর্তমানে কোনো অসম্পূর্ণ চেকআউট নেই। দারুণ!</td></tr>
                <?php else: ?>
                    <?php foreach ($abandonedOrders as $ord): 
                        $phone = preg_replace('/[^0-9]/', '', (string)$ord['customer_phone']);
                        if (strlen($phone) === 11 && str_starts_with($phone, '01')) {
                            $waPhone = '88' . $phone;
                        } else {
                            $waPhone = $phone;
                        }
                        $cName = htmlspecialchars($ord['customer_name'] ?? 'গ্রাহক');
                        $val = number_format((float)$ord['total_amount'], 2);
                        $pitch = rawurlencode("আসসালামু আলাইকুম {$cName} ভাইয়া/আপু! আপনি খজুরা বাজার (Khajurabazar.store) এ অর্ডার শুরু করেছিলেন কিন্তু সম্পন্ন করেননি। আপনি কি পণ্যটি নিতে আগ্রহী? আপনার জন্য ক্যাশ অন ডেলিভারিতে স্পেশাল গিফট/ছাড় রয়েছে! অর্ডারটি কি পাঠিয়ে দিব?");
                        $waUrl = "https://wa.me/{$waPhone}?text={$pitch}";
                    ?>
                        <tr class="hover:bg-slate-800/40">
                            <td class="p-3 text-slate-400 font-mono text-[11px]"><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></td>
                            <td class="p-3">
                                <div class="font-bold text-white"><?php echo $cName; ?></div>
                                <div class="text-[11px] font-mono text-emerald-400"><?php echo htmlspecialchars($ord['customer_phone']); ?></div>
                            </td>
                            <td class="p-3 text-slate-300 max-w-xs truncate"><?php echo htmlspecialchars($ord['customer_address'] ?? 'ঠিকানা উল্লেখ নেই'); ?></td>
                            <td class="p-3 text-right font-black text-amber-400">৳<?php echo $val; ?></td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-800 text-slate-300 border border-slate-700">
                                    <?php echo htmlspecialchars($ord['status']); ?>
                                </span>
                            </td>
                            <td class="p-3 text-center space-x-2">
                                <a href="<?php echo htmlspecialchars($waUrl); ?>" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition">
                                    <i class="fa-brands fa-whatsapp"></i>
                                    <span>অফার পাঠান</span>
                                </a>
                                <a href="tel:<?php echo htmlspecialchars($ord['customer_phone']); ?>"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold transition" title="ফোন করুন">
                                    <i class="fa-solid fa-phone"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
