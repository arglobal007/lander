<?php
declare(strict_types=1);

/**
 * Owner District Partner Fast Onboarding & Assignment Modal Component
 * Strictly < 160 lines (Rule 3 Compliant).
 *
 * @version 1.1.0 (SemVer 2.0.0)
 */

$allStaff = $allStaff ?? [];
$allStores = $allStores ?? [];
?>
<div id="assignDistrictModal" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
            <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-handshake text-indigo-600"></i> জেলা পার্টনার ও স্টোর কনফিগারেশন
            </h4>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('assignDistrictModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
        </div>

        <!-- Mode Toggle Tabs -->
        <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-2xl mb-4 text-xs font-bold">
            <button type="button" id="tabBtnFastOnboard" onclick="switchAssignMode('fast_onboard')" class="py-1.5 rounded-xl bg-white text-indigo-600 shadow-xs transition">
                ⚡ নতুন পার্টনার অনবোর্ড
            </button>
            <button type="button" id="tabBtnExisting" onclick="switchAssignMode('assign_partner')" class="py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition">
                বিদ্যমান একাউন্ট নির্বাচন
            </button>
        </div>

        <form method="POST" action="district_franchise_hub.php" class="space-y-3">
            <?= function_exists('baby_katha_csrf_field') ? baby_katha_csrf_field() : '' ?>
            <input type="hidden" id="modalFormAction" name="action" value="fast_onboard">
            <input type="hidden" id="modalBranchId" name="branch_id" value="">

            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-0.5">নির্ধারিত জেলা</label>
                <input type="text" id="modalDistrictName" readonly class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-100 text-slate-800 font-bold outline-none cursor-not-allowed">
            </div>

            <!-- Fast Onboard Mode Fields -->
            <div id="fastOnboardSection" class="space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">পার্টনারের পূর্ণ নাম <span class="text-rose-500">*</span></label>
                        <input type="text" id="onboardName" name="name" placeholder="যেমন: তারেক হাসান" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">মোবাইল নাম্বার <span class="text-rose-500">*</span></label>
                        <input type="tel" id="onboardPhone" name="phone" placeholder="017xxxxxxxx" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 font-mono text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">ইমেইল (ঐচ্ছিক)</label>
                        <input type="email" id="onboardEmail" name="email" placeholder="auto@khajura..." class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-0.5">লগইন পাসওয়ার্ড</label>
                        <input type="text" id="onboardPassword" name="password" placeholder="খালি রাখলে অটো-পিন" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 font-mono text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>
                </div>
            </div>

            <!-- Existing Staff Mode Fields -->
            <div id="existingStaffSection" class="hidden">
                <label class="block text-[11px] font-bold text-slate-700 mb-0.5">স্টাফ নির্বাচন করুন <span class="text-rose-500">*</span></label>
                <select id="modalPartnerSelect" name="partner_id" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-white font-bold text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">-- পার্টনার নির্বাচন করুন --</option>
                    <?php foreach ($allStaff as $stf): ?>
                        <option value="<?= (int)$stf['id'] ?>"><?= htmlspecialchars((string)$stf['name']) ?> (<?= htmlspecialchars((string)($stf['phone'] ?: $stf['email'])) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Common Fields: Pathao Store & Profit Share -->
            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-0.5">পাঠাও স্টোর আইডি</label>
                    <input type="number" id="modalStoreId" name="pathao_store_id" placeholder="যেমন: 258728" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 font-mono text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-0.5">প্রফিট শেয়ার %</label>
                    <input type="number" step="0.01" id="modalSharePct" name="profit_share_pct" value="50.00" class="w-full px-3 py-1.5 text-xs rounded-xl border border-slate-200 font-mono text-slate-800 focus:ring-2 focus:ring-indigo-500 outline-none font-bold">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('assignDistrictModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">বাতিল</button>
                <button type="submit" id="modalSubmitBtn" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs">
                    ⚡ অনবোর্ড ও নিশ্চিত করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchAssignMode(mode) {
    const isFast = (mode === 'fast_onboard');
    document.getElementById('modalFormAction').value = mode;
    document.getElementById('fastOnboardSection').classList.toggle('hidden', !isFast);
    document.getElementById('existingStaffSection').classList.toggle('hidden', isFast);
    
    document.getElementById('tabBtnFastOnboard').className = isFast ? 'py-1.5 rounded-xl bg-white text-indigo-600 shadow-xs transition' : 'py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition';
    document.getElementById('tabBtnExisting').className = !isFast ? 'py-1.5 rounded-xl bg-white text-indigo-600 shadow-xs transition' : 'py-1.5 rounded-xl text-slate-600 hover:text-slate-900 transition';
    document.getElementById('modalSubmitBtn').innerText = isFast ? '⚡ অনবোর্ড ও নিশ্চিত করুন' : 'সংরক্ষণ ও কার্যকর করুন';
    
    document.getElementById('modalPartnerSelect').required = !isFast;
    document.getElementById('onboardName').required = isFast;
    document.getElementById('onboardPhone').required = isFast;
}

function openAssignModal(branchId, districtName, partnerId, storeId, sharePct) {
    document.getElementById('modalBranchId').value = branchId;
    document.getElementById('modalDistrictName').value = districtName + ' জেলা ব্রাঞ্চ';
    document.getElementById('modalPartnerSelect').value = partnerId > 0 ? partnerId : '';
    document.getElementById('modalStoreId').value = storeId > 0 ? storeId : '';
    document.getElementById('modalSharePct').value = sharePct > 0 ? sharePct : 50.00;
    
    // Default to Fast Onboard if vacant, or Existing if already assigned
    if (partnerId > 0) {
        switchAssignMode('assign_partner');
    } else {
        switchAssignMode('fast_onboard');
        document.getElementById('onboardName').value = '';
        document.getElementById('onboardPhone').value = '';
        document.getElementById('onboardEmail').value = '';
        document.getElementById('onboardPassword').value = '';
    }
    
    document.getElementById('assignDistrictModal').classList.remove('hidden');
}
</script>
