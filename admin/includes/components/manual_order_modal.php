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
$adminEmployees = !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo, $moTenantId) : [];
?>
<!-- Admin Manual Order Modal -->
<div id="adminManualOrderModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 bg-slate-900/60 backdrop-blur-xs hidden">
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-gray-100 overflow-hidden max-h-[92vh] flex flex-col">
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
                    <label class="block font-bold text-gray-700 mb-1">Phone Number (11 digits) <span class="text-rose-500">*</span></label>
                    <input type="tel" id="adminMoPhone" oninput="onAdminMoPhoneInput(this.value)" placeholder="01XXXXXXXXX (Auto-checks trust)" maxlength="14" class="w-full px-3 py-2 border border-gray-300 rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Customer Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="adminMoName" placeholder="e.g. Rahim Ahmed" class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>

            <!-- Trust Banner -->
            <div id="adminMoTrustBanner" class="hidden"></div>

            <!-- Address -->
            <div>
                <label class="block font-bold text-gray-700 mb-1">Full Delivery Address <span class="text-rose-500">*</span></label>
                <textarea id="adminMoAddress" rows="2" placeholder="House/Road, Village/Area, Thana, District..." class="w-full px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400"></textarea>
            </div>

            <!-- Landing Page, Facebook Page, Employee & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Landing Page</label>
                    <select id="adminMoLandingPage" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">Direct Store</option>
                        <?php foreach ($adminLandingPages as $lp): ?>
                        <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars($lp['title'] ?? 'Landing Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1"><i class="fa-brands fa-facebook text-blue-600 mr-1"></i>FB Page</label>
                    <select id="adminMoFbPage" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">None / Direct</option>
                        <?php foreach ($adminFbPages as $fbp): ?>
                        <option value="<?= (int)$fbp['id'] ?>"><?= htmlspecialchars($fbp['name'] ?? 'FB Page') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Assigned Employee</label>
                    <select id="adminMoEmployee" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="0">None (Admin)</option>
                        <?php foreach ($adminEmployees as $emp): ?>
                        <option value="<?= (int)$emp['id'] ?>"><?= htmlspecialchars($emp['name'] ?? 'Staff') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-gray-700 mb-1">Order Status</label>
                    <select id="adminMoStatus" class="w-full px-2.5 py-2 border border-gray-300 rounded-xl bg-indigo-50 text-indigo-900 font-bold focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="processing" selected>Processing</option>
                        <option value="pending">Pending</option>
                        <option value="on_hold">On Hold</option>
                    </select>
                </div>
            </div>

            <!-- Product Items Section -->
            <div class="bg-amber-50/50 border border-amber-200/80 rounded-xl p-3 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="font-bold text-gray-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-box-open text-orange-500"></i> Products & Quantity <span class="text-rose-500">*</span>
                    </label>
                    <button type="button" onclick="addAdminMoProductRow()" class="text-[11px] font-bold text-orange-600 hover:text-orange-700 bg-white px-2.5 py-1 rounded-lg border border-orange-200 shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-plus mr-0.5"></i> Add Product
                    </button>
                </div>
                <div id="adminMoProductRows" class="space-y-2"></div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-600 mb-0.5">Size (if any)</label>
                        <input type="text" id="adminMoSize" placeholder="e.g. XL / Free" class="w-full px-2.5 py-1.5 border border-gray-200 rounded-lg bg-white text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-600 mb-0.5">Color (if any)</label>
                        <input type="text" id="adminMoColor" placeholder="e.g. Navy Blue" class="w-full px-2.5 py-1.5 border border-gray-200 rounded-lg bg-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Delivery & Discount -->
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-3 space-y-2.5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Delivery Charge (৳)</label>
                        <input type="number" id="adminMoShipping" value="60" min="0" oninput="recalcAdminMoTotal()" class="w-full px-3 py-1.5 border border-gray-300 rounded-xl font-bold">
                        <div class="flex gap-1 mt-1">
                            <button type="button" onclick="setAdminMoShipping(0)" class="px-2 py-0.5 bg-white border border-gray-200 rounded text-[10px] font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer">Free (৳0)</button>
                            <button type="button" onclick="setAdminMoShipping(60)" class="px-2 py-0.5 bg-indigo-50 border border-indigo-200 rounded text-[10px] font-semibold text-indigo-700 hover:bg-indigo-100 cursor-pointer">Dhaka (৳60)</button>
                            <button type="button" onclick="setAdminMoShipping(120)" class="px-2 py-0.5 bg-purple-50 border border-purple-200 rounded text-[10px] font-semibold text-purple-700 hover:bg-purple-100 cursor-pointer">Outside (৳120)</button>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Discount (৳)</label>
                        <input type="number" id="adminMoDiscount" value="0" min="0" oninput="recalcAdminMoTotal()" class="w-full px-3 py-1.5 border border-gray-300 rounded-xl font-bold text-rose-600">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 mb-1">Order / Customer Note</label>
                    <input type="text" id="adminMoNote" placeholder="e.g. Afternoon delivery" class="w-full px-3 py-1.5 border border-gray-300 rounded-xl">
                </div>

                <!-- Live Summary -->
                <div class="bg-gradient-to-r from-orange-50 to-amber-50 p-3 rounded-xl border border-orange-200 flex justify-between items-center">
                    <div>
                        <span class="text-[11px] text-gray-600 block">Subtotal: <strong id="adminMoSubtotalDisplay">৳0</strong> | Delivery: <strong id="adminMoShippingDisplay">+৳60</strong></span>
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
