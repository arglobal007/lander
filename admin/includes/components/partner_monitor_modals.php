<?php
declare(strict_types=1);

/**
 * SuperAdmin Partner Monitor Modals Component
 * Encapsulates Ad Spend Modal, Payout Modal, and Time-Stamped Deal Modal.
 * Strictly < 170 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0
 */
?>
<!-- Modal 1: Ad Spend Injection -->
<div id="adModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h4 class="font-extrabold text-base text-slate-900">বিজ্ঞাপন ইনভেস্টমেন্ট এন্ট্রি</h4>
            <button type="button" onclick="document.getElementById('adModal').classList.add('hidden')" class="text-slate-400 text-lg">&times;</button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="add_ad_spend">
            <input type="hidden" id="modalPartnerId" name="partner_id" value="">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">নির্বাচিত পার্টনার</label>
                <input type="text" id="modalPartnerName" readonly class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 font-bold text-indigo-700">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ডলার ($ USD) *</label>
                    <input type="number" step="0.01" name="amount_usd" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono" placeholder="100.00">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ডলার রেট (BDT)</label>
                    <input type="number" step="0.1" name="exchange_rate" value="<?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 1, '.', '') ?>" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">খরচের তারিখ</label>
                <input type="date" name="spend_date" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">রসিদ / স্ক্রিনশট লিংক (প্রমাণ)</label>
                <input type="url" name="receipt_url" placeholder="https://..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('adModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 rounded-xl">বাতিল</button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs">ইনভেস্ট সেভ করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Payout Confirmation -->
<div id="payModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h4 class="font-extrabold text-base text-slate-900">পার্টনারের লভ্যাংশ পরিশোধ রেকর্ড</h4>
            <button type="button" onclick="document.getElementById('payModal').classList.add('hidden')" class="text-slate-400 text-lg">&times;</button>
        </div>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="mark_paid">
            <input type="hidden" id="paySettlementId" name="settlement_id" value="">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">পার্টনারের নাম</label>
                <input type="text" id="payPartnerName" readonly class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 font-bold text-indigo-700">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">পরিশোধের পরিমাণ (টাকা) *</label>
                <input type="number" step="1" id="payAmount" name="paid_amount" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono font-bold text-emerald-700">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">পেমেন্ট মেথড</label>
                    <select name="payment_method" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl">
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="bKash">bKash</option>
                        <option value="Nagad">Nagad</option>
                        <option value="Cash Handover">Cash Handover</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ট্রানজেকশন Ref / TrxID</label>
                    <input type="text" name="transaction_ref" placeholder="TrxID / স্লিপ নম্বর" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('payModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 rounded-xl">বাতিল</button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs">পরিশোধ নিশ্চিত করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Time-Stamped Profit Sharing Deal -->
<?php require __DIR__ . '/partner_deal_modal.php'; ?>

<script>
function openAdModal(id, name) {
    document.getElementById('modalPartnerId').value = id;
    document.getElementById('modalPartnerName').value = name;
    document.getElementById('adModal').classList.remove('hidden');
}
function openPayModal(id, name, amt) {
    document.getElementById('paySettlementId').value = id;
    document.getElementById('payPartnerName').value = name;
    document.getElementById('payAmount').value = amt;
    document.getElementById('payModal').classList.remove('hidden');
}
</script>
