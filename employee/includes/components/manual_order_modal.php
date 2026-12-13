<?php
declare(strict_types=1);

/**
 * Manual Order Entry Modal Component for Employee Workspace
 * Allows rapid entry of Phone, WhatsApp, and Facebook Inbox orders.
 * 
 * @var PDO   $pdo
 * @var array $landingPages
 */

require_once __DIR__ . '/../../../includes/services/manual_order_service.php';
require_once __DIR__ . '/../../../includes/helpers/bd_locations_helper.php';
require_once __DIR__ . '/../../../admin/includes/services/orders/order_filter_helper.php';
$empTenantId = (int)($employee['tenant_id'] ?? 1);
$empId = (int)($employee['id'] ?? 0);
$manualProducts = ManualOrderService::getProducts($pdo, $empTenantId, $empId);
$empFbPages = ManualOrderService::getFbPages($pdo, $empTenantId, $empId);
$empBranches = ManualOrderService::getBranches($pdo, $empTenantId, $empId);
if (!isset($landingPages) || !is_array($landingPages)) {
    $landingPages = lander_orders_collect_landing_pages($pdo, $empTenantId, $empId);
}
$allDistrictsThanas = function_exists('get_bd_districts_thanas') ? get_bd_districts_thanas() : (function_exists('bd_get_district_thanas') ? bd_get_district_thanas() : []);
$allDistricts = !empty($allDistrictsThanas) ? array_keys($allDistrictsThanas) : [];
?>
<div id="manualOrderModal" class="fixed inset-0 flex items-start justify-center p-2 sm:p-4 bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden overscroll-contain" onclick="if (event.target === this) closeManualOrderModal();" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100% !important; height: 100vh !important; height: 100dvh !important; max-height: 100dvh !important; z-index: 100005 !important; flex-direction: column !important; align-items: center !important; justify-content: flex-start !important; padding: 8px 10px calc(8px + env(safe-area-inset-bottom, 0px)) 10px !important; box-sizing: border-box !important; overflow: hidden !important; touch-action: pan-y; display: none;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl max-w-xl w-full shadow-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden flex flex-col mx-auto" style="width: min(96vw, 560px) !important; max-width: 96vw !important; height: auto !important; max-height: calc(100dvh - 16px - env(safe-area-inset-bottom, 0px)) !important; max-height: calc(100vh - 16px) !important; margin: 0 auto !important; transform: none !important; left: auto !important; right: auto !important; display: flex !important; flex-direction: column !important; overflow: hidden !important; box-sizing: border-box !important;">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-gradient-to-r from-orange-500 to-amber-600 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
                    <i class="fas fa-cart-plus text-base text-white"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm tracking-wide">নতুন অর্ডার তৈরি করুন (Manual Entry)</h3>
                    <p class="text-[11px] text-orange-100">ফোন কল, WhatsApp বা মেসেঞ্জারের অর্ডার দ্রুত এন্ট্রি করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeManualOrderModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Form Body -->
        <div class="p-4 sm:p-5 overflow-y-auto space-y-3.5 text-xs flex-1" style="-webkit-overflow-scrolling: touch !important; touch-action: pan-y !important; min-height: 0 !important; flex: 1 1 auto !important; overflow-y: auto !important; overscroll-behavior-y: contain !important; max-height: calc(100dvh - 120px) !important;">
            <!-- ⚡ AI পার্সেল এন্ট্রি (Smart Paste Box) -->
            <div class="p-3 bg-gradient-to-r from-orange-50 via-amber-50 to-orange-50 dark:from-slate-800/80 dark:via-slate-800 dark:to-slate-800/80 border border-orange-200/90 dark:border-slate-700 rounded-2xl space-y-2 shadow-2xs">
                <div class="flex items-center justify-between">
                    <label for="moAiPaste" class="font-extrabold text-orange-950 dark:text-orange-200 flex items-center gap-1.5 text-xs">
                        <i class="fas fa-bolt text-amber-500 animate-pulse"></i> ⚡ AI পার্সেল এন্ট্রি (স্মার্ট পেস্ট)
                    </label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="pasteMoAiFromClipboard()" class="px-2.5 py-1 bg-white dark:bg-slate-800 hover:bg-orange-50 dark:hover:bg-slate-750 text-slate-700 dark:text-gray-200 font-bold border border-slate-200 dark:border-slate-700 transition flex items-center gap-1 text-[11px] rounded-lg shadow-2xs cursor-pointer" title="ক্লিপবোর্ড থেকে পেস্ট">
                            <i class="far fa-clipboard text-orange-500"></i> পেস্ট
                        </button>
                        <button type="button" onclick="parseAndFillManualOrder()" class="px-3 py-1 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-95 text-white font-black text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1 cursor-pointer">
                            <i class="fas fa-bolt"></i> অটো ফিল
                        </button>
                        <button type="button" onclick="clearMoAiPasteBox()" class="px-2 py-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-[11px] font-bold cursor-pointer" title="মুছুন">
                            <i class="fas fa-eraser"></i>
                        </button>
                    </div>
                </div>
                <textarea id="moAiPaste" rows="2" onpaste="setTimeout(parseAndFillManualOrder, 60)" placeholder="গ্রাহকের সম্পূর্ণ মেসেজ বা পার্সেল টেক্সট এখানে পেস্ট করুন (নাম, ফোন, ঠিকানা, জেলা, থানা, টাকার পরিমাণ স্বয়ংক্রিয়ভাবে ফিল্ডে বসে যাবে)..." class="w-full px-3 py-2 text-xs border border-orange-300/80 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-850 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400 placeholder:text-gray-400 dark:placeholder:text-gray-500"></textarea>
            </div>

            <!-- Customer Name & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="moCustomerPhone" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">মোবাইল নম্বর (১১ ডিজিট) <span class="text-rose-500">*</span></label>
                    <input type="tel" id="moCustomerPhone" name="customer_phone" autocomplete="tel" oninput="onManualPhoneInput(this.value)" placeholder="017XXXXXXXX (টাইপ করলেই অটো-চেক হবে)" maxlength="14" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl font-mono dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
                <div>
                    <label for="moCustomerName" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">গ্রাহকের নাম <span class="text-rose-500">*</span></label>
                    <input type="text" id="moCustomerName" name="customer_name" autocomplete="name" placeholder="যেমন: মো: করিম উদ্দিন" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>

            <!-- Live Nationwide Courier Trust Radar & Auto-Fill Banner -->
            <div id="moTrustBanner" class="hidden"></div>

            <!-- Full Delivery Address -->
            <div>
                <label for="moAddress" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">সম্পূর্ণ ডেলিভারি ঠিকানা <span class="text-rose-500">*</span></label>
                <textarea id="moAddress" name="shipping_address" autocomplete="street-address" rows="2" placeholder="বাড়ি/রোড, গ্রাম/এলাকা, থানা, জেলা..." class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400"></textarea>
            </div>

            <!-- District & Thana Cascading Dropdown -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="moDistrict" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">জেলা (District) <span class="text-rose-500">*</span></label>
                    <select id="moDistrict" name="district" onchange="onManualDistrictChange(this.value)" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="">-- জেলা নির্বাচন করুন --</option>
                        <?php foreach ($allDistricts as $dist): ?>
                        <option value="<?= htmlspecialchars($dist) ?>"><?= htmlspecialchars($dist) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <!-- Quick Popular District Shortcuts -->
                    <div class="flex items-center gap-1 flex-wrap pt-1.5 text-[10px]">
                        <span class="text-gray-400 dark:text-gray-500 font-bold">জনপ্রিয়:</span>
                        <button type="button" onclick="setManualDistrictAndThana('ঢাকা', '')" class="px-2 py-0.5 rounded-lg bg-orange-50 dark:bg-orange-950/40 hover:bg-orange-100 dark:hover:bg-orange-900/50 text-orange-800 dark:text-orange-300 border border-orange-200/80 dark:border-orange-800 font-bold transition shadow-2xs">ঢাকা</button>
                        <button type="button" onclick="setManualDistrictAndThana('চট্টগ্রাম', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">চট্টগ্রাম</button>
                        <button type="button" onclick="setManualDistrictAndThana('গাজীপুর', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">গাজীপুর</button>
                        <button type="button" onclick="setManualDistrictAndThana('নারায়ণগঞ্জ', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">নারায়ণগঞ্জ</button>
                        <button type="button" onclick="setManualDistrictAndThana('যশোর', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">যশোর</button>
                        <button type="button" onclick="setManualDistrictAndThana('রাজশাহী', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">রাজশাহী</button>
                        <button type="button" onclick="setManualDistrictAndThana('সিলেট', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">সিলেট</button>
                        <button type="button" onclick="setManualDistrictAndThana('বগুড়া', '')" class="px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">বগুড়া</button>
                    </div>
                </div>
                <div>
                    <label for="moThana" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">থানা / উপজেলা (Thana) <span class="text-rose-500">*</span></label>
                    <select id="moThana" name="thana" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="">-- থানা নির্বাচন করুন --</option>
                    </select>
                </div>
            </div>

            <!-- Branch, Assigned Page, Facebook Page & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label for="moBranch" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        <i class="fa-solid fa-warehouse text-amber-600 mr-1"></i>শাখা / ওয়্যারহাউস
                        <?php if (count($empBranches) === 1): ?><span class="text-[10px] text-emerald-600 font-extrabold"><i class="fa-solid fa-lock text-[9px]"></i> লকড</span><?php endif; ?>
                    </label>
                    <select id="moBranch" name="branch_id" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <?php if (empty($empBranches)): ?>
                        <option value="0">প্রধান শাখা (Main)</option>
                        <?php else: foreach ($empBranches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= count($empBranches) === 1 ? 'selected' : ((!empty($b['is_default']) || ($empTenantId === 2 && str_contains(strtolower((string)$b['branch_code']), 'dhaka'))) ? 'selected' : '') ?>><?= htmlspecialchars($b['branch_name']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div>
                    <label for="moLandingPage" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        ল্যান্ডিং পেজ / সোর্স
                        <span class="text-[10px] text-amber-600 font-semibold">(<?= count($landingPages) ?>টি অনুমোদিত)</span>
                    </label>
                    <select id="moLandingPage" name="landing_page_id" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0" <?= empty($landingPages) ? 'selected' : '' ?>>ডিফল্ট / সাধারণ অর্ডার<?= empty($landingPages) ? ' (লকড)' : '' ?></option>
                        <?php foreach ($landingPages as $lp): ?>
                        <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title'] ?? $lp['filename'] ?? 'Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="moFbPage" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        <i class="fa-brands fa-facebook text-blue-600 mr-1"></i>ফেসবুক পেজ
                        <span class="text-[10px] text-blue-600 font-semibold">(<?= count($empFbPages) ?>টি অনুমোদিত)</span>
                    </label>
                    <select id="moFbPage" name="fb_page_id" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">ডিফল্ট / নেই</option>
                        <?php foreach ($empFbPages as $fbp): ?>
                        <option value="<?= (int)$fbp['id'] ?>" <?= (count($empFbPages) === 1 || !empty($fbp['is_assigned'])) ? 'selected' : '' ?>><?= (!empty($fbp['is_assigned']) ? '⭐ ' : '') . htmlspecialchars($fbp['name'] ?? 'FB Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="moStatus" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">অর্ডার স্ট্যাটাস</label>
                    <select id="moStatus" name="status" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-900 dark:text-indigo-300 font-bold focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="processing" selected>কনফার্ম (Confirmed)</option>
                        <option value="new">নিউ অর্ডার (New)</option>
                        <option value="on_hold">অন হোল্ড (On Hold)</option>
                    </select>
                </div>
            </div>

            <!-- Pathao Pickup Store Selector (Default Pin + Per-Order Switch) -->
            <?php
                require_once __DIR__ . '/../../../includes/services/pathao_store_catalog_helper.php';
                $moPathaoStores = PathaoStoreCatalogHelper::getActiveStores((int)($empTenantId ?? 1));
                $moEmpDefaultStore = (int)($employee['pathao_store_id'] ?? 0);
            ?>
            <div class="bg-rose-50/60 dark:bg-rose-950/20 border border-rose-200/80 dark:border-rose-900 rounded-xl p-2.5 flex flex-col sm:flex-row sm:items-center gap-2.5">
                <label for="moPathaoStore" class="text-xs font-extrabold text-rose-900 dark:text-rose-200 flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-motorcycle text-rose-600"></i> Pathao পিকআপ স্টোর:
                </label>
                <select id="moPathaoStore" name="courier_store_id" class="flex-1 min-w-0 px-3 py-1.5 border border-rose-300 dark:border-rose-800 rounded-lg bg-white dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <option value="0">-- শাখার ডিফল্ট স্টোর --</option>
                    <?php foreach ($moPathaoStores as $ps): $psid = (int)$ps['store_id']; ?>
                        <option value="<?= $psid ?>" <?= ($moEmpDefaultStore === $psid || ($moEmpDefaultStore <= 0 && !empty($ps['is_default_store']))) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ps['store_name']) ?> (#<?= $psid ?>)<?= !empty($ps['is_default_store']) ? ' ★' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-rose-800 dark:text-rose-300 shrink-0 cursor-pointer select-none">
                    <input type="checkbox" id="moPinPathaoStore" checked class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                    <span>ডিফল্ট পিন রাখুন</span>
                </label>
            </div>

            <!-- Product Items Section -->
            <div class="bg-amber-50/50 dark:bg-slate-800/60 border border-amber-200/80 dark:border-slate-700 rounded-xl p-3 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                        <i class="fas fa-box-open text-orange-500"></i> পণ্য ও পরিমাণ নির্বাচন <span class="text-rose-500">*</span>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="addManualOrderCustomItemRow()" class="text-[11px] font-bold text-white bg-amber-500 hover:bg-amber-600 px-2.5 py-1 rounded-lg shadow-2xs transition cursor-pointer" title="কাস্টম নাম, সাইজ ও মূল্য">
                            <i class="fa-solid fa-pen-nib mr-0.5"></i> ➕ ম্যানুয়াল আইটেম
                        </button>
                        <button type="button" onclick="addManualProductRow()" class="text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:text-orange-700 bg-white dark:bg-slate-800 px-2.5 py-1 rounded-lg border border-orange-200 dark:border-slate-700 shadow-2xs transition">
                            <i class="fas fa-plus mr-0.5"></i> রেডি পণ্য
                        </button>
                    </div>
                </div>
                <div id="moProductRows" class="space-y-2">
                    <!-- Dynamic Product Rows Injected via JS -->
                </div>

                <?php require __DIR__ . '/manual_order_variants_section.php'; ?>

            </div>

            <!-- Shipping Zone & Discount (Delivery Charge Hidden: All COD is inclusive) -->
            <input type="hidden" id="moShippingCharge" value="0">
            <div>
                <label for="moDiscount" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">ডিসকাউন্ট ছাড় (৳) (ঐচ্ছিক)</label>
                <input type="number" id="moDiscount" name="discount" autocomplete="off" value="0" min="0" oninput="recalcManualOrderTotal()" placeholder="0" class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
            </div>

            <!-- Customer Note -->
            <div>
                <label for="moNote" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">বিশেষ নোট / নির্দেশনা (ঐচ্ছিক)</label>
                <input type="text" id="moNote" name="note" autocomplete="off" placeholder="গ্রাহকের কোনো বিশেষ অনুরোধ থাকলে লিখুন..." class="w-full px-3 py-2 border border-gray-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-400">
            </div>

            <!-- Instant Courier Push Toggle -->
            <div class="p-2.5 bg-blue-50/80 dark:bg-slate-800/80 border border-blue-200/90 dark:border-slate-700 rounded-xl flex items-center justify-between gap-2">
                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-blue-950 dark:text-blue-200">
                    <input type="checkbox" id="moPushCourier" class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                    <span><i class="fas fa-truck-fast text-blue-600 dark:text-blue-400 mr-1"></i> সেভ করার সাথে সাথে কুরিয়ারে বুক করুন (Instant Push)</span>
                </label>
                <select id="moCourierProvider" class="px-2 py-1 text-[11px] font-bold rounded-lg border border-blue-300 dark:border-slate-600 bg-white dark:bg-slate-750 text-blue-900 dark:text-blue-100 focus:outline-none">
                    <option value="pathao" <?= ($empTenantId === 2) ? 'selected' : '' ?>>Pathao Aladdin</option>
                    <option value="steadfast" <?= ($empTenantId !== 2) ? 'selected' : '' ?>>Steadfast</option>
                </select>
            </div>
        </div>

        <!-- Footer Bar with Live Total & Submit -->
        <div class="px-5 py-3.5 bg-gray-50 dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
            <div>
                <label for="moTotalInput" class="text-[11px] font-bold text-gray-600 dark:text-gray-400 block mb-0.5">
                    সর্বমোট প্রদেয় COD: <span class="text-[10px] text-orange-600 dark:text-orange-400 font-extrabold bg-orange-100 dark:bg-slate-800 px-1 py-0.2 rounded">✏️ এডিটেবল</span>
                </label>
                <div class="flex items-center gap-1">
                    <span class="text-base font-black text-orange-600 dark:text-orange-400">৳</span>
                    <input type="number" id="moTotalInput" min="0" step="1" oninput="onManualTotalInput(this.value)" placeholder="0" aria-label="সর্বমোট COD টাকা" class="w-28 px-2.5 py-1 text-base font-black font-mono text-orange-600 dark:text-orange-400 bg-white dark:bg-slate-800 border-2 border-orange-400 dark:border-orange-500 rounded-xl focus:ring-2 focus:ring-orange-500 focus:outline-none text-right shadow-2xs">
                    <strong id="moTotalDisplay" class="hidden">৳০</strong>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeManualOrderModal()" class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-gray-300 font-semibold text-xs hover:bg-gray-100 dark:hover:bg-slate-800 transition" data-i18n="cancel">
                    বাতিল
                </button>
                <button type="button" id="moSubmitBtn" onclick="submitManualOrder()" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-bold text-xs shadow-md flex items-center gap-1.5 transition">
                    <i class="fas fa-check-circle"></i>
                    <span data-i18n="save_confirm">অর্ডার সেভ করুন</span>
                </button>
            </div>
        </div>
    </div>
</div>
<script>
window.MANUAL_ORDER_PRODUCTS = <?= json_encode($manualProducts, JSON_UNESCAPED_UNICODE) ?>;
window._bdDistrictsMap = <?= json_encode($allDistrictsThanas, JSON_UNESCAPED_UNICODE) ?>;
</script>
