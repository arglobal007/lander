<?php
declare(strict_types=1);

/**
 * Admin Manual Order Entry Modal Component
 * Fast entry of Phone, WhatsApp, and Facebook Orders
 * FAANG-Grade Architecture - Strictly < 200 lines
 */

require_once __DIR__ . '/../../../includes/services/manual_order_service.php';
require_once __DIR__ . '/../services/orders/order_filter_helper.php';

$moTenantId = isset($activeTenantId) ? (int)$activeTenantId : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);

// Scoped Employee Context (Strict FAANG RBAC Least-Privilege Protection)
$currentAdminUser = $adminUser ?? (function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : []);
$isActualEmployee = !empty($currentAdminUser['is_employee']) || (!empty($_SESSION['is_employee']) && !empty($_SESSION['employee_id']));
$isImpersonating = !empty($_SESSION['admin_impersonating']) && !empty($_SESSION['employee_id']);
$scopedEmpId = ($isActualEmployee || $isImpersonating) ? (int)($_SESSION['employee_id'] ?? 0) : 0;
$scopedBranchId = ($isActualEmployee || $isImpersonating) ? (int)($_SESSION['branch_id'] ?? 0) : 0;

$adminManualProducts = ManualOrderService::getProducts($pdo, $moTenantId, $scopedEmpId > 0 ? $scopedEmpId : null);
$adminLandingPages = lander_orders_collect_landing_pages($pdo, $moTenantId, $scopedEmpId > 0 ? $scopedEmpId : null);
$adminFbPages = ManualOrderService::getFbPages($pdo, $moTenantId, $scopedEmpId > 0 ? $scopedEmpId : null);
$adminBranches = ManualOrderService::getBranches($pdo, $moTenantId, $scopedEmpId > 0 ? $scopedEmpId : null);

