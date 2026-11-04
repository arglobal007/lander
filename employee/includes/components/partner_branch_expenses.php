<?php
declare(strict_types=1);

/**
 * Partner Branch Expense & MB Bill Ledger Component
 * Logs and tracks sub-staff salaries, data/MB bills, and local operating costs.
 * Strictly < 240 lines (Rule 3 Compliant).
 */

$expenseSummary = $expenseSummary ?? [];
$recentExpenses = $recentExpenses ?? [];
$personalStaff = $personalStaff ?? [];
$csrfToken = $csrfToken ?? '';

$totExp = (float)($expenseSummary['total_expenses'] ?? 0.0);
$mbExp = (float)($expenseSummary['mb_bill'] ?? 0.0);
$salExp = (float)($expenseSummary['salary'] ?? 0.0);
$miscExp = max(0.0, $totExp - ($mbExp + $salExp));
?>

<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <!-- Header & Summary Counter -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-amber-600"></i> ব্রাঞ্চের পরিচালন খরচ ও এমবি বিল খতিয়ান
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                আপনার ৫০% গ্রস লাভ থেকে যে সকল পরিচালন খরচ স্বয়ংক্রিয়ভাবে সমন্বয় (Deduct) হয়
            </p>
        </div>
        <button type="button" onclick="openExpenseModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-xl text-xs font-bold transition shadow-xs">
            <i class="fa-solid fa-plus-circle"></i> খরচ / MB বিল এন্ট্রি
        </button>
    </div>

    <!-- Mini KPI Strip for Branch Expenses -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        <div class="bg-amber-50/60 dark:bg-amber-950/40 border border-amber-200/60 dark:border-amber-900/40 rounded-2xl p-3">
            <span class="text-[10px] font-bold text-amber-700 dark:text-amber-400 block uppercase">ইন্টারনেট / MB খরচ</span>
            <span class="text-base font-black font-mono text-amber-900 dark:text-amber-200">৳<?= number_format($mbExp) ?></span>
        </div>
        <div class="bg-indigo-50/60 dark:bg-indigo-950/40 border border-indigo-200/60 dark:border-indigo-900/40 rounded-2xl p-3">
            <span class="text-[10px] font-bold text-indigo-700 dark:text-indigo-400 block uppercase">পরিশোধিত বেতন</span>
            <span class="text-base font-black font-mono text-indigo-900 dark:text-indigo-200">৳<?= number_format($salExp) ?></span>
        </div>
        <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 rounded-2xl p-3">
            <span class="text-[10px] font-bold text-slate-500 block uppercase">চা-নাস্তা ও খুচরা খরচ</span>
            <span class="text-base font-black font-mono text-slate-800 dark:text-slate-200">৳<?= number_format($miscExp) ?></span>
        </div>
        <div class="bg-rose-50/60 dark:bg-rose-950/40 border border-rose-200/60 dark:border-rose-900/40 rounded-2xl p-3">
            <span class="text-[10px] font-bold text-rose-700 dark:text-rose-400 block uppercase">মোট পরিচালন কর্তন</span>
            <span class="text-base font-black font-mono text-rose-900 dark:text-rose-200">৳<?= number_format($totExp) ?></span>
        </div>
    </div>

    <!-- Expense Records Table -->
    <?php if (empty($recentExpenses)): ?>
        <p class="text-xs text-gray-400 text-center py-6 border border-dashed border-gray-100 dark:border-slate-800 rounded-2xl">
            চলতি মাসে এখনো কোনো পরিচালন খরচ বা এমবি বিল এন্ট্রি করা হয়নি।
        </p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                        <th class="py-2.5 px-3">তারিখ</th>
                        <th class="py-2.5 px-3">ক্যাটাগরি</th>
                        <th class="py-2.5 px-3">প্রাপক কর্মী</th>
                        <th class="py-2.5 px-3 font-mono">পরিমাণ</th>
                        <th class="py-2.5 px-3">বিবরণ / নোট</th>
                        <th class="py-2.5 px-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    <?php foreach ($recentExpenses as $ex): ?>
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition font-mono">
                            <td class="py-2.5 px-3 font-bold text-gray-800 dark:text-gray-200"><?= htmlspecialchars((string)$ex['expense_date']) ?></td>
                            <td class="py-2.5 px-3 font-sans">
                                <?php if ($ex['category'] === 'mb_bill'): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300">📱 MB বিল</span>
                                <?php elseif ($ex['category'] === 'salary'): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-950/80 dark:text-indigo-300">💸 বেতন</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300">☕ খুচরা</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 font-sans text-gray-900 dark:text-white font-semibold">
                                <?= htmlspecialchars((string)($ex['recipient_name'] ?: 'সাধারণ ব্রাঞ্চ খরচ')) ?>
                            </td>
                            <td class="py-2.5 px-3 font-bold text-rose-600 dark:text-rose-400">৳<?= number_format((float)$ex['amount']) ?></td>
                            <td class="py-2.5 px-3 font-sans text-gray-500 dark:text-gray-400 text-[11px]"><?= htmlspecialchars((string)($ex['notes'] ?: '-')) ?></td>
                            <td class="py-2.5 px-3 text-right">
                                <form method="POST" action="partner_pnl.php" onsubmit="return confirm('এই খরচের রেকর্ডটি মুছে ফেলতে চান?');" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete_expense">
                                    <input type="hidden" name="expense_id" value="<?= (int)$ex['id'] ?>">
                                    <button type="submit" class="p-1 text-rose-500 hover:text-rose-700 transition" title="মুছুন">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Log Branch Expense / MB Bill -->
