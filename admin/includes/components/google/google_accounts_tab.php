<?php
declare(strict_types=1);

/**
 * google_accounts_tab.php - Multi-Account MCC Registry for Google Ads
 * Strictly modular (< 180 lines, FAANG Rule 3)
 */
?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 rounded-xl border border-gray-200 shadow-xs">
        <div>
            <h2 class="text-base font-bold text-gray-900">গুগল অ্যাডস অ্যাকাউন্টস ও জিমেইল ম্যানেজার</h2>
            <p class="text-xs text-gray-500 font-anek">
                একটি জিমেইল (MCC)-এর আন্ডারে একাধিক অ্যাড অ্যাকাউন্ট পরিচালনা করুন। প্রতিটি অ্যাকাউন্টের আলাদা বিলিং ও ট্র্যাকিং ট্যাগ সেভ রাখুন।
            </p>
        </div>
        <button onclick="document.getElementById('addAccountModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-plus"></i> নতুন অ্যাড অ্যাকাউন্ট যুক্ত করুন
        </button>
    </div>

    <!-- Accounts Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-xs max-w-full">
        <div id="googleAccountsTableWrap" class="overflow-x-auto max-w-full">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/80 text-gray-600 border-b border-gray-200 uppercase font-black tracking-wider whitespace-nowrap">
                    <tr>
                        <th class="py-3 px-4">অ্যাকাউন্টের নাম ও জিমেইল</th>
                        <th class="py-3 px-4">কাস্টমার আইডি (CID)</th>
                        <th class="py-3 px-4">বিলিং / কার্ড বিবরণ</th>
                        <th class="py-3 px-4">দৈনিক বাজেট লিমিট</th>
                        <th class="py-3 px-4">ট্র্যাকিং কনভার্সন ট্যাগ</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($accounts)): ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-500 font-medium">কোনো গুগল অ্যাকাউন্ট যুক্ত নেই। উপরের বাটনে ক্লিক করে যুক্ত করুন।</td>
                        </tr>
                    <?php else: foreach ($accounts as $acc): ?>
                        <tr class="hover:bg-blue-50/40 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-900"><?php echo htmlspecialchars($acc['account_name']); ?></div>
                                <div class="text-[11px] text-gray-500 flex items-center gap-1">
                                    <i class="fa-regular fa-envelope text-blue-500"></i> <?php echo htmlspecialchars($acc['gmail_account'] ?: 'primary@bebshabd.com'); ?>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-gray-800">
                                <span class="bg-gray-100 px-2 py-0.5 rounded text-[11px]"><?php echo htmlspecialchars($acc['customer_id']); ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-gray-800 flex items-center gap-1.5">
                                    <i class="fa-regular fa-credit-card text-emerald-600"></i> <?php echo htmlspecialchars($acc['billing_card_nickname'] ?: 'Dual Currency Card'); ?>
                                </div>
                                <a href="https://ads.google.com/aw/billing" target="_blank" class="text-[10px] text-blue-600 hover:underline">
                                    গুগল বিলিং সেটিংস <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-black text-gray-900">৳<?php echo number_format((float)$acc['daily_budget_limit']); ?></span>
                                <span class="text-[10px] text-gray-400">/দিন</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-mono text-[10px] font-bold">
                                    <i class="fa-solid fa-tag"></i> <?php echo htmlspecialchars($acc['conversion_id']); ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <?php if ($acc['status'] === 'active'): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-ping"></span> সক্রিয় (Active)
                                    </span>
                                <?php elseif ($acc['status'] === 'backup'): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        ব্যাকআপ (Backup)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700">
                                        স্থগিত (Paused)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <form method="POST" action="google_hub.php?action=delete_account" onsubmit="return confirm('এই অ্যাকাউন্টটি মুছে ফেলতে চান?');" class="inline">
                                    <?= baby_katha_csrf_field() ?>
                                    <input type="hidden" name="account_id" value="<?php echo (int)$acc['id']; ?>">
                                    <button type="submit" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition" title="মুছে ফেলুন">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Account Modal -->
    <div id="addAccountModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-base font-bold text-gray-900">নতুন Google Ads অ্যাকাউন্ট যোগ করুন</h3>
                <button onclick="document.getElementById('addAccountModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <form method="POST" action="google_hub.php?action=save_account" class="space-y-3 text-xs">
                <?= baby_katha_csrf_field() ?>
                <div>
                    <label for="gaAccountName" class="block font-bold text-gray-700 mb-1">অ্যাকাউন্টের নাম (যেমন: Diaper Campaign / Backup 1)</label>
                    <input type="text" id="gaAccountName" name="account_name" autocomplete="off" aria-label="অ্যাকাউন্টের নাম" required placeholder="Diaper Shop Google Ads" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-hidden">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="gaCustomerId" class="block font-bold text-gray-700 mb-1">গুগল কাস্টমার আইডি (CID)</label>
                        <input type="text" id="gaCustomerId" name="customer_id" autocomplete="off" aria-label="গুগল কাস্টমার আইডি (CID)" required placeholder="123-456-7890" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-hidden">
                    </div>
                    <div>
                        <label for="gaGmailAccount" class="block font-bold text-gray-700 mb-1">সংযুক্ত জিমেইল এড্রেস</label>
                        <input type="email" id="gaGmailAccount" name="gmail_account" autocomplete="email" aria-label="সংযুক্ত জিমেইল এড্রেস" required placeholder="yourgmail@gmail.com" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-hidden">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="gaConversionId" class="block font-bold text-gray-700 mb-1">কনভার্সন ট্যাগ আইডি</label>
                        <input type="text" id="gaConversionId" name="conversion_id" autocomplete="off" aria-label="কনভার্সন ট্যাগ আইডি" value="AW-18180353805" class="w-full px-3 py-2 border rounded-lg font-mono">
                    </div>
                    <div>
                        <label for="gaBillingCardNickname" class="block font-bold text-gray-700 mb-1">কার্ড নিকনেম / বিলিং নোট</label>
                        <input type="text" id="gaBillingCardNickname" name="billing_card_nickname" autocomplete="off" aria-label="কার্ড নিকনেম / বিলিং নোট" placeholder="Visa Card **** 4321" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="gaDailyBudgetLimit" class="block font-bold text-gray-700 mb-1">দৈনিক বাজেট গার্ড (টাকা)</label>
                        <input type="number" id="gaDailyBudgetLimit" name="daily_budget_limit" aria-label="দৈনিক বাজেট গার্ড" value="500" class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label for="gaStatus" class="block font-bold text-gray-700 mb-1">অ্যাকাউন্ট স্ট্যাটাস</label>
                        <select id="gaStatus" name="status" aria-label="অ্যাকাউন্ট স্ট্যাটাস" class="w-full px-3 py-2 border rounded-lg">
                            <option value="active">সক্রিয় (Active)</option>
                            <option value="backup">ব্যাকআপ (Backup)</option>
                            <option value="paused">স্থগিত (Paused)</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                    <button type="button" onclick="document.getElementById('addAccountModal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-bold">বাতিল</button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold shadow-md">সংরক্ষণ করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>
