<?php
declare(strict_types=1);

/**
 * Sector 2: Single Courier Entry & AI Fast Parse Form Component
 * Automated 1-Click AI Parser, 64 Districts & Thanas Dynamic Cascading Selector.
 * Strictly < 220 lines (FAANG Modular Rule 3).
 */

require_once dirname(__DIR__, 3) . '/includes/helpers/bd_locations_helper.php';

$allDistrictsThanas = function_exists('bd_get_district_thanas') ? bd_get_district_thanas() : [];
$allDistricts = array_keys($allDistrictsThanas);
$pathaoCityMap = function_exists('bd_district_to_pathao_city_map') ? bd_district_to_pathao_city_map() : [];

$entryEmployees = [];
try {
    $eStmt = baby_katha_db()->prepare("SELECT id, name FROM employees WHERE (tenant_id = :tid OR tenant_id = 1) ORDER BY name ASC");
    $eStmt->execute(['tid' => $entryTenantId ?? 1]);
    $entryEmployees = $eStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}
?>
<script>
window._bdDistrictsMap = <?php echo json_encode($allDistrictsThanas, JSON_UNESCAPED_UNICODE); ?>;
window._bdToPathaoCityMap = <?php echo json_encode($pathaoCityMap, JSON_UNESCAPED_UNICODE); ?>;
window._allEmployeesMap = <?php echo json_encode($entryEmployees, JSON_UNESCAPED_UNICODE); ?>;
</script>