if ($scopedEmpId > 0) {
    $subStaff = [];
    try {
        $stSub = $pdo->prepare("SELECT id, name FROM employees WHERE parent_employee_id = ? AND is_active = 1 ORDER BY name ASC");
        $stSub->execute([$scopedEmpId]);
        $subStaff = $stSub->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {}
    $curEmpName = !empty($_SESSION['user_name']) ? (string)$_SESSION['user_name'] : 'Current Staff';
    $adminEmployees = array_merge([['id' => $scopedEmpId, 'name' => $curEmpName]], $subStaff);
} else {
    $adminEmployees = !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo, $moTenantId, $scope) : [];
}
?>
<!-- Admin Manual Order Modal (FAANG Ergonomic Mobile Sizing) -->
<style>body[data-modal-open="true"] #vipMobileBottomNav, body[data-modal-open="true"] nav.fixed.bottom-0 { display: none !important; pointer-events: none !important; }</style>
<div id="adminManualOrderModal" class="fixed inset-0 z-[80] z-[100005] flex items-center justify-center p-2 sm:p-4 pb-4 sm:pb-4 bg-slate-900/85 backdrop-blur-xs hidden overscroll-contain" onclick="if (event.target === this) closeAdminManualOrderModal();" style="z-index: 100005 !important;">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-xl w-full shadow-2xl border border-gray-100 overflow-hidden flex flex-col" style="max-height: calc(100dvh - 24px) !important; max-height: calc(100vh - 24px) !important; height: auto !important;">
        <!-- Header -->
        <div class="px-4 sm:px-5 py-3 sm:py-3.5 bg-gradient-to-r from-orange-500 to-amber-600 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-white/20 flex items-center justify-center">
                    <i class="fa-solid fa-cart-plus text-sm sm:text-base text-white"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm sm:text-base tracking-wide">Create New Order (Manual Entry)</h3>
                    <p class="text-[11px] text-orange-100">কাস্টমারের অর্ডার দ্রুত ও নির্ভুলভাবে এন্ট্রি করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeAdminManualOrderModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Form Body (Ergonomic Touch Scaling) -->
        <div class="p-3.5 sm:p-5 overflow-y-auto space-y-3.5 text-xs flex-1">
            <!-- AI Smart Paste Box -->
            <?php require __DIR__ . '/manual_order_ai_box.php'; ?>

            <!-- Customer Phone & Name -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="adminMoPhone" class="block font-bold text-gray-800 text-xs sm:text-sm mb-1">Phone Number (11 digits) <span class="text-rose-500">*</span></label>
                    <input type="tel" id="adminMoPhone" name="phone" autocomplete="tel" oninput="onAdminMoPhoneInput(this.value)" placeholder="01XXXXXXXXX" maxlength="14" class="w-full px-3.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl font-mono text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
                <div>
                    <label for="adminMoName" class="block font-bold text-gray-800 text-xs sm:text-sm mb-1">Customer Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="adminMoName" name="name" autocomplete="name" placeholder="গ্রাহকের নাম" class="w-full px-3.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl text-base sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>

            <!-- Trust Banner -->
            <div id="adminMoTrustBanner" class="hidden"></div>

            <!-- Address -->
            <div>
                <label for="adminMoAddress" class="block font-bold text-gray-800 text-xs sm:text-sm mb-1">Full Delivery Address <span class="text-rose-500">*</span></label>
                <textarea id="adminMoAddress" name="address" autocomplete="street-address" rows="3" placeholder="গ্রাম/রোড, থানা, জেলা ও ল্যান্ডমার্ক..." class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 leading-relaxed"></textarea>
            </div>

            <!-- Branch, Landing Page, Facebook Page, Employee & Status -->
            <?php
            $activeBranchId = (int)($_SESSION['branch_id'] ?? 0);
            if ($activeBranchId === 0 && function_exists('baby_katha_current_admin')) {
                $curAdm = baby_katha_current_admin();
                $activeBranchId = (int)($curAdm['branch_id'] ?? 0);
            }
            if ($activeBranchId === 0 && !empty($_SESSION['employee_data']['branch_id'])) {
                $activeBranchId = (int)$_SESSION['employee_data']['branch_id'];
            }
            $activeEmpId = $scopedEmpId;
            ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <div>
                    <label for="adminMoBranch" class="block font-bold text-gray-700 mb-1">
                        <i class="fa-solid fa-warehouse text-amber-600 mr-1"></i>শাখা / ওয়্যারহাউস
                        <?php if (count($adminBranches) === 1): ?><span class="text-[10px] text-emerald-600 font-extrabold ml-1"><i class="fa-solid fa-lock text-[9px]"></i> ফিক্সড</span><?php endif; ?>
                    </label>
                    <select id="adminMoBranch" name="branch_id" class="w-full px-2.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <?php if (empty($adminBranches)): ?>
                        <option value="0">প্রধান শাখা (Main)</option>
                        <?php else: foreach ($adminBranches as $b): 
                            $bId = (int)$b['id'];
                            $isBranchSelected = ($activeBranchId > 0) ? ($bId === $activeBranchId) : !empty($b['is_default']);
                        ?>
                        <option value="<?= $bId ?>" <?= (count($adminBranches) === 1 || $isBranchSelected) ? 'selected' : '' ?>><?= htmlspecialchars($b['branch_name']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoLandingPage" class="block font-bold text-gray-700 mb-1">
                        Landing Page
                        <?php if ($scopedEmpId > 0): ?><span class="text-[10px] text-amber-700 font-semibold ml-1">(<?= count($adminLandingPages) ?>টি)</span><?php endif; ?>
                    </label>
                    <select id="adminMoLandingPage" name="landing_page_id" class="w-full px-2.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0" <?= empty($adminLandingPages) ? 'selected' : '' ?>>Direct Store / সাধারণ অর্ডার<?= empty($adminLandingPages) ? ' (লকড)' : '' ?></option>
                        <?php foreach ($adminLandingPages as $lp): ?>
                        <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title'] ?? 'Landing Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoFbPage" class="block font-bold text-gray-700 mb-1">
                        <i class="fa-brands fa-facebook text-blue-600 mr-1"></i>FB Page
                        <?php if ($scopedEmpId > 0): ?><span class="text-[10px] text-blue-700 font-semibold ml-1">(<?= count($adminFbPages) ?>টি)</span><?php endif; ?>
                    </label>
                    <select id="adminMoFbPage" name="fb_page_id" class="w-full px-2.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">None / Direct</option>
                        <?php foreach ($adminFbPages as $fbp): ?>
                        <option value="<?= (int)$fbp['id'] ?>" <?= count($adminFbPages) === 1 ? 'selected' : '' ?>><?= htmlspecialchars($fbp['name'] ?? 'FB Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoEmployee" class="block font-bold text-gray-700 mb-1">
                        Assigned Employee
                        <?php if ($scopedEmpId > 0 && count($adminEmployees) === 1): ?><span class="text-[10px] text-emerald-600 font-extrabold ml-1"><i class="fa-solid fa-lock text-[9px]"></i> ফিক্সড</span><?php endif; ?>
                    </label>
                    <select id="adminMoEmployee" name="assigned_employee_id" class="w-full px-2.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <?php if (empty($scopedEmpId)): ?><option value="0">None (Admin)</option><?php endif; ?>
                        <?php foreach ($adminEmployees as $emp): 
                            $eId = (int)$emp['id'];
                            $isEmpSelected = ($activeEmpId > 0 && $eId === $activeEmpId) || count($adminEmployees) === 1;
                        ?>
                        <option value="<?= $eId ?>" <?= $isEmpSelected ? 'selected' : '' ?>><?= htmlspecialchars($emp['name'] ?? 'Staff') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoStatus" class="block font-bold text-gray-700 mb-1">Order Status</label>
                    <select id="adminMoStatus" name="status" class="w-full px-2.5 py-2.5 sm:py-2 border border-gray-300 rounded-xl bg-indigo-50 text-indigo-900 font-bold text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="processing" selected>Processing</option>
                        <option value="new">নিউ অর্ডার (New Order)</option>
                        <option value="on_hold">On Hold</option>
                    </select>
                </div>
            </div>

            <!-- Product Items Section -->
            <div class="bg-amber-50/50 border border-amber-200/80 rounded-xl p-3 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-gray-800 text-xs sm:text-sm flex items-center gap-1.5">
                        <i class="fa-solid fa-box-open text-orange-500"></i> Products & Quantity <span class="text-rose-500">*</span>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="addAdminMoManualItemRow()" class="text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 px-2.5 py-1.5 rounded-lg shadow-2xs transition cursor-pointer" title="কাস্টম নাম, সাইজ ও মূল্য">
                            <i class="fa-solid fa-pen-nib mr-0.5"></i> ➕ ম্যানুয়াল আইটেম
                        </button>
                        <button type="button" onclick="addAdminMoProductRow()" class="text-xs font-bold text-orange-600 hover:text-orange-700 bg-white px-2.5 py-1.5 rounded-lg border border-orange-200 shadow-2xs transition cursor-pointer">
                            <i class="fa-solid fa-plus mr-0.5"></i> রেডি প্রোডাক্ট
                        </button>
                    </div>
                </div>
                <div id="adminMoProductRows" class="space-y-2"></div>

                <!-- Diaper Quick-Pack Presets & Custom Mix -->
                <div class="pt-1.5 pb-1 border-t border-amber-200/60" id="adminMoDiaperPresets">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-bold text-amber-800"><i class="fa-solid fa-bolt text-amber-500 mr-1"></i>ডায়াপার প্যাক প্রিসেট:</span>
                        <span class="text-[11px] text-amber-600 font-medium">১-ক্লিকে প্রাইস ও কোয়ান্টিটি সেট</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-1">
                        <button type="button" onclick="applyAdminDiaperPack(3, 500)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-xs transition shadow-2xs">৩ পিস (৳৫০০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(4, 650)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-xs transition shadow-2xs">৪ পিস (৳৬৫০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(5, 800)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-xs transition shadow-2xs">৫ পিস (৳৮০০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(6, 900)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-xs transition shadow-2xs">৬ পিস (৳৯০০)</button>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-1 pt-1.5 border-t border-amber-200/40 items-center">
                        <span class="text-[11px] font-bold text-slate-500 shrink-0">মিক্স ও এক্সট্রা:</span>
                        <button type="button" onclick="addAdminMoManualItemRow('প্যান্ট ডায়াপার', 'L', 1, 175)" class="px-2.5 py-1 rounded-lg bg-orange-100 hover:bg-orange-200 text-orange-900 font-bold text-xs transition shadow-2xs">🩲 প্যান্ট ডায়াপার (L)</button>
                        <button type="button" onclick="addAdminMoManualItemRow('বাটন ডায়াপার', 'M', 1, 150)" class="px-2.5 py-1 rounded-lg bg-teal-100 hover:bg-teal-200 text-teal-900 font-bold text-xs transition shadow-2xs">🔘 বাটন ডায়াপার (M)</button>
                        <button type="button" onclick="addAdminMoManualItemRow('এক্সট্রা প্যাড', '', 1, 50)" class="px-2.5 py-1 rounded-lg bg-purple-100 hover:bg-purple-200 text-purple-900 font-bold text-xs transition shadow-2xs">🧻 এক্সট্রা প্যাড</button>
                    </div>
                </div>
            </div>

            <!-- Size & Color Selection -->
            <div class="grid grid-cols-2 gap-2 pt-1">
                <div>
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="adminMoSize" class="block text-xs font-semibold text-gray-600">Size (if any)</label>
                        <div class="flex gap-1 text-xs">
                            <button type="button" onclick="document.getElementById('adminMoSize').value='S'" class="px-2 py-0.5 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">S</button>
                            <button type="button" onclick="document.getElementById('adminMoSize').value='M'" class="px-2 py-0.5 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">M</button>
                            <button type="button" onclick="document.getElementById('adminMoSize').value='L'" class="px-2 py-0.5 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">L</button>
                            <button type="button" onclick="document.getElementById('adminMoSize').value='XL'" class="px-2 py-0.5 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">XL</button>
                            <button type="button" onclick="document.getElementById('adminMoSize').value='XXL'" class="px-2 py-0.5 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">XXL</button>
                        </div>
                    </div>
                    <input type="text" id="adminMoSize" name="size" autocomplete="off" placeholder="e.g. L / XL" class="w-full px-3 py-2 border border-gray-200 rounded-xl bg-white text-sm font-bold">
                </div>
                <div>
                    <label for="adminMoColor" class="block text-xs font-semibold text-gray-600 mb-0.5">Color (if any)</label>
                    <input type="text" id="adminMoColor" name="color" autocomplete="off" placeholder="e.g. Navy Blue" class="w-full px-3 py-2 border border-gray-200 rounded-xl bg-white text-sm font-bold">
                </div>
            </div>

            <!-- Delivery & Discount (Delivery Charge Hidden: All COD is inclusive) -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 space-y-2.5">
                <input type="hidden" id="adminMoShipping" value="0">
                <div>
                    <label for="adminMoDiscount" class="block font-bold text-gray-700 mb-1">Discount (৳) (Optional)</label>
                    <input type="number" id="adminMoDiscount" name="discount" autocomplete="off" value="0" min="0" oninput="recalcAdminMoTotal()" placeholder="0" class="w-full px-3.5 py-2 border border-gray-300 rounded-xl font-bold text-rose-600 text-sm">
                </div>

                <div>
                    <label for="adminMoNote" class="block font-bold text-gray-700 mb-1">Order / Customer Note</label>
                    <input type="text" id="adminMoNote" name="note" autocomplete="off" placeholder="e.g. Afternoon delivery" class="w-full px-3.5 py-2 border border-gray-300 rounded-xl text-sm">
                </div>

                <!-- Smart Exchange Parcel Section -->
                <div id="adminMoExchangeBox" class="p-2.5 rounded-xl border border-amber-200 bg-amber-50/70 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-amber-950">
                            <input type="checkbox" id="adminMoIsExchange" name="is_exchange" onchange="toggleAdminMoExchangeManual(this.checked)" class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                            <span><i class="fa-solid fa-right-left text-amber-600 mr-1"></i> এক্সচেঞ্জ পার্সেল (Exchange Delivery)</span>
                        </label>
                        <span id="adminMoExchangeBadge" class="hidden px-2 py-0.5 rounded text-[10px] font-black bg-amber-500 text-white shadow-2xs items-center gap-1">
                            <i class="fa-solid fa-bolt"></i> অটো-ডিটেক্টেড
                        </span>
                    </div>
                    <div id="adminMoExchangeNoteContainer" class="hidden">
                        <input type="text" id="adminMoExchangeNote" name="exchange_note" placeholder="এক্সচেঞ্জ নোট (e.g. সাইজ XL বদলিয়ে L দিন, আগের পার্সেল ফেরত নিন)" class="w-full px-3 py-1.5 border border-amber-300 rounded-lg text-xs bg-white text-amber-900 focus:outline-none focus:ring-1 focus:ring-amber-500 font-medium">
                    </div>
                </div>

                <!-- Instant Courier Push Toggle -->
                <div class="p-2.5 bg-blue-50/70 border border-blue-200/80 rounded-xl flex items-center justify-between gap-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-blue-950">
                        <input type="checkbox" id="adminMoPushCourier" class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                        <span><i class="fa-solid fa-truck-fast text-blue-600 mr-1"></i> সেভ করে কুরিয়ারে বুক করুন (Instant Push)</span>
                    </label>
                    <select id="adminMoCourierProvider" class="px-2.5 py-1 text-xs font-bold rounded-lg border border-blue-300 bg-white text-blue-900 focus:outline-none">
                        <option value="pathao" <?= ($moTenantId === 2) ? 'selected' : '' ?>>Pathao Courier</option>
                        <option value="steadfast" <?= ($moTenantId !== 2) ? 'selected' : '' ?>>Steadfast Courier</option>
                    </select>
                </div>

                <!-- Live Summary -->
                <div class="bg-gradient-to-r from-orange-50 to-amber-50 p-3 sm:p-3.5 rounded-xl border border-orange-200 flex justify-between items-center">
                    <div>
                        <span class="text-xs text-gray-600 block">Subtotal: <strong id="adminMoSubtotalDisplay">৳0</strong> <span id="adminMoShippingDisplay" class="hidden">+৳0</span></span>
                        <span class="text-sm font-bold text-gray-800">Total COD:</span>
                    </div>
                    <div class="text-right">
                        <strong id="adminMoTotalDisplay" class="text-2xl font-black text-orange-600 font-mono">৳0</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Footer (Thumb-friendly CTA) -->
        <div class="p-3.5 sm:p-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-3 shrink-0">
            <button type="button" onclick="closeAdminManualOrderModal()" class="px-4 py-2.5 sm:py-2 border border-gray-300 text-gray-600 hover:bg-gray-100 rounded-xl text-xs font-bold transition cursor-pointer">
                Cancel
            </button>
            <button type="button" id="adminMoSubmitBtn" onclick="submitAdminManualOrder()" class="flex-1 sm:flex-initial px-6 py-3 sm:py-2.5 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white font-black rounded-xl text-sm sm:text-xs shadow-md flex items-center justify-center gap-2 transition cursor-pointer active:scale-98">
                <i class="fa-solid fa-circle-check text-base sm:text-sm"></i> Save Order (অর্ডার নিশ্চিত করুন)
            </button>
        </div>
    </div>
</div>
<script>
window._adminManualProducts = <?= json_encode($adminManualProducts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
