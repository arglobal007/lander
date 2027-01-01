<?php
declare(strict_types=1);

/**
 * Component: Manual Parcel Entry Panel (Direct Booking)
 * Modular component extracted from admin/includes/components/courier_hub_panels.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>
<!-- 1. Manual Parcel Entry Panel (Direct Booking) -->
<div id="hub-manual-panel" class="hidden bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5">
    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
        <div>
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-orange-600"></i> ম্যানুয়াল কুরিয়ার পার্সেল এন্ট্রি (Direct Booking)
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">অর্ডার ছাড়া বা সরাসরি ফোন/মেসেঞ্জারের কাস্টমারের জন্য সরাসরি কুরিয়ার বুকিং করুন।</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">1-Click Live Dispatch</span>
    </div>

    <form id="hub-manual-form" onsubmit="CourierHub.submitManualEntry(event)" class="space-y-4 text-xs">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="man-name" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম <span class="text-rose-500">*</span></label>
                <input type="text" id="man-name" name="customer_name" autocomplete="name" aria-label="গ্রাহকের নাম" required placeholder="যেমন: মো: করিম" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden">
            </div>
            <div>
                <label for="man-phone" class="block font-bold text-slate-700 mb-1">মোবাইল নম্বর <span class="text-rose-500">*</span></label>
                <input type="tel" id="man-phone" name="customer_phone" autocomplete="tel" aria-label="মোবাইল নম্বর" required placeholder="01XXXXXXXXX" oninput="window.checkAdminManualPhone && window.checkAdminManualPhone(this.value)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden">
            </div>
        </div>
        <div id="manShopShieldBanner" class="hidden"></div>

        <div>
            <label for="man-address" class="block font-bold text-slate-700 mb-1">সম্পূর্ণ ডেলিভারি ঠিকানা <span class="text-rose-500">*</span></label>
            <textarea id="man-address" name="shipping_address" autocomplete="street-address" aria-label="সম্পূর্ণ ডেলিভারি ঠিকানা" required rows="2" placeholder="বাড়ি/রোড, গ্রাম/এলাকা, থানা, জেলা" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 font-medium focus:border-orange-500 focus:outline-hidden"></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="man-cod" class="block font-bold text-slate-700 mb-1">COD কালেকশন টাকা (৳) <span class="text-rose-500">*</span></label>
                <input type="number" id="man-cod" name="cod_amount" autocomplete="off" aria-label="COD কালেকশন টাকা" required min="0" step="1" placeholder="যেমন: 1250" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-bold text-slate-900 focus:border-orange-500 focus:outline-hidden">
            </div>
            <?php if ((int)($hubTenantId ?? 0) === 2 && isset($pdo)): ?>
            <div>
                <label for="man-product" class="block font-bold text-slate-700 mb-1">পণ্য সিলেক্ট করুন (লেবেলের জন্য)</label>
                <select id="man-product" name="product_id" aria-label="পণ্য সিলেক্ট করুন" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden">
                    <option value="0">— বিবরণ থেকে অটো মিলবে —</option>
                    <?php
                    try {
                        $manProducts = $pdo->query("SELECT id, name FROM products WHERE tenant_id = 2 AND deleted_at IS NULL ORDER BY name ASC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
                    } catch (Throwable $e) { $manProducts = []; }
                    foreach ($manProducts as $mp):
                    ?>
                    <option value="<?= (int)$mp['id'] ?>"><?= htmlspecialchars((string)$mp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div>
                <label for="man-items" class="block font-bold text-slate-700 mb-1">পণ্যের বিবরণ</label>
                <?php if ((int)($hubTenantId ?? 0) === 6): ?>
                <?php
                    $manProducts = [];
                    try {
                        $mpStmt = $pdo->prepare("SELECT id, name FROM products WHERE tenant_id = 6 ORDER BY name ASC");
                        $mpStmt->execute();
                        $manProducts = $mpStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    } catch (Throwable $e) { $manProducts = []; }
                ?>
                <select id="man-product" name="product_id" aria-label="পণ্য নির্বাচন" onchange="var s=this.options[this.selectedIndex];var t=document.getElementById('man-items');if(s&&s.value&&t&&!t.value.trim())t.value=s.textContent.trim()+' = 1';" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden mb-2">
                    <option value="">— Custom / নিচে নাম লিখুন —</option>
                    <?php foreach ($manProducts as $mp): ?>
                    <option value="<?= (int)$mp['id'] ?>"><?= htmlspecialchars((string)$mp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <input type="text" id="man-items" name="item_description" autocomplete="off" aria-label="পণ্যের বিবরণ" placeholder="যেমন: Piles Care = 1" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden">
            </div>
            <div>
                <label for="man-note" class="block font-bold text-slate-700 mb-1">ডেলিভারি নোট</label>
                <input type="text" id="man-note" name="delivery_note" autocomplete="off" aria-label="ডেলিভারি নোট" placeholder="যেমন: দেখে টাকা দিবে" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-medium focus:border-orange-500 focus:outline-hidden">
            </div>
        </div>

        <div>
            <span class="block font-bold text-slate-700 mb-2">কুরিয়ার ও পিকআপ স্টোর নির্বাচন করুন</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php if (empty($isPathaoOnly)): ?>
                <label for="man-prov-sf" id="man-card-sf" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition">
                    <input type="radio" id="man-prov-sf" name="manual_provider" value="steadfast" onchange="CourierHubHelpers.syncManualProviderCards()" aria-label="Steadfast Courier" class="w-4 h-4 text-emerald-600">
                    <div>
                        <div class="font-bold text-slate-900 flex items-center gap-2">
                            <span>Steadfast Courier</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-extrabold">PINNED • 1-CLICK</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">অটোমেটিক বুকিং, ইনস্ট্যান্ট Consignment ID তৈরি</p>
                    </div>
                </label>
                <?php endif; ?>
                <label for="man-prov-pt" id="man-card-pt" class="flex items-center gap-3 p-3.5 rounded-xl border-2 border-rose-500 bg-rose-50/50 cursor-pointer transition <?= !empty($isPathaoOnly) ? 'sm:col-span-2' : '' ?>">
                    <input type="radio" id="man-prov-pt" name="manual_provider" value="pathao" checked onchange="CourierHubHelpers.syncManualProviderCards()" aria-label="Pathao Aladdin" class="w-4 h-4 text-rose-600">
                    <div class="flex-1">
                        <div class="font-bold text-slate-900 flex items-center gap-2">
                            <span>Pathao Aladdin</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-extrabold">PRIMARY • ALADDIN v2</span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">নিচের পিকআপ স্টোর সিলেক্ট করে সরাসরি পাঠাও বুকিং করুন</p>
                    </div>
                </label>
            </div>
            <div class="mt-3">
                <label for="man-pathao-store" class="block font-bold text-slate-700 mb-1">পাঠাও পিকআপ স্টোর</label>
                <select id="man-pathao-store" name="store_id" aria-label="পাঠাও পিকআপ স্টোর" class="w-full sm:w-96 rounded-xl border border-rose-300 bg-rose-50/30 px-3.5 py-2 text-xs font-bold text-slate-800 focus:border-rose-500 focus:outline-hidden">
                    <?php
                    $manStores = array_values(array_filter($hubBranches ?? [], static fn($b) => !empty($b['pathao_store_id'])));
                    if (!empty($manStores)):
                        foreach ($manStores as $idx => $b):
                            $sid = (int)$b['pathao_store_id'];
                            $sname = htmlspecialchars((string)($b['branch_name'] ?? ('Store #' . $sid)));
                    ?>
                        <option value="<?= $sid ?>"<?= $idx === 0 ? ' selected' : '' ?>>🏬 <?= $sname ?> - #<?= $sid ?></option>
                    <?php endforeach; else: ?>
                        <option value="258728" selected>🏬 Default Store - #258728</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" id="btn-manual-submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-md transition">
                <i class="fa-solid fa-paper-plane"></i> সরাসরি কুরিয়ারে বুকিং সম্পন্ন করুন
            </button>
        </div>
    </form>
</div>
