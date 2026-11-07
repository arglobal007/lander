<?php
declare(strict_types=1);

/**
 * Admin Manual Order Entry Modal Component
 * Fast entry of Phone, WhatsApp, and Facebook Orders
 * FAANG-Grade Architecture - Strictly < 200 lines
 */

require_once __DIR__ . '/../../../includes/services/manual_order_service.php';
$moTenantId = isset($activeTenantId) ? (int)$activeTenantId : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
$adminManualProducts = ManualOrderService::getProducts($pdo, $moTenantId);
$adminLandingPages = lander_orders_collect_landing_pages($pdo, $moTenantId);
$adminFbPages = ManualOrderService::getFbPages($pdo, $moTenantId);
$adminEmployees = !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo, $moTenantId, $scope) : [];
$adminBranches = ManualOrderService::getBranches($pdo, $moTenantId);
?>
<!-- Admin Manual Order Modal -->
<style>body[data-modal-open="true"] #vipMobileBottomNav, body[data-modal-open="true"] nav.fixed.bottom-0 { display: none !important; pointer-events: none !important; }</style>
<div id="adminManualOrderModal" class="fixed inset-0 z-[80] z-[100005] flex items-center justify-center p-2 sm:p-4 pb-20 sm:pb-4 bg-slate-900/80 backdrop-blur-xs hidden overscroll-contain" style="z-index: 100005 !important;">
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-gray-100 overflow-hidden flex flex-col mb-4 sm:mb-0" style="max-height: calc(100dvh - 80px) !important; max-height: calc(100vh - 80px) !important; height: auto !important;">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-gradient-to-r from-orange-500 to-amber-600 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center">
                    <i class="fa-solid fa-cart-plus text-base text-white"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm tracking-wide">Create New Order (Manual Entry)</h3>
                    <p class="text-[11px] text-orange-100">Quickly enter phone call, WhatsApp or Messenger orders</p>
                </div>
            </div>
            <button type="button" onclick="closeAdminManualOrderModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Form Body -->
        <div class="p-4 sm:p-5 overflow-y-auto space-y-3.5 text-xs flex-1">
            <!-- AI Smart Paste Box -->
            <?php require __DIR__ . '/manual_order_ai_box.php'; ?>

            <!-- Customer Phone & Name -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="adminMoPhone" class="block font-bold text-gray-700 mb-1">Phone Number (11 digits) <span class="text-rose-500">*</span></label>
                    <input type="tel" id="adminMoPhone" name="phone" autocomplete="tel" oninput="onAdminMoPhoneInput(this.value)" placeholder="01XXXXXXXXX (Auto-checks trust)" maxlength="14" class="w-full px-3 py-2 border border-gray-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
                <div>
                    <label for="adminMoName" class="block font-bold text-gray-700 mb-1">Customer Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="adminMoName" name="name" autocomplete="name" placeholder="e.g. Rahim Ahmed" class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>

            <!-- Trust Banner -->
            <div id="adminMoTrustBanner" class="hidden"></div>

            <!-- Address -->
            <div>
                <label for="adminMoAddress" class="block font-bold text-gray-700 mb-1">Full Delivery Address <span class="text-rose-500">*</span></label>
                <textarea id="adminMoAddress" name="address" autocomplete="street-address" rows="2" placeholder="House/Road, Village/Area, Thana, District..." class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400"></textarea>
            </div>

            <!-- Branch, Landing Page, Facebook Page, Employee & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <div>
                    <label for="adminMoBranch" class="block font-bold text-gray-700 mb-1"><i class="fa-solid fa-warehouse text-amber-600 mr-1"></i>শাখা / ওয়্যারহাউস</label>
                    <select id="adminMoBranch" name="branch_id" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <?php if (empty($adminBranches)): ?>
                        <option value="0">প্রধান শাখা (Main)</option>
                        <?php else: foreach ($adminBranches as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (!empty($b['is_default']) || ($moTenantId === 2 && str_contains(strtolower((string)$b['branch_code']), 'dhaka'))) ? 'selected' : '' ?>><?= htmlspecialchars($b['branch_name']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoLandingPage" class="block font-bold text-gray-700 mb-1">Landing Page</label>
                    <select id="adminMoLandingPage" name="landing_page_id" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">Direct Store</option>
                        <?php foreach ($adminLandingPages as $lp): ?>
                        <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title'] ?? 'Landing Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoFbPage" class="block font-bold text-gray-700 mb-1"><i class="fa-brands fa-facebook text-blue-600 mr-1"></i>FB Page</label>
                    <select id="adminMoFbPage" name="fb_page_id" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">None / Direct</option>
                        <?php foreach ($adminFbPages as $fbp): ?>
                        <option value="<?= (int)$fbp['id'] ?>"><?= htmlspecialchars($fbp['name'] ?? 'FB Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoEmployee" class="block font-bold text-gray-700 mb-1">Assigned Employee</label>
                    <select id="adminMoEmployee" name="assigned_employee_id" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">None (Admin)</option>
                        <?php foreach ($adminEmployees as $emp): ?>
                        <option value="<?= (int)$emp['id'] ?>"><?= htmlspecialchars($emp['name'] ?? 'Staff') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="adminMoStatus" class="block font-bold text-gray-700 mb-1">Order Status</label>
                    <select id="adminMoStatus" name="status" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-indigo-50 text-indigo-900 font-bold focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="processing" selected>Processing</option>
                        <option value="new">নিউ অর্ডার (New Order)</option>
                        <option value="on_hold">On Hold</option>
                    </select>
                </div>
            </div>

            <!-- Product Items Section -->
            <div class="bg-amber-50/50 border border-amber-200/80 rounded-xl p-3 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-gray-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-box-open text-orange-500"></i> Products & Quantity <span class="text-rose-500">*</span>
                    </span>
                    <button type="button" onclick="addAdminMoProductRow()" class="text-[11px] font-bold text-orange-600 hover:text-orange-700 bg-white px-2.5 py-1 rounded-lg border border-orange-200 shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-plus mr-0.5"></i> Add Product
                    </button>
                </div>
                <div id="adminMoProductRows" class="space-y-2"></div>

                <!-- Diaper Quick-Pack Presets -->
                <div class="pt-1.5 pb-1 border-t border-amber-200/60" id="adminMoDiaperPresets">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[11px] font-bold text-amber-800"><i class="fa-solid fa-bolt text-amber-500 mr-1"></i>ডায়াপার প্যাক প্রিসেট:</span>
                        <span class="text-[10px] text-amber-600 font-medium">১-ক্লিকে প্রাইস ও কোয়ান্টিটি সেট</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-1">
                        <button type="button" onclick="applyAdminDiaperPack(3, 500)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-[11px] transition shadow-2xs">৩ পিস (৳৫০০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(4, 650)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-[11px] transition shadow-2xs">৪ পিস (৳৬৫০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(5, 800)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-[11px] transition shadow-2xs">৫ পিস (৳৮০০)</button>
                        <button type="button" onclick="applyAdminDiaperPack(6, 900)" class="px-2.5 py-1 rounded-lg bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-extrabold text-[11px] transition shadow-2xs">৬ পিস (৳৯০০)</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <div class="flex items-center justify-between mb-0.5">
                            <label for="adminMoSize" class="block text-[10px] font-semibold text-gray-600">Size (if any)</label>
                            <div class="flex gap-1 text-[10px]">
                                <button type="button" onclick="document.getElementById('adminMoSize').value='S'" class="px-1.5 py-0.2 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">S</button>
                                <button type="button" onclick="document.getElementById('adminMoSize').value='M'" class="px-1.5 py-0.2 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">M</button>
                                <button type="button" onclick="document.getElementById('adminMoSize').value='L'" class="px-1.5 py-0.2 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">L</button>
                                <button type="button" onclick="document.getElementById('adminMoSize').value='XL'" class="px-1.5 py-0.2 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">XL</button>
                                <button type="button" onclick="document.getElementById('adminMoSize').value='XXL'" class="px-1.5 py-0.2 bg-white border border-gray-200 hover:bg-orange-100 rounded text-gray-700 font-bold">XXL</button>
                            </div>
                        </div>
                        <input type="text" id="adminMoSize" name="size" autocomplete="off" placeholder="e.g. XL / Free" class="w-full px-2.5 py-1.5 border border-gray-200 rounded-lg bg-white text-xs">
                    </div>
                    <div>
                        <label for="adminMoColor" class="block text-[10px] font-semibold text-gray-600 mb-0.5">Color (if any)</label>
                        <input type="text" id="adminMoColor" name="color" autocomplete="off" placeholder="e.g. Navy Blue" class="w-full px-2.5 py-1.5 border border-gray-200 rounded-lg bg-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Delivery & Discount (Delivery Charge Hidden: All COD is inclusive) -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 space-y-2.5">
                <input type="hidden" id="adminMoShipping" value="0">
                <div>
                    <label for="adminMoDiscount" class="block font-bold text-gray-700 mb-1">Discount (৳) (Optional)</label>
                    <input type="number" id="adminMoDiscount" name="discount" autocomplete="off" value="0" min="0" oninput="recalcAdminMoTotal()" placeholder="0" class="w-full px-3 py-1.5 border border-gray-300 rounded-xl font-bold text-rose-600">
                </div>

                <div>
                    <label for="adminMoNote" class="block font-bold text-gray-700 mb-1">Order / Customer Note</label>
                    <input type="text" id="adminMoNote" name="note" autocomplete="off" placeholder="e.g. Afternoon delivery" class="w-full px-3 py-1.5 border border-gray-300 rounded-xl">
                </div>

                <!-- Instant Courier Push Toggle -->
                <div class="p-2.5 bg-blue-50/70 border border-blue-200/80 rounded-xl flex items-center justify-between gap-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-blue-950">
                        <input type="checkbox" id="adminMoPushCourier" class="w-4 h-4 rounded text-orange-600 focus:ring-orange-500">
                        <span><i class="fa-solid fa-truck-fast text-blue-600 mr-1"></i> সেভ করে কুরিয়ারে বুক করুন (Instant Push)</span>
                    </label>
                    <select id="adminMoCourierProvider" class="px-2 py-1 text-[11px] font-bold rounded-lg border border-blue-300 bg-white text-blue-900 focus:outline-none">
                        <option value="pathao" <?= ($moTenantId === 2) ? 'selected' : '' ?>>Pathao Courier</option>
                        <option value="steadfast" <?= ($moTenantId !== 2) ? 'selected' : '' ?>>Steadfast Courier</option>
                    </select>
                </div>

                <!-- Live Summary -->
                <div class="bg-gradient-to-r from-orange-50 to-amber-50 p-3 rounded-xl border border-orange-200 flex justify-between items-center">
                    <div>
                        <span class="text-[11px] text-gray-600 block">Subtotal: <strong id="adminMoSubtotalDisplay">৳0</strong> <span id="adminMoShippingDisplay" class="hidden">+৳0</span></span>
                        <span class="text-xs font-bold text-gray-800">Total COD:</span>
                    </div>
                    <div class="text-right">
                        <strong id="adminMoTotalDisplay" class="text-xl font-black text-orange-600 font-mono">৳0</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Footer -->
        <div class="p-3.5 bg-gray-50 border-t border-gray-200 flex justify-between items-center shrink-0">
            <button type="button" onclick="closeAdminManualOrderModal()" class="px-4 py-2 border border-gray-300 text-gray-600 hover:bg-gray-100 rounded-xl text-xs font-bold transition cursor-pointer">
                Cancel
            </button>
            <button type="button" id="adminMoSubmitBtn" onclick="submitAdminManualOrder()" class="px-5 py-2 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white font-extrabold rounded-xl text-xs shadow-md flex items-center gap-1.5 transition cursor-pointer">
                <i class="fa-solid fa-circle-check"></i> Save Order
            </button>
        </div>
    </div>
</div>
<script>
window._adminManualProducts = <?= json_encode($adminManualProducts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
