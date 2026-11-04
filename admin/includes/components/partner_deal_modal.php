<?php
declare(strict_types=1);

/**
 * Partner Profit Deal Update & Agreement Modal
 * FAANG-Grade Modular Modal Component: Allows SuperAdmin to record time-stamped % changes.
 * Strictly < 140 lines (Rule 3 Compliant).
 *
 * @version 1.0.0
 */
?>
<div id="dealModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-file-contract"></i>
                </span>
                <div>
                    <h4 class="font-extrabold text-base text-slate-900">পার্টনারশিপ লাভ বণ্টন চুক্তি (Deal)</h4>
                    <p class="text-[11px] text-slate-500 font-medium">টাইম-স্ট্যাম্পড চুক্তি: আগের মাসের ডাটা অপরিবর্তিত থাকবে</p>
                </div>
            </div>
            <button type="button" onclick="closeDealModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
            <input type="hidden" name="action" value="update_deal">
            <input type="hidden" id="modalDealPartnerId" name="partner_id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">নির্বাচিত পার্টনার</label>
                <input type="text" id="modalDealPartnerName" readonly class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 font-black text-indigo-700">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">নতুন প্রফিট শেয়ার (%) *</label>
                    <div class="relative">
                        <input type="number" step="0.1" min="1" max="100" id="modalDealSharePct" name="profit_share_pct" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono font-black text-slate-900" placeholder="50.0">
                        <span class="absolute right-3 top-2 text-xs font-bold text-slate-400">%</span>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">কার্যকর তারিখ (Effective Date) *</label>
                    <input type="date" name="effective_from" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl font-mono text-slate-800">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">চুক্তির বিবরণ / নোট (ঐচ্ছিক)</label>
                <input type="text" name="notes" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl text-slate-800" placeholder="উদা: ৫টি ডায়াপার ল্যান্ডিং পেজের জন্য ৭০% নতুন চুক্তি">
            </div>

            <!-- Historical Deals Accordion -->
            <div id="dealHistoryBox" class="p-3 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs">
                <span class="font-extrabold text-slate-700 block mb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left text-slate-400"></i> অতীত চুক্তির ইতিহাস (ইমিউটেবল)
                </span>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    যেদিন থেকে নতুন চুক্তি কার্যকর হবে, শুধুমাত্র তার পরের অর্ডারগুলোতে নতুন হার প্রযোজ্য হবে। পূর্ববর্তী মাসের লক হওয়া ভাউচারগুলো অক্ষত থাকবে।
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeDealModal()" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl font-bold text-xs hover:bg-slate-50">বাতিল</button>
                <button type="submit" class="px-5 py-2 bg-gradient-to-r from-amber-500 to-orange-600 text-white rounded-xl font-bold text-xs hover:from-amber-600 hover:to-orange-700 shadow-md">
                    <i class="fa-solid fa-check mr-1"></i> চুক্তি সংরক্ষণ করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDealModal(partnerId, partnerName, currentPct) {
    document.getElementById('modalDealPartnerId').value = partnerId;
    document.getElementById('modalDealPartnerName').value = partnerName;
    document.getElementById('modalDealSharePct').value = currentPct || 50;
    document.getElementById('dealModal').classList.remove('hidden');
}
function closeDealModal() {
    document.getElementById('dealModal').classList.add('hidden');
}
</script>
