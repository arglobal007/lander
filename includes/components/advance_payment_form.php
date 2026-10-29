<?php
declare(strict_types=1);

/**
 * Component: Advance Payment Accounts & TrxID Submission Form
 * Modular component extracted from pay_advance.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- Payment Accounts -->
<div class="space-y-3">
    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">পেমেন্ট করার একাউন্ট নম্বর</h3>
    
    <!-- bKash -->
    <div class="p-3.5 rounded-2xl bg-pink-50/70 border border-pink-200 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-xl bg-pink-600 text-white flex items-center justify-center font-black text-xs">বিকাশ</span>
            <div>
                <p class="text-xs font-bold text-slate-900">বিকাশ পার্সোনাল (Send Money)</p>
                <p class="text-sm font-mono font-bold text-pink-700"><?= htmlspecialchars($bkashNumber) ?></p>
            </div>
        </div>
        <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($bkashNumber) ?>'); alert('বিকাশ নম্বর কপি করা হয়েছে!');" class="px-3 py-1.5 bg-white hover:bg-pink-100 text-pink-700 rounded-lg text-xs font-bold border border-pink-300 transition">কপি</button>
    </div>

    <!-- Nagad -->
    <div class="p-3.5 rounded-2xl bg-orange-50/70 border border-orange-200 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-xl bg-orange-600 text-white flex items-center justify-center font-black text-xs">নগদ</span>
            <div>
                <p class="text-xs font-bold text-slate-900">নগদ পার্সোনাল (Send Money)</p>
                <p class="text-sm font-mono font-bold text-orange-700"><?= htmlspecialchars($nagadNumber) ?></p>
            </div>
        </div>
        <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($nagadNumber) ?>'); alert('নগদ নম্বর কপি করা হয়েছে!');" class="px-3 py-1.5 bg-white hover:bg-orange-100 text-orange-700 rounded-lg text-xs font-bold border border-orange-300 transition">কপি</button>
    </div>
</div>

<!-- Form to Submit TrxID -->
<?php if ($errorMsg !== ''): ?>
<div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
    <?= htmlspecialchars($errorMsg) ?>
</div>
<?php endif; ?>

<form method="POST" class="space-y-3.5 pt-2">
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="adv_method" class="block text-xs font-bold text-slate-700 mb-1">পেমেন্ট মেথড</label>
            <select id="adv_method" aria-label="পেমেন্ট মেথড" name="method" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-orange-500 outline-none">
                <option value="bkash">বিকাশ (bKash)</option>
                <option value="nagad">নগদ (Nagad)</option>
            </select>
        </div>
        <div>
            <label for="adv_sender_phone" class="block text-xs font-bold text-slate-700 mb-1">প্রেরকের নম্বর</label>
            <input type="tel" id="adv_sender_phone" aria-label="প্রেরকের নম্বর" autocomplete="tel" name="sender_phone" placeholder="যে নম্বর থেকে পাঠিয়েছেন" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-orange-500 outline-none">
        </div>
    </div>

    <div>
        <label for="adv_trxid" class="block text-xs font-bold text-slate-700 mb-1">ট্রানজেকশন আইডি (TrxID) *</label>
        <input type="text" id="adv_trxid" aria-label="ট্রানজেকশন আইডি (TrxID)" autocomplete="off" name="trxid" placeholder="উদা: 9A8B7C6D5E" class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-slate-300 text-xs font-mono font-bold tracking-wider uppercase focus:ring-2 focus:ring-orange-500 outline-none" required>
    </div>

    <button type="submit" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl text-sm font-black shadow-md transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-paper-plane"></i> পেমেন্ট তথ্য সাবমিট করুন
    </button>
</form>
