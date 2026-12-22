<?php
declare(strict_types=1);

/**
 * Enterprise Manual Branch & Pathao Store Creation Modal
 * Strictly < 140 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

$allStaff = $allStaff ?? [];
$districtsList = DistrictFranchiseService::getDistrictsMasterList();
$pathaoStores = BranchService::getPathaoStoresList($pdo, $tenantId);
?>
<div id="createBranchModal" onclick="if(event.target===this)closeCreateBranchModal()" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-store"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black text-slate-900">নতুন ব্রাঞ্চ ও পাঠাও স্টোর সেটআপ</h3>
                    <p class="text-[11px] text-slate-500">ম্যানুয়ালি ব্রাঞ্চ খুলুন এবং কুরিয়ার পিকআপ স্টোর নির্ধারণ করুন</p>
                </div>
            </div>
            <button type="button" aria-label="বন্ধ করুন" onclick="closeCreateBranchModal()" class="w-8 h-8 rounded-xl hover:bg-slate-200 text-slate-400 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                &times;
            </button>
        </div>

        <form method="POST" action="district_franchise_hub.php" class="p-5 space-y-3.5">
            <?= baby_katha_csrf_field() ?>
            <input type="hidden" name="action" value="create_branch">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">ব্রাঞ্চের নাম <span class="text-rose-500">*</span></label>
                <input type="text" name="branch_name" required placeholder="উদা: রানা ব্রাঞ্চ (ঢাকা) বা খুলনা ব্রাঞ্চ" class="w-full text-xs font-semibold rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 p-2.5 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">জেলা নির্বাচন করুন <span class="text-rose-500">*</span></label>
                    <select name="district_name" id="modalDistrictSelect" required onchange="updateDivisionFromDistrict(this)" class="w-full text-xs font-medium rounded-xl border border-slate-200 p-2.5 bg-slate-50 focus:border-indigo-500 outline-none">
                        <option value="">জেলা বেছে নিন...</option>
                        <?php foreach ($districtsList as $dist): ?>
                            <option value="<?= htmlspecialchars($dist['district']) ?>" data-division="<?= htmlspecialchars($dist['division']) ?>">
                                <?= htmlspecialchars($dist['district']) ?> (<?= htmlspecialchars($dist['division']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">বিভাগ</label>
                    <input type="text" name="division" id="modalDivisionInput" value="ঢাকা" readonly class="w-full text-xs font-bold rounded-xl border border-slate-200 p-2.5 bg-slate-100 text-slate-600 outline-none cursor-not-allowed">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    <i class="fa-solid fa-truck-fast text-red-600 mr-1"></i> পাঠাও পিকআপ স্টোর (Pathao Store) <span class="text-rose-500">*</span>
                </label>
                <select name="pathao_store_id" required class="w-full text-xs font-bold rounded-xl border border-slate-200 p-2.5 bg-slate-50 focus:border-indigo-500 outline-none">
                    <option value="">পাঠাও স্টোর সিলেক্ট করুন...</option>
                    <?php foreach ($pathaoStores as $pst): ?>
                        <option value="<?= (int)($pst['store_id'] ?? 0) ?>">
                            <?= htmlspecialchars((string)($pst['store_name'] ?? '')) ?> (Store #<?= (int)($pst['store_id'] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-[10px] text-slate-400 mt-0.5">এই ব্রাঞ্চের সকল পার্সেল পাঠাও-এর এই স্টোর থেকেই পিকআপ ও বুক হবে।</p>
            </div>

            <div class="border border-slate-200 rounded-2xl p-3 bg-slate-50/60 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">ব্রাঞ্চ পার্টনার নির্বাচন</label>
                    <div class="flex items-center gap-1 bg-slate-200/80 p-0.5 rounded-lg text-[10px] font-bold">
                        <button type="button" id="tabExistPartner" onclick="togglePartnerMode('exist')" class="px-2 py-0.5 rounded bg-white text-slate-800 shadow-2xs">বিদ্যমান কর্মী</button>
                        <button type="button" id="tabNewPartner" onclick="togglePartnerMode('new')" class="px-2 py-0.5 rounded text-slate-600 hover:text-slate-900">নতুন পার্টনার</button>
                    </div>
                </div>

                <div id="existPartnerWrap">
                    <select name="partner_employee_id" id="existPartnerSelect" class="w-full text-xs font-medium rounded-xl border border-slate-200 p-2.5 bg-white focus:border-indigo-500 outline-none">
                        <option value="">এখনই পার্টনার অ্যাসাইন নয়</option>
                        <?php foreach ($allStaff as $stf): ?>
                            <option value="<?= (int)$stf['id'] ?>">
                                <?= htmlspecialchars((string)$stf['name']) ?> (<?= htmlspecialchars((string)($stf['phone'] ?: $stf['email'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="newPartnerWrap" class="grid grid-cols-2 gap-2 hidden">
                    <input type="text" name="new_partner_name" placeholder="পার্টনারের নাম" class="w-full text-xs font-semibold rounded-xl border border-slate-200 p-2 bg-white outline-none">
                    <input type="tel" name="new_partner_phone" placeholder="মোবাইল নং (017...)" class="w-full text-xs font-mono font-semibold rounded-xl border border-slate-200 p-2 bg-white outline-none">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="text-xs font-bold text-slate-700">প্রফিট শেয়ার (%)</label>
                    <div class="relative w-28">
                        <input type="number" step="0.5" min="1" max="100" name="profit_share_pct" value="50.0" class="w-full text-xs font-mono font-bold rounded-xl border border-slate-200 p-2 text-right pr-6 focus:border-indigo-500 outline-none bg-white">
                        <span class="absolute right-2.5 top-2 text-xs text-slate-400 font-bold">%</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeCreateBranchModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    বাতিল
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-black bg-indigo-600 hover:bg-indigo-700 text-white shadow-md transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check"></i> ব্রাঞ্চ তৈরি নিশ্চিত করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateBranchModal() {
    const m = document.getElementById('createBranchModal');
    if (m) m.classList.remove('hidden');
}
function closeCreateBranchModal() {
    const m = document.getElementById('createBranchModal');
    if (m) m.classList.add('hidden');
}
function updateDivisionFromDistrict(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    const div = opt ? opt.getAttribute('data-division') : 'ঢাকা';
    const divInput = document.getElementById('modalDivisionInput');
    if (divInput && div) divInput.value = div;
}
function togglePartnerMode(mode) {
    const existWrap = document.getElementById('existPartnerWrap');
    const newWrap = document.getElementById('newPartnerWrap');
    const tabExist = document.getElementById('tabExistPartner');
    const tabNew = document.getElementById('tabNewPartner');
    const existSelect = document.getElementById('existPartnerSelect');
    if (mode === 'new') {
        existWrap.classList.add('hidden');
        newWrap.classList.remove('hidden');
        tabNew.className = 'px-2 py-0.5 rounded bg-white text-slate-800 shadow-2xs';
        tabExist.className = 'px-2 py-0.5 rounded text-slate-600 hover:text-slate-900';
        if (existSelect) existSelect.value = '';
    } else {
        newWrap.classList.add('hidden');
        existWrap.classList.remove('hidden');
        tabExist.className = 'px-2 py-0.5 rounded bg-white text-slate-800 shadow-2xs';
        tabNew.className = 'px-2 py-0.5 rounded text-slate-600 hover:text-slate-900';
    }
}
</script>