<div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
    <!-- Header with Courier Toggle -->
    <div class="p-5 border-b border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-paper-plane text-orange-600"></i>
                <span>সিঙ্গেল পার্সেল অটো-ফিল ও ডিসপ্যাচ</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-orange-100 text-orange-700">AI Fast Engine</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">অগোছালো মেসেজ পেস্ট করলেই এআই স্বয়ংক্রিয়ভাবে নাম, ফোন, ফুল অ্যাড্রেস, COD এবং জেলা-থানা আলাদা করে দেবে।</p>
        </div>

        <!-- Branch & Courier Provider Selectors -->
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <?php
            require_once dirname(__DIR__, 3) . '/includes/services/branch_service.php';
            $singleBranches = BranchService::getAllBranches(baby_katha_db(), $entryTenantId ?? 1);
            ?>
            <div class="flex items-center gap-1.5 bg-slate-100 px-2.5 py-1 rounded-xl border border-slate-200">
                <span class="text-xs font-bold text-slate-700">🏢 ব্রাঞ্চ:</span>
                <select id="singleBranchSelect" onchange="onSingleBranchChange(this.value)" class="text-xs border border-indigo-300 rounded-lg px-2 py-1 font-bold bg-white text-indigo-900 focus:ring-2 focus:ring-indigo-500">
                    <?php foreach ($singleBranches as $sbr): ?>
                        <option value="<?= $sbr['id'] ?>" data-store-id="<?= $sbr['pathao_store_id'] ?>" <?= !empty($sbr['is_default']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sbr['branch_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Courier Provider Selection Pills -->
            <div class="flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200">
                <?php if ($isSteadfastAvailable): ?>
                <label class="cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 provider-toggle-btn <?= $defaultProvider === 'steadfast' ? 'active-provider' : '' ?>" id="lblProvSteadfast">
                    <input type="radio" name="courier_provider" value="steadfast" <?= $defaultProvider === 'steadfast' ? 'checked' : '' ?> class="hidden" onchange="onProviderChange('steadfast')">
                    <i class="fa-solid fa-truck-moving text-orange-600"></i> Steadfast
                </label>
                <?php endif; ?>
                <?php if ($isPathaoAvailable): ?>
                <label class="cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 <?= $defaultProvider === 'pathao' ? 'active-provider' : 'text-slate-600' ?> provider-toggle-btn" id="lblProvPathao">
                    <input type="radio" name="courier_provider" value="pathao" <?= $defaultProvider === 'pathao' ? 'checked' : '' ?> class="hidden" onchange="onProviderChange('pathao')">
                    <i class="fa-solid fa-motorcycle text-red-600"></i> Pathao
                </label>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="p-5 sm:p-6 space-y-6">
        <!-- ⚡ AI Fast Parse Panel (Featured Glass Box) -->
        <div class="rounded-2xl border-2 border-orange-300/80 bg-gradient-to-br from-orange-50/80 via-amber-50/50 to-white p-4 sm:p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-orange-600 text-white flex items-center justify-center text-xs shadow-xs"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <div>
                        <span class="text-xs sm:text-sm font-black text-slate-900 tracking-tight block">⚡ AI Fast Parse & Smart Auto-Fill</span>
                        <span class="text-[11px] text-slate-500 block">মেসেঞ্জার, হোয়াটসঅ্যাপ বা যেকোনো অগোছালো টেক্সট এখানে পেস্ট করুন</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pasteFromClipboard()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 font-bold border border-slate-200 transition flex items-center gap-1.5 text-xs shadow-2xs cursor-pointer">
                        <i class="fa-regular fa-clipboard text-orange-500"></i> ক্লিপবোর্ড পেস্ট
                    </button>
                    <button type="button" onclick="triggerManualAiParse()" class="px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-black transition flex items-center gap-1.5 text-xs shadow-xs cursor-pointer">
                        <i class="fa-solid fa-bolt"></i> এআই অটো-পার্স
                    </button>
                </div>
            </div>

            <textarea id="smartInputText" rows="3" class="w-full text-xs font-mono bg-white border border-orange-200 rounded-xl p-3 focus:ring-2 focus:ring-orange-500 focus:outline-none shadow-2xs placeholder-slate-400" placeholder="কাস্টমারের মেসেজ পেস্ট করুন...&#10;উদা: নাম: আবির হোসেন, ফোন: 01711223344, ঠিকানা: হোল্ডিং ১২, মিরপুর ১০, ঢাকা, সিওডি: ১২০০ টাকা"></textarea>

            <!-- Real-time AI Extraction Status Radar -->
            <div id="aiStatusRadar" class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                <span id="badgeAiName" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> নাম
                </span>
                <span id="badgeAiPhone" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> ফোন নম্বর
                </span>
                <span id="badgeAiLocation" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> জেলা ও থানা
                </span>
                <span id="badgeAiCod" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> COD বিল
                </span>
                <span id="badgeAiZone" class="hidden px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-extrabold items-center gap-1">
                    <i class="fa-solid fa-location-dot text-blue-600"></i> <span id="badgeAiZoneText">ঢাকার ভেতর</span>
                </span>
            </div>

            <!-- Swap Alert -->
            <div id="swapAlert" class="hidden p-2.5 rounded-xl bg-amber-100/90 border border-amber-300 flex items-center justify-between text-xs text-amber-900">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> নামের ঘরে ঠিকানা ও ঠিকানার ঘরে নাম গেছে বলে মনে হচ্ছে!</span>
                <button type="button" onclick="swapNameAddress()" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-xs hover:bg-amber-700 transition flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i> অদলবদল করুন
                </button>
            </div>
        </div>

        <!-- Single Form Inputs -->
        <form id="singleParcelForm" onsubmit="handleSingleSubmit(event)" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
                <div><label class="block text-xs font-black text-slate-700 mb-1">গ্রাহকের নাম *</label><input type="text" id="custName" required placeholder="উদা: মোঃ সাব্বির আহমেদ" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none"></div>
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-1">১১ ডিজিটের মোবাইল নম্বর *</label>
                    <input type="text" id="custPhone" required placeholder="01XXXXXXXXX" maxlength="14" class="w-full text-xs font-mono font-bold border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none" onblur="validateSinglePhone()" oninput="onSinglePhoneInput(this.value)">
                    <div id="duplicatePhoneAlert" class="hidden mt-1.5 p-2 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-[11px] font-semibold flex items-center gap-1.5 shadow-2xs"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i><span id="duplicatePhoneText">এই নম্বরে ইতিমধ্যে অর্ডার আছে!</span></div>
                </div>
                <div><label class="block text-xs font-black text-slate-700 mb-1">ক্যাশ অন ডেলিভারি (COD ৳) *</label><input type="number" id="codAmount" required min="0" step="1" placeholder="উদা: 650" class="w-full text-xs font-mono font-black text-slate-900 border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none"></div>
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-1 flex items-center justify-between"><span>কর্মী এসাইন (Staff)</span><span class="text-[10px] text-orange-600 font-bold bg-orange-100 px-1.5 py-0.2 rounded">অটো-শনাক্ত</span></label>
                    <select id="singleEmployeeSelect" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-2.5 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="0">-- কর্মী সিলেক্ট করুন --</option><?php foreach ($entryEmployees as $e): ?><option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option><?php endforeach; ?></select>
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-1 flex items-center justify-between"><span>অর্ডার সোর্স (Source)</span><span class="text-[10px] text-emerald-600 font-bold bg-emerald-100 px-1.5 py-0.2 rounded">ফ্রি অর্ডার</span></label>
                    <select id="singleSourceSelect" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-2.5 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="Free Order" selected>🎁 Free Order (ফ্রি অর্ডার / সরাসরি)</option><option value="Landing Page">🌐 ল্যান্ডিং পেজ (Landing Page)</option><option value="Facebook Direct">💬 ফেসবুক ডিরেক্ট (Messenger / DM)</option><option value="Phone Call">📞 ফোন কল অর্ডার (Direct Call)</option></select>
                </div>
                <div><label class="block text-xs font-black text-slate-700 mb-1">ইনভয়েস আইডি (ঐচ্ছিক)</label><input type="text" id="invoiceId" placeholder="অটো জেনারেট হবে" class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none bg-slate-50"></div>
            </div>

            <!-- District & Thana Interactive Dropdowns (Auto-Selected by AI) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-orange-50/40 border border-orange-200/80">
                <div>
                    <label class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fa-solid fa-map-location-dot text-orange-600"></i> জেলা (District / City) *</span><span id="districtStatusBadge" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition">অটো-শনাক্ত</span></label>
                    <select id="custDistrict" onchange="onDistrictDropdownChange()" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="">-- জেলা নির্বাচন করুন --</option><?php foreach ($allDistricts as $dist): ?><option value="<?= htmlspecialchars($dist) ?>"><?= htmlspecialchars($dist) ?></option><?php endforeach; ?></select>
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fa-solid fa-city text-indigo-600"></i> <span id="lblThanaZone">থানা / জোন (Thana / Zone) *</span></span><span id="thanaStatusBadge" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition">অটো-শনাক্ত</span></label>
                    <select id="custThana" onchange="onThanaDropdownChange()" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="">-- থানা / জোন নির্বাচন করুন --</option></select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-house-chimney text-orange-600"></i> ফুল অ্যাড্রেস (Full Address) *</span>
                    <span class="text-[10px] text-slate-500 font-medium">রোড, বাড়ি, গ্রাম বা হোল্ডিং নম্বর</span>
                </label>
                <textarea id="custAddress" required rows="2" placeholder="বাড়ি/হোল্ডিং নম্বর, রোড নম্বর, গ্রাম, এলাকা..." class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
            </div>

            <!-- Pathao Extra Fields (Hidden for Steadfast) -->
            <div id="pathaoExtraFields" class="hidden p-3.5 rounded-xl bg-red-50/70 border border-red-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2"><span class="w-6 h-6 rounded-lg bg-red-600 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-store"></i></span><div><span class="text-xs font-black text-red-950 block">পাঠাও পিকআপ হাব / মার্চেন্ট স্টোর</span><span class="text-[10px] text-red-700">পার্সেল কালেকশন ওয়্যারহাউস</span></div></div>
                <select id="pathaoStoreSelect" class="text-xs border border-red-300 rounded-lg px-3 py-1.5 bg-white font-bold text-red-900 focus:ring-2 focus:ring-red-500"><?php foreach ($singleBranches as $sbr): ?><option value="<?= $sbr['pathao_store_id'] ?>" data-branch-id="<?= $sbr['id'] ?>" <?= !empty($sbr['is_default']) ? 'selected' : '' ?>><?= htmlspecialchars($sbr['branch_name']) ?> (<?= $sbr['pathao_store_id'] ?>)</option><?php endforeach; ?></select>
            </div>

            <!-- Courier Note Presets -->
            <div>
                <label class="block text-xs font-black text-slate-700 mb-1">কুরিয়ার স্পেশাল ইনস্ট্রাকশন / নোট</label>
                <input type="text" id="courierNote" placeholder="ডেলিভারিম্যানের জন্য বিশেষ নির্দেশিকা..." class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <button type="button" onclick="appendNote('কল করে ডেলিভারি দিবেন')" class="px-2.5 py-1 rounded-full text-xs bg-slate-100 hover:bg-orange-100 text-slate-700 hover:text-orange-700 transition border border-slate-200 cursor-pointer">📞 কল করে ডেলিভারি</button>
                    <button type="button" onclick="appendNote('দেখে টাকা দিবে')" class="px-2.5 py-1 rounded-full text-xs bg-slate-100 hover:bg-orange-100 text-slate-700 hover:text-orange-700 transition border border-slate-200 cursor-pointer">👀 দেখে টাকা দিবে</button>
                    <button type="button" onclick="appendNote('বক্স খোলা যাবে না')" class="px-2.5 py-1 rounded-full text-xs bg-slate-100 hover:bg-orange-100 text-slate-700 hover:text-orange-700 transition border border-slate-200 cursor-pointer">🚫 বক্স খোলা যাবে না</button>
                    <button type="button" onclick="appendNote('ভঙ্গুর পণ্য — সাবধানে')" class="px-2.5 py-1 rounded-full text-xs bg-slate-100 hover:bg-orange-100 text-slate-700 hover:text-orange-700 transition border border-slate-200 cursor-pointer">📦 ভঙ্গুর পণ্য — সাবধানে</button>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                <button type="button" onclick="resetSingleForm()" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-800 transition cursor-pointer order-3 sm:order-1">
                    <i class="fa-solid fa-rotate-left mr-1"></i> ফর্ম ক্লিয়ার করুন
                </button>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto order-1 sm:order-2">
                    <button type="button" id="btnSingleSaveOnly" onclick="submitSingleOrder(false)" class="w-full sm:w-auto px-4 py-3 sm:py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 font-bold text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk text-slate-600"></i> সিস্টেমে সেভ (পুশ ছাড়া)
                    </button>
                    <button type="button" id="btnSingleSubmit" onclick="submitSingleOrder(true)" class="w-full sm:w-auto px-6 py-3 sm:py-2.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white font-black text-xs sm:text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                        <i class="fa-solid fa-paper-plane"></i> কুরিয়ারে সরাসরি বুকিং দিন
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
