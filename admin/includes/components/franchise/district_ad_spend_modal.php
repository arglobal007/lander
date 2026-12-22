<?php
declare(strict_types=1);

/**
 * Enterprise District Branch Ad Spend / Dollar Injection Modal
 * Light Theme (Amber/Emerald FAANG Aligned) - Strictly < 120 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
?>
<div id="districtAdSpendModal" onclick="if(event.target===this)closeDistrictAdModal()" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-stone-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-stone-100 flex items-center justify-between bg-amber-50/50">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 text-white flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-slate-900">বিজ্ঞাপন ডলার খরচ যোগ করুন</h3>
                    <p class="text-[11px] text-slate-500">ব্রাঞ্চ ও পার্টনারের P&L-এ সরাসরি ডলার হিসাব যুক্ত হবে</p>
                </div>
            </div>
            <button type="button" aria-label="বন্ধ করুন" onclick="closeDistrictAdModal()" class="w-8 h-8 rounded-xl hover:bg-stone-200 text-slate-400 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                &times;
            </button>
        </div>

        <form method="POST" action="district_franchise_hub.php" class="p-5 space-y-3.5">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="add_ad_spend">
            <input type="hidden" name="branch_id" id="adModalBranchId" value="0">
            <input type="hidden" name="partner_id" id="adModalPartnerId" value="0">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">নির্বাচিত ব্রাঞ্চ ও পার্টনার</label>
                <div class="p-2.5 rounded-xl bg-stone-50 border border-stone-200 text-xs flex items-center justify-between">
                    <span id="adModalBranchLabel" class="font-bold text-slate-800">ব্রাঞ্চ...</span>
                    <span id="adModalPartnerLabel" class="font-semibold text-amber-700">পার্টনার...</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ডলার ($ USD) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount_usd" id="adModalUsdInput" required placeholder="50.00" oninput="calculateAdBdt()" class="w-full text-xs font-mono font-bold rounded-xl border border-stone-300 p-2.5 bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ডলার রেট (টাকা)</label>
                    <input type="number" step="0.5" min="50" name="exchange_rate" id="adModalRateInput" value="<?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 1, '.', '') ?>" oninput="calculateAdBdt()" class="w-full text-xs font-mono font-bold rounded-xl border border-stone-300 p-2.5 bg-white focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">মোট খরচ (BDT সমতুল্য)</label>
                <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-mono font-bold text-emerald-800 flex items-center justify-between">
                    <span>বাংলা টাকা:</span>
                    <span id="adModalBdtDisplay" class="text-sm">৳0.00</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">খরচের তারিখ</label>
                    <input type="date" name="spend_date" value="<?= date('Y-m-d') ?>" required class="w-full text-xs font-bold rounded-xl border border-stone-300 p-2 bg-white focus:border-amber-500 outline-none cursor-pointer">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">প্ল্যাটফর্ম</label>
                    <select name="platform" class="w-full text-xs font-bold rounded-xl border border-stone-300 p-2 bg-white focus:border-amber-500 outline-none">
                        <option value="facebook" selected>মেটা / ফেসবুক</option>
                        <option value="tiktok">টিকটক</option>
                        <option value="google">গুগল অ্যাডস</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">ক্যাম্পেইন নাম / নোট (ঐচ্ছিক)</label>
                <input type="text" name="notes" placeholder="উদা: শীতের কালেকশন ক্যাম্পেইন" class="w-full text-xs rounded-xl border border-stone-300 p-2.5 bg-white focus:border-amber-500 outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-stone-100">
                <button type="button" onclick="closeDistrictAdModal()" class="px-4 py-2 rounded-xl border border-stone-200 text-xs font-bold text-slate-600 hover:bg-stone-50 transition">
                    বাতিল
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check"></i> ডলার খরচ নিশ্চিত করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDistrictAdModal(branchId, partnerId, branchName, partnerName) {
    document.getElementById('adModalBranchId').value = branchId || 0;
    document.getElementById('adModalPartnerId').value = partnerId || 0;
    document.getElementById('adModalBranchLabel').textContent = branchName || 'ব্রাঞ্চ';
    document.getElementById('adModalPartnerLabel').textContent = partnerName ? ('পার্টনার: ' + partnerName) : 'পার্টনার নেই';
    document.getElementById('districtAdSpendModal').classList.remove('hidden');
    calculateAdBdt();
}
function closeDistrictAdModal() {
    document.getElementById('districtAdSpendModal').classList.add('hidden');
}
function calculateAdBdt() {
    const usd = parseFloat(document.getElementById('adModalUsdInput').value) || 0;
    const rate = parseFloat(document.getElementById('adModalRateInput').value) || 135.0;
    const bdt = Math.round(usd * rate * 100) / 100;
    document.getElementById('adModalBdtDisplay').textContent = '৳' + bdt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
</script>