<div id="addExpenseModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100 dark:border-slate-800">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-slate-800">
            <h4 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-amber-600"></i> ব্রাঞ্চ পরিচালন খরচ ও MB বিল এন্ট্রি
            </h4>
            <button type="button" onclick="document.getElementById('addExpenseModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="partner_pnl.php" class="space-y-3.5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="log_expense">

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">খরচের ক্যাটাগরি <span class="text-rose-500">*</span></label>
                <select id="expCategory" name="category" required class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 dark:text-white focus:ring-2 focus:ring-amber-500 outline-none font-bold">
                    <option value="mb_bill">📱 ইন্টারনেট / MB বিল</option>
                    <option value="salary">💸 কর্মচারীর বেতন পরিশোধ</option>
                    <option value="tea_snacks">☕ চা-নাস্তা ও আপ্যায়ন</option>
                    <option value="packaging">📦 প্যাকেট ও টেপ ক্রয়</option>
                    <option value="transport">🛵 লোকাল পরিবহন খরচ</option>
                    <option value="misc">⚙️ অন্যান্য জরুরি খরচ</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">প্রাপক কর্মী (ঐচ্ছিক)</label>
                    <select id="expRecipient" name="recipient_employee_id" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 dark:text-white focus:ring-2 focus:ring-amber-500 outline-none">
                        <option value="">-- সাধারণ ব্রাঞ্চ খরচ --</option>
                        <?php foreach ($personalStaff as $st): ?>
                            <option value="<?= (int)$st['id'] ?>"><?= htmlspecialchars((string)$st['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">টাকার পরিমাণ (৳) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" id="expAmount" name="amount" required placeholder="0.00" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 dark:text-white font-mono focus:ring-2 focus:ring-amber-500 outline-none font-bold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">খরচের বিবরণ / নোট</label>
                <input type="text" id="expNotes" name="notes" placeholder="যেমন: রবি ৩০ জিবি ডাটা প্যাক রিচার্জ" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 dark:text-white focus:ring-2 focus:ring-amber-500 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button type="button" onclick="document.getElementById('addExpenseModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800">বাতিল</button>
                <button type="submit" class="px-4 py-2 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-xl text-xs font-bold shadow-xs">খরচ সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>

<script>
function openExpenseModal() {
    document.getElementById('expCategory').value = 'mb_bill';
    document.getElementById('expRecipient').value = '';
    document.getElementById('expAmount').value = '';
    document.getElementById('expNotes').value = '';
    document.getElementById('addExpenseModal').classList.remove('hidden');
}

function quickPayMb(staffId, staffName, mbAmount) {
    document.getElementById('expCategory').value = 'mb_bill';
    document.getElementById('expRecipient').value = staffId;
    document.getElementById('expAmount').value = mbAmount > 0 ? mbAmount : 150;
    document.getElementById('expNotes').value = staffName + ' - মাসিক ইন্টারনেট MB বিল';
    document.getElementById('addExpenseModal').classList.remove('hidden');
}

function quickPaySalary(staffId, staffName, salaryAmount) {
    document.getElementById('expCategory').value = 'salary';
    document.getElementById('expRecipient').value = staffId;
    document.getElementById('expAmount').value = salaryAmount > 0 ? salaryAmount : 5000;
    document.getElementById('expNotes').value = staffName + ' - মাসিক বেতন পরিশোধ';
    document.getElementById('addExpenseModal').classList.remove('hidden');
}
</script>
