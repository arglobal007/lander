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
$entryProducts = [];
$entryFbPages = [];
try {
    $db = baby_katha_db();
    $eStmt = $db->prepare("SELECT id, name FROM employees WHERE (tenant_id = :tid OR tenant_id = 1) ORDER BY name ASC");
    $eStmt->execute(['tid' => $entryTenantId ?? 1]);
    $entryEmployees = $eStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $pClause = ($entryTenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$entryTenantId;
    $pStmt = $db->prepare("SELECT id, name, price, sku FROM products WHERE deleted_at IS NULL AND {$pClause} ORDER BY name ASC");
    $pStmt->execute();
    $entryProducts = $pStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    require_once dirname(__DIR__, 3) . '/includes/services/manual_order_service.php';
    $activeEmpUser = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
    $activeAdminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
    $activeStaffId = (int)($activeEmpUser['id'] ?? ($activeAdminUser['employee_id'] ?? 0));
    $entryFbPages = ManualOrderService::getFbPages($db, $entryTenantId ?? 1, $activeStaffId > 0 ? $activeStaffId : null);
} catch (Throwable $e) {}
?>
<script>
window._bdDistrictsMap = <?php echo json_encode($allDistrictsThanas, JSON_UNESCAPED_UNICODE); ?>;
window._bdToPathaoCityMap = <?php echo json_encode($pathaoCityMap, JSON_UNESCAPED_UNICODE); ?>;
window._allEmployeesMap = <?php echo json_encode($entryEmployees, JSON_UNESCAPED_UNICODE); ?>;
window._allProductsMap = <?php echo json_encode($entryProducts, JSON_UNESCAPED_UNICODE); ?>;
window._allFbPagesMap = <?php echo json_encode($entryFbPages, JSON_UNESCAPED_UNICODE); ?>;
</script>

<div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
    <!-- Header with Courier Toggle -->
    <div class="p-5 border-b border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-black text-slate-900 flex flex-wrap items-center gap-2">
                <i class="fa-solid fa-paper-plane text-orange-600"></i>
                <span>সিঙ্গেল পার্সেল অটো-ফিল ও ডিসপ্যাচ</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-orange-100 text-orange-700 whitespace-nowrap shrink-0">AI Fast Engine</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">অগোছালো মেসেজ পেস্ট করলেই এআই স্বয়ংক্রিয়ভাবে নাম, ফোন, ফুল অ্যাড্রেস, COD এবং জেলা-থানা আলাদা করে দেবে।</p>
        </div>

        <!-- Branch & Courier Provider Selectors -->
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <?php
            $singleBranches = ManualOrderService::getBranches(baby_katha_db(), $entryTenantId ?? 1, $activeStaffId > 0 ? $activeStaffId : null);
            ?>
            <div class="flex items-center gap-1.5 bg-slate-100 px-2.5 py-1 rounded-xl border border-slate-200">
                <label for="singleBranchSelect" class="text-xs font-bold text-slate-700">🏢 ব্রাঞ্চ:<?= count($singleBranches) === 1 ? ' <span class="text-[10px] text-emerald-600 font-extrabold">(লকড)</span>' : '' ?></label>
                <select id="singleBranchSelect" name="single_branch" aria-label="ব্রাঞ্চ নির্বাচন" onchange="onSingleBranchChange(this.value)" class="text-xs border border-indigo-300 rounded-lg px-2 py-1 font-bold bg-white text-indigo-900 focus:ring-2 focus:ring-indigo-500">
                    <?php foreach ($singleBranches as $sbr): ?>
                        <option value="<?= $sbr['id'] ?>" data-store-id="<?= $sbr['pathao_store_id'] ?>" <?= (!empty($sbr['is_default']) || count($singleBranches) === 1) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sbr['branch_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Courier Provider Selection Pills -->
            <div class="flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200">
                <?php if ($isSteadfastAvailable): ?>
                <label for="courierProvSteadfast" class="cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 provider-toggle-btn <?= $defaultProvider === 'steadfast' ? 'active-provider' : '' ?>" id="lblProvSteadfast">
                    <input type="radio" id="courierProvSteadfast" name="courier_provider" value="steadfast" aria-label="Steadfast Courier" <?= $defaultProvider === 'steadfast' ? 'checked' : '' ?> class="hidden" onchange="onProviderChange('steadfast')">
                    <i class="fa-solid fa-truck-moving text-orange-600"></i> Steadfast
                </label>
                <?php endif; ?>
                <?php if ($isPathaoAvailable): ?>
                <label for="courierProvPathao" class="cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 <?= $defaultProvider === 'pathao' ? 'active-provider' : 'text-slate-600' ?> provider-toggle-btn" id="lblProvPathao">
                    <input type="radio" id="courierProvPathao" name="courier_provider" value="pathao" aria-label="Pathao Courier" <?= $defaultProvider === 'pathao' ? 'checked' : '' ?> class="hidden" onchange="onProviderChange('pathao')">
                    <i class="fa-solid fa-motorcycle text-red-600"></i> Pathao
                </label>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="p-5 sm:p-6 space-y-6">
        <?php require __DIR__ . '/single_courier_ai_panel.php'; ?>

        <!-- Single Form Inputs -->
        <form id="singleParcelForm" onsubmit="handleSingleSubmit(event)" class="space-y-4">
            <!-- Row 1: Core Customer Details (3 Columns) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
                <div>
                    <label for="custName" class="block text-xs font-black text-slate-700 mb-1">গ্রাহকের নাম *</label>
                    <input type="text" id="custName" name="customer_name" autocomplete="name" aria-label="গ্রাহকের নাম" required placeholder="উদা: মোঃ সাব্বির আহমেদ" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label for="custPhone" class="block text-xs font-black text-slate-700 mb-1">১১ ডিজিটের মোবাইল নম্বর *</label>
                    <input type="tel" inputmode="tel" id="custPhone" name="customer_phone" autocomplete="tel" aria-label="মোবাইল নম্বর" required placeholder="01XXXXXXXXX" maxlength="14" class="w-full text-xs font-mono font-bold border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none" onblur="validateSinglePhone()" oninput="onSinglePhoneInput(this.value)">
                    <div id="duplicatePhoneAlert" class="hidden mt-1.5 p-2 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-[11px] font-semibold flex items-center gap-1.5 shadow-2xs"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i><span id="duplicatePhoneText">এই নম্বরে ইতিমধ্যে অর্ডার আছে!</span></div>
                </div>
                <div>
                    <label for="codAmount" class="block text-xs font-black text-slate-700 mb-1">ক্যাশ অন ডেলিভারি (COD ৳) *</label>
                    <input type="number" inputmode="numeric" id="codAmount" name="cod_amount" autocomplete="off" aria-label="ক্যাশ অন ডেলিভারি (COD)" required min="0" step="1" placeholder="উদা: 650" class="w-full text-xs font-mono font-black text-slate-900 border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
            </div>

            <!-- Row 2: Staff, Facebook Page (Searchable 100 Pages), Source & Invoice (4 Columns) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div>
                    <label for="singleEmployeeSelect" class="block text-xs font-black text-slate-700 mb-1 flex items-center justify-between">
                        <span>কর্মী এসাইন (Staff)</span>
                        <span class="text-[10px] text-orange-600 font-bold bg-orange-100 px-1.5 py-0.2 rounded">অটো-শনাক্ত</span>
                    </label>
                    <select id="singleEmployeeSelect" name="employee_id" aria-label="কর্মী এসাইন" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-2.5 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                        <option value="0">-- কর্মী সিলেক্ট করুন --</option>
                        <?php foreach ($entryEmployees as $e): ?>
                            <option value="<?= (int)$e['id'] ?>" <?= ($activeStaffId > 0 && (int)$e['id'] === $activeStaffId) ? 'selected' : '' ?>><?= htmlspecialchars($e['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 100 Facebook Pages Searchable Combobox -->
                <div class="relative" id="singleFbPageContainer">
                    <label for="singleFbPageSearchInput" class="block text-xs font-black text-slate-700 mb-1 flex items-center justify-between">
                        <span class="flex items-center gap-1"><i class="fa-brands fa-facebook text-blue-600"></i> ফেসবুক পেজ</span>
                        <span id="singleFbPageCount" class="text-[10px] text-blue-600 font-bold bg-blue-50 px-1.5 py-0.2 rounded"><?= count($entryFbPages) ?>টি পেজ</span>
                    </label>
                    <div class="relative">
                        <input type="text" id="singleFbPageSearchInput" placeholder="🔍 পেজ নাম লিখে খুঁজুন..." autocomplete="off" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-2.5 py-2.5 pr-7 bg-white text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none cursor-pointer">
                        <button type="button" id="singleFbPageClearBtn" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500 text-xs font-black transition p-0.5" title="রিসেট">&times;</button>
                    </div>
                    <select id="singleFbPageSelect" name="fb_page_id" class="hidden">
                        <option value="0">-- পেজ সিলেক্ট করুন (ঐচ্ছিক) --</option>
                        <?php foreach ($entryFbPages as $fb): ?>
                            <option value="<?= (int)$fb['id'] ?>" <?= (!empty($fb['is_assigned']) || count($entryFbPages) === 1) ? 'selected' : '' ?>><?= (!empty($fb['is_assigned']) ? '⭐ ' : '') . htmlspecialchars((string)$fb['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <!-- Floating Dropdown for 100 Pages -->
                    <div id="singleFbPageDropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 z-50 bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col">
                        <div class="p-2 border-b border-slate-100 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-semibold">
                            <span>পেজের তালিকা (<span id="singleFbDropdownCount"><?= count($entryFbPages) ?>টি</span>)</span>
                            <span class="text-[10px] text-slate-400">টাইপ করে ফিল্টার</span>
                        </div>
                        <div id="singleFbPageOptionsList" class="overflow-y-auto divide-y divide-slate-100 max-h-52"></div>
                    </div>
                </div>

                <div>
                    <label for="singleSourceSelect" class="block text-xs font-black text-slate-700 mb-1 flex items-center justify-between">
                        <span>অর্ডার সোর্স (Source)</span>
                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-100 px-1.5 py-0.2 rounded">সরাসরি</span>
                    </label>
                    <select id="singleSourceSelect" name="order_source" aria-label="অর্ডার সোর্স" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-2.5 py-2.5 bg-white text-slate-800 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                        <option value="Facebook Direct" selected>💬 ফেসবুক ডিরেক্ট (Messenger / DM)</option>
                        <option value="Free Order">🎁 Free Order (ফ্রি অর্ডার / সরাসরি)</option>
                        <option value="Phone Call">📞 ফোন কল অর্ডার (Direct Call)</option>
                        <option value="Landing Page">🌐 ল্যান্ডিং পেজ (Landing Page)</option>
                    </select>
                </div>

                <div>
                    <label for="invoiceId" class="block text-xs font-black text-slate-700 mb-1">ইনভয়েস / রেফারেন্স (ঐচ্ছিক)</label>
                    <input type="text" id="invoiceId" name="invoice_id" autocomplete="off" aria-label="ইনভয়েস আইডি" placeholder="অটো জেনারেট হবে" class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none bg-slate-50">
                </div>
            </div>

            <!-- Product & Variant Selection (AI Auto-Match & Manual Override) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 p-3.5 rounded-xl bg-slate-50/80 border border-slate-200">
                <div class="sm:col-span-2">
                    <label for="singleProductSelect" class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-boxes-stacked text-orange-600"></i> প্রোডাক্ট নির্বাচন (Product)</span>
                        <span id="productStatusBadge" class="text-[10px] text-orange-600 font-bold bg-orange-100 px-1.5 py-0.5 rounded">অটো-শনাক্ত</span>
                    </label>
                    <select id="singleProductSelect" name="product_name" aria-label="প্রোডাক্ট নির্বাচন" onchange="onSingleProductSelectChange(this)" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                        <option value="">-- স্বয়ংক্রিয় এআই প্রোডাক্ট ডিটেকশন --</option>
                        <?php foreach ($entryProducts as $p): ?>
                            <option value="<?= htmlspecialchars($p['name']) ?>" data-price="<?= (float)$p['price'] ?>" data-sku="<?= htmlspecialchars($p['sku'] ?? '') ?>">
                                <?= htmlspecialchars($p['name']) ?> (৳<?= number_format((float)$p['price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="custVariant" class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between">
                        <span>সাইজ / কালার (Variant)</span>
                        <span class="text-[10px] text-indigo-600 font-bold bg-indigo-50 px-1.5 py-0.5 rounded">অটো-শনাক্ত</span>
                    </label>
                    <input type="text" id="custVariant" name="product_variant" autocomplete="off" aria-label="সাইজ / কালার" placeholder="উদা: M, XL, পিংক" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
            </div>

            <!-- District & Thana Interactive Dropdowns (Auto-Selected by AI) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-orange-50/40 border border-orange-200/80">
                <div>
                    <label for="custDistrict" class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fa-solid fa-map-location-dot text-orange-600"></i> জেলা (District / City) *</span><span id="districtStatusBadge" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition">অটো-শনাক্ত</span></label>
                    <select id="custDistrict" name="district" aria-label="জেলা নির্বাচন" onchange="onDistrictDropdownChange()" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="">-- জেলা নির্বাচন করুন --</option><?php foreach ($allDistricts as $dist): ?><option value="<?= htmlspecialchars($dist) ?>"><?= htmlspecialchars($dist) ?></option><?php endforeach; ?></select>
                </div>
                <div>
                    <label for="custThana" class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fa-solid fa-city text-indigo-600"></i> <span id="lblThanaZone">থানা / জোন (Thana / Zone) *</span></span><span id="thanaStatusBadge" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition">অটো-শনাক্ত</span></label>
                    <select id="custThana" name="thana" aria-label="থানা বা জোন নির্বাচন" onchange="onThanaDropdownChange()" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2.5 bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><option value="">-- থানা / জোন নির্বাচন করুন --</option></select>
                </div>
            </div>

            <div>
                <label for="custAddress" class="block text-xs font-black text-slate-800 mb-1 flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-house-chimney text-orange-600"></i> ফুল অ্যাড্রেস (Full Address) *</span>
                    <span class="text-[10px] text-slate-500 font-medium">রোড, বাড়ি, গ্রাম বা হোল্ডিং নম্বর</span>
                </label>
                <textarea id="custAddress" name="shipping_address" autocomplete="street-address" aria-label="ফুল অ্যাড্রেস" required rows="2" placeholder="বাড়ি/হোল্ডিং নম্বর, রোড নম্বর, গ্রাম, এলাকা..." class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
            </div>

            <!-- Pathao Extra Fields (Hidden for Steadfast) -->
            <div id="pathaoExtraFields" class="hidden p-3.5 rounded-xl bg-red-50/70 border border-red-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2"><span class="w-6 h-6 rounded-lg bg-red-600 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-store"></i></span><div><label for="pathaoStoreSelect" class="text-xs font-black text-red-950 block">পাঠাও পিকআপ হাব / মার্চেন্ট স্টোর</label><span class="text-[10px] text-red-700">পার্সেল কালেকশন ওয়্যারহাউস</span></div></div>
                <select id="pathaoStoreSelect" name="pathao_store_id" aria-label="পাঠাও পিকআপ হাব" class="text-xs border border-red-300 rounded-lg px-3 py-1.5 bg-white font-bold text-red-900 focus:ring-2 focus:ring-red-500"><?php foreach ($singleBranches as $sbr): ?><option value="<?= $sbr['pathao_store_id'] ?>" data-branch-id="<?= $sbr['id'] ?>" <?= (!empty($sbr['is_default']) || count($singleBranches) === 1) ? 'selected' : '' ?>><?= htmlspecialchars($sbr['branch_name']) ?> (<?= $sbr['pathao_store_id'] ?>)</option><?php endforeach; ?></select>
            </div>

            <!-- Courier Note Presets -->
            <div>
                <label for="courierNote" class="block text-xs font-black text-slate-700 mb-1">কুরিয়ার স্পেশাল ইনস্ট্রাকশন / নোট</label>
                <input type="text" id="courierNote" name="courier_note" autocomplete="off" aria-label="কুরিয়ার স্পেশাল ইনস্ট্রাকশন বা নোট" placeholder="ডেলিভারিম্যানের জন্য বিশেষ নির্দেশিকা..." class="w-full text-xs border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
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
