<?php
declare(strict_types=1);

/**
 * CRM Lead to COD Order Instant Conversion Modal Component
 * 1-Click order checkout form pre-filled from lead data
 * 
 * Strict Line Limit: < 170 lines (FAANG Modular Rule)
 */

$convertProducts = $products ?? [];
$convTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$orderPrefixHint = ($convTenantId === 2) ? 'MR-XXXXX' : (($convTenantId === 6) ? 'AY-XXXXX' : 'KB-XXXXX');
?>

<div id="modalConvertOrder" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm shadow-xs font-black">
                    <i class="fa-solid fa-cart-shopping"></i>
                </span>
                <div>
                    <h4 class="font-black text-slate-900 text-sm">অর্ডারে রূপান্তর করুন (Instant COD Order)</h4>
                    <p class="text-[10px] text-slate-400">লিডের তথ্য থেকে স্বয়ংক্রিয়ভাবে নতুন <?= htmlspecialchars($orderPrefixHint) ?> অর্ডার তৈরি হবে।</p>
                </div>
            </div>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('modalConvertOrder').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Form Body -->
        <form onsubmit="event.preventDefault(); CrmActions.submitConvertToOrder();" class="space-y-3.5 text-xs">
            <input type="hidden" id="convLeadId" value="0">
            <input type="hidden" id="convProductId" value="0">

            <!-- Customer Name & Phone -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="convName" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম:</label>
                    <input type="text" id="convName" name="conv_name" autocomplete="name" aria-label="গ্রাহকের নাম" required class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold text-slate-800">
                </div>
                <div>
                    <label for="convPhone" class="block font-bold text-slate-700 mb-1">মোবাইল নম্বর (১১ ডিজিট):</label>
                    <input type="tel" id="convPhone" name="conv_phone" autocomplete="tel" aria-label="মোবাইল নম্বর" required class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono font-bold text-slate-800">
                </div>
            </div>

            <!-- Product Selection -->
            <div>
                <label for="convProductName" class="block font-bold text-slate-700 mb-1">অর্ডারকৃত পণ্য:</label>
                <div class="flex gap-2">
                    <input type="text" id="convProductName" name="conv_product_name" aria-label="অর্ডারকৃত পণ্য" required class="flex-1 p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold text-slate-800" placeholder="পণ্যের নাম">
                    <label for="convProductPicker" class="sr-only">ক্যাটালগ থেকে পণ্য সিলেক্ট করুন</label>
                    <select id="convProductPicker" name="conv_product_picker" aria-label="ক্যাটালগ থেকে পণ্য সিলেক্ট করুন" onchange="CrmActions.onSelectProduct(this)" class="w-28 p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold bg-slate-50 text-[11px]">
                        <option value="">ক্যাটালগ...</option>
                        <?php foreach ($convertProducts as $cp): ?>
                            <option value="<?= htmlspecialchars($cp['name']) ?>" data-id="<?= $cp['id'] ?>" data-price="<?= $cp['price'] ?>">
                                <?= htmlspecialchars(mb_strimwidth($cp['name'], 0, 15, '..')) ?> (৳<?= $cp['price'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Price & Quantity -->
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="convUnitPrice" class="block font-bold text-slate-700 mb-1">একক মূল্য (৳):</label>
                    <input type="number" id="convUnitPrice" name="conv_unit_price" aria-label="একক মূল্য" required oninput="CrmActions.recalcConvertTotal()" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold text-slate-800">
                </div>
                <div>
                    <label for="convQuantity" class="block font-bold text-slate-700 mb-1">পরিমাণ (Quantity):</label>
                    <input type="number" id="convQuantity" name="conv_quantity" aria-label="পরিমাণ" min="1" value="1" required oninput="CrmActions.recalcConvertTotal()" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold text-slate-800">
                </div>
            </div>

            <!-- Shipping Area Selector -->
            <div>
                <span class="block font-bold text-slate-700 mb-1">ডেলিভারি চার্জ:</span>
                <div class="grid grid-cols-3 gap-2">
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-2 text-center hover:bg-slate-50 flex flex-col items-center justify-center transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50 has-[:checked]:text-emerald-800">
                        <input type="radio" name="convDeliveryZone" value="70" checked onchange="CrmActions.recalcConvertTotal()" class="sr-only">
                        <span class="font-bold text-[11px] block">ঢাকার ভেতরে</span>
                        <span class="text-[10px] text-slate-500 font-mono">৳৭০</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-2 text-center hover:bg-slate-50 flex flex-col items-center justify-center transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50 has-[:checked]:text-emerald-800">
                        <input type="radio" name="convDeliveryZone" value="130" onchange="CrmActions.recalcConvertTotal()" class="sr-only">
                        <span class="font-bold text-[11px] block">ঢাকার বাইরে</span>
                        <span class="text-[10px] text-slate-500 font-mono">৳১৩০</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-2 text-center hover:bg-slate-50 flex flex-col items-center justify-center transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/50 has-[:checked]:text-emerald-800">
                        <input type="radio" name="convDeliveryZone" value="0" onchange="CrmActions.recalcConvertTotal()" class="sr-only">
                        <span class="font-bold text-[11px] block text-emerald-600">ফ্রি ডেলিভারি</span>
                        <span class="text-[10px] text-emerald-600 font-mono">৳০</span>
                    </label>
                </div>
            </div>

            <!-- Delivery Address (Required) -->
            <div>
                <label for="convAddress" class="block font-bold text-slate-700 mb-1">পূর্ণাঙ্গ ডেলিভারি ঠিকানা (জেলা, থানা, এলাকা):</label>
                <textarea id="convAddress" name="conv_address" autocomplete="street-address" aria-label="পূর্ণাঙ্গ ডেলিভারি ঠিকানা" required rows="2" placeholder="যেমন: বাড়ি ১২, রোড ৫, মিরপুর ১০, ঢাকা" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-medium"></textarea>
            </div>

            <!-- Special Discount & Note -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="convDiscount" class="block font-bold text-slate-700 mb-1">স্পেশাল ডিসকাউন্ট (৳):</label>
                    <input type="number" id="convDiscount" name="conv_discount" aria-label="স্পেশাল ডিসকাউন্ট" value="0" min="0" oninput="CrmActions.recalcConvertTotal()" class="w-full p-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-bold">
                </div>
                <div>
                    <label for="convNote" class="block font-bold text-slate-700 mb-1">অর্ডার নোট:</label>
                    <input type="text" id="convNote" name="conv_note" autocomplete="off" aria-label="অর্ডার নোট" placeholder="কালার, সাইজ বা কোনো নির্দেশনা..." class="w-full p-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <!-- Live Total Summary Banner -->
            <div class="p-3 bg-gradient-to-r from-emerald-50 to-teal-50 rounded-2xl border border-emerald-200 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-emerald-700 uppercase block">মোট ক্যাশ অন ডেলিভারি (COD):</span>
                    <span class="text-[10px] text-slate-500">সাবটোটাল + ডেলিভারি - ডিসকাউন্ট</span>
                </div>
                <div class="text-right">
                    <strong id="convTotalCodDisplay" class="text-xl font-black text-emerald-800">৳0</strong>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="btnSubmitConvert" class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 active:scale-98 text-white font-black rounded-2xl shadow-lg transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-check"></i> <span>কনফার্ম ও অর্ডার প্লেস করুন (<?= htmlspecialchars($orderPrefixHint) ?>)</span>
            </button>
        </form>
    </div>
</div>
