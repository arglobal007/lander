<?php
declare(strict_types=1);

/**
 * Superadmin Fraud Shield - High-Risk Returners Radar Table Component
 * Modular presentation layer (Rule 3 compliant).
 */
?>
<!-- High Risk Returners Table -->
<div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
    <div class="p-4 border-b border-slate-800 flex justify-between items-center">
        <div>
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> প্ল্যাটফর্ম হাই-রিস্ক রিটার্নকারী রাডার
            </h3>
            <p class="text-[11px] text-slate-400 mt-0.5">যেসব কাস্টমার বিভিন্ন স্টোরে বারবার অর্ডার বাতিল বা ফেরত পাঠিয়েছে</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                <tr>
                    <th class="py-3 px-4">ক্রেতার নাম ও মোবাইল</th>
                    <th class="py-3 px-4">ঠিকানা</th>
                    <th class="py-3 px-3 text-center">মোট অর্ডার</th>
                    <th class="py-3 px-3 text-center text-rose-400">রিটার্ন / ক্যানসেল</th>
                    <th class="py-3 px-4">আক্রান্ত স্টোরসমূহ</th>
                    <th class="py-3 px-4 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <?php if (!empty($highRiskList)): ?>
                    <?php foreach ($highRiskList as $hr): ?>
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="py-3 px-4">
                            <p class="font-bold text-white"><?= htmlspecialchars($hr['customer_name'] ?: 'Customer') ?></p>
                            <p class="font-mono text-amber-400 font-bold text-[11px]"><?= htmlspecialchars($hr['customer_phone']) ?></p>
                        </td>
                        <td class="py-3 px-4 text-slate-300 max-w-xs truncate"><?= htmlspecialchars($hr['last_address'] ?: 'N/A') ?></td>
                        <td class="py-3 px-3 text-center font-bold text-slate-300"><?= (int)$hr['total_orders'] ?> টি</td>
                        <td class="py-3 px-3 text-center font-black text-rose-400"><?= (int)$hr['return_count'] ?> টি</td>
                        <td class="py-3 px-4 text-slate-300">
                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-purple-300 border border-slate-700 text-[10px] font-bold">
                                <?= (int)$hr['stores_affected'] ?> টি স্টোর
                            </span>
                            <span class="text-[10px] text-slate-400 block truncate max-w-xs mt-0.5"><?= htmlspecialchars($hr['stores_list'] ?? '') ?></span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <form method="POST" onsubmit="return confirm('এই নম্বরটিকে কি পুরো প্ল্যাটফর্মে ব্যান করতে চান?');" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= superadmin_csrf_token() ?>">
                                <input type="hidden" name="action" value="quick_ban_returner">
                                <input type="hidden" name="phone" value="<?= htmlspecialchars($hr['customer_phone']) ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-500/30 transition font-bold text-xs">
                                    <i class="fa-solid fa-ban mr-1"></i> গ্লোবাল ব্যান
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="py-8 text-center text-slate-500">বর্তমানে কোনো হাই-রিস্ক রিটার্নকারী ডেটা নেই।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